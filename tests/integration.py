"""End-to-end checks against a separate disposable database, never live tenant data."""
from pathlib import Path
from urllib.request import build_opener, HTTPCookieProcessor, Request
from urllib.parse import urlencode
from urllib.error import HTTPError
import http.cookiejar
import os
import re
import json
import uuid
import datetime
import base64
import hashlib
import hmac
import struct
import subprocess
import tempfile
import time

ROOT = Path(__file__).resolve().parents[1]
BASE = 'http://localhost:8081/'
PHP = r'C:\xampp\php\php.exe'
# 2FA removed: admin login no longer requires OTP.

class Client:
    def __init__(self):
        self.cookie_jar = http.cookiejar.CookieJar()
        self.opener = build_opener(HTTPCookieProcessor(self.cookie_jar))
    def session_id(self):
        return next((cookie.value for cookie in self.cookie_jar if cookie.name=='PHPSESSID'),None)
    def get(self, path=''):
        try:
            with self.opener.open(BASE + path) as r:
                return r.status, r.read().decode(errors='replace')
        except HTTPError as e:
            return e.code, e.read().decode()
    def post(self, action, page='dashboard', **data):
        status, html = self.get('index.php?page=' + page)
        token = re.search(r'name="csrf" value="([^"]+)"', html)
        assert token, (page, status, html[:300])
        payload = {'csrf': token[1], 'action': action, 'return_page': page, **data}
        if action=='login' and 'terms_agreed' not in payload:
            payload['terms_agreed']='1'
        try:
            with self.opener.open(Request(BASE+'index.php', urlencode(payload,doseq=True).encode())) as r:
                html = r.read().decode()
                assert 'Warning:' not in html and 'Fatal error' not in html, html[:400]
                return html
        except HTTPError as e:
            return e.read().decode()
    def ask_chatbot(self, question):
        status, html = self.get('index.php?page=dashboard')
        token = re.search(r'data-tenant-chatbot data-csrf="([^"]+)"', html)
        if not token:
            token = re.search(r'name="csrf" value="([^"]+)"', html)
        assert token, (status, html[:300])
        request = Request(
            BASE + 'index.php?tenant_chatbot=1',
            urlencode({'csrf':token[1], 'question':question}).encode(),
            {'Content-Type':'application/x-www-form-urlencoded'}
        )
        try:
            with self.opener.open(request) as response:
                return response.status, json.loads(response.read().decode())
        except HTTPError as error:
            return error.code, json.loads(error.read().decode())
    def ask_admin_chatbot(self, question, csrf_override=None):
        token = csrf_override
        if token is None:
            status, html = self.get('index.php?page=dashboard')
            token = re.search(r'data-admin-chat-form data-csrf="([^"]+)"', html)
            if not token:
                token = re.search(r'name="csrf" value="([^"]+)"', html)
            assert token, (status, html[:300])
            token = token[1]
        request = Request(
            BASE + 'index.php?admin_chatbot=1',
            urlencode({'csrf':token, 'question':question}).encode(),
            {'Content-Type':'application/x-www-form-urlencoded'}
        )
        try:
            with self.opener.open(request) as response:
                body = response.read().decode()
                try:
                    return response.status, json.loads(body)
                except json.JSONDecodeError as error:
                    raise AssertionError('Admin chatbot returned invalid JSON for ' + question + ': ' + body[:500]) from error
        except HTTPError as error:
            body = error.read().decode()
            try:
                return error.code, json.loads(body)
            except json.JSONDecodeError as parse_error:
                raise AssertionError('Admin chatbot returned invalid JSON for ' + question + ': ' + body[:500]) from parse_error
    def login(self, role, password, username=None):
        usernames = {'admin':'admin','staff':'staff','tenant':'tenant'}
        login_name=username or usernames[role]
        return self.post('login', 'login', username=login_name, password=password)
    def upload(self, action, page, filename, content, upload_field="proof", **data):
        code, html = self.get('index.php?page='+page)
        token = re.search(r'name="csrf" value="([^"]+)"', html)[1]
        boundary = 'TestBoundary'+uuid.uuid4().hex
        payload = {'csrf':token,'action':action,'return_page':page,**data}
        body = b''
        for name,value in payload.items():
            body += ('--'+boundary+'\r\nContent-Disposition: form-data; name="'+name+'"\r\n\r\n'+str(value)+'\r\n').encode()
        body += ('--'+boundary+'\r\nContent-Disposition: form-data; name="'+upload_field+'"; filename="'+filename+'"\r\nContent-Type: application/octet-stream\r\n\r\n').encode()+content+b'\r\n'
        body += ('--'+boundary+'--\r\n').encode()
        with self.opener.open(Request(BASE+'index.php',body,{'Content-Type':'multipart/form-data; boundary='+boundary})) as r:
            return r.read().decode()

def scan_tenant_qr(client, payload):
    _, html = client.get('index.php?page=account')
    csrf = re.search(r'name="csrf" value="([^"]+)"', html)
    assert csrf, html[:300]
    request = Request(BASE+'index.php?tenant_qr_lookup=1', urlencode({'csrf':csrf[1],'token':payload}).encode(), {'Content-Type':'application/x-www-form-urlencoded'})
    try:
        with client.opener.open(request) as response:
            return response.status, json.loads(response.read().decode())
    except HTTPError as error:
        return error.code, json.loads(error.read().decode())

class MysqlTestDatabase:
    def __init__(self, env):
        self.env = env
        self.result = []
    def execute(self, sql, params=()):
        result = subprocess.run([PHP, 'tests/db.php'], input=json.dumps({'sql':sql, 'params':list(params)}), cwd=ROOT,env=self.env,capture_output=True,text=True,check=True)
        def native(v):
            return int(v) if isinstance(v,str) and re.fullmatch(r'-?\d+',v) else v
        self.result = [tuple(native(v) for v in row) for row in json.loads(result.stdout)]
        return self
    def fetchone(self): return self.result[0] if self.result else None
    def fetchall(self): return self.result
    def commit(self): pass
    def close(self): pass

