<?php
function tenant_credentials(bool $temporary=true): array {
    $username=required('username');
    if(!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{2,49}$/',$username)) throw new RuntimeException('Username must be 3–50 characters using letters, numbers, dots, underscores, or hyphens.');
    if(one('SELECT id FROM users WHERE username=?',[$username])) throw new RuntimeException('That username is already taken. Choose another username.');
    $password=required('temporary_password');
    if(strlen($password)<10 || strlen($password)>72) throw new RuntimeException(($temporary?'Temporary password':'Password').' must be between 10 and 72 characters.');
    if($password!==($_POST['confirm_password']??'')) throw new RuntimeException('The passwords do not match.');
    return [$username,$password];
}
function account_email(string $email, ?int $exceptUser=null): string {
    $email=trim($email);
    if(strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a valid email address.');
    if(one('SELECT id FROM users WHERE email=? AND id<>?',[$email,$exceptUser??0])) throw new RuntimeException('That email address is already assigned to another account.');
    return $email;
}
function handle_action(): void {
    if ($_SERVER['REQUEST_METHOD']!=='POST') return;
    unset($_SESSION['action_return']);
    $action=(string)($_POST['action']??'');
    $return=(string)($_POST['return_page']??'dashboard');
    if($return==='verification') $return='payments';
    if($action==='register') $return='register';
    if (!hash_equals(token(),(string)($_POST['csrf']??''))) { http_response_code(419); exit('Your session expired. Reload this page and try again.'); }
    try {
        if($action==='public_contact') {
            $return='home';$identity=hash('sha256','public-contact|'.($_SERVER['REMOTE_ADDR']??'local'));
            query('DELETE FROM login_attempts WHERE attempted_at < ?',[time()-900]);
            if((int)query('SELECT COUNT(*) FROM login_attempts WHERE identity=?',[$identity])->fetchColumn()>=5)throw new RuntimeException('Too many messages. Please try again in 15 minutes.');
            $name=required('name');$email=required('email');$message=required('message');
            if(strlen($name)>200||strlen($email)>254||!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Please enter your name and a valid email address.');
            if(!empty($_POST['website']))throw new RuntimeException('Unable to submit this message.');
            query('INSERT INTO login_attempts(identity,attempted_at) VALUES(?,?)',[$identity,time()]);
            audit('New website inquiry','public_contact',null,json_encode(['name'=>$name,'email'=>$email,'message'=>$message],JSON_UNESCAPED_UNICODE));
            flash('Message sent.');header('Location: index.php?page=home#contact');exit;
        }
        if($action==='register') {
            if(user()) throw new RuntimeException('Sign out before registering a new account.');
            if(($_POST['terms_agreed']??'')!=='1') throw new RuntimeException('You must accept the Terms and Conditions before creating an account.');
            $_SESSION['signup_values']=array_intersect_key($_POST,array_flip(['name','email','contact','username']));
            $identity=hash('sha256','registration|'.($_SERVER['REMOTE_ADDR']??'local'));
            query('DELETE FROM login_attempts WHERE attempted_at < ?',[time()-900]);
            if((int)query('SELECT COUNT(*) FROM login_attempts WHERE identity=?',[$identity])->fetchColumn()>=8) throw new RuntimeException('Too many registration attempts. Try again in 15 minutes.');
            query('INSERT INTO login_attempts(identity,attempted_at) VALUES(?,?)',[$identity,time()]);
            db()->beginTransaction(); query("SELECT value FROM settings WHERE `key`='seeded' FOR UPDATE");
            [$username,$password]=tenant_credentials(false); $name=required('name'); $email=required('email'); $contact=required('contact');
            if(strlen($name)>200 || strlen($email)>254 || strlen($contact)>80) throw new RuntimeException('Your name, email, or contact number is too long.');
            if(!valid_mobile_number($contact)) throw new RuntimeException('Enter a valid 11-digit mobile number starting with 09. Special characters and letters are not allowed.');
            if(!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a valid email address.');
            if(one('SELECT id FROM tenants WHERE email=?',[$email])) throw new RuntimeException('This email already has a tenant record. Sign in with your existing account or contact the dormitory for help.');
            $email=account_email($email);
            query('INSERT INTO tenants(name,email,contact,move_in) VALUES(?,?,?,?)',[$name,$email,$contact,date('Y-m-d')]); $id=(int)db()->lastInsertId();
            query("INSERT INTO users(username,password_hash,role,name,tenant_id,email,must_change) VALUES(?,?,'tenant',?,?,?,0)",[$username,password_hash($password,PASSWORD_DEFAULT),$name,$id,$email]);
            audit('Tenant self-registered','tenants',$id);
            notify($id,null,'registration','Tenant account created',"Hello $name,\n\nYour tenant account is ready.\n\nUsername: $username\nEmail: $email\nContact number: $contact\nRoom and bed: Pending office assignment\n\nSign in with your username and password. Keep your password private. Registration does not reserve a bed or confirm admission.\n\nContact the dormitory office for help.", 'registration-'.$id);
            $adminMessage="A new tenant has successfully registered.\n\nName: $name\nUsername: $username\nEmail: $email\nContact number: $contact\nRegistration date: ".date('Y-m-d')."\nRoom and bed: Pending assignment\n\nThe tenant can now sign in to the dormitory portal.";
            foreach(rows("SELECT id,email FROM users WHERE role='admin' AND active=1 AND email IS NOT NULL AND email<>''") as $admin) {
                if(!filter_var($admin['email'],FILTER_VALIDATE_EMAIL)) continue;
                query('INSERT INTO notifications(tenant_id,billing_id,type,email,subject,message,dedup_key) VALUES(?,NULL,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id',[$id,'registration_admin',$admin['email'],'New tenant registration: '.$name,$adminMessage,'registration-admin-'.$id.'-'.$admin['id']]);
            }
            db()->commit();
            require_once __DIR__.'/mailer.php'; send_registration_welcome($id);
            unset($_SESSION['signup_values']); $_SESSION['registered_username']=$username;
            flash('Account created. Sign in; the office will assign your room.'); redirect('login');
        }
        if ($action==='login') {
            $identityValue=trim((string)($_POST['username']??''));
            $identity=hash('sha256',strtolower($identityValue).'|'.($_SERVER['REMOTE_ADDR']??'local'));
            query('DELETE FROM login_attempts WHERE attempted_at < ?',[time()-900]);
            if ((int)query('SELECT COUNT(*) FROM login_attempts WHERE identity=?',[$identity])->fetchColumn()>=8) throw new RuntimeException('Too many attempts. Try again in 15 minutes.');
            $u=one('SELECT * FROM users WHERE username=? AND active=1',[$identityValue]);
            if(!$u && filter_var($identityValue,FILTER_VALIDATE_EMAIL)) $u=one("SELECT * FROM users WHERE role='admin' AND email=? AND active=1",[$identityValue]);
            if (!$u || !password_verify($_POST['password']??'',$u['password_hash'])) {
                query('INSERT INTO login_attempts(identity,attempted_at) VALUES(?,?)',[$identity,time()]);
                throw new RuntimeException('The username or password is incorrect.');
            }
            query('DELETE FROM login_attempts WHERE identity=?',[$identity]);
            session_regenerate_id(true); $_SESSION['uid']=$u['id']; $_SESSION['csrf']=bin2hex(random_bytes(32));
            unset($_SESSION['password_prompt_pending']);
            if(($_COOKIE[password_prompt_cookie_name((int)$u['id'])]??'')!=='1') $_SESSION['password_prompt_pending']=true;
            audit('Logged in');
            redirect('dashboard');
        }
        if($action==='skip_password_prompt') {
            $u=require_role(['admin','staff','tenant']);
            unset($_SESSION['password_prompt_pending']);
            remember_password_prompt_dismissal((int)$u['id']);
            redirect('dashboard');
        }
        if(in_array($action,['forgot_password_request','resend_reset_otp','verify_reset_otp','reset_password_confirm'],true)) {
            if(user()) redirect('dashboard');
            password_reset_action($action);
            return;
        }
        $u=require_role(['admin','staff','tenant']);
        if ($action==='logout') { audit('Logged out'); $_SESSION=[]; session_regenerate_id(true); redirect('login'); }
        if (password_change_required($u) && $action!=='password') throw new RuntimeException('Set your own password before continuing.');
        if((in_array($action,['submit_payment','submit_cash_request'],true)&&$u['role']==='tenant')
            ||(in_array($action,['confirm_cash_request','decline_cash_request'],true)&&in_array($u['role'],['admin','staff'],true))) ensure_cash_payment_requests_table();
        if(in_array($action,['payment','confirm_cash_request'],true)&&in_array($u['role'],['admin','staff'],true)) ensure_cash_payment_method();
        if(in_array($action,['submit_move_out_request','cancel_move_out_request','review_move_out_request','finalize_move_out_request'],true) && function_exists('ensure_move_out_requests_table')) ensure_move_out_requests_table();
        db()->beginTransaction();
        // Serialize financial and assignment changes with an InnoDB row lock.
        query("SELECT value FROM settings WHERE `key`='seeded' FOR UPDATE");
        switch ($action) {
        case 'password':
            if(!password_verify($_POST['current_password']??'',$u['password_hash'])) throw new RuntimeException('Current password is incorrect.');
            $pw=required('new_password');
            if(strlen($pw)<10 || strlen($pw)>72 || $pw!==($_POST['confirm_password']??'') || password_verify($pw,$u['password_hash'])) throw new RuntimeException('Use a different password of at least 10 and at most 72 bytes and confirm it correctly.');
            query('UPDATE users SET password_hash=?,must_change=0 WHERE id=?',[password_hash($pw,PASSWORD_DEFAULT),$u['id']]); audit('Changed own password'); break;
        case 'room':
            require_role(['admin']); $capacity=(int)required('capacity');
            if($capacity<1||$capacity>30) throw new RuntimeException('Room capacity must be between 1 and 30.');
            $hasElectricity=array_key_exists('fixed_electricity',$_POST);$hasWater=array_key_exists('fixed_water',$_POST);
            if($hasElectricity!==$hasWater) throw new RuntimeException('Enter both legacy utility values or neither.');
            if($hasElectricity) query('INSERT INTO rooms(number,capacity,rent,fixed_electricity,fixed_water) VALUES(?,?,?,?,?)',[required('number'),$capacity,cents('rent'),cents('fixed_electricity'),cents('fixed_water')]);
            else query('INSERT INTO rooms(number,capacity,rent) VALUES(?,?,?)',[required('number'),$capacity,cents('rent')]);
            $id=(int)db()->lastInsertId();
            for($i=1;$i<=$capacity;$i++) query('INSERT INTO bed_spaces(room_id,label) VALUES(?,?)',[$id,'Bed '.$i]); audit('Created room','rooms',$id); break;
        case 'room_update':
            require_role(['admin']); $id=(int)required('room_id'); $st=required('status');$room=one('SELECT number,capacity FROM rooms WHERE id=?',[$id]);
            if(!$room) throw new RuntimeException('Room not found.');
            $number=trim((string)($_POST['number']??$room['number']));
            if(strlen($number)>50) throw new RuntimeException('Room name must be 50 characters or fewer.');
            if(!in_array($st,['active','maintenance'],true)) throw new RuntimeException('Invalid room status.');
            if($st==='maintenance' && one('SELECT a.id FROM tenant_assignments a JOIN bed_spaces b ON b.id=a.bed_id WHERE b.room_id=? AND a.end_date IS NULL',[$id])) throw new RuntimeException('Transfer active tenants before marking this room for maintenance.');
            if(one('SELECT id FROM rooms WHERE number=? AND id<>?',[$number,$id])) throw new RuntimeException('That room name is already in use.');
            $capacity=filter_var($_POST['capacity']??$room['capacity'],FILTER_VALIDATE_INT);
            if($capacity===false||$capacity<1||$capacity>30) throw new RuntimeException('Bed capacity must be between 1 and 30.');
            $bedCount=(int)query('SELECT COUNT(*) FROM bed_spaces WHERE room_id=?',[$id])->fetchColumn();
            $occupied=(int)query('SELECT COUNT(DISTINCT b.id) FROM bed_spaces b JOIN tenant_assignments a ON a.bed_id=b.id WHERE b.room_id=? AND a.end_date IS NULL',[$id])->fetchColumn();
            if($capacity<$occupied) throw new RuntimeException('Bed capacity cannot be lower than the number of occupied beds.');
            $bedsToRemove=[];
            if($capacity<$bedCount) {
                $removeCount=$bedCount-$capacity;
                foreach(rows('SELECT b.id FROM bed_spaces b WHERE b.room_id=? AND NOT EXISTS(SELECT 1 FROM tenant_assignments a WHERE a.bed_id=b.id) ORDER BY b.id DESC',[$id]) as $candidate) {
                    $bedsToRemove[]=(int)$candidate['id'];
                    if(count($bedsToRemove)===$removeCount) break;
                }
                if(count($bedsToRemove)<$removeCount) throw new RuntimeException('Cannot remove beds with assignment history. Reduce capacity only by unused beds.');
            }
            $hasElectricity=array_key_exists('fixed_electricity',$_POST);$hasWater=array_key_exists('fixed_water',$_POST);
            if($hasElectricity!==$hasWater) throw new RuntimeException('Enter both legacy utility values or neither.');
            $old=one('SELECT number,capacity,rent,status'.($hasElectricity?',fixed_electricity,fixed_water':'').' FROM rooms WHERE id=?',[$id]);
            if($bedsToRemove) foreach($bedsToRemove as $bedId) query('DELETE FROM bed_spaces WHERE id=? AND room_id=?',[$bedId,$id]);
            if($capacity>$bedCount) {
                $nextLabel=1;
                foreach(rows("SELECT label FROM bed_spaces WHERE room_id=?",[$id]) as $existingBed) if(preg_match('/^Bed ([1-9][0-9]*)$/',$existingBed['label'],$match)) $nextLabel=max($nextLabel,(int)$match[1]+1);
                for($i=0;$i<$capacity-$bedCount;$i++) query('INSERT INTO bed_spaces(room_id,label) VALUES(?,?)',[$id,'Bed '.($nextLabel+$i)]);
            }
            if($hasElectricity) {
                query('UPDATE rooms SET number=?,capacity=?,rent=?,status=?,fixed_electricity=?,fixed_water=? WHERE id=?',[$number,$capacity,cents('rent'),$st,cents('fixed_electricity'),cents('fixed_water'),$id]);
                $after=['number'=>$number,'capacity'=>$capacity,'rent'=>cents('rent'),'status'=>$st,'fixed_electricity'=>cents('fixed_electricity'),'fixed_water'=>cents('fixed_water')];
            } else {
                query('UPDATE rooms SET number=?,capacity=?,rent=?,status=? WHERE id=?',[$number,$capacity,cents('rent'),$st,$id]);
                $after=['number'=>$number,'capacity'=>$capacity,'rent'=>cents('rent'),'status'=>$st];
            }
            audit('Updated room settings','rooms',$id,json_encode(['before'=>$old,'after'=>$after])); break;
        case 'room_delete':
            require_role(['admin']); $id=(int)required('room_id');
            $room=one('SELECT number FROM rooms WHERE id=? FOR UPDATE',[$id]);
            if(!$room) throw new RuntimeException('Room not found.');
            if(one('SELECT a.id FROM tenant_assignments a JOIN bed_spaces b ON b.id=a.bed_id WHERE b.room_id=?',[$id])) throw new RuntimeException('This room cannot be removed because it has tenant assignment history.');
            if(one('SELECT id FROM occupancy_scans WHERE room_id=?',[$id]) || one('SELECT id FROM maintenance_requests WHERE room_id=?',[$id])) throw new RuntimeException('This room cannot be removed because it has linked occupancy or maintenance records.');
            query('DELETE FROM bed_spaces WHERE room_id=?',[$id]);
            query('DELETE FROM rooms WHERE id=?',[$id]);
            audit('Removed unused room','rooms',$id,'Room '.$room['number'].' had no tenant assignment history or linked records.'); break;
        case 'tenant':
            require_role(['admin']); $email=account_email(required('email'));
            [$username,$password]=tenant_credentials();
            $room=(int)required('room_id');
            $bed=(int)required('bed_id');
            if(!one('SELECT id FROM rooms WHERE id=? AND status=\'active\' FOR UPDATE',[$room])) throw new RuntimeException('Selected room is no longer active.');
            if(!one("SELECT b.id FROM bed_spaces b WHERE b.id=? AND b.room_id=? AND NOT EXISTS(SELECT 1 FROM tenant_assignments a WHERE a.bed_id=b.id AND a.end_date IS NULL)",[$bed,$room])) throw new RuntimeException('This bed is no longer available in the selected room.');
            $date=date_input('move_in'); if($date>date('Y-m-d')) throw new RuntimeException('Move-in cannot be in the future.');
            $contact=required('contact'); if(!valid_mobile_number($contact)) throw new RuntimeException('Enter a valid 11-digit mobile number starting with 09. Special characters and letters are not allowed.');
            query('INSERT INTO tenants(name,email,contact,move_in) VALUES(?,?,?,?)',[required('name'),$email,$contact,$date]); $id=(int)db()->lastInsertId();
            try { query('INSERT INTO tenant_assignments(tenant_id,bed_id,start_date) VALUES(?,?,?)',[$id,$bed,$date]); }
            catch(PDOException $error) { if(($error->errorInfo[1]??0)===1062) throw new RuntimeException('This bed was just assigned to another tenant. Choose an available bed.'); throw $error; }
            query('INSERT INTO users(username,password_hash,role,name,tenant_id,email,must_change) VALUES(?,?,?,?,?,?,0)',[$username,password_hash($password,PASSWORD_DEFAULT),'tenant',required('name'),$id,$email]);
            audit('Registered tenant, created individual account, and assigned bed','tenants',$id);
            $_SESSION['action_message']='Tenant created. Username: '.$username.'. Share the temporary password securely.'; break;
        case 'tenant_account':
            require_role(['admin']); $id=(int)required('tenant_id');
            $tenant=one("SELECT * FROM tenants WHERE id=? AND status='active'",[$id]);
            if(!$tenant) throw new RuntimeException('Choose an active tenant to create an account.');
            if(one('SELECT id FROM users WHERE tenant_id=?',[$id])) throw new RuntimeException('This tenant already has an account. Use password reset or enable access instead.');
            [$username,$password]=tenant_credentials();
            $email=account_email($tenant['email']);
            query("INSERT INTO users(username,password_hash,role,name,tenant_id,email,must_change) VALUES(?,?,'tenant',?,?,?,0)",[$username,password_hash($password,PASSWORD_DEFAULT),$tenant['name'],$id,$email]);
            audit('Created account for existing tenant','users',(int)db()->lastInsertId(),'Linked tenant #'.$id);
            $_SESSION['action_message']='Tenant login created. Username: '.$username.'. Share the temporary password securely.'; break;
        case 'tenant_update':
            require_role(['admin']); $id=(int)required('tenant_id'); $email=required('email');
            $account=one('SELECT id FROM users WHERE tenant_id=?',[$id]);
            $email=account_email($email,$account?(int)$account['id']:null);
            $contact=required('contact'); if(!valid_mobile_number($contact)) throw new RuntimeException('Enter a valid 11-digit mobile number starting with 09. Special characters and letters are not allowed.');
            query('UPDATE tenants SET name=?,email=?,contact=? WHERE id=?',[required('name'),$email,$contact,$id]);
            query('UPDATE users SET name=?,email=? WHERE tenant_id=?',[required('name'),$email,$id]); audit('Updated tenant details','tenants',$id); break;
        case 'transfer':
            require_role(['admin']); $id=(int)required('tenant_id'); $a=one('SELECT * FROM tenant_assignments WHERE tenant_id=? AND end_date IS NULL',[$id]);
            if(!$a) throw new RuntimeException('No active assignment.');
            $date=date_input('transfer_date'); if($date<$a['start_date']||$date>date('Y-m-d')) throw new RuntimeException('Transfer date must be within the active stay.');
            $bed=(int)required('bed_id');
            if(!one("SELECT b.id FROM bed_spaces b JOIN rooms r ON r.id=b.room_id WHERE b.id=? AND r.status='active' AND NOT EXISTS(SELECT 1 FROM tenant_assignments a WHERE a.bed_id=b.id AND a.end_date IS NULL)",[$bed])) throw new RuntimeException('Selected bed is unavailable.');
            query('UPDATE tenant_assignments SET end_date=? WHERE id=?',[$date,$a['id']]);
            query('INSERT INTO tenant_assignments(tenant_id,bed_id,start_date) VALUES(?,?,?)',[$id,$bed,$date]); audit('Transferred tenant','tenants',$id); break;
        case 'assign_tenant':
            require_role(['admin']); $id=(int)required('tenant_id'); $bed=(int)required('bed_id'); $date=date_input('move_in');
            if(!one("SELECT id FROM tenants WHERE id=? AND status='active'",[$id]) || one('SELECT id FROM tenant_assignments WHERE tenant_id=? AND end_date IS NULL',[$id])) throw new RuntimeException('Choose an active tenant without a bed assignment.');
            if($date>date('Y-m-d')) throw new RuntimeException('Move-in cannot be in the future.');
            $room=(int)($_POST['room_id']??0);
            $availableBed=one("SELECT b.id,b.room_id FROM bed_spaces b JOIN rooms r ON r.id=b.room_id WHERE b.id=? AND r.status='active' AND NOT EXISTS(SELECT 1 FROM tenant_assignments a WHERE a.bed_id=b.id AND a.end_date IS NULL)",[$bed]);
            if(!$availableBed) throw new RuntimeException('This bed is no longer available.');
            if($room && (int)$availableBed['room_id']!==$room) throw new RuntimeException('Choose an available bed from the selected room.');
            query('INSERT INTO tenant_assignments(tenant_id,bed_id,start_date) VALUES(?,?,?)',[$id,$bed,$date]);
            query('UPDATE tenants SET move_in=? WHERE id=?',[$date,$id]); audit('Assigned room to registered tenant','tenants',$id); break;
        case 'moveout':
            require_role(['admin']); throw new RuntimeException('Use Move Out to confirm the move-out, settle all bills, and record the full security deposit refund.');
        case 'bill':
            require_role(['admin']);
            $statementId=create_statement((int)required('tenant_id'),period_input(),date_input('cutoff'),date_input('due_date'),cents('rent'),cents('discount'),cents('adjustment',true),(string)($_POST['discount_reason']??''),trim($_POST['adjustment_reason']??'')); $return='statement&id='.$statementId; break;
        case 'adjust_bill':
            require_role(['admin']); $id=(int)required('billing_id'); $b=bill($id);
            if(!$b || $b['carried_to']) throw new RuntimeException('Carried statements cannot be adjusted; adjust the current statement.');
            $type=required('type'); if(!in_array($type,['discount','adjustment'],true)) throw new RuntimeException('Invalid adjustment type.');
            $amount=cents('amount',$type==='adjustment'); if(!$amount) throw new RuntimeException('Adjustment cannot be zero.');
            $delta=$type==='discount'?-$amount:$amount;
            if($b['total_due']+$delta<(int)$b['paid']+(int)($b['deposit_credit']??0)+(int)($b['advance_credit']??0)) throw new RuntimeException('The revised total cannot be less than payments and credits already applied.');
            query('INSERT INTO billing_adjustments(billing_id,type,amount,reason,created_by) VALUES(?,?,?,?,?)',[$id,$type,$amount,required('reason'),$u['id']]);
            query('UPDATE billing SET total_due=total_due+? WHERE id=?',[$delta,$id]);
            notify((int)$b['tenant_id'],$id,'billing','Billing statement updated','Your revised total is '.money($b['total_due']+$delta).'. Reason: '.required('reason'));
            audit('Adjusted billing statement','billing',$id,required('reason')); break;
        case 'payment':
            require_role(['admin','staff']); $key=required('idempotency_key'); if(one('SELECT id FROM payments WHERE idempotency_key=?',[$key])) break;
            $id=(int)required('billing_id'); $b=bill($id); $amt=cents('amount');
            if(!$b||$b['carried_to']||$amt<=0||$amt>balance($b)) throw new RuntimeException('Payment must be positive and no greater than the current bill balance.');
            $method=required('method');
            $ref=trim($_POST['reference']??'');
            if($u['role']==='admin') {
                if($method!=='GCash') throw new RuntimeException('Admin manual payment records must be GCash.');
                if(empty($_POST['verified'])) throw new RuntimeException('Confirm that you verified receipt of the GCash funds.');
                if(!valid_gcash_reference(required('reference'))) throw new RuntimeException('Enter a GCash reference number containing digits only, up to 13 digits.');
                if(pending_amount($id)>0) throw new RuntimeException('This statement has a pending GCash submission. Review it before recording another GCash payment.');
                if(one("SELECT id FROM payment_submissions WHERE reference=? AND status IN ('pending','approved')",[$ref])) throw new RuntimeException('This GCash reference is already submitted or recorded. Review the existing submission instead.');
                if(one("SELECT id FROM payments WHERE method='GCash' AND reference=?",[$ref])) throw new RuntimeException('This GCash reference has already been recorded.');
            } elseif($method!=='Cash') {
                throw new RuntimeException('Manual payment records can only be Cash.');
            }
            if(strpos($ref,'INITIAL-ADVANCE:')===0) throw new RuntimeException('Use the separate 1 Month Advance action to record an initial rent advance.');
            $date=date_input('payment_date'); if($date>date('Y-m-d')) throw new RuntimeException('Payment date cannot be in the future.');
            if($u['role']==='staff' && $ref!=='' && one("SELECT id FROM payments WHERE reference=?",[$ref])) throw new RuntimeException('This payment reference has already been recorded.');
            if($u['role']==='staff' && $ref!=='' && one("SELECT id FROM payment_submissions WHERE reference=? AND status='pending'",[$ref])) throw new RuntimeException('This reference is pending verification. Review the existing submission instead of recording it twice.');
            query('INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(?,?,?,?,?,?,?,?,?,?)',[$id,$b['tenant_id'],$amt,$method,required('payer'),$date,$ref,$u['id'],$key,balance($b)-$amt]); $pid=(int)db()->lastInsertId();
            notify((int)$b['tenant_id'],$id,'receipt','Payment receipt AD-'.str_pad((string)$pid,6,'0',STR_PAD_LEFT),'Payment received: '.money($amt).' via '.$method.'. Remaining balance: '.money(balance($b)-$amt).'.'.($ref!==''?' Reference: '.$ref.'.':''));
            audit('Recorded payment and generated receipt','payments',$pid,$method==='GCash'?'Admin confirmed GCash funds were received; reference '.$ref.'.':'Cash payment recorded.');
            $return='receipt&id='.$pid; break;
        case 'deposit':
            require_role(['admin']);
            process_security_deposit_record((int)required('tenant_id'),cents('amount'),date_input('received_date'));
            break;
        case 'edit_deposit':
            require_role(['admin']); $depositId=(int)required('deposit_id');
            $deposit=one('SELECT * FROM deposits WHERE id=?',[$depositId]);
            if(!$deposit) throw new RuntimeException('Security deposit not found.');
            if($deposit['applied_billing_id']!==null || $deposit['refunded_date']!==null) throw new RuntimeException('Applied or refunded security deposits cannot be edited.');
            $amt=cents('amount'); if($amt<=0) throw new RuntimeException('Deposit must be positive.');
            $date=date_input('received_date'); if($date>date('Y-m-d')) throw new RuntimeException('Deposit date cannot be in the future.');
            query('UPDATE deposits SET amount=?,received_date=? WHERE id=?',[$amt,$date,$depositId]);
            audit('Edited security deposit','deposits',$depositId,'Amount '.$amt.'; received '.$date.'.');
            break;
        case 'refund':
            require_role(['admin']); throw new RuntimeException('Security deposit refunds are recorded when an Admin confirms an approved move-out after all final statements are fully paid.');
        case 'staff':
            require_role(['admin']); $pw=required('temporary_password'); if(strlen($pw)<10 || strlen($pw)>72) throw new RuntimeException('Password must have at least 10 and at most 72 bytes.');
            $username=required('username'); if(!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{2,49}$/',$username) || one('SELECT id FROM users WHERE username=?',[$username])) throw new RuntimeException('Enter a valid, unused username.');
            $email=account_email(required('email')); $role=(string)($_POST['role']??'staff');
            if(!in_array($role,['admin','staff'],true)) throw new RuntimeException('Choose a Landlady or Staff account role.');
            query('INSERT INTO users(username,password_hash,role,name,email) VALUES(?,?,?,?,?)',[$username,password_hash($pw,PASSWORD_DEFAULT),$role,required('name'),$email]); audit('Created '.$role.' account','users',(int)db()->lastInsertId()); break;
        case 'account_email':
            require_role(['admin']); $id=(int)required('user_id'); $account=one('SELECT id,role,tenant_id FROM users WHERE id=?',[$id]);
            if(!$account) throw new RuntimeException('Account not found.');
            $email=account_email(required('email'),$id);
            query('UPDATE users SET email=? WHERE id=?',[$email,$id]);
            if($account['role']==='tenant') query('UPDATE tenants SET email=? WHERE id=?',[$email,$account['tenant_id']]);
            audit('Updated account email','users',$id); break;
        case 'account_username':
            require_role(['admin']); $id=(int)required('user_id');
            if(!one('SELECT id FROM users WHERE id=?',[$id])) throw new RuntimeException('Account not found.');
            $username=trim(required('username'));
            if(!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{2,49}$/',$username)) throw new RuntimeException('Username must be 3–50 characters using letters, numbers, dots, underscores, or hyphens.');
            if(one('SELECT id FROM users WHERE username=? AND id<>?',[$username,$id])) throw new RuntimeException('That username is already taken. Choose another username.');
            query('UPDATE users SET username=? WHERE id=?',[$username,$id]);
            audit('Updated account username','users',$id); break;
        case 'toggle_user':
            require_role(['admin']); $id=(int)required('user_id'); if($id===$u['id']) throw new RuntimeException('You cannot disable your own account.');
            query('UPDATE users SET active=1-active WHERE id=?',[$id]); audit('Changed account access','users',$id); break;
        case 'reset_password':
            require_role(['admin']); $id=(int)required('user_id'); if($id===$u['id']) throw new RuntimeException('Use your account page to change your own password.');
            $pw=required('temporary_password'); if(strlen($pw)<10 || strlen($pw)>72) throw new RuntimeException('Password must have at least 10 and at most 72 bytes.');
            $account=one('SELECT role FROM users WHERE id=?',[$id]);
            if(!$account) throw new RuntimeException('Account not found.');
            $mustChange=$account['role']==='tenant'?0:1;
            query('UPDATE users SET password_hash=?,must_change=? WHERE id=?',[password_hash($pw,PASSWORD_DEFAULT),$mustChange,$id]); audit('Reset account password','users',$id); break;
        case 'reminders':
            require_role(['admin']);
            queue_due_reminders();
            audit('Prepared due-date reminders'); break;
        case 'send_mail':
            require_role(['admin']); db()->commit(); require_once __DIR__.'/mailer.php'; $counts=send_notifications(); flash($counts); redirect('notifications');
        default:
            if(!feature_action($action,$u)) throw new RuntimeException('Unknown action.');
            if(isset($_SESSION['action_return'])) { $return=(string)$_SESSION['action_return']; unset($_SESSION['action_return']); }
        }
        if($action==='submit_payment') $return='payments';
        db()->commit();
        if($action==='password') {
            unset($_SESSION['password_prompt_pending']);
            remember_password_prompt_dismissal((int)$u['id']);
        }
        flash($_SESSION['action_message']??'Saved successfully.'); unset($_SESSION['action_message']);
        if($action==='batch_billing') { header('Location: index.php?page=batch&period='.rawurlencode((string)$_POST['period'])); exit; }
        if(preg_match('/^(receipt|statement)&id=(\d+)$/',$return,$target)) { header('Location: index.php?page='.$target[1].'&id='.(int)$target[2]); exit; }
        redirect($return);
    } catch(Throwable $ex) {
        if(db()->inTransaction()) db()->rollBack();
        if(isset($GLOBALS['new_payment_proof']) && is_file($GLOBALS['new_payment_proof'])) unlink($GLOBALS['new_payment_proof']);
        if($ex instanceof PDOException) {
            $driverCode=(int)($ex->errorInfo[1]??0);
            $duplicateKey='';
            if($driverCode===1062 && preg_match("/for key ['`](?<key>[^'`]+)['`]/",(string)($ex->errorInfo[2]??''),$matches)) {
                $duplicateKey='; duplicate key '.preg_replace('/[^A-Za-z0-9_.-]/','',$matches['key']);
            }
            error_log('Database action failed (SQLSTATE '.$ex->getCode().', driver code '.$driverCode.$duplicateKey.').');
        }
        $msg=$ex instanceof PDOException ? (($ex->errorInfo[1]??0)===1062?'That account, room, billing period, reference, or assignment already exists.':'Database operation failed. No changes were saved.') : $ex->getMessage();
        flash($msg,'error'); redirect($action==='login'?'login':$return);
    }
}
