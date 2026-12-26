<?php
if(PHP_SAPI!=='cli') exit;
$name='angelinas_test_'.bin2hex(random_bytes(6));putenv('DORMITORY_DB_NAME='.$name);
$db=null;
try {
    require dirname(__DIR__).'/database/setup.php';
    require dirname(__DIR__).'/app/utilities.php';
    require dirname(__DIR__).'/app/features.php';
    require dirname(__DIR__).'/app/report_charts.php';
    require dirname(__DIR__).'/app/views.php';
    require dirname(__DIR__).'/app/admin_chatbot.php';
    require dirname(__DIR__).'/app/admin_workspace.php';
    $_SESSION=['uid'=>1];
    $check=function(bool $ok,string $message):void {if(!$ok)throw new RuntimeException($message);};

    $currentMonth=new DateTimeImmutable('first day of this month');
    $paymentMonth=$currentMonth->modify('-1 month');
    $period=$paymentMonth->format('Y-m');
    $bed=one("SELECT bs.id,r.rent FROM bed_spaces bs JOIN rooms r ON r.id=bs.room_id WHERE r.status='active' AND r.rent>0 AND NOT EXISTS(SELECT 1 FROM tenant_assignments a WHERE a.bed_id=bs.id AND a.end_date IS NULL) ORDER BY r.id,bs.id LIMIT 1");
    $check((bool)$bed,'The test database needs one available bed in an active room.');
    query('INSERT INTO tenants(name,email,contact,move_in) VALUES(?,?,?,?)',['Overview chart test','overview@example.test','09170000000',$paymentMonth->format('Y-m-d')]);
    $tenantId=(int)db()->lastInsertId();
    query('INSERT INTO tenant_assignments(tenant_id,bed_id,start_date) VALUES(?,?,?)',[$tenantId,$bed['id'],$paymentMonth->format('Y-m-d')]);
    $assignment=one('SELECT id FROM tenant_assignments WHERE tenant_id=?',[$tenantId]);
    $rent=(int)$bed['rent'];
    $cutoff=$paymentMonth->modify('last day of this month')->format('Y-m-d');
    $dueDate=$cutoff;
    query('INSERT INTO billing(tenant_id,assignment_id,period,cutoff,due_date,rent,electricity,water,previous_balance,total_due,created_by) VALUES(?,?,?,?,?,?,0,0,0,?,?)',[$tenantId,$assignment['id'],$period,$cutoff,$dueDate,$rent,$rent,1]);
    $billingId=(int)db()->lastInsertId();
    query('INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(?,?,?,\'Cash\',?,?,?,?,?,0)',[$billingId,$tenantId,$rent,'Overview chart test',$paymentMonth->modify('+10 days')->format('Y-m-d'),'overview-chart-test',1,'overview-chart-test-'.$tenantId]);
    $advanceAmount=$rent;
    query('INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(?,?,?,\'Cash\',?,?,?,?,?,0)',[$billingId,$tenantId,$advanceAmount,'Overview advance',$paymentMonth->modify('+9 days')->format('Y-m-d'),'INITIAL-ADVANCE:'.$period,1,'overview-advance-'.$tenantId]);
    $advancePaymentId=(int)db()->lastInsertId();
    query('INSERT INTO advance_applications(advance_payment_id,tenant_id,billing_id,amount,applied_by) VALUES(?,?,?,?,1)',[$advancePaymentId,$tenantId,$billingId,$advanceAmount]);
    query('UPDATE billing SET advance_credit=? WHERE id=?',[$advanceAmount,$billingId]);
    audit('Recorded one-month rent advance','payments',$advancePaymentId,'Billing period '.$period.'; rent '.money($advanceAmount).'.');
    $demoAmount=$rent+101;
    query('INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(?,?,?,\'Cash\',?,?,?,?,?,0)',[$billingId,$tenantId,$demoAmount,'Overview demo',$paymentMonth->modify('+11 days')->format('Y-m-d'),'overview-demo-test',1,'overview-demo-'.$tenantId]);
    $demoId=(int)db()->lastInsertId();
    audit('Recorded DEMO ONLY simulated payment','payments',$demoId,'DEMO ONLY: simulated payment; no real funds were received.');
    query('UPDATE payments SET voided_at=UTC_TIMESTAMP(),voided_by=1,void_reason=? WHERE id=?',['demo test', $demoId]);
    $depositAmount=$rent+202;
    query('INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(?,?,?,\'Deposit\',?,?,?,?,?,0)',[$billingId,$tenantId,$depositAmount,'Overview deposit',$paymentMonth->modify('+12 days')->format('Y-m-d'),'overview-deposit-test',1,'overview-deposit-'.$tenantId]);
    $voidedAmount=$rent+303;
    query('INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(?,?,?,\'Cash\',?,?,?,?,?,0)',[$billingId,$tenantId,$voidedAmount,'Overview voided',$paymentMonth->modify('+13 days')->format('Y-m-d'),'overview-voided-test',1,'overview-voided-'.$tenantId]);
    $voidedId=(int)db()->lastInsertId();
    query('UPDATE payments SET voided_at=UTC_TIMESTAMP(),voided_by=1,void_reason=? WHERE id=?',['test',$voidedId]);
    $decemberBed=one("SELECT bs.id,r.rent FROM bed_spaces bs JOIN rooms r ON r.id=bs.room_id
        WHERE r.status='active' AND r.rent>0
        AND NOT EXISTS(SELECT 1 FROM tenant_assignments a WHERE a.bed_id=bs.id AND a.end_date IS NULL)
        ORDER BY r.id,bs.id LIMIT 1");
    $check((bool)$decemberBed,'The test database needs another available bed for the December advance application.');
    $decemberRent=(int)$decemberBed['rent'];
    query('INSERT INTO tenants(name,email,contact,move_in) VALUES(?,?,?,?)',['December 2025 overview advance','december-overview@example.test','09170000001','2025-11-20']);
    $decemberTenantId=(int)db()->lastInsertId();
    query('INSERT INTO tenant_assignments(tenant_id,bed_id,start_date) VALUES(?,?,?)',[$decemberTenantId,$decemberBed['id'],'2025-11-20']);
    $decemberAssignment=one('SELECT id FROM tenant_assignments WHERE tenant_id=?',[$decemberTenantId]);
    query('INSERT INTO billing(tenant_id,assignment_id,period,cutoff,due_date,rent,electricity,water,previous_balance,total_due,advance_credit,created_by) VALUES(?,?,?,?,?,?,0,0,0,?,?,1)',[$decemberTenantId,$decemberAssignment['id'],'2025-12','2025-12-15','2025-12-28',$decemberRent,$decemberRent,$decemberRent]);
    $decemberBillId=(int)db()->lastInsertId();
    query("INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(?,?,?,'Cash',?,?,?,?,?,0)",[$decemberBillId,$decemberTenantId,$decemberRent,'December 2025 overview advance','2025-11-20','INITIAL-ADVANCE:2025-12',1,'december-overview-advance-'.$decemberTenantId]);
    $decemberPaymentId=(int)db()->lastInsertId();
    query('INSERT INTO advance_applications(advance_payment_id,tenant_id,billing_id,amount,applied_by) VALUES(?,?,?,?,1)',[$decemberPaymentId,$decemberTenantId,$decemberBillId,$decemberRent]);
    $expectedChartTotal=$rent+$advanceAmount;

    ob_start();admin_dashboard(['id'=>1,'role'=>'admin','tenant_id'=>null]);$html=ob_get_clean();
    $check(strpos($html,'Nov 26')!==false,'The overview chart should display a month with confirmed collections.');
    $check(strpos($html,'Dec 26')!==false,'The overview chart should retain December in its 12-month timeline even when collections are zero.');
    preg_match_all('/<section class="panel overview-chart-card".*?<\/section>/s',$html,$charts);
    $check(count($charts[0])===2,'The Admin Overview should show separate cash collection and advance application charts.');
    $collectionChart=$charts[0][0]??'';
    $advanceChart=$charts[0][1]??'';
    $check(strpos($collectionChart,money($expectedChartTotal))!==false,'The collections chart should include non-voided rent collections and exclude Security Deposits.');
    $check(strpos($collectionChart,money($depositAmount))===false&&strpos($collectionChart,money($demoAmount))===false&&strpos($collectionChart,money($voidedAmount))===false,'Security Deposit, demo-only, and voided records must not count as collections.');
    $check(strpos($advanceChart,'1 Month Advance Applied by Billing Month')!==false&&strpos($advanceChart,'Dec 25')!==false&&strpos($advanceChart,'December 2025: '.money($decemberRent))!==false,'The separate advance chart should include the December 2025 billing application and its amount.');
    $check(strpos($advanceChart,money($advanceAmount+$decemberRent))!==false&&strpos($advanceChart,'not additional cash collections')!==false,'Advance applications should be shown separately from cash collections and accurately labeled.');
    $check(strpos($collectionChart,'December 2025: '.money($decemberRent))===false,'An advance applied in December must not be re-counted as a December cash collection.');
    ob_start();collection_charts($paymentMonth->format('Y-m-01'),$paymentMonth->modify('last day of this month')->format('Y-m-d'),$expectedChartTotal,0);$reportChart=ob_get_clean();
    $check(strpos($reportChart,money($expectedChartTotal))!==false&&strpos($reportChart,money($depositAmount))===false&&strpos($reportChart,money($demoAmount))===false&&strpos($reportChart,money($voidedAmount))===false,'Collection report charts should count original advance collections once and exclude deposits and voided records.');
    echo "PASS: admin overview separates cash collections from billing-month advance applications and includes December 2025.\n";
} finally {
    if(function_exists('db')) {$appDb=db();if($appDb->inTransaction())$appDb->rollBack();}
    if($db instanceof PDO) {if($db->inTransaction())$db->rollBack();$db->exec('DROP DATABASE `'.$name.'`');}
}