with tempfile.TemporaryDirectory(prefix='dormitory-test-',dir=ROOT/'storage') as temp:
    dbname = 'angelinas_test_' + uuid.uuid4().hex[:12]
    env = {**os.environ, 'DORMITORY_DB_NAME':dbname}
    subprocess.run([PHP,'database/setup.php'],cwd=ROOT,env=env,check=True,capture_output=True,text=True)
    log = open(Path(temp)/'server.log','w+')
    server = subprocess.Popen([PHP,'-d','upload_tmp_dir='+temp,'-S','localhost:8081','router.php'],cwd=ROOT,env=env,stdout=log,stderr=log,creationflags=subprocess.CREATE_NO_WINDOW)
    con = MysqlTestDatabase(env)
    try:
        admin = Client()
        for attempt in range(30):
            try:
                code, html = admin.get()
                if code == 200: break
            except OSError: pass
            time.sleep(.1)
        assert 'Manage tenants, rooms, billing, and payments in one system.' in html
        con.execute("UPDATE users SET email=NULL WHERE role IN ('admin','staff')")
        subprocess.run([PHP,'database/setup.php'],cwd=ROOT,env=env,check=True,capture_output=True,text=True)
        assert con.execute('SELECT role,email FROM users WHERE username=?',['admin']).fetchone()==('admin','admin@angelinasdormitory.test')
        assert con.execute('SELECT role,email FROM users WHERE username=?',['staff']).fetchone()==('staff','staff@angelinasdormitory.test')
        login_page=admin.get('index.php?page=login')[1]
        assert 'name="username"' in login_page and 'name="role"' not in login_page
        assert 'Username<input name="username"' in login_page
        assert 'name="terms_agreed" value="1" required' in login_page and 'data-login-submit style=' in login_page
        assert '<a href="?page=terms">terms and conditions</a>' in login_page
        consent_client=Client()
        missing_consent=consent_client.post('login','login',username='admin',password='Admin@12345',terms_agreed='')
        assert 'accept the Terms and Conditions before signing in' in missing_consent
        assert 'Sign in to your account' in consent_client.get('index.php?page=dashboard')[1]
        assert 'incorrect' in admin.login('admin','wrong-password')
        setup_page=admin.post('login','login',username='admin',password='Admin@12345')
        if 'value="skip_password_prompt"' in setup_page:
            setup_page=admin.post('skip_password_prompt','dashboard')
        if 'Set a new personal password' in setup_page:
            assert 'name="new_password"' in setup_page
        else:
            assert 'overview-kpis' in setup_page, setup_page[-900:]
        assert 'at least 10' in admin.post('password','account', current_password='Admin@12345',new_password='short',confirm_password='short')
        admin.post('password','account',current_password='Admin@12345',new_password='AdminTesting@2026',confirm_password='AdminTesting@2026')
        admin_dashboard=admin.get('index.php?page=dashboard')[1]
        assert 'overview-kpis' in admin_dashboard
        assert 'data-admin-chatbot' in admin_dashboard
        assert 'assets/assistant.js' in admin_dashboard and 'assets/assistant.css' in admin_dashboard
        admin_csrf = re.search(r'data-admin-chat-form data-csrf="([^"]+)"', admin_dashboard)
        assert admin_csrf
        before_chatbot = tuple(con.execute('SELECT COUNT(*) FROM ' + table).fetchone()[0] for table in ('billing','payments','tenants'))
        code, admin_answer = admin.ask_admin_chatbot('How many tenants are active?',csrf_override=admin_csrf[1])
        assert code == 200 and admin_answer['intent'] == 'occupancy_summary', (code, admin_answer)
        assert admin_answer['table']['columns'] == ['Active tenants','Occupied beds','Available beds','Configured beds','Occupancy']
        after_chatbot = tuple(con.execute('SELECT COUNT(*) FROM ' + table).fetchone()[0] for table in ('billing','payments','tenants'))
        assert before_chatbot == after_chatbot, (before_chatbot, after_chatbot)
        read_only_questions = [
            ('billing_missing','Which active tenants have no bill for this month?'),
            ('room_billing_status','Show all rooms by billing status this month.'),
            ('billing_status','Who has an overdue balance?'),
            ('collections_summary','How much did we collect this month?'),
            ('collections_compare','Compare this month with last month collections.'),
            ('payment_pending','Which payments are pending verification?'),
            ('payment_history','Show payments recorded this month.'),
            ('room_availability','Which rooms have available beds?'),
            ('room_occupancy','Which rooms are fully occupied?'),
            ('tenant_lookup','Who is assigned to Room 101?'),
            ('deposit_status','Which security deposits are still unsettled?'),
            ('utility_status','Show room utility totals for this month.'),
            ('maintenance_status','Show unresolved repair requests.'),
            ('move_out_status','Are there pending move-out requests?'),
            ('inquiry_status','Which tenant inquiries are still open?'),
            ('announcement_status','Show current active announcements.'),
            ('audit_summary','Show the latest audit activity.'),
            ('accounts_summary','Show account totals by role.'),
            ('qr_status','Show active and revoked QR code totals.'),
            ('dashboard_summary','Give me the dormitory status summary.'),
            ('module_help','How do I generate monthly billing?'),
        ]
        room_filtered_questions = [
            ('billing_missing','Which active tenants have no bill in Room 101 this month?',1),
            ('room_billing_status','What is the billing status for Room 101 this month?',0),
            ('billing_status','Who has an overdue balance in Room 101?',1),
            ('payment_pending','Which payments are pending verification in Room 101?',1),
            ('payment_history','Show payments recorded this month in Room 101.',1),
            ('maintenance_status','Show unresolved repair requests in Room 101.',2),
        ]
        read_only_tables = ('billing','payments','tenants','audit_logs','notifications','settings','deposits')
        before_queries = tuple(con.execute('SELECT COUNT(*) FROM ' + table).fetchone()[0] for table in read_only_tables)
        for expected_intent, question in read_only_questions:
            code, answer = admin.ask_admin_chatbot(question,csrf_override=admin_csrf[1])
            assert code == 200 and answer['intent'] == expected_intent, (question, code, answer)
            assert isinstance(answer['answer'], str) and isinstance(answer['table']['rows'], list), (question, answer)
        for expected_intent, question, room_column in room_filtered_questions:
            code, answer = admin.ask_admin_chatbot(question,csrf_override=admin_csrf[1])
            assert code == 200 and answer['intent'] == expected_intent, (question, code, answer)
            assert all(str(row[room_column]).startswith('Room 101') for row in answer['table']['rows']), (question, answer)
        after_queries = tuple(con.execute('SELECT COUNT(*) FROM ' + table).fetchone()[0] for table in read_only_tables)
        assert before_queries == after_queries, (before_queries, after_queries)
        staff_chat=Client(); staff_chat.login('staff','Staff@12345')
        assert 'data-admin-chatbot' not in staff_chat.get('index.php?page=dashboard')[1]
        code, denied = staff_chat.ask_admin_chatbot('How many tenants are active?')
        assert code == 403 and 'Admin account' in denied['error']
        tenant_chat=Client(); tenant_chat.login('tenant','Tenant@12345')
        assert 'data-admin-chatbot' not in tenant_chat.get('index.php?page=dashboard')[1]
        code, denied = tenant_chat.ask_admin_chatbot('How many tenants are active?')
        assert code == 403 and 'Admin account' in denied['error']
        code, denied = admin.ask_admin_chatbot('How many tenants are active?',csrf_override='invalid')
        assert code == 419 and 'session expired' in denied['error']
        staff_login=Client()
        staff_page=staff_login.login('staff','Staff@12345')
        assert 'Sign in to your account' not in staff_page
        assert 'Saved successfully' in admin.post('staff','accounts',name='Managed Staff',email='managed.staff@example.com',username='managed.staff',role='staff',temporary_password='ManagedStaff@2026')
        managed_staff_id=con.execute('SELECT id FROM users WHERE username=?',['managed.staff']).fetchone()[0]
        assert 'Saved successfully' in admin.post('account_username','accounts',user_id=managed_staff_id,username='managed.staff.updated')
        assert con.execute('SELECT username FROM users WHERE id=?',[managed_staff_id]).fetchone()==('managed.staff.updated',)
        assert 'already taken' in admin.post('account_username','accounts',user_id=managed_staff_id,username='admin')
        assert '3–50 characters' in admin.post('account_username','accounts',user_id=managed_staff_id,username='bad username')
        assert 'Update username' in admin.get('index.php?page=accounts')[1]
        managed=Client()
        assert 'Sign in to your account' not in managed.login('staff','ManagedStaff@2026','managed.staff.updated')
        for page in ['dashboard','tenants','rooms','billing','payments','deposits','qr_management','notifications','audit','accounts','account','statement&id=1','batch','reports','requests','announcements','settings','ledger']:
            code, html = admin.get('index.php?page='+page)
            assert code == 200 and 'Warning:' not in html and 'Fatal error' not in html, (page,code,html[:200])
        assert admin.get('index.php?page=expenses')[0]==403
        assert con.execute("SHOW TABLES LIKE 'expenses'").fetchone() is None
        assert 'Unknown action.' in admin.post('expense','reports')
        report_html=admin.get('index.php?page=reports')[1]
        unpaid_panel=report_html.split('id="panel-unpaid"',1)[1].split('id="panel-collections"',1)[0]
        assert 'Outstanding balance aging' not in unpaid_panel
        assert 'Outstanding balances by age' not in unpaid_panel
        assert 'Export outstanding balances CSV' not in unpaid_panel
        assert 'Print report' not in unpaid_panel
        assert 'Unpaid balances register' in unpaid_panel
        all_months_from=con.execute('SELECT MIN(payment_date) FROM payments WHERE voided_at IS NULL').fetchone()[0] or time.strftime('%Y-%m-01')
        all_months_to=time.strftime('%Y-%m-%d')
        assert re.search(r'href="\?page=reports&amp;report_tab=collections&amp;from='+re.escape(str(all_months_from))+r'&amp;to='+re.escape(all_months_to)+r'&amp;unpaid_from=.*?&amp;unpaid_to=.*?">All months</a>',report_html)
        assert 'Operating expenses' not in report_html
        assert re.search(r'<div id="panel-unpaid"[^>]*role="tabpanel" aria-labelledby="tab-unpaid">',report_html)
        assert re.search(r'<div id="panel-collections"[^>]*role="tabpanel" aria-labelledby="tab-collections" hidden>',report_html)
        collections_report=admin.get('index.php?page=reports&report_tab=collections')[1]
        assert re.search(r'<div id="panel-collections"[^>]*role="tabpanel" aria-labelledby="tab-collections">',collections_report)
        assert re.search(r'<div id="panel-unpaid"[^>]*role="tabpanel" aria-labelledby="tab-unpaid" hidden>',collections_report)
        assert 'class="report-chart-background"' in collections_report
        assert 'class="report-chart-title"' in collections_report
        assert 'class="report-chart-y-label"' in collections_report
        assert 'Total collections (PHP)' in collections_report
        assert 'class="report-pie-segment"' in collections_report
        assert 'class="report-pie-side"' in collections_report
        assert 'class="report-pie-legend chart-legend"' in collections_report
        assert 'class="report-pie-label"' in collections_report
        assert 'GCash' in collections_report and 'Cash' in collections_report
        assert 'name="unpaid_from"' in report_html and 'name="from"' in collections_report
        filtered_unpaid=admin.get('index.php?page=reports&report_tab=unpaid&from=2025-01-01&to=2025-01-31&unpaid_from=2025-02-01&unpaid_to=2025-02-28')[1]
        assert 'value="2025-02-01"' in filtered_unpaid and 'value="2025-02-28"' in filtered_unpaid
        assert 'value="2025-01-01"' in filtered_unpaid and 'value="2025-01-31"' in filtered_unpaid
        empty_status_report=admin.get('index.php?page=reports&unpaid_from=1990-01-01&unpaid_to=1990-01-31')[1]
        assert 'No billing statements in the selected due-date range.' in empty_status_report
        assert 'Current statement status distribution' not in empty_status_report
        status_due_date=con.execute('SELECT MIN(due_date) FROM billing WHERE carried_to IS NULL').fetchone()[0]
        assert status_due_date
        status_count=con.execute('SELECT COUNT(*) FROM billing WHERE carried_to IS NULL AND due_date=?',[status_due_date]).fetchone()[0]
        scoped_status_report=admin.get('index.php?page=reports&unpaid_from='+status_due_date+'&unpaid_to='+status_due_date)[1]
        assert f'aria-label="Current statement status distribution, {status_count} statements"' in scoped_status_report
        assert 'class="report-pie-segment"' in scoped_status_report
        assert 'class="report-pie-legend chart-legend"' in scoped_status_report
        filtered_collections=admin.get('index.php?page=reports&report_tab=collections&from=2025-03-01&to=2025-03-31&unpaid_from=2025-02-01&unpaid_to=2025-02-28')[1]
        assert 'value="2025-03-01"' in filtered_collections and 'value="2025-03-31"' in filtered_collections
        assert 'value="2025-02-01"' in filtered_collections and 'value="2025-02-28"' in filtered_collections
        primary_nav=re.search(r'<nav class="section-tabs no-print financial-primary-tabs"[^>]*>(.*?)</nav>',report_html)
        secondary_nav=re.search(r'<nav class="section-tabs no-print financial-report-tabs"[^>]*>(.*?)</nav>',report_html)
        assert primary_nav and primary_nav[1].count('<a ')==2 and all(label in primary_nav[1] for label in ['Analytics','Account Ledger'])
        assert secondary_nav and secondary_nav[1].count('<a ')==2 and all(label in secondary_nav[1] for label in ['Unpaid Balances','Collections Register'])
        ledger_page=admin.get('index.php?page=ledger')[1]
        assert re.search(r'<a aria-current="page" href="\?page=ledger">Account Ledger</a>',ledger_page)
        code, occupancy_page = admin.get('index.php?page=occupancy')
        assert code == 403 and 'Room occupancy camera' not in occupancy_page
        rooms_page = admin.get('index.php?page=rooms')[1]
        assert all(label not in rooms_page for label in ['Occupancy Checks','Room occupancy camera','start-camera'])
        assert 'Unknown action.' in admin.post('scan','rooms',room_id=2,detected_count=4,source='manual',notes='Verify count')
        assert con.execute('SELECT COUNT(*) FROM occupancy_scans').fetchone()==(0,)
        html=admin.get('index.php?page=dashboard')[1]
        assert all(label in html for label in ['Total Collections','Outstanding Balance','Overdue bills','Pending payment verification','Active Tenants','occupied','available','occupancy'])
        for page,selected in [('batch','billing'),('ledger','reports'),('notifications','settings')]:
            body=admin.get('index.php?page='+page)[1]
            assert re.search(r'class="selected" href="\?page='+selected+r'"',body),page
        directory=admin.get('index.php?page=tenants')[1]
        assert all(label in directory for label in ['Current balance','Payment status','Move-in date','Billing History'])
        staff_id=con.execute('SELECT id FROM users WHERE username=?',['staff']).fetchone()[0]
        con.execute('UPDATE users SET email=NULL WHERE id=?',[staff_id])
        legacy_staff=Client()
        assert 'Sign in to your account' not in legacy_staff.login('staff','Staff@12345',username='staff')
        assert 'Saved successfully' in admin.post('account_email','accounts',user_id=staff_id,email='payment.staff@example.com')
        assert con.execute('SELECT email FROM users WHERE id=?',[staff_id]).fetchone()==('payment.staff@example.com',)
        assert 'Saved successfully' in admin.post('staff','accounts',name='Managed Admin',email='managed.admin@example.com',username='managed.admin',role='admin',temporary_password='ManagedAdmin@2026')
        assert con.execute('SELECT role,email FROM users WHERE username=?',['managed.admin']).fetchone()==('admin','managed.admin@example.com')
        managed_admin=Client()
        assert 'Sign in to your account' not in managed_admin.login('admin','ManagedAdmin@2026','managed.admin')
        managed_admin.post('password','account',current_password='ManagedAdmin@2026',new_password='ManagedAdminChanged@2026',confirm_password='ManagedAdminChanged@2026')
        assert managed_admin.get('index.php?page=accounts')[0]==200
        assert con.execute('SELECT role,email FROM users WHERE username=?',['managed.staff.updated']).fetchone()==('staff','managed.staff@example.com')
        managed.post('password','account',current_password='ManagedStaff@2026',new_password='ManagedStaffChanged@2026',confirm_password='ManagedStaffChanged@2026')
        assert managed.get('index.php?page=dashboard')[0]==200
        assert managed.get('index.php?page=accounts')[0]==403
        visitor=Client()
        assert 'Manage tenants, rooms, billing, and payments in one system.' in visitor.get()[1]
        assert visitor.get('index.php?page=privacy')[0]==200
        assert visitor.get('index.php?page=terms')[0]==200
        contact=visitor.post('public_contact','home',name='Website Visitor',email='visitor@example.com',message='A question about room availability.',website='')
        assert 'received by the dormitory office' in contact
        assert 'Website Visitor' in admin.get('index.php?page=support')[1]
        assert 'New website inquiry' in admin.get('index.php?page=inbox')[1]
        before=con.execute("SELECT COUNT(*) FROM audit_logs WHERE record_type='public_contact'").fetchone()[0]
        visitor.post('public_contact','home',name='Invalid',email='invalid',message='Hello')
        assert con.execute("SELECT COUNT(*) FROM audit_logs WHERE record_type='public_contact'").fetchone()[0]==before

        today = time.strftime('%Y-%m-%d')
        admin_payment_page=admin.get('index.php?page=payments')[1]
        assert 'Record a GCash payment only after verifying' in admin_payment_page
        assert 'value="GCash"' in admin_payment_page and 'GCash Reference Number' in admin_payment_page
        assert 'I verified that the GCash funds were received' in admin_payment_page
        staff_payment_page=staff_login.get('index.php?page=payments')[1]
        assert 'Record a cash payment' in staff_payment_page and 'GCash Reference Number' not in staff_payment_page
        html = admin.post('payment','payments',billing_id=1,payer='Parent Santos',amount='7000',method='Cash',payment_date=today,reference='TOO-MUCH',idempotency_key='overpayment')
        assert 'no greater' in html
        assert con.execute('SELECT COUNT(*) FROM payments').fetchone()[0] == 0
        html = admin.post('payment','payments',billing_id=1,payer='Parent Santos',amount='5000',method='Cash',payment_date=today,reference='1234567890123',idempotency_key='admin-cash-rejected')
        assert 'Admin manual payment records must be GCash.' in html
        assert con.execute('SELECT COUNT(*) FROM payments').fetchone()[0] == 0
        html = admin.post('payment','payments',billing_id=1,payer='Parent Santos',amount='5000',method='GCash',payment_date=today,reference='1234567890123',idempotency_key='unverified-gcash')
        assert 'Confirm that you verified receipt of the GCash funds.' in html
        html = admin.post('payment','payments',billing_id=1,payer='Parent Santos',amount='5000',method='GCash',payment_date=today,reference='123-456',verified='1',idempotency_key='invalid-gcash-reference')
        assert 'digits only' in html
        html = admin.post('payment','payments',billing_id=1,payer='Parent Santos',amount='5000',method='GCash',payment_date=today,reference='1234567890123',verified='1',idempotency_key='first-payment')
        assert 'Payment confirmation' in html and '₱5,000.00' in html
        admin.post('payment','payments',billing_id=1,payer='Parent Santos',amount='5000',method='GCash',payment_date=today,reference='1234567890123',verified='1',idempotency_key='first-payment')
        assert con.execute('SELECT COUNT(*) FROM payments').fetchone()[0] == 1
        recorded_admin_payment=con.execute('SELECT method,reference FROM payments WHERE idempotency_key=?',['first-payment']).fetchone()
        assert recorded_admin_payment==('GCash',1234567890123), recorded_admin_payment
        con.execute("UPDATE billing SET due_date='2020-01-01' WHERE id=1"); con.commit()
        assert 'Overdue' in admin.get('index.php?page=statement&id=1')[1]
        admin.post('reminders','notifications')
        admin.post('reminders','notifications')
        assert con.execute("SELECT COUNT(*) FROM notifications WHERE type='overdue'").fetchone()[0] == 1
        html = admin.post('payment','payments',billing_id=1,payer='Parent Santos',amount='100',method='GCash',payment_date=today,reference='1234567890123',verified='1',idempotency_key='duplicate-reference')
        assert 'already been recorded' in html
        current = con.execute('SELECT period FROM billing WHERE id=1').fetchone()[0]
        y,m = map(int,current.split('-')); nxt = f'{y+1 if m==12 else y:04d}-{1 if m==12 else m+1:02d}'
        admin.post('bill','billing',tenant_id=1,period=nxt,cutoff=nxt+'-15',due_date=nxt+'-28',rent='5000',electricity='800',water='300',discount='200',discount_reason='Scholarship',adjustment='500',adjustment_reason='Additional dorm charge')
        latest = con.execute('SELECT id,previous_balance,total_due FROM billing ORDER BY id DESC LIMIT 1').fetchone()
        assert latest == (2,110000,747000), latest
        assert con.execute('SELECT carried_to FROM billing WHERE id=1').fetchone()[0] == 2
        billing_tenant=Client()
        billing_tenant.login('tenant','Tenant@12345')
        total_billing=billing_tenant.get('index.php?page=billing&billing_view=total')[1]
        assert all(label in total_billing for label in ['Previous','Recent','Total','Previous balance carried into latest statement','Total outstanding across active statements'])
        assert '₱1,100.00' in total_billing and '₱7,470.00' in total_billing
        previous_billing=billing_tenant.get('index.php?page=billing&billing_view=previous')[1]
        current_label=datetime.datetime.strptime(current+'-01','%Y-%m-%d').strftime('%B %Y')
        assert current_label in previous_billing and 'Balance at carry-forward' in previous_billing
        assert '₱1,100.00' in previous_billing and '₱5,000.00' in previous_billing
        recent_billing=billing_tenant.get('index.php?page=billing&billing_view=recent')[1]
        next_label=datetime.datetime.strptime(nxt+'-01','%Y-%m-%d').strftime('%B %Y')
        assert next_label in recent_billing and all(label in recent_billing for label in ['Rent','Electricity','Water','Scholarship','Additional dorm charge','Due date','Total bill','Remaining balance'])
        assert '−₱200.00' in recent_billing and '₱7,470.00' in recent_billing
        html = staff_login.post('payment','payments',billing_id=1,payer='Parent',amount='100',method='Cash',payment_date=today,reference='',idempotency_key='old-bill')
        assert 'no greater' in html
        staff_login.post('payment','payments',billing_id=2,payer='Parent',amount='3000',method='Cash',payment_date=today,reference='',idempotency_key='second-payment')
        staff_login.post('payment','payments',billing_id=2,payer='Parent',amount='2000',method='Cash',payment_date=today,reference='',idempotency_key='third-payment')
        assert con.execute('SELECT SUM(amount) FROM payments WHERE billing_id=2').fetchone()[0] == 500000
        partial_total=billing_tenant.get('index.php?page=billing&billing_view=total')[1]
        assert '₱2,470.00' in partial_total and '₱10,000.00' in partial_total
        admin.post('adjust_bill','billing',billing_id=2,type='discount',amount='300',reason='Courtesy discount')
        assert con.execute('SELECT total_due FROM billing WHERE id=2').fetchone()[0] == 717000
        staff_login.post('payment','payments',billing_id=2,payer='Parent',amount='2170',method='Cash',payment_date=today,reference='',idempotency_key='final-payment')
        assert 'Paid' in admin.get('index.php?page=statement&id=2')[1]
        settled_billing=billing_tenant.get('index.php?page=billing&billing_view=total')[1]
        assert '₱0.00' in settled_billing and '₱12,170.00' in settled_billing
        html=admin.post('adjust_bill','billing',billing_id=2,type='discount',amount='1',reason='Invalid below paid')
        assert 'less than payments' in html
        staff=Client(); staff.login('staff','Staff@12345','staff'); staff.post('password','account',current_password='Staff@12345',new_password='StaffTesting@2026',confirm_password='StaffTesting@2026')
        assert staff.get('index.php?page=tenants')[0]==403
        assert staff.get('index.php?page=batch')[0]==403
        assert staff.get('index.php?page=rooms')[0]==403
        staff_dashboard=staff.get('index.php?page=dashboard')[1]
        assert 'href="?page=rooms"' not in staff_dashboard and 'href="?page=batch"' not in staff_dashboard
        assert staff.get('index.php?batch_preview=1&room_id=1&period=2027-01')[0]==403
        assert staff.get('index.php?room_billing_status=1&period=2027-01')[0]==403
        assert 'do not have access' in staff.post('batch_billing','batch')
        assert 'do not have access' in staff.post('room','payments',number='BLOCKED',capacity=4,rent=1000)
        tenant=Client(); tenant.login('tenant','Tenant@12345'); tenant.post('password','account',current_password='Tenant@12345',new_password='TenantTesting@2026',confirm_password='TenantTesting@2026')
        assert tenant.get('index.php?page=accounts')[0]==403
        assert tenant.get('index.php?page=receipt&id=1')[0]==200
        paid_home=tenant.get('index.php?page=dashboard')[1]
        assert 'data-tenant-chatbot' not in paid_home
        assert '<h2>\u20b17,170.00</h2>' in paid_home
        assert 'Your account is settled' in paid_home
        assert 'View Bill Details' in paid_home and 'Pay Now' not in paid_home
        assert 'id="room-details"' in tenant.get('index.php?page=profile')[1]
        for question in ['How much is my monthly bill?', 'Magkano ang monthly bill ko?', 'How much pa ang babayaran ko?', 'Magkano pa balance ko?']:
            code, answer = tenant.ask_chatbot(question)
            assert code == 200 and answer['intent'] == 'billing', (question, code, answer)
            assert '\u20b10.00' in answer['answer'] and answer['link']['href'] == '?page=billing', answer
        for question, intent in [
            ('Paano ako magbabayad?', 'payment'),
            ('Anong room ang assigned sa akin?', 'room_assignment'),
            ('Are there available beds?', 'bed_availability'),
            ('Mababalik ba ang deposit ko?', 'deposit'),
        ]:
            code, answer = tenant.ask_chatbot(question)
            assert code == 200 and answer['intent'] == intent and answer['answer'], (question, code, answer)
        for question, intent, marker, href in [
            ('Paano mangyayari pag nag move out ako?', 'move_out', 'outstanding bills', '?page=departure'),
            ('Who owns this dorm?', 'owner_info', 'do not provide a verified', None),
            ('Sino may ari ng dorm?', 'owner_info', 'Walang beripikadong pangalan', None),
            ('Bayad na ba ako?', 'payment_status', 'wala kang outstanding balance', '?page=payments'),
            ('How much are my water and electricity charges?', 'utilities', 'not meter-consumption readings', '?page=billing'),
            ('How do I submit a maintenance request?', 'maintenance', 'choose Normal or Urgent', '?page=requests'),
            ('Where can I find the official payment QR?', 'payment_qr', 'staff verification', '?page=pay'),
        ]:
            code, answer = tenant.ask_chatbot(question)
            assert code == 200 and answer['intent'] == intent, (question, code, answer)
            assert marker.lower() in answer['answer'].lower(), (question, answer)
            assert (answer.get('link') or {}).get('href') == href, (question, answer)
        code, answer = tenant.ask_chatbot('What is my bill and how can I pay?')
        assert code == 200 and answer['intent'] == 'unknown' and 'Do you mean' in answer['answer'], answer
        code, answer = tenant.ask_chatbot('What is the weather tomorrow?')
        assert code == 200 and answer['intent'] == 'unknown' and 'will not guess' in answer['answer'], answer
        code, answer = tenant.ask_chatbot('How do I move out?')
        assert code == 200 and answer['intent'] == 'move_out', answer
        code, answer = tenant.ask_chatbot('What about that?')
        assert code == 200 and answer['intent'] == 'move_out' and answer['follow_up'], answer
        code, answer = tenant.ask_chatbot('Who owns this dorm?')
        assert code == 200 and answer['intent'] == 'owner_info' and not answer['follow_up'], answer
        code, denied = staff.ask_chatbot('What is my bill?')
        assert code == 403 and 'tenant account' in denied['error']

        assert 'do not have access' in tenant.post('payment','payments',billing_id=2,amount=1)
        tenant.post('request','requests',title='Leaking tap',description='Water drips from the room sink.',priority='urgent')
        assert con.execute('SELECT tenant_id,room_id,status FROM maintenance_requests WHERE id=1').fetchone()==(1,2,'open')
        admin.post('request_update','requests',request_id=1,status='resolved',admin_note='Tap replaced.')
        assert 'Tap replaced.' in tenant.get('index.php?page=requests')[1]
        admin.post('announcement','announcements',title='Water schedule',message='Water service resumes at 5 PM.',expires_on='')
        assert 'Water schedule' in tenant.get('index.php?page=announcements')[1]
        assert 'Water schedule' in tenant.get('index.php?page=dashboard')[1]
        assert 'Water schedule' in staff.get('index.php?page=announcements')[1]
        assert tenant.get('index.php?export=collections')[0]==403
        assert 'Use Move Out' in admin.post('moveout','tenants',tenant_id=1,move_out=today)
        assert con.execute('SELECT status FROM tenants WHERE id=1').fetchone()[0]=='active'
        assert con.execute('SELECT COUNT(*) FROM tenant_assignments WHERE end_date IS NULL').fetchone()[0]==1
        assert 'Security deposit refunds are recorded when an Admin confirms' in admin.post('refund','deposits',deposit_id=1)
        assert con.execute('SELECT refund_amount,refunded_date FROM deposits WHERE id=1').fetchone()==(None,None)
        registration_room=con.execute('SELECT room_id FROM bed_spaces WHERE id=?',[5]).fetchone()[0]
        registration_page=admin.get('index.php?page=tenants')[1]
        assert 'Available Room' in registration_page and 'Available Bed' in registration_page
        available=json.loads(admin.get('index.php?tenant_beds=1&room_id='+str(registration_room))[1])
        assert 5 in {int(bed['id']) for bed in available['beds']}
        new_registration=dict(name='Another Tenant',email='other@example.com',contact='09170000001',move_in=today,room_id=registration_room,bed_id=5,username='another',temporary_password='OtherTesting@2026',confirm_password='OtherTesting@2026')
        assert 'do not match' in admin.post('tenant','accounts',**{**new_registration,'confirm_password':'Different@2026'})
        assert con.execute('SELECT COUNT(*) FROM tenants').fetchone()[0]==1
        assert 'already taken' in admin.post('tenant','accounts',**{**new_registration,'username':'admin'})
        assert '3–50 characters' in admin.post('tenant','accounts',**{**new_registration,'username':'bad username'})
        assert 'do not have access' in staff.post('tenant','payments',**new_registration)
        assert 'do not have access' in tenant.post('tenant_account','billing',tenant_id=1,username='blocked',temporary_password='BlockedTesting@2026',confirm_password='BlockedTesting@2026')
        other_room=con.execute('SELECT id FROM rooms WHERE id<>? AND status=? LIMIT 1',[registration_room,'active']).fetchone()[0]
        assert 'selected room' in admin.post('tenant','accounts',**{**new_registration,'room_id':other_room,'username':'wrong.room','email':'wrong.room@example.com'})
        assert 'Tenant created' in admin.post('tenant','accounts',**new_registration)
        assert con.execute('SELECT COUNT(*) FROM tenants').fetchone()[0]==2
        deposit_page=admin.get('index.php?page=deposits')[1]
        deposit_options=re.search(r'<input type="hidden" name="action" value="deposit".*?<select name="tenant_id" required>(.*?)</select>',deposit_page,re.S)
        assert deposit_options and 'value="2"' in deposit_options[1] and 'value="1"' not in deposit_options[1]
        room_number=con.execute('SELECT number FROM rooms WHERE id=?',[registration_room]).fetchone()[0]
        assert 'Another Tenant' in deposit_options[1] and f'Room {room_number}' in deposit_options[1]
        admin.post('deposit','deposits',tenant_id=2,amount='5000',received_date=today)
        deposit_page=admin.get('index.php?page=deposits')[1]
        assert '<th>Tenant</th><th>Room</th>' in deposit_page
        assert re.search(r'<td>Maria Santos \(Demo\)</td><td>Room [^<]+</td>',deposit_page)
        assert f'<td>Another Tenant</td><td>Room {room_number}</td>' in deposit_page
        assert 'Every tenant already has a recorded security deposit.' in deposit_page
        assert con.execute('SELECT COUNT(*) FROM deposits WHERE tenant_id=2').fetchone()[0]==1
        assert 'Settle deposit' not in deposit_page and 'Record a refund' not in deposit_page
        duplicate_deposit=admin.post('deposit','deposits',tenant_id=2,amount='5000',received_date=today)
        assert 'This tenant already has a recorded security deposit.' in duplicate_deposit
        assert con.execute('SELECT COUNT(*) FROM deposits WHERE tenant_id=2').fetchone()[0]==1
        batch_page=admin.get('index.php?page=batch')[1]
        assert 'Select Room to Bill' in batch_page and 'Billing status by room' in batch_page and 'Discount per tenant' in batch_page and 'Room utilities total (electricity + water' in batch_page
        assert 'Create a monthly statement' not in admin.get('index.php?page=billing')[1]
        batch_preview=json.loads(admin.get('index.php?batch_preview=1&room_id='+str(registration_room)+'&period='+nxt)[1])
        assert {tenant['tenant_id'] for tenant in batch_preview['tenants']}=={2}
        assert batch_preview['room']['id']==registration_room
        batch_utilities=f"{batch_preview['room']['utilities']/100:.2f}"
        next_month_status=json.loads(admin.get('index.php?room_billing_status=1&period='+nxt)[1])
        next_month_room=next(item for item in next_month_status['rooms'] if item['id']==registration_room)
        assert next_month_room['status']=='NOT YET BILLED' and next_month_room['applicable_tenants']==1 and next_month_room['billed_tenants']==0
        refreshed=json.loads(admin.get('index.php?tenant_beds=1&room_id='+str(registration_room))[1])
        assert 5 not in {int(bed['id']) for bed in refreshed['beds']}
        assert 'no longer available' in admin.post('tenant','accounts',**{**new_registration,'username':'duplicate.bed','email':'duplicate.bed@example.com'})
        assert con.execute('SELECT COUNT(*) FROM tenants').fetchone()[0]==2
        other=Client(); other.post('login','login',username='another',password='OtherTesting@2026'); other.post('password','account',current_password='OtherTesting@2026',new_password='OtherChanged@2026',confirm_password='OtherChanged@2026')
        assert other.get('index.php?page=statement&id=1')[0]==404
        assert other.get('index.php?page=receipt&id=1')[0]==404
        assert 'Maria Santos' not in other.get('index.php?page=billing')[1]
        assert 'Leaking tap' not in other.get('index.php?page=requests')[1]
        assert 'Leaking tap' not in other.post('request_update','requests',request_id=1,status='open',admin_note='Unauthorized')
        assert con.execute('SELECT COUNT(*) FROM payments').fetchone()[0]==4
        admin.post('bill','billing',tenant_id=2,period=current,cutoff=current+'-15',due_date=current+'-28',rent=5000,electricity=0,water=0,discount=0,adjustment=0)
        current_month_status=json.loads(admin.get('index.php?room_billing_status=1&period='+current)[1])
        current_month_room=next(item for item in current_month_status['rooms'] if item['id']==registration_room)
        assert current_month_room['status']=='ALREADY BILLED' and current_month_room['billed_tenants']==1
        assert next_month_room['status']=='NOT YET BILLED'
        rejected_gcash=staff.post('payment','payments',billing_id=3,payer='New Tenant',amount=1000,method='GCash',payment_date=today,reference='STAFF-GCASH',idempotency_key='staff-gcash-rejected')
        assert 'Manual payment records can only be Cash.' in rejected_gcash
        assert con.execute("SELECT COUNT(*) FROM payments WHERE idempotency_key='staff-gcash-rejected'").fetchone()[0]==0
        staff.post('payment','payments',billing_id=3,payer='New Tenant',amount=1000,method='Cash',payment_date=today,reference='',idempotency_key='staff-received')
        assert con.execute('SELECT amount,method,received_by,tenant_id FROM payments WHERE billing_id=3').fetchone()==(100000,'Cash',2,2)
        assert 'Another Tenant' in other.get('index.php?page=receipt&id=5')[1]
        assert 'Balance when payment was received' in other.get('index.php?page=receipt&id=5')[1]
        assert 'do not have access' in staff.post('void_payment','payments',payment_id=5,reason='Staff cannot void')
        admin.post('void_payment','payments',payment_id=5,reason='Incorrect amount entered')
        assert con.execute('SELECT void_reason FROM payments WHERE id=5').fetchone()[0]=='Incorrect amount entered'
        assert 'Voided' in other.get('index.php?page=receipt&id=5')[1]
        assert '₱5,000.00' in other.get('index.php?page=ledger&tenant_id=1')[1]
        assert 'AD-5' not in admin.get('index.php?export=collections')[1]
        staff.post('payment','payments',billing_id=3,payer='New Tenant',amount=1000,method='Cash',payment_date=today,reference='',idempotency_key='corrected-staff-payment')
        assert 'AD-6' in admin.get('index.php?export=collections')[1]
        admin.post('settings','settings',business_name='Test Residence',business_contact='09170000000',business_address='Test street',cutoff_day=15,due_day=31)
        assert 'Test Residence' in other.get('index.php?page=receipt&id=6')[1]
        html=admin.post('batch_billing','batch',room_id=registration_room,period=nxt,cutoff=nxt+'-15',due_date=nxt+'-28',**{'selected[]':2,'room_utilities':'invalid','discount':'0'})
        assert 'valid amount for room utilities' in html
        assert con.execute('SELECT COUNT(*) FROM billing WHERE tenant_id=2 AND period=?',[nxt]).fetchone()[0]==0
        html=admin.post('batch_billing','batch',room_id=registration_room,period=nxt,cutoff=nxt+'-15',due_date=nxt+'-28',**{'selected[]':2,'room_utilities':batch_utilities,'discount':'100','discount_reason':'Room promotion'})
        assert '1 statements created' in html
        assert f'value="{nxt}"' in html and 'ALREADY BILLED' in html
        next_month_status=json.loads(admin.get('index.php?room_billing_status=1&period='+nxt)[1])
        next_month_room=next(item for item in next_month_status['rooms'] if item['id']==registration_room)
        assert next_month_room['status']=='ALREADY BILLED' and next_month_room['billed_tenants']==1
        newbill=con.execute('SELECT previous_balance,total_due,electricity,water FROM billing WHERE tenant_id=2 AND period=?',[nxt]).fetchone()
        def chatbot_balance(tenant_id):
            current_bill=con.execute(
                "SELECT b.total_due,b.deposit_credit,COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.billing_id=b.id AND p.voided_at IS NULL AND p.method<>'Deposit'),0) paid "
                "FROM billing b WHERE b.tenant_id=? AND b.carried_to IS NULL ORDER BY b.period DESC,b.id DESC LIMIT 1",
                [tenant_id]
            ).fetchone()
            return max(0,current_bill[0]-current_bill[1]-current_bill[2])
        other_balance=chatbot_balance(2)
        tenant_balance=chatbot_balance(1)
        assert other_balance != tenant_balance
        code, period_answer=other.ask_chatbot(f'Does my account have a statement for {nxt}?')
        assert code==200 and period_answer['intent']=='billing_period' and nxt in period_answer['answer'], period_answer
        code, breakdown_answer=other.ask_chatbot(f'Why is my bill this amount for {nxt}?')
        assert code==200 and breakdown_answer['intent']=='billing_breakdown', breakdown_answer
        assert 'Statement total recorded' in breakdown_answer['answer'] and 'Previous balance carried in' in breakdown_answer['answer']
        assert 'Discount' in breakdown_answer['answer'] and '₱100.00' in breakdown_answer['answer']
        code, carried_breakdown=other.ask_chatbot(f'Why was my bill this amount for {current}?')
        assert code==200 and carried_breakdown['intent']=='billing_breakdown', carried_breakdown
        assert 'Balance when carried forward' in carried_breakdown['answer'] and f'carried into the {nxt} statement' in carried_breakdown['answer']
        code, other_bill_answer=other.ask_chatbot('How much is my monthly bill?')
        assert code==200 and other_bill_answer['intent']=='billing'
        assert f'₱{other_balance/100:,.2f}' in other_bill_answer['answer']
        assert 'Maria Santos' not in other_bill_answer['answer']
        code, tenant_bill_answer=tenant.ask_chatbot('How much is my monthly bill?')
        assert code==200 and tenant_bill_answer['intent']=='billing'
        assert f'₱{tenant_balance/100:,.2f}' in tenant_bill_answer['answer']
        assert f'₱{other_balance/100:,.2f}' not in tenant_bill_answer['answer']
        code, payment_history=other.ask_chatbot('Show my payment history.')
        assert code==200 and payment_history['intent']=='payment_history' and 'confirmed' in payment_history['answer']
        assert 'Another Tenant' not in payment_history['answer'] and 'Maria Santos' not in payment_history['answer']
        code, room_occupancy=other.ask_chatbot('How many roommates do I have?')
        assert code==200 and room_occupancy['intent']=='room_occupancy' and 'beds occupied' in room_occupancy['answer']
        assert 'counts only' in room_occupancy['answer'] and 'Maria Santos' not in room_occupancy['answer']
        code, announcement_answer=other.ask_chatbot('What is the latest notice from the office?')
        assert code==200 and announcement_answer['intent']=='announcements' and 'Water schedule' in announcement_answer['answer']
        con.execute('INSERT INTO tenant_inquiries(tenant_id,category,subject,message) VALUES(?,?,?,?)',[1,'Other','Tenant one inquiry','Question from tenant one'])
        con.execute('INSERT INTO tenant_inquiries(tenant_id,category,subject,message) VALUES(?,?,?,?)',[2,'Other','Private tenant inquiry','Question from tenant two'])
        code, tenant_inquiry=tenant.ask_chatbot('What is the status of my inquiry?')
        assert code==200 and tenant_inquiry['intent']=='inquiry_status' and 'Tenant one inquiry' in tenant_inquiry['answer']
        assert 'Private tenant inquiry' not in tenant_inquiry['answer']
        code, other_inquiry=other.ask_chatbot('What is the status of my inquiry?')
        assert code==200 and other_inquiry['intent']=='inquiry_status' and 'Private tenant inquiry' in other_inquiry['answer']
        assert 'Tenant one inquiry' not in other_inquiry['answer']
        code, maintenance_status=tenant.ask_chatbot('What is the status of my maintenance request?')
        assert code==200 and maintenance_status['intent']=='maintenance_status' and 'Leaking tap' in maintenance_status['answer'] and 'resolved' in maintenance_status['answer']
        code, other_maintenance=other.ask_chatbot('What is the status of my maintenance request?')
        assert code==200 and other_maintenance['intent']=='maintenance_status' and 'Leaking tap' not in other_maintenance['answer']
        tenant.ask_chatbot('How do I move out?')
        code, other_follow_up=other.ask_chatbot('What about that?')
        assert code==200 and other_follow_up['intent']=='billing' and other_follow_up['follow_up']
        assert f'₱{other_balance/100:,.2f}' in other_follow_up['answer']
        tenant_preview=next(tenant for tenant in batch_preview['tenants'] if tenant['tenant_id']==2)
        assert newbill==(400000,900000+tenant_preview['electricity']+tenant_preview['water']-10000,tenant_preview['electricity'],tenant_preview['water']),newbill
        assert con.execute("SELECT amount,reason FROM billing_adjustments WHERE billing_id=(SELECT id FROM billing WHERE tenant_id=2 AND period=?) AND type='discount'",[nxt]).fetchone()==(10000,'Room promotion')
        promotion_bill_id=con.execute('SELECT id FROM billing WHERE tenant_id=2 AND period=?',[nxt]).fetchone()[0]
        promotion_statement=admin.get('index.php?page=statement&id='+str(promotion_bill_id))[1]
        assert 'Discount reason: Room promotion' in promotion_statement
        assert '−₱100.00' in promotion_statement and 'Final total' in promotion_statement
        tenant_billing=other.get('index.php?page=dashboard')[1]
        current_statement=re.search(r'<section class="panel home-current-bill">(.*?)</section>',tenant_billing,re.S)
        assert current_statement
        utilities_amount=(newbill[2]+newbill[3])/100
        assert f'<span>Utilities</span><strong>₱{utilities_amount:,.2f}</strong>' in current_statement.group(1)
        assert '<span>Electricity</span>' not in current_statement.group(1) and '<span>Water</span>' not in current_statement.group(1)
        assert '<div class="home-discount-row"><span>Discount</span><strong>−₱100.00</strong><small>Discount reason: Room promotion</small></div>' in current_statement.group(1)
        assert f'<span>Final total</span><strong>₱{newbill[1]/100:,.2f}</strong>' in current_statement.group(1)
        assert 'Discount reason: Room promotion' in tenant_billing
        assert '−₱100.00' in tenant_billing and 'Final total' in tenant_billing
        html=admin.post('batch_billing','batch',room_id=registration_room,period=nxt,cutoff=nxt+'-15',due_date=nxt+'-28',**{'selected[]':2,'room_utilities':batch_utilities,'discount':'100','discount_reason':'Room promotion'})
        assert '0 statements created. 1 skipped' in html
        assert 'carried forward' in admin.post('void_payment','payments',payment_id=6,reason='Cannot change a carried bill')
        assert 'Test Residence' in other.get('index.php?page=ledger')[1]
        admin.post('send_mail','notifications')
        assert con.execute("SELECT COUNT(*) FROM notifications WHERE status='sent'").fetchone()[0]==0
        for path in ['storage/dormitory.sqlite','app/bootstrap.php','database/schema.sql','config.example.php','tests/integration.py','%2e%2e/config.local.php']:
            assert admin.get(path)[0]==403, path
        req=Request(BASE+'index.php',urlencode({'action':'room','number':'CSRF','capacity':4,'rent':1000}).encode())
        try: admin.opener.open(req); raise AssertionError('Missing CSRF was accepted')
        except HTTPError as ex: assert ex.code==419
        assert con.execute("SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=?",[dbname]).fetchone()[0]>15
        try:
            con.execute("INSERT INTO tenant_assignments(tenant_id,bed_id,start_date) VALUES(2,5,?)",[today])
            raise AssertionError('Duplicate active assignment was accepted')
        except subprocess.CalledProcessError: pass
        try:
            con.execute("INSERT INTO bed_spaces(room_id,label) VALUES(999999,'invalid')")
            raise AssertionError('Foreign key violation was accepted')
        except subprocess.CalledProcessError: pass
        assert con.execute('SELECT COUNT(*) FROM audit_logs').fetchone()[0]>15
        assert 'already has an account' in admin.post('tenant_account','accounts',tenant_id=2,username='duplicated',temporary_password='DuplicateTesting@2026',confirm_password='DuplicateTesting@2026')
        con.execute('INSERT INTO tenants(name,email,contact,move_in) VALUES(?,?,?,?)',['Existing Resident','existing@example.com','09171111111',today])
        existing_id=con.execute('SELECT id FROM tenants WHERE email=?',['existing@example.com']).fetchone()[0]
        assert 'Existing Resident' in admin.get('index.php?page=tenants')[1]
        assert 'Create login for an existing tenant' not in admin.get('index.php?page=accounts')[1]
        assert 'Tenant login created' in admin.post('tenant_account','tenants',tenant_id=existing_id,username='existing.resident',temporary_password='ExistingTesting@2026',confirm_password='ExistingTesting@2026')
        assert con.execute('SELECT tenant_id,must_change FROM users WHERE username=?',['existing.resident']).fetchone()==(existing_id,0)
        con.execute('UPDATE users SET must_change=1 WHERE username=?',['existing.resident'])
        existing=Client()
        existing_login=existing.post('login','login',username='existing.resident',password='ExistingTesting@2026')
        assert 'welcome-banner' in existing_login and 'Set a new personal password' not in existing_login
        assert existing.get('index.php?page=dashboard')[0]==200
        assert 'Change password' in existing.get('index.php?page=profile')[1]
        assert 'name="new_password"' in existing.get('index.php?page=account')[1]
        assert con.execute('SELECT COUNT(*) FROM tenants').fetchone()[0]==3
        assert con.execute('SELECT COUNT(*) FROM users WHERE tenant_id=?',[existing_id]).fetchone()[0]==1
        signup=Client()
        assert 'Get Started' in signup.get()[1]
        assert signup.get('index.php?page=register')[0]==200
        details=dict(name='Self Registered',email='signup@example.com',contact='09172222222',username='self.registered',temporary_password='PersonalTesting@2026',confirm_password='PersonalTesting@2026')
        before=con.execute('SELECT COUNT(*) FROM tenants').fetchone()[0]
        assert 'do not match' in signup.post('register','register',**{**details,'confirm_password':'Different@2026'})
        assert con.execute('SELECT COUNT(*) FROM tenants').fetchone()[0]==before
        assert 'already taken' in signup.post('register','register',**{**details,'username':'admin'})
        assert 'already has a tenant record' in signup.post('register','register',**{**details,'email':'maria@example.com'})
        assert 'Account created' in signup.post('register','register',**details,role='admin',tenant_id=1,active=0)
        new_id=con.execute('SELECT tenant_id FROM users WHERE username=?',['self.registered']).fetchone()[0]
        assert con.execute('SELECT role,must_change,active FROM users WHERE username=?',['self.registered']).fetchone()==('tenant',0,1)
        assert con.execute('SELECT COUNT(*) FROM tenant_assignments WHERE tenant_id=?',[new_id]).fetchone()[0]==0
        assert 'Not assigned yet' in signup.post('login','login',username='self.registered',password='PersonalTesting@2026')
        assert signup.get('index.php?page=accounts')[0]==403
        assert 'Your room must be assigned' in signup.get('index.php?page=requests')[1]
        assert 'value="request"' not in signup.get('index.php?page=requests')[1]
        assert signup.get('index.php?page=statement&id=1')[0]==404
        bed_screen=admin.get('index.php?page=rooms&bed_id=1')[1]
        assert 'SELECTED BED' in bed_screen and 'Assign a tenant' in bed_screen and 'data-assignment-room' in bed_screen and 'data-assignment-bed' in bed_screen and 'value="1" selected' in bed_screen
        assert 'Assign room' in admin.get('index.php?page=tenants')[1]
        bed_room=con.execute('SELECT room_id FROM bed_spaces WHERE id=1').fetchone()[0]
        wrong_room=con.execute('SELECT id FROM rooms WHERE id<>? AND status=? LIMIT 1',[bed_room,'active']).fetchone()[0]
        assert 'selected room' in admin.post('assign_tenant','rooms',tenant_id=new_id,bed_id=1,room_id=wrong_room,move_in=today)
        admin.post('assign_tenant','rooms',tenant_id=new_id,bed_id=1,room_id=bed_room,move_in=today)
        assert 'Occupied by' in admin.get('index.php?page=rooms&bed_id=1')[1]
        admin.post('assign_tenant','rooms',tenant_id=2,bed_id=1,move_in=today)
        assert con.execute('SELECT COUNT(*) FROM tenant_assignments WHERE bed_id=1 AND end_date IS NULL').fetchone()[0]==1
        assert con.execute('SELECT bed_id FROM tenant_assignments WHERE tenant_id=?',[new_id]).fetchone()[0]==1
        assert 'Room 101' in signup.get('index.php?page=dashboard')[1]
        # Complete tenant-to-staff payment journey on the second tenant's current bill.
        current_bill=con.execute('SELECT id FROM billing WHERE tenant_id=2 AND period=?',[nxt]).fetchone()[0]
        tenant_dashboard=other.get('index.php?page=dashboard')[1]
        assert 'Pay Now' in tenant_dashboard and 'View Bill Details' in tenant_dashboard
        assert '<div class="tenant-home-grid tenant-current-statement-grid"><section class="panel home-current-bill">' in tenant_dashboard
        assert 'YOUR NEXT STEP' not in tenant_dashboard and 'home-next-step' not in tenant_dashboard
        for label in ['CURRENT STATEMENT','MY ROOM','RECENT PAYMENTS','NOTICE BOARD','Move-in date']:
            assert label in tenant_dashboard
        assert 'Payment verification' not in admin.get('index.php?page=dashboard')[1]
        assert 'Incoming tenant payments' not in admin.get('index.php?page=payments')[1]
        assert 'Incoming tenant payments' not in staff.get('index.php?page=payments')[1]
        assert 'Record a Payment' in admin.get('index.php?page=payments')[1]
        assert 'Record a Payment' in staff.get('index.php?page=payments')[1]
        assert 'Review tenant GCash submissions' in admin.get('index.php?page=payments')[1]
        assert 'Review tenant GCash submissions' not in staff.get('index.php?page=payments')[1]
        assert 'Tenant Name' in admin.get('index.php?page=payments')[1]
        assert 'Room Number' in admin.get('index.php?page=payments')[1]
        assert 'Received By' in staff.get('index.php?page=payments')[1]
        assert 'Cash' in admin.get('index.php?page=payments')[1]
        assert 'select name="method"' not in admin.get('index.php?page=payments')[1]
        assert 'Pending tenant GCash submissions' in staff.get('index.php?page=verification')[1]
        admin_payments=admin.get('index.php?page=payments')[1]
        staff_payments=staff.get('index.php?page=payments')[1]
        assert 'Office / payment hours' not in admin_payments
        assert 'Office / payment hours' in staff_payments
        assert '7:00 AM to 10:00 PM' in staff_payments
        assert 'name="office_hours"' not in staff_payments
        assert 'Save payment hours' not in staff_payments
        assert 'Reference (required for GCash)' not in admin_payments
        assert 'Reference (required for GCash)' not in staff_payments
        assert 'GCash - already verified' not in admin_payments
        assert 'GCash - already verified' not in staff_payments

        # Due notices are scoped, deduplicated, and available without SMTP.
        original_due=con.execute('SELECT due_date FROM billing WHERE id=?',[current_bill]).fetchone()[0]
        previous_notices=con.execute("SELECT COUNT(*) FROM notifications WHERE billing_id=? AND dedup_key LIKE 'due-%'",[current_bill]).fetchone()[0]
        for delta,subject in [(7,'Upcoming payment due'),(3,'Upcoming payment due'),(1,'Upcoming payment due'),(0,'Payment due today'),(-1,'Payment overdue')]:
            due=(datetime.date.today()+datetime.timedelta(days=delta)).isoformat()
            con.execute('UPDATE billing SET due_date=? WHERE id=?',[due,current_bill])
            other.get('index.php?page=inbox')
            count=con.execute("SELECT COUNT(*) FROM notifications WHERE billing_id=? AND dedup_key LIKE 'due-%'",[current_bill]).fetchone()[0]
            assert count==previous_notices+1
            previous_notices=count
            assert subject in other.get('index.php?page=inbox')[1]
            assert con.execute("SELECT COUNT(*) FROM notifications WHERE billing_id=? AND dedup_key LIKE 'due-%'",[current_bill]).fetchone()[0]==count
        con.execute('UPDATE billing SET due_date=? WHERE id=?',[original_due,current_bill])
        prepared=other.get('index.php?page=pay')[1]
        assert 'value="8900.00"' in prepared,prepared[-2500:]
        assert re.search(r'name="reference"[^>]*maxlength="13"',prepared)
        assert 'Paano' not in prepared
        report=admin.get('index.php?page=reports')[1]
        for chart in ['Monthly collections','Payment methods','Current statement status']:
            assert chart in report
        assert 'Payment activity' in staff.get('index.php?page=dashboard')[1]

        unconfigured_payment_page=other.get('index.php?page=pay')[1]
        assert 'not configured yet' in unconfigured_payment_page
        assert 'Payment QR not configured. Contact the office.' not in unconfigured_payment_page
        settings_page=admin.get('index.php?page=settings')[1]
        assert 'Save settings' in settings_page
        assert 'Business name' in settings_page and 'Default cutoff day' in settings_page
        assert 'Database connection' not in settings_page
        assert 'XAMPP MySQL connected' not in settings_page
        assert 'Days 29' not in settings_page
        assert re.search(r'name="gcash_number"[^>]*maxlength="11"',settings_page)
        assert 'name="office_hours"' not in settings_page
        assert 'Office / payment hours' not in settings_page
        assert 'name="gcash_qr"' not in settings_page
        assert 'Official GCash payment QR' not in settings_page
        assert 'name="remove_qr"' not in settings_page
        assert 'Upload the official GCash QR' not in settings_page
        assert '11-digit number starting with 09' in admin.post('payment_settings','settings',gcash_name='Test Receiving Account',gcash_number='091712345678')
        admin.post('payment_settings','settings',gcash_name='Test Receiving Account',gcash_number='09171234567',payment_instructions='Include your tenant name in the payment note.')
        assert '09171234567' in other.get('index.php?page=pay')[1]
        assert con.execute("SELECT value FROM settings WHERE `key`='office_hours'").fetchone() is None
        assert '7:00 AM to 10:00 PM' in other.get('index.php?page=pay')[1]
        legacy_office_hours='1:00 AM to 2:00 AM'
        con.execute("INSERT INTO settings(`key`,value) VALUES(?,?)",['office_hours',legacy_office_hours])
        assert 'Unknown action.' in staff.post('payment_hours','payments',office_hours='8:00 AM to 11:00 PM')
        assert con.execute("SELECT value FROM settings WHERE `key`='office_hours'").fetchone()==(legacy_office_hours,)
        manila_now=datetime.datetime.now(datetime.timezone(datetime.timedelta(hours=8)))
        minute=manila_now.hour*60+manila_now.minute
        scheduled_status='Open \u2013 Accepting Payments' if 7*60<=minute<22*60 else 'Closed \u2013 Outside Schedule'
        availability=json.loads(other.get('index.php?payment_availability=1')[1])
        assert availability['hours']=='7:00 AM to 10:00 PM' and availability['status']==scheduled_status
        cash_request=dict(billing_id=current_bill,amount='1000',payer='Test Parent',request_key='cash-request-one')
        staff.post('payment_acceptance','payments',enabled='0')
        closed_status=json.loads(other.get('index.php?payment_availability=1')[1])
        assert closed_status['enabled'] is False and closed_status['status']=='Temporarily Closed by Staff'
        assert 'data-availability-enabled>OFF</span>' in staff.get('index.php?page=payments')[1]
        assert 'Staff has temporarily stopped accepting cash payments.' in other.get('index.php?page=pay')[1]
        assert 'temporarily stopped' in other.post('submit_cash_request','pay',**{**cash_request,'request_key':'cash-request-closed'})
        staff.post('payment_acceptance','payments',enabled='1')
        availability=json.loads(other.get('index.php?payment_availability=1')[1])
        assert availability['enabled'] is True and availability['hours']=='7:00 AM to 10:00 PM' and availability['status']==scheduled_status
        assert 'data-availability-enabled>ON</span>' in staff.get('index.php?page=payments')[1]
        tenant_pay=other.get('index.php?page=pay')[1]
        assert '7:00 AM to 10:00 PM' in tenant_pay
        assert 'payment-availability-card__heading' in tenant_pay and 'payment-availability-card__details' in tenant_pay
        assert ('data-availability-open>ON</strong>' if availability['open'] else 'data-availability-open>OFF</strong>') in tenant_pay
        if availability['open']:
            assert 'Cash payment request sent' in other.post('submit_cash_request','pay',**cash_request)
            assert 'already in the list' in other.post('submit_cash_request','pay',**cash_request)
        else:
            assert re.search(r'data-cash-proceed[^>]*disabled',tenant_pay)
            assert 'Cash payments are closed outside the scheduled office hours' in tenant_pay
            assert 'only during staff office hours' in other.post('submit_cash_request','pay',**cash_request)
            request_tenant=con.execute('SELECT tenant_id FROM billing WHERE id=?',[current_bill]).fetchone()[0]
            con.execute('INSERT INTO cash_payment_requests(request_key,tenant_id,billing_id,amount,payer) VALUES(?,?,?,?,?)',[cash_request['request_key'],request_tenant,current_bill,100000,'Test Parent'])
        cash_request_id=con.execute('SELECT id FROM cash_payment_requests WHERE request_key=?',[cash_request['request_key']]).fetchone()[0]
        assert con.execute('SELECT COUNT(*) FROM payments WHERE billing_id=?',[current_bill]).fetchone()[0]==0
        code, cash_status = other.ask_chatbot('Has my payment been confirmed?')
        assert code == 200 and cash_status['intent'] == 'payment_status'
        assert 'pending cash payment request' in cash_status['answer'], cash_status
        code, other_tenant_status = tenant.ask_chatbot('Has my payment been confirmed?')
        assert code == 200 and other_tenant_status['intent'] == 'payment_status'
        assert 'pending cash payment request' not in other_tenant_status['answer'], other_tenant_status
        assert 'Test Parent' in staff.get('index.php?page=payments')[1]
        assert 'physically received' in staff.post('confirm_cash_request','payments',request_id=cash_request_id)
        submission=dict(billing_id=current_bill,amount='2500',payer='Test Parent',payment_date=today,reference='TENANT-GCASH1',submission_key='tenant-submit-one',notes='First partial payment')
        too_long_submission={**submission,'reference':'12345678901234','submission_key':'too-long-reference'}
        assert '13 characters or fewer' in other.post('submit_payment','pay',**too_long_submission)
        assert 'one of your own' in tenant.post('submit_payment','pay',**submission)
        assert 'Payment submitted for verification' in other.post('submit_payment','pay',**submission)
        duplicate_reference={**submission,'submission_key':'tenant-submit-duplicate-reference'}
        assert 'already been submitted or recorded' in other.post('submit_payment','pay',**duplicate_reference)
        assert con.execute('SELECT COUNT(*) FROM payments WHERE billing_id=?',[current_bill]).fetchone()[0]==0
        assert 'already in your history' in other.post('submit_payment','pay',**submission)
        assert con.execute('SELECT COUNT(*) FROM payment_submissions').fetchone()[0]==1
        assert 'pending GCash submission' in admin.post('payment','payments',billing_id=current_bill,amount=2500,payer='Test Parent',method='GCash',payment_date=today,reference='987654321',verified='1',idempotency_key='admin-duplicate-pending')
        assert 'after pending submissions' in other.post('submit_payment','pay',**{**submission,'amount':'8000','reference':'OVER-PENDING','submission_key':'over-pending'})
        assert 'Manual payment records can only be Cash.' in staff.post('payment','payments',billing_id=current_bill,amount=2500,payer='Test Parent',method='GCash',payment_date=today,reference='TENANT-GCASH1',idempotency_key='manual-duplicate-submission')
        y2,m2=map(int,nxt.split('-')); later=f'{y2+1 if m2==12 else y2:04d}-{1 if m2==12 else m2+1:02d}'
        assert 'pending payment submissions' in admin.post('bill','billing',tenant_id=2,period=later,cutoff=later+'-15',due_date=later+'-28',rent=5000,electricity=0,water=0,discount=0,adjustment=0)
        assert 'verified receipt of the funds' in staff.post('review_submission','payments',submission_id=1,decision='approved',review_note='Checked')
        assert 'Explain why' in staff.post('review_submission','payments',submission_id=1,decision='rejected',review_note='')
        staff.post('review_submission','payments',submission_id=1,decision='rejected',review_note='Please provide the screenshot to verify the reference.')
        assert 'Please provide the screenshot' in other.get('index.php?page=payments')[1]
        assert con.execute('SELECT COUNT(*) FROM payments WHERE billing_id=?',[current_bill]).fetchone()[0]==0
        assert 'valid JPG, PNG, or WebP' in other.upload('submit_payment','pay','proof.png',b'<?php echo "bad"; ?>',**{**submission,'submission_key':'invalid-proof'})
        png=base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jWZQAAAAASUVORK5CYII=')
        assert 'Payment submitted for verification' in other.upload('submit_payment','pay','proof.png',png,**{**submission,'submission_key':'corrected-proof'})
        admin.upload('payment_settings','settings','official-qr.png',png,upload_field='gcash_qr',gcash_name='Angelina',gcash_number='09171234567')
        payment_page=other.get('index.php?page=pay')[1]
        assert 'SCAN PAYMENT QR' not in payment_page
        assert 'id="qr-start"' not in payment_page
        assert 'id="official-payment-qr"' in payment_page and 'Save official QR' in payment_page
        assert other.get('index.php?payment_qr=1')[0]==200
        assert 'valid JPG, PNG, or WebP' in admin.upload('payment_settings','settings','bad.png',b'bad',upload_field='gcash_qr',gcash_name='Angelina',gcash_number='09171234567')
        qrfile=con.execute("SELECT value FROM settings WHERE `key`='gcash_qr'").fetchone()[0]
        admin.post('payment_settings','settings',gcash_name='Angelina',gcash_number='',remove_qr='1')
        assert other.get('index.php?payment_qr=1')[0]==404
        (ROOT/'storage'/'payment-proofs'/qrfile).unlink()

        assert con.execute('SELECT status FROM payment_submissions WHERE id=2').fetchone()[0]=='pending'
        assert other.get('index.php?proof=2')[0]==200
        assert tenant.get('index.php?proof=2')[0]==404
        assert staff.get('index.php?proof=2')[0]==200
        assert 'do not have access' in other.post('review_submission','pay',submission_id=2,decision='approved',verified=1)
        assert 'Payment verified' in staff.post('review_submission','payments',submission_id=2,decision='approved',verified=1,review_note='Funds verified in test account.')
        pid=con.execute('SELECT payment_id FROM payment_submissions WHERE id=2').fetchone()[0]
        assert con.execute('SELECT amount,balance_after,received_by FROM payments WHERE id=?',[pid]).fetchone()==(250000,640000,2)
        for viewer in [admin,staff,other]:
            assert 'TENANT-GCASH-1' in viewer.get('index.php?page=payments')[1]
            assert '6,400.00' in viewer.get('index.php?page=statement&id='+str(current_bill))[1]
        assert 'already reviewed' in staff.post('review_submission','payments',submission_id=2,decision='approved',verified=1)
        assert con.execute('SELECT COUNT(*) FROM payments WHERE billing_id=?',[current_bill]).fetchone()[0]==1
        assert 'Cash received and payment confirmed' in staff.post('confirm_cash_request','payments',request_id=cash_request_id,cash_received=1)
        cash_payment_id=con.execute('SELECT payment_id FROM cash_payment_requests WHERE id=?',[cash_request_id]).fetchone()[0]
        cash_payment=con.execute('SELECT amount,method,received_by,tenant_id FROM payments WHERE id=?',[cash_payment_id]).fetchone()
        assert cash_payment==(100000,'Cash',2,con.execute('SELECT tenant_id FROM billing WHERE id=?',[current_bill]).fetchone()[0])
        assert 'View receipt' in other.get('index.php?page=pay')[1]
        assert 'Payment confirmation' in other.get('index.php?page=receipt&id='+str(pid))[1]
        assert 'GCash payment verified' in other.get('index.php?page=inbox')[1]
        inbox=other.get('index.php?page=inbox')[1]
        assert 'href="?page=receipt&amp;id='+str(pid)+'"' in inbox
        for viewer in [admin,staff,other]:
            assert 'notification-bell' in viewer.get('index.php?page=dashboard')[1]
            assert viewer.get('index.php?page=inbox')[0]==200
            assert json.loads(viewer.get('index.php?activity_poll=1')[1])['unread']>0
            viewer.post('read_notifications','inbox',seen_through=json.loads(viewer.get('index.php?activity_poll=1')[1])['latest'])
            assert json.loads(viewer.get('index.php?activity_poll=1')[1])['unread']==0
        assert tenant.get('index.php?page=receipt&id='+str(pid))[0]==404

        assert 'GCash payment verified' not in tenant.get('index.php?page=inbox')[1]
        statement=admin.get('index.php?page=statement&id='+str(current_bill))[1]
        assert 'STATEMENT OF ACCOUNT' in statement and 'Payments applied' in statement
        assert 'Electricity and Water</td>' in statement and 'Utilities <small>Electricity and water</small>' not in statement
        receipt=other.get('index.php?page=receipt&id='+str(pid))[1]
        assert 'PAYMENT RECEIPT' in receipt and 'Transaction reference' in receipt
        other.post('submit_payment','pay',**{**submission,'amount':'500','reference':'CANCEL-GCASH','submission_key':'cancel-test'})
        assert 'Only your own pending' in tenant.post('cancel_submission','payments',submission_id=3)
        other.post('cancel_submission','payments',submission_id=3)
        assert con.execute('SELECT status FROM payment_submissions WHERE id=3').fetchone()[0]=='cancelled'
        assert 'already reviewed or cancelled' in staff.post('review_submission','payments',submission_id=3,decision='approved',verified=1)
        other.post('inquiry','support',category='Billing',subject='Question about electricity',message='Please explain the electricity charge.')
        assert 'Question about electricity' in staff.get('index.php?page=support')[1]
        assert 'Question about electricity' not in tenant.get('index.php?page=support')[1]
        staff.post('reply_inquiry','support',inquiry_id=1,reply='Electricity and water are combined in one charge on your statement.')
        assert 'combined in one charge' in other.get('index.php?page=support')[1]
        assert 'combined in one charge' in other.get('index.php?page=inbox')[1]
        other.post('profile_update','profile',name='Updated Resident',email='updated@example.com',contact='09173333333',tenant_id=1)
        assert con.execute('SELECT name,email FROM tenants WHERE id=2').fetchone()==('Updated Resident','updated@example.com')
        assert con.execute('SELECT name FROM tenants WHERE id=1').fetchone()[0]=='Maria Santos (Demo)'
        assert 'linked to another tenant' in other.post('profile_update','profile',name='Updated Resident',email='maria@example.com',contact='09173333333')
        for page in ['pay','payments','inbox','support','profile','dashboard']:
            code,body=other.get('index.php?page='+page)
            assert code==200 and 'Warning:' not in body and 'Fatal error' not in body,(page,body[:200])
        # Notices can be corrected and archived without replacing their identity.
        admin.post('announcement','announcements',title='Notice edit test',message='Original notice',expires_on='')
        notice_id=con.execute('SELECT id FROM announcements WHERE title=?',['Notice edit test']).fetchone()[0]
        publish_result=admin.post('edit_announcement','announcements',announcement_id=notice_id,title='Updated notice',message='Corrected information',expires_on='',active='1')
        assert 'Notice published successfully.' in publish_result
        assert con.execute('SELECT title,message,active FROM announcements WHERE id=?',[notice_id]).fetchone()==('Updated notice','Corrected information',1)
        assert 'class="badge active">Active</span>' in admin.get('index.php?page=announcements')[1]
        archive_result=admin.post('edit_announcement','announcements',announcement_id=notice_id,title='Updated notice',message='Corrected information',expires_on='',active='0')
        assert 'Notice archived successfully.' in archive_result
        assert 'Updated notice' not in tenant.get('index.php?page=announcements')[1]
        # Move Out Request and Approval workflow
        assert tenant.get('index.php?page=departure')[0] == 200
        move_out_page=admin.get('index.php?page=departure')[1]
        assert 'Pending move-out requests' in move_out_page and 'Move-out history' in move_out_page
        today = datetime.datetime.now(datetime.timezone(datetime.timedelta(hours=8))).date()
        previous_end = today.replace(day=1) - datetime.timedelta(days=1)
        movein_start = previous_end.replace(day=1)
        previous_period = movein_start.strftime('%Y-%m')
        bed_id = con.execute("SELECT b.id FROM bed_spaces b JOIN rooms r ON r.id=b.room_id WHERE r.status='active' AND NOT EXISTS(SELECT 1 FROM tenant_assignments a WHERE a.bed_id=b.id AND a.end_date IS NULL) LIMIT 1").fetchone()[0]
        con.execute("INSERT INTO tenants(name,email,contact,move_in) VALUES(?,?,?,?)", ['Departure Test','departure@example.com','09170000001',movein_start.isoformat()])
        departure_id = con.execute("SELECT id FROM tenants WHERE email='departure@example.com'").fetchone()[0]
        admin.post('assign_tenant','tenants',tenant_id=departure_id,bed_id=bed_id,move_in=movein_start.isoformat())
        admin.post('bill','billing',tenant_id=departure_id,period=previous_period,cutoff=movein_start.isoformat(),due_date=previous_end.isoformat(),rent='3100')
        bid = con.execute('SELECT id FROM billing WHERE tenant_id=?',[departure_id]).fetchone()[0]
        con.execute('UPDATE billing SET water=?,electricity=?,total_due=? WHERE id=?',[10000,20000,340000,bid])
        con.execute("INSERT INTO utility_charges(billing_id,type,amount) VALUES(?,'water',?) ON DUPLICATE KEY UPDATE amount=VALUES(amount)",[bid,10000])
        con.execute("INSERT INTO utility_charges(billing_id,type,amount) VALUES(?,'electricity',?) ON DUPLICATE KEY UPDATE amount=VALUES(amount)",[bid,20000])
        con.execute("INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(?,?,?,'Cash',?,?,?,?,?,?)",[bid,departure_id,340000,'Departure Test',today.isoformat(),'departure-prior-paid',1,'departure-prior-paid-'+str(departure_id),0])
        admin.post('deposit','deposits',tenant_id=departure_id,amount='1000',received_date=today.isoformat())
        admin.post('tenant_account','accounts',tenant_id=departure_id,username='departuretenant',temporary_password='TenantMoveOut@2026',confirm_password='TenantMoveOut@2026')
        dep_tenant=Client(); dep_tenant.login('tenant','TenantMoveOut@2026','departuretenant')
        dep_tenant.post('password','account',current_password='TenantMoveOut@2026',new_password='TenantMoveOut2@2026',confirm_password='TenantMoveOut2@2026')
        dep_tenant=Client(); dep_tenant.login('tenant','TenantMoveOut2@2026','departuretenant')
        req_date=today.isoformat()
        submit_res=dep_tenant.post('submit_move_out_request','departure',requested_move_out_date=req_date,tenant_note='Moving out')
        assert 'submitted' in submit_res.lower() or 'approval' in submit_res.lower()
        req_id=con.execute("SELECT id,status,room_number,bed_label,deposit_amount,covered_month FROM move_out_requests WHERE tenant_id=? ORDER BY id DESC LIMIT 1",[departure_id]).fetchone()
        assert req_id and req_id[1]=='pending' and req_id[4]==100000 and req_id[5] is None
        assert con.execute("SELECT COUNT(*) FROM billing WHERE tenant_id=? AND period>=?",[departure_id,today.strftime('%Y-%m')]).fetchone()[0]==0
        assert 'Pending move-out requests' in admin.get('index.php?page=departure')[1]
        # Approval does not move out immediately
        admin.post('review_move_out_request','departure',request_id=req_id[0],decision='approved',approved_move_out_date=req_date,admin_note='Approved')
        assert con.execute('SELECT status FROM tenants WHERE id=?',[departure_id]).fetchone()[0]=='active'
        assert con.execute('SELECT end_date FROM tenant_assignments WHERE tenant_id=? AND end_date IS NULL',[departure_id]).fetchone() is not None
        assert con.execute('SELECT status,approved_move_out_date FROM move_out_requests WHERE id=?',[req_id[0]]).fetchone()==('approved',req_date)
        # Due move-outs remain active until Admin explicitly confirms them.
        due_page=admin.get('index.php?page=departure')[1]
        assert 'Confirm Move-Out &amp; Refund Deposit' in due_page
        assert con.execute('SELECT status FROM move_out_requests WHERE id=?',[req_id[0]]).fetchone()[0]=='approved'
        admin.post('finalize_move_out_request','departure',request_id=req_id[0])
        assert con.execute('SELECT status,move_out,final_covered_period FROM tenants WHERE id=?',[departure_id]).fetchone()==('moved_out',today.isoformat(),None)
        assert con.execute('SELECT end_date FROM tenant_assignments WHERE tenant_id=? ORDER BY id DESC LIMIT 1',[departure_id]).fetchone()[0].isoformat()==today.isoformat()
        assert con.execute('SELECT status,actual_move_out_date FROM move_out_requests WHERE id=?',[req_id[0]]).fetchone()==('completed',today.isoformat())
        deposit_row=con.execute('SELECT applied_billing_id,applied_amount,refund_amount,refunded_date FROM deposits WHERE tenant_id=?',[departure_id]).fetchone()
        assert deposit_row[0] is None and deposit_row[1]==0 and deposit_row[2]==100000 and deposit_row[3].isoformat()==today.isoformat()
        history=admin.get('index.php?page=departure&q=Departure+Test')[1]
        assert 'Departure Test' in history and 'Room' in history
        # Legacy utility allocation remains available for existing rooms.
        assert 'at most 72' in admin.post('password','account',current_password='AdminTesting@2026',new_password='A'*73,confirm_password='A'*73)
        expected_rates=[(65000,18000),(85000,22000),(110000,28000),(75000,20000)]
        assert con.execute('SELECT fixed_electricity,fixed_water FROM rooms ORDER BY id LIMIT 4').fetchall()==expected_rates
        for viewer in [staff,tenant,other]:
            assert viewer.get('index.php?utility_preview=1&period='+nxt)[0]==403
            assert 'do not have access' in viewer.post('room_update','payments',room_id=1,rent=4500,status='active',fixed_electricity=1,fixed_water=1)
        assert con.execute('SELECT fixed_electricity,fixed_water FROM rooms WHERE id=1').fetchone()==expected_rates[0]
        assert 'valid amount' in admin.post('room_update','rooms',room_id=1,rent=4500,status='active',fixed_electricity='-1',fixed_water=180)
        admin.post('room','rooms',number='UTIL-A',capacity=3,rent=1000,fixed_electricity='850.01',fixed_water='220.01')
        admin.post('room','rooms',number='UTIL-B',capacity=2,rent=1000,fixed_electricity='750',fixed_water='200')
        room_a=con.execute("SELECT id FROM rooms WHERE number='UTIL-A'").fetchone()[0]
        room_b=con.execute("SELECT id FROM rooms WHERE number='UTIL-B'").fetchone()[0]
        assert 'Saved successfully' in admin.post('room_update','rooms',room_id=room_a,number='UTIL-ALPHA',rent=1000,status='active',fixed_electricity='850.01',fixed_water='220.01')
        assert con.execute('SELECT number FROM rooms WHERE id=?',[room_a]).fetchone()==('UTIL-ALPHA',)
        assert 'Saved successfully' in admin.post('room_update','rooms',room_id=room_a,number='UTIL-ALPHA',capacity=2,rent=1000,status='active',fixed_electricity='850.01',fixed_water='220.01')
        assert con.execute('SELECT capacity FROM rooms WHERE id=?',[room_a]).fetchone()==(2,)
        assert con.execute('SELECT COUNT(*) FROM bed_spaces WHERE room_id=?',[room_a]).fetchone()==(2,)
        assert 'Saved successfully' in admin.post('room_update','rooms',room_id=room_a,number='UTIL-ALPHA',capacity=3,rent=1000,status='active',fixed_electricity='850.01',fixed_water='220.01')
        assert con.execute('SELECT COUNT(*) FROM bed_spaces WHERE room_id=?',[room_a]).fetchone()==(3,)
        assert 'already in use' in admin.post('room_update','rooms',room_id=room_a,number='UTIL-B',rent=1000,status='active',fixed_electricity='850.01',fixed_water='220.01')
        assert '50 characters or fewer' in admin.post('room_update','rooms',room_id=room_a,number='R'*51,rent=1000,status='active',fixed_electricity='850.01',fixed_water='220.01')
        room_screen=admin.get('index.php?page=rooms')[1]
        assert 'Room name / number' in room_screen and 'Bed capacity' in room_screen
        assert 'Fixed room electricity / month' not in room_screen and 'Fixed room water / month' not in room_screen
        admin.post('room','rooms',number='NO-RATES',capacity=1,rent=1000)
        no_rates=con.execute("SELECT fixed_electricity,fixed_water FROM rooms WHERE number='NO-RATES'").fetchone()
        assert no_rates==(None,None)
        admin.post('room','rooms',number='REMOVE-ME',capacity=2,rent=1000)
        removable_room=con.execute("SELECT id FROM rooms WHERE number='REMOVE-ME'").fetchone()[0]
        assert 'Saved successfully' in admin.post('room_delete','rooms',room_id=removable_room)
        assert con.execute('SELECT COUNT(*) FROM rooms WHERE id=?',[removable_room]).fetchone()==(0,)
        beds_a=[v[0] for v in con.execute('SELECT id FROM bed_spaces WHERE room_id=? ORDER BY id',[room_a]).fetchall()]
        bed_b=con.execute('SELECT id FROM bed_spaces WHERE room_id=? ORDER BY id',[room_b]).fetchone()[0]
        people=[]
        for ix,bed in enumerate(beds_a):
            email='utility-'+str(ix)+'@example.com'
            con.execute('INSERT INTO tenants(name,email,contact,move_in) VALUES(?,?,?,?)',['Utility Resident '+str(ix),email,'09170000000',first])
            tid=con.execute('SELECT id FROM tenants WHERE email=?',[email]).fetchone()[0];people.append(tid)
            admin.post('assign_tenant','tenants',tenant_id=tid,bed_id=bed,move_in=first)
        assert 'tenant assignment history' in admin.post('room_delete','rooms',room_id=room_a)
        assert con.execute('SELECT COUNT(*) FROM rooms WHERE id=?',[room_a]).fetchone()==(1,)
        assert 'cannot be lower than the number of occupied beds' in admin.post('room_update','rooms',room_id=room_a,number='UTIL-ALPHA',capacity=2,rent=1000,status='active',fixed_electricity='850.01',fixed_water='220.01')
        assert con.execute('SELECT capacity FROM rooms WHERE id=?',[room_a]).fetchone()==(3,)
        def month_after(period,count):
            year,month=map(int,period.split('-'));number=year*12+month-1+count
            return f'{number//12:04d}-{number%12+1:02d}'
        utility_month=month_after(nxt,2);future_month=month_after(utility_month,1)
        before_bills=con.execute('SELECT id,electricity,water,total_due FROM billing ORDER BY id').fetchall()
        preview=json.loads(admin.get('index.php?utility_preview=1&period='+utility_month)[1])
        assert [(preview['shares'][str(t)]['electricity'],preview['shares'][str(t)]['water']) for t in people]==[(28334,7334),(28334,7334),(28333,7333)]
        # Client-supplied utility overrides are ignored, including forged negative inputs.
        admin.post('bill','billing',tenant_id=people[0],period=utility_month,cutoff=utility_month+'-15',due_date=utility_month+'-28',rent=1000,electricity='99999',water='-1')
        b1=con.execute('SELECT id FROM billing WHERE tenant_id=?',[people[0]]).fetchone()[0]
        assert con.execute('SELECT electricity,water,total_due FROM billing WHERE id=?',[b1]).fetchone()==(28334,7334,135668)
        snapshot=con.execute('SELECT value FROM settings WHERE `key`=?',['utility_snapshot_'+utility_month]).fetchone()[0]
        admin.post('room_update','rooms',room_id=room_a,rent=1000,status='active',fixed_electricity='999.99',fixed_water='333.33')
        assert con.execute('SELECT fixed_electricity,fixed_water FROM rooms WHERE id=?',[room_a]).fetchone()==(99999,33333)
        # A mid-month transfer keeps one share from the original snapshot room.
        admin.post('transfer','tenants',tenant_id=people[1],bed_id=bed_b,transfer_date=today.isoformat())
        room_b_bed=con.execute('SELECT id FROM bed_spaces WHERE room_id=? AND id<>? ORDER BY id LIMIT 1',[room_b,bed_b]).fetchone()[0]
        con.execute('INSERT INTO tenants(name,email,contact,move_in) VALUES(?,?,?,?)',['Billing Room B Resident','billing-room-b@example.com','09170000000',first])
        room_b_person=con.execute('SELECT id FROM tenants WHERE email=?',['billing-room-b@example.com']).fetchone()[0]
        admin.post('assign_tenant','tenants',tenant_id=room_b_person,room_id=room_b,bed_id=room_b_bed,move_in=first)
        admin.post('bill','billing',tenant_id=people[1],period=utility_month,cutoff=utility_month+'-15',due_date=utility_month+'-28',rent=1000)
        admin.post('batch_billing','batch',room_id=room_a,period=utility_month,cutoff=utility_month+'-15',due_date=utility_month+'-28',**{'selected[]':people[2],'room_utilities':'1070.02','discount':'0'})
        utility_status=json.loads(admin.get('index.php?room_billing_status=1&period='+utility_month)[1])
        utility_rooms={room['id']:room for room in utility_status['rooms']}
        assert utility_rooms[room_a]['status']=='ALREADY BILLED' and utility_rooms[room_a]['applicable_tenants']==2 and utility_rooms[room_a]['billed_tenants']==2
        assert utility_rooms[room_b]['status']=='PARTIALLY BILLED' and utility_rooms[room_b]['applicable_tenants']==2 and utility_rooms[room_b]['billed_tenants']==1
        utility_month_label=datetime.datetime.strptime(utility_month,'%Y-%m').strftime('%B %Y')
        code,partial_rooms=admin.ask_admin_chatbot('Do we have any partially billed rooms for '+utility_month_label+'?')
        assert code==200 and partial_rooms['intent']=='room_billing_status' and partial_rooms['table']['rows']==[['Room UTIL-B','PARTIALLY BILLED','1 / 2',utility_month]],partial_rooms
        assert con.execute('SELECT SUM(electricity),SUM(water) FROM billing WHERE tenant_id IN (?,?,?) AND period=?',[*people,utility_month]).fetchone()==(85001,22001)
        assert con.execute('SELECT value FROM settings WHERE `key`=?',['utility_snapshot_'+utility_month]).fetchone()[0]==snapshot
        assert con.execute('SELECT id,electricity,water,total_due FROM billing WHERE id<? ORDER BY id',[b1]).fetchall()==before_bills
        # Only confirmed payments affect balances; the next bill carries the exact remainder.
        staff.post('payment','payments',billing_id=b1,amount=100,method='Cash',payer='Utility Parent',payment_date=today.isoformat(),idempotency_key='utility-partial')
        receipt_id=con.execute("SELECT id FROM payments WHERE idempotency_key='utility-partial'").fetchone()[0]
        assert con.execute('SELECT balance_after FROM payments WHERE id=?',[receipt_id]).fetchone()[0]==125668
        assert '1,256.68' in staff.get('index.php?page=receipt&id='+str(receipt_id))[1]
        admin.post('bill','billing',tenant_id=people[0],period=future_month,cutoff=future_month+'-15',due_date=future_month+'-28',rent=1000)
        future_status=json.loads(admin.get('index.php?room_billing_status=1&period='+future_month)[1])
        future_rooms={room['id']:room for room in future_status['rooms']}
        assert future_rooms[room_a]['status']=='PARTIALLY BILLED' and future_rooms[room_a]['billed_tenants']==1
        assert future_rooms[room_b]['status']=='NOT YET BILLED' and future_rooms[room_b]['billed_tenants']==0
        assert utility_status['period']==utility_month and future_status['period']==future_month
        assert con.execute('SELECT electricity,water,previous_balance,total_due FROM billing WHERE tenant_id=? AND period=?',[people[0],future_month]).fetchone()==(50000,16667,125668,292335)
        assert con.execute('SELECT electricity,water FROM billing WHERE id=?',[b1]).fetchone()==(28334,7334)
        # Atomic batch failure must roll back both the first statement and its snapshot.
        rollback_month=month_after(future_month,1)
        status,form=admin.get('index.php?page=batch');csrf=re.search(r'name="csrf" value="([^"]+)"',form)[1]
        payload=[('csrf',csrf),('action','batch_billing'),('return_page','batch'),('room_id',room_a),('period',rollback_month),('cutoff',rollback_month+'-15'),('due_date',rollback_month+'-28'),('room_utilities','1333.33'),('discount','0'),('selected[]',people[0]),('selected[]',999999)]
        admin.opener.open(Request(BASE+'index.php',urlencode(payload).encode())).read()
        assert con.execute('SELECT COUNT(*) FROM billing WHERE period=?',[rollback_month]).fetchone()[0]==0
        assert con.execute('SELECT COUNT(*) FROM settings WHERE `key`=?',['utility_snapshot_'+rollback_month]).fetchone()[0]==0
        room_b_totals=con.execute('SELECT fixed_electricity,fixed_water FROM rooms WHERE id=?',[room_b]).fetchone()
        con.execute('UPDATE rooms SET fixed_electricity=NULL,fixed_water=NULL WHERE id=?',[room_b])
        preview_a=json.loads(admin.get('index.php?batch_preview=1&room_id='+str(room_a)+'&period='+rollback_month)[1])
        assert preview_a['room']['utilities']==con.execute('SELECT fixed_electricity+fixed_water FROM rooms WHERE id=?',[room_a]).fetchone()[0]
        preview_b=json.loads(admin.get('index.php?batch_preview=1&room_id='+str(room_b)+'&period='+rollback_month)[1])
        assert {tenant['tenant_id'] for tenant in preview_a['tenants']}=={people[0],people[2]}
        assert {tenant['tenant_id'] for tenant in preview_b['tenants']}=={people[1],room_b_person}
        room_b_utilities=f'{(room_b_totals[0]+room_b_totals[1])//100}.{(room_b_totals[0]+room_b_totals[1])%100:02d}'
        assert 'not actively assigned to this room' in admin.post('batch_billing','batch',room_id=room_a,period=rollback_month,cutoff=rollback_month+'-15',due_date=rollback_month+'-28',**{'room_utilities':'1333.33','discount':'0','selected[]':room_b_person})
        assert con.execute('SELECT COUNT(*) FROM billing WHERE tenant_id=? AND period=?',[room_b_person,rollback_month]).fetchone()[0]==0
        assert '2 statements created' in admin.post('batch_billing','batch',room_id=room_a,period=rollback_month,cutoff=rollback_month+'-15',due_date=rollback_month+'-28',**{'room_utilities':'1333.33','discount':'10','discount_reason':'Room discount','selected[]':[people[0],people[2]]})
        assert con.execute("SELECT COUNT(*) FROM billing_adjustments ba JOIN billing b ON b.id=ba.billing_id WHERE b.tenant_id IN (?,?) AND b.period=? AND ba.type='discount' AND ba.amount=1000",[people[0],people[2],rollback_month]).fetchone()==(2,)
        assert con.execute('SELECT SUM(electricity+water) FROM billing WHERE tenant_id IN (?,?) AND period=?',[people[0],people[2],rollback_month]).fetchone()==(133333,)
        assert con.execute('SELECT COUNT(*) FROM billing WHERE tenant_id=? AND period=?',[people[2],rollback_month]).fetchone()[0]==1
        assert con.execute('SELECT COUNT(*) FROM billing WHERE tenant_id IN (?,?) AND period=?',[people[1],room_b_person,rollback_month]).fetchone()[0]==0
        con.execute('UPDATE rooms SET fixed_electricity=?,fixed_water=? WHERE id=?',[*room_b_totals,room_b])
        assert '1 statements created' in admin.post('batch_billing','batch',room_id=room_b,period=rollback_month,cutoff=rollback_month+'-15',due_date=rollback_month+'-28',room_utilities=room_b_utilities,discount='0',**{'selected[]':room_b_person})
        assert con.execute('SELECT COUNT(*) FROM billing WHERE tenant_id=? AND period=?',[room_b_person,rollback_month]).fetchone()[0]==1
        assert con.execute('SELECT COUNT(*) FROM billing WHERE tenant_id IN (?,?) AND period=?',[people[0],people[2],rollback_month]).fetchone()[0]==2
        recent_month=month_after(rollback_month,1)
        recent_total=con.execute('SELECT fixed_electricity+fixed_water FROM rooms WHERE id=?',[room_a]).fetchone()[0]
        assert '2 statements created' in admin.post('batch_billing','batch',room_id=room_a,period=recent_month,cutoff=recent_month+'-15',due_date=recent_month+'-28',room_utilities=f'{recent_total//100}.{recent_total%100:02d}',discount='0',consumption_start=today,consumption_end=today,**{'selected[]':[people[0],people[2]]})
        dashboard=admin.get('index.php?page=dashboard')[1]
        room_a_group=re.search(r'<details class="recent-billing-group" data-room-number="UTIL-ALPHA" data-period="'+recent_month+r'">(.*?)</details>',dashboard,re.S)
        room_b_group=re.search(r'<details class="recent-billing-group" data-room-number="UTIL-B" data-period="'+rollback_month+r'">(.*?)</details>',dashboard,re.S)
        assert room_a_group and room_b_group
        assert 'recent-billing-group" data-room-number="UTIL-ALPHA" data-period="'+rollback_month not in dashboard
        assert all(label in room_a_group[1] for label in ['Utility Resident 0','Utility Resident 2','Coverage:','Due date:','Utility reading period:'])
        assert 'Discount reason:' not in room_a_group[1]
        assert 'Discount:' not in room_a_group[1]
        for tenant_id in [people[0],people[2]]:
            statement=con.execute('SELECT rent,electricity,water,total_due,due_date FROM billing WHERE tenant_id=? AND period=?',[tenant_id,recent_month]).fetchone()
            assert statement
            for amount in statement[:4]:
                assert f'₱{amount/100:,.2f}' in room_a_group[1]
            due_date=datetime.date.fromisoformat(statement[4])
            assert f'Due date: {due_date.strftime("%B")} {due_date.day}, {due_date.year}' in room_a_group[1]
        assert 'Billing Room B Resident' in room_b_group[1]
        old_room_a_bill=con.execute('SELECT id FROM billing WHERE tenant_id=? AND period=?',[people[0],rollback_month]).fetchone()[0]
        history=admin.get('index.php?page=billing')[1]
        assert '?page=statement&id='+str(old_room_a_bill) in history
        old_discount_statement=admin.get('index.php?page=statement&id='+str(old_room_a_bill))[1]
        assert 'Discount reason: Room discount' in old_discount_statement
        assert '−₱10.00' in old_discount_statement and rollback_month in old_discount_statement
        qr_tenant_ids=[row[0] for row in con.execute("SELECT id FROM tenants WHERE status='active' ORDER BY id").fetchall()]
        assert len(qr_tenant_ids)>=2
        qr_tenant=con.execute("SELECT tenant_id FROM users WHERE username='another'").fetchone()[0]
        assert qr_tenant in qr_tenant_ids
        qr_room=con.execute('SELECT r.id FROM tenant_assignments a JOIN bed_spaces b ON b.id=a.bed_id JOIN rooms r ON r.id=b.room_id WHERE a.tenant_id=? AND a.end_date IS NULL',[qr_tenant]).fetchone()[0]
        qr_page=admin.get('index.php?page=qr_management')[1]
        assert all(label in qr_page for label in ['QR Code Management','Total Active Tenants','Tenants with QR Codes','Tenants without QR Codes','Generate All QR','Print All QR','Print per Room','Generate QR','qr-management.js','qr-management.css'])
        admin_scanner_status,admin_scanner=admin.get('index.php?page=qr_scanner')
        assert admin_scanner_status==403 and 'id="tenant-qr-scanner"' not in admin_scanner and 'href="?page=qr_scanner"' not in admin_scanner
        tenant_dashboard=other.get('index.php?page=dashboard')[1]
        assert 'TENANT QR SCANNER' not in tenant_dashboard and 'id="tenant-qr-scanner"' not in tenant_dashboard
        tenant_scanner_status,tenant_scanner=other.get('index.php?page=qr_scanner')
        assert tenant_scanner_status==403 and 'id="tenant-qr-scanner"' not in tenant_scanner and 'href="?page=qr_scanner"' not in tenant_scanner
        assert 'Tenant QR code generated.' in admin.post('tenant_qr_generate','qr_management',tenant_id=qr_tenant)
        first_qr=con.execute("SELECT id,token FROM tenant_qr_codes WHERE tenant_id=? AND status='active'",[qr_tenant]).fetchone()
        assert first_qr and re.fullmatch(r'[a-f0-9]{64}',first_qr[1])
        assert first_qr[1] not in admin.get('index.php?page=qr_management')[1]
        admin_scan_status,admin_scan_result=scan_tenant_qr(admin,'ADQR1:'+first_qr[1])
        assert admin_scan_status==403 and 'Staff account' in admin_scan_result['error']
        tenant_scan_status,tenant_scan_result=scan_tenant_qr(other,'ADQR1:'+first_qr[1])
        assert tenant_scan_status==403 and 'Staff account' in tenant_scan_result['error']
        invalid_qr_status,invalid_qr_result=scan_tenant_qr(staff,'not-a-tenant-qr')
        assert invalid_qr_status==404 and 'not a recognized tenant QR code' in invalid_qr_result['error']
        staff_scanner_status,staff_scanner=staff.get('index.php?page=qr_scanner')
        assert staff_scanner_status==200 and 'id="tenant-qr-scanner"' in staff_scanner and 'Scan Another QR' in staff_scanner and 'href="?page=qr_scanner"' in staff_scanner
        staff_scan_status,staff_scan_result=scan_tenant_qr(staff,'ADQR1:'+first_qr[1])
        assert staff_scan_status==200 and staff_scan_result['tenant']['id']==qr_tenant
        repeat_status,repeat_result=scan_tenant_qr(staff,'ADQR1:'+first_qr[1])
        assert repeat_status==200 and repeat_result['tenant']['id']==qr_tenant
        scan_status,scan_result=staff_scan_status,staff_scan_result
        expected_tenant_name=con.execute('SELECT name FROM tenants WHERE id=?',[qr_tenant]).fetchone()[0]
        expected_room_info=con.execute('SELECT r.number,bs.label FROM tenant_assignments a JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id WHERE a.tenant_id=? AND a.end_date IS NULL',[qr_tenant]).fetchone()
        assert (scan_result['tenant']['name'],scan_result['tenant']['room'],scan_result['tenant']['bed'])==(expected_tenant_name,str(expected_room_info[0]),expected_room_info[1])
        bill=scan_result['current_bill']
        expected_bill=con.execute("SELECT b.period,b.rent,b.water,b.electricity,b.previous_balance,b.total_due,COALESCE((SELECT SUM(amount) FROM payments WHERE billing_id=b.id AND voided_at IS NULL),0) FROM billing b WHERE b.tenant_id=? AND b.carried_to IS NULL ORDER BY b.period DESC,b.id DESC LIMIT 1",[qr_tenant]).fetchone()
        assert expected_bill and (bill['period'],bill['rent'],bill['water'],bill['electricity'],bill['previous_balance'],bill['total_due'],bill['total_paid'])==expected_bill
        assert bill['remaining_balance']==max(0,bill['total_due']-bill['total_paid'])
        expected_history=con.execute("SELECT p.payment_date,p.amount,p.method,b.period FROM payments p JOIN billing b ON b.id=p.billing_id WHERE p.tenant_id=? AND p.voided_at IS NULL ORDER BY p.payment_date DESC,p.id DESC",[qr_tenant]).fetchall()
        assert [(p['payment_date'],p['amount'],'GCash' if p['method']=='GCash' else 'Cash',p['period']) for p in scan_result['payment_history']]==[(p[0],p[1],'GCash' if p[2]=='GCash' else 'Cash',p[3]) for p in expected_history]
        assert 'already has an active QR code' in admin.post('tenant_qr_generate','qr_management',tenant_id=qr_tenant)
        assert con.execute("SELECT COUNT(*) FROM tenant_qr_codes WHERE tenant_id=? AND status='active'",[qr_tenant]).fetchone()[0]==1
        image_status,image=admin.get('index.php?tenant_qr_image='+str(first_qr[0]))
        download_status,downloaded=admin.get('index.php?tenant_qr_download='+str(first_qr[0]))
        assert image_status==download_status==200 and '<svg' in image and '<svg' in downloaded
        assert 'QR code(s) generated. Existing codes were unchanged.' in admin.post('tenant_qr_generate_all','qr_management')
        active_tenant_count=con.execute("SELECT COUNT(*) FROM tenants WHERE status='active'").fetchone()[0]
        assert con.execute("SELECT COUNT(*) FROM tenant_qr_codes WHERE status='active'").fetchone()[0]==active_tenant_count
        qr_page=admin.get('index.php?page=qr_management')[1]
        assert all(label in qr_page for label in ['View QR','Download QR','Print QR','Reissue QR','Tenant ID Card'])
        assert 'Are you sure you want to reissue this tenant&#039;s QR code? The previous QR code will no longer work.' in qr_page
        assert qr_page.count('class="qr-print-card"')==active_tenant_count
        assert con.execute("SELECT token FROM tenant_qr_codes WHERE id=?",[first_qr[0]]).fetchone()[0]==first_qr[1]
        all_active_before=con.execute("SELECT tenant_id,id,token FROM tenant_qr_codes WHERE status='active' AND tenant_id<>? ORDER BY tenant_id",[qr_tenant]).fetchall()
        admin.post('tenant_qr_generate_all','qr_management')
        assert con.execute("SELECT COUNT(*) FROM tenant_qr_codes WHERE status='active'").fetchone()[0]==active_tenant_count
        assert con.execute("SELECT tenant_id,id,token FROM tenant_qr_codes WHERE status='active' AND tenant_id<>? ORDER BY tenant_id",[qr_tenant]).fetchall()==all_active_before
        room_page=admin.get('index.php?'+urlencode({'page':'qr_management','room_id':qr_room}))[1]
        assert 'data-room-id="'+str(qr_room)+'"' in room_page and 'data-qr-id="'+str(first_qr[0])+'"' in room_page
        assert '<article class="qr-print-card" data-qr-id="'+str(first_qr[0])+'" data-room-id="'+str(qr_room)+'">' in room_page
        second_token=con.execute("SELECT token FROM tenant_qr_codes WHERE tenant_id=? AND status='active'",[qr_tenant_ids[1]]).fetchone()[0]
        cross_status,cross_result=scan_tenant_qr(other,'ADQR1:'+second_token)
        assert cross_status==404 and 'tenant' not in cross_result
        guest_status,guest_result=scan_tenant_qr(Client(),'ADQR1:'+first_qr[1])
        assert guest_status==403 and 'tenant' not in guest_result
        assert 'Tenant QR code reissued. The old code is invalid.' in admin.post('tenant_qr_reissue','qr_management',tenant_id=qr_tenant)
        new_qr=con.execute("SELECT id,token FROM tenant_qr_codes WHERE tenant_id=? AND status='active'",[qr_tenant]).fetchone()
        assert new_qr and new_qr[0]!=first_qr[0] and new_qr[1]!=first_qr[1]
        assert con.execute("SELECT COUNT(*) FROM tenant_qr_codes WHERE tenant_id=? AND status='revoked'",[qr_tenant]).fetchone()[0]==1
        assert con.execute("SELECT token FROM tenant_qr_codes WHERE tenant_id=? AND status='active'",[qr_tenant_ids[1]]).fetchone()[0]==second_token
        assert admin.get('index.php?tenant_qr_image='+str(first_qr[0]))[0]==404
        assert admin.get('index.php?tenant_qr_image='+str(new_qr[0]))[0]==200
        revoked_status,revoked_result=scan_tenant_qr(other,'ADQR1:'+first_qr[1])
        assert revoked_status==404 and 'tenant' not in revoked_result
        assert scan_tenant_qr(other,'ADQR1:'+new_qr[1])[0]==200
        assert staff.get('index.php?page=qr_management')[0]==403
        assert staff.get('index.php?tenant_qr_image='+str(new_qr[0]))[0]==403
        qr_history=con.execute('SELECT id,tenant_id,token,status,revoked_at FROM tenant_qr_codes ORDER BY id').fetchall()
        # Setup is repeatable and preserves edited rates, bills, and payments.
        frozen=con.execute('SELECT id,total_due,electricity,water FROM billing ORDER BY id').fetchall()
        payment_history=con.execute('SELECT id,amount,balance_after FROM payments ORDER BY id').fetchall()
        subprocess.run([PHP,'database/setup.php'],cwd=ROOT,env=env,check=True,capture_output=True,text=True)
        assert con.execute("SELECT value FROM settings WHERE `key`='office_hours'").fetchone()==(legacy_office_hours,)
        assert con.execute('SELECT fixed_electricity,fixed_water FROM rooms WHERE id=?',[room_a]).fetchone()==(99999,33333)
        assert con.execute('SELECT id,total_due,electricity,water FROM billing ORDER BY id').fetchall()==frozen
        assert con.execute('SELECT id,amount,balance_after FROM payments ORDER BY id').fetchall()==payment_history
        assert con.execute('SELECT id,tenant_id,token,status,revoked_at FROM tenant_qr_codes ORDER BY id').fetchall()==qr_history
        con.close()
        print('PASS: MySQL core flows, unchanged Staff login, tenant onboarding and payment flows, final departure billing, utility allocation, batch rollback, QR generation/no-duplicates/view/download/reissue/revocation, tenant self-scan and billing/payment data, cross-tenant privacy, and repeatable migration.')
    finally:
        if con:
            for (filename,) in con.execute('SELECT proof_file FROM payment_submissions WHERE proof_file IS NOT NULL').fetchall():
                if re.fullmatch(r'[a-f0-9]{48}\.(png|jpg|webp)',filename):
                    artifact=(ROOT/'storage'/'payment-proofs'/filename).resolve()
                    assert artifact.parent==(ROOT/'storage'/'payment-proofs').resolve()
                    artifact.unlink(missing_ok=True)
        if con: con.close()
        server.terminate(); server.wait(timeout=10); log.close()
        subprocess.run([PHP,'tests/db.php','--drop-test-database'],cwd=ROOT,env=env,check=True)
