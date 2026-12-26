<?php
// Standalone disposable database: move-out request approval and scheduled processing.
if(PHP_SAPI!=='cli') exit;
$name='angelinas_test_'.bin2hex(random_bytes(6));putenv('DORMITORY_DB_NAME='.$name);
try {
    require dirname(__DIR__).'/database/setup.php';
    require dirname(__DIR__).'/app/utilities.php';
    require dirname(__DIR__).'/app/features.php';
    require dirname(__DIR__).'/app/departure.php';
    require dirname(__DIR__).'/app/move_out_requests.php';
    require dirname(__DIR__).'/app/views.php';
    require dirname(__DIR__).'/app/operations_views.php';
    $_SESSION=['uid'=>1];
    $check=function(bool $ok,string $message):void {if(!$ok)throw new RuntimeException($message);};
    $today=date('Y-m-d');$moveIn=(new DateTimeImmutable('first day of this month'))->format('Y-m-d');
    $period=(new DateTimeImmutable('now'))->format('Y-m');$futurePeriod=(new DateTimeImmutable('first day of next month'))->format('Y-m');
    $periodStart=new DateTimeImmutable($period.'-01');$periodEnd=$periodStart->modify('last day of this month');
    query('INSERT INTO tenants(name,email,contact,move_in) VALUES(?,?,?,?)',['Move Req','req@example.test','09170000000',$moveIn]);$tenant=(int)db()->lastInsertId();
    query('INSERT INTO tenant_assignments(tenant_id,bed_id,start_date) VALUES(?,?,?)',[$tenant,1,$moveIn]);
    query('INSERT INTO deposits(tenant_id,amount,received_date,recorded_by) VALUES(?,?,?,1)',[$tenant,100000,$moveIn]);
    query('INSERT INTO billing(tenant_id,assignment_id,period,cutoff,due_date,rent,electricity,water,previous_balance,total_due,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,1)',[$tenant,1,$period,$periodStart->format('Y-m-d'),$periodEnd->format('Y-m-d'),310000,20000,10000,0,340000]);
    $billId=(int)db()->lastInsertId();
    query("INSERT INTO utility_charges(billing_id,type,amount) VALUES(?, 'water', ?), (?, 'electricity', ?)",[$billId,10000,$billId,20000]);
    query("INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(?,?,?,'Cash',?,?,?,?,?,?)",[$billId,$tenant,310000,'Move Req',$today,'moveout-rent-payment',1,'moveout-rent-paid',30000]);
    // Submit request as tenant user context
    query("INSERT INTO users(username,password_hash,role,name,tenant_id,email,must_change) VALUES('reqtenant','x','tenant','Move Req',?, 'req@example.test',0)",[$tenant]);
    $tenantUserId=(int)db()->lastInsertId();
    $_SESSION=['uid'=>$tenantUserId];
    $_GET=['id'=>$billId];
    ob_start();professional_statement(user());$statementView=ob_get_clean();
    $check(strpos($statementView,'Move-Out Request / Status')!==false && strpos($statementView,'href="?page=departure"')!==false,'The tenant statement should link to the move-out request and status page.');
    $_GET=[];
    query("INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(?,?,?,'Cash',?,?,?,?,?,?)",[$billId,$tenant,30000,'Move Req',$today,'moveout-utilities-payment',1,'moveout-utilities-paid',0]);
    $_POST=['requested_move_out_date'=>$today,'tenant_note'=>'test'];
    db()->beginTransaction();query("SELECT value FROM settings WHERE `key`='seeded' FOR UPDATE"); move_out_request_submit(user()); db()->commit();
    $req=one('SELECT * FROM move_out_requests WHERE tenant_id=?',[$tenant]);
    $check($req && $req['status']==='pending' && $req['covered_month']===null,'Request should be pending without a designated covered month.');
    // Approve as admin
    $_SESSION=['uid'=>1];
    $_POST=['request_id'=>$req['id'],'decision'=>'approved','approved_move_out_date'=>$today,'admin_note'=>'ok'];
    db()->beginTransaction();query("SELECT value FROM settings WHERE `key`='seeded' FOR UPDATE"); move_out_request_review(user()); db()->commit();
    $req=one('SELECT * FROM move_out_requests WHERE id=?',[$req['id']]);
    $check($req['status']==='approved','Request should be approved.');
    $check(one('SELECT status FROM tenants WHERE id=?',[$tenant])['status']==='active','Tenant must remain active after approval.');
    $check(one('SELECT end_date FROM tenant_assignments WHERE tenant_id=? AND end_date IS NULL',[$tenant])!==null,'Assignment must remain active after approval.');
    $_GET=[];
    query('UPDATE move_out_requests SET covered_month=? WHERE id=?',[$futurePeriod,$req['id']]);
    $req=one('SELECT * FROM move_out_requests WHERE id=?',[$req['id']]);
    $check($req['covered_month']===$futurePeriod,'Legacy approved requests may retain a covered month but must not depend on it.');
    $check(one('SELECT id FROM billing WHERE tenant_id=? AND period=?',[$tenant,$futurePeriod])===null,'No future-month statement should be required for move-out.');
    $billBefore=bill($billId);
    ob_start(); admin_move_out_view(user()); $dueView=ob_get_clean();
    $check(strpos($dueView,'name="action" value="finalize_move_out_request"')!==false && strpos($dueView,'Confirm Move-Out &amp; Refund Deposit')!==false,'The Admin view should show the combined move-out and refund button without requiring a future covered-month bill or utility snapshot.');
    query('INSERT INTO billing(tenant_id,assignment_id,period,cutoff,due_date,rent,electricity,water,previous_balance,total_due,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,1)',[$tenant,1,$futurePeriod,(new DateTimeImmutable('first day of next month'))->format('Y-m-d'),(new DateTimeImmutable('last day of next month'))->format('Y-m-d'),0,0,10000,0,10000]);
    $futureBillId=(int)db()->lastInsertId();
    query("INSERT INTO utility_charges(billing_id,type,amount) VALUES(?, 'water', ?)",[$futureBillId,10000]);
    ob_start(); admin_move_out_view(user()); $unpaidView=ob_get_clean();
    $check(strpos($unpaidView,'name="action" value="finalize_move_out_request"')===false && strpos($unpaidView,'Unpaid bill(s)')!==false,'The Admin view should still block move-out while any recorded bill remains unpaid.');
    query("INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(?,?,?,'Cash',?,?,?,?,?,?)",[$futureBillId,$tenant,10000,'Move Req',$today,'moveout-future-utility-payment',1,'moveout-future-utility-paid',0]);
    ob_start(); admin_move_out_view(user()); $paidView=ob_get_clean();
    $check(strpos($paidView,'name="action" value="finalize_move_out_request"')!==false,'The move-out button should return after all recorded bills are paid.');
    query('UPDATE move_out_requests SET approved_move_out_date=? WHERE id=?',[(new DateTimeImmutable('tomorrow'))->format('Y-m-d'),$req['id']]);
    ob_start(); admin_move_out_view(user()); $futureView=ob_get_clean();
    $check(strpos($futureView,'name="action" value="finalize_move_out_request"')===false,'The Admin view must not show an active finalize button before the approved date.');
    $_POST=['request_id'=>$req['id']];
    $blocked=false;
    db()->beginTransaction();
    try {
        move_out_request_finalize(user());
    } catch(RuntimeException $error) {
        $blocked=strpos($error->getMessage(),'only on or after the approved move-out date')!==false;
        db()->rollBack();
    }
    $check($blocked,'Move-out finalization must be blocked before the approved date.');
    $check(one('SELECT status FROM move_out_requests WHERE id=?',[$req['id']])['status']==='approved','An early finalization attempt must leave the request approved.');
    query('UPDATE move_out_requests SET approved_move_out_date=? WHERE id=?',[$today,$req['id']]);
    db()->beginTransaction();
    move_out_request_finalize(user());
    db()->commit();
    $req=one('SELECT * FROM move_out_requests WHERE id=?',[$req['id']]);
    $check($req['status']==='completed','Request should be completed.');
    $t=one('SELECT status,move_out,final_covered_period FROM tenants WHERE id=?',[$tenant]);
    $check($t['status']==='moved_out' && $t['move_out']===$today && $t['final_covered_period']===null,'Tenant should be moved out without a designated covered month.');
    $check(one('SELECT id FROM tenant_assignments WHERE tenant_id=? AND end_date IS NULL',[$tenant])===null,'Bed should be released.');
    $dep=one('SELECT applied_billing_id,applied_amount,refund_amount,refunded_date,deduction_reason FROM deposits WHERE tenant_id=?',[$tenant]);
    $check($dep['applied_billing_id']===null && (int)$dep['applied_amount']===0 && (int)$dep['refund_amount']===100000 && $dep['refunded_date']===$today,'The full deposit should be refunded with its date recorded, without applying it to utilities.');
    $finalBill=bill($billId);
    $check((int)$finalBill['deposit_credit']===0 && (int)$finalBill['total_due']===(int)$billBefore['total_due'] && (int)$finalBill['paid']===(int)$billBefore['paid'] && balance($finalBill)===0,'Finalization must preserve the paid statement and never apply the refunded deposit to it.');
    query('INSERT INTO tenants(name,email,contact,move_in) VALUES(?,?,?,?)',['Later Deposit','later-deposit@example.test','09170000001',$moveIn]);$laterTenant=(int)db()->lastInsertId();
    query('INSERT INTO deposits(tenant_id,amount,received_date,recorded_by) VALUES(?,?,?,1)',[$laterTenant,50000,$today]);
    ob_start();deposits_view(user());$depositView=ob_get_clean();
    $check(strpos($depositView,'ALREADY REFUNDED')!==false && strpos($depositView,$today)!==false,'The Security Deposit register should show the refunded status and date.');
    $refundedTenantPosition=strpos($depositView,'Move Req</td>');$laterTenantPosition=strpos($depositView,'Later Deposit</td>');
    $check($refundedTenantPosition!==false && $laterTenantPosition!==false && $refundedTenantPosition<$laterTenantPosition,'Refunded deposit records should appear before newer held deposits.');
    $_SESSION=['uid'=>$tenantUserId];
    ob_start();tenant_move_out_view(user());$tenantView=ob_get_clean();
    $check(strpos($tenantView,'Already refunded on '.$today)!==false && strpos($tenantView,$today)!==false,'The tenant move-out page should show the refund date.');
    echo "PASS: Admin confirms the due move-out only after bills are paid, records the full deposit refund date, and releases the bed.\n";
} finally {
    if(function_exists('db')) {$appDb=db();if($appDb->inTransaction())$appDb->rollBack();}
    if(isset($db)) {if($db->inTransaction())$db->rollBack();$db->exec('DROP DATABASE `'.$name.'`');}
}
