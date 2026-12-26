<?php
if(PHP_SAPI!=='cli') exit;
$name='angelinas_test_'.bin2hex(random_bytes(6));putenv('DORMITORY_DB_NAME='.$name);
$db=null;
try {
    require dirname(__DIR__).'/database/setup.php';
    require dirname(__DIR__).'/app/utilities.php';
    require dirname(__DIR__).'/app/features.php';
    require dirname(__DIR__).'/app/departure.php';
    require dirname(__DIR__).'/app/move_out_requests.php';
    require dirname(__DIR__).'/app/qr_management.php';
    require dirname(__DIR__).'/app/views.php';
    $_SESSION=['uid'=>1];
    $check=function(bool $ok,string $message):void {if(!$ok)throw new RuntimeException($message);};
    $bed=one("SELECT bs.id,r.rent FROM bed_spaces bs JOIN rooms r ON r.id=bs.room_id WHERE r.status='active' AND r.rent>0 AND NOT EXISTS(SELECT 1 FROM tenant_assignments a WHERE a.bed_id=bs.id AND a.end_date IS NULL) ORDER BY bs.id LIMIT 1");
    $check((bool)$bed,'The test database needs an available bed in an active room.');
    query('INSERT INTO tenants(name,email,contact,move_in) VALUES(?,?,?,?)',['January Advance Tenant','january-advance@example.test','09170000000','2025-12-20']);
    $tenantId=(int)db()->lastInsertId();
    query('INSERT INTO tenant_assignments(tenant_id,bed_id,start_date) VALUES(?,?,?)',[$tenantId,$bed['id'],'2025-12-20']);
    $assignmentId=(int)db()->lastInsertId();
    $rent=(int)$bed['rent'];$discount=60000;$due=$rent-$discount;
    query('INSERT INTO billing(tenant_id,assignment_id,period,cutoff,due_date,rent,electricity,water,previous_balance,total_due,created_by) VALUES(?,?,?,?,?,?,0,0,0,?,1)',[$tenantId,$assignmentId,'2026-01','2026-01-15','2026-01-30',$rent,$due]);
    $billId=(int)db()->lastInsertId();
    query("INSERT INTO utility_charges(billing_id,type,amount) VALUES(?,'electricity',0),(?,'water',0)",[$billId,$billId]);
    query("INSERT INTO billing_adjustments(billing_id,type,amount,reason,created_by) VALUES(?,'discount',?,'Test January discount',1)",[$billId,$discount]);
    query("INSERT INTO billing_utility_waivers(billing_id,tenant_id,period,original_electricity,original_water,waived_amount,status,reason,review_required,applied_by) VALUES(?,?,'2026-01',18700,0,18700,'WAIVED','Test first-month waiver',0,1)",[$billId,$tenantId]);
    query('INSERT INTO deposits(tenant_id,amount,received_date,recorded_by) VALUES(?,?,?,1)',[$tenantId,$rent,'2025-12-20']);
    $depositBefore=one('SELECT * FROM deposits WHERE tenant_id=?',[$tenantId]);

    ob_start();deposits_view(['role'=>'admin']);$before=ob_get_clean();
    $check(strpos($before,'January Advance Tenant')!==false&&strpos($before,'Record and apply advance')!==false,'The January advance section should list existing tenants with an overdue January balance.');
    $check(strpos($before,'name="amount" value="'.number_format($rent/100,2,'.','').'"')!==false,'The advance form should default to the exact monthly room rent.');
    $check(strpos($before,'type="date" name="payment_date" value=""')!==false,'The user must enter the actual date received instead of inheriting a guessed date.');

    $invalidRejected=false;db()->beginTransaction();
    try {
        process_january_advance_application($billId,$rent-1,'January Advance Tenant','2025-12-20');
        db()->commit();
    } catch(RuntimeException $error) {
        db()->rollBack();$invalidRejected=strpos($error->getMessage(),'must equal the tenant')!==false;
    }
    $check($invalidRejected,'The action must reject an advance amount that does not equal one month of rent.');

    $_POST=['billing_id'=>(string)$billId,'amount'=>number_format($rent/100,2,'.',''),'payer'=>'January Advance Tenant','payment_date'=>'2025-12-20'];
    db()->beginTransaction();
    $handled=feature_action('january_advance',['id'=>1,'role'=>'admin']);
    db()->commit();
    $check($handled&&($_SESSION['action_return']??'')==='deposits','The January advance action should return to Initial Payments.');
    $payment=one("SELECT * FROM payments WHERE billing_id=? AND reference='INITIAL-ADVANCE:2026-01'",[$billId]);
    $application=one('SELECT * FROM advance_applications WHERE billing_id=? AND voided_at IS NULL',[$billId]);
    $updatedBill=bill($billId);
    $check($payment&&(int)$payment['amount']===$rent&&$payment['method']==='Cash'&&$payment['payment_date']==='2025-12-20','The original cash advance receipt should preserve the entered amount and actual collection date.');
    $check($application&&(int)$application['amount']===$due&&(int)$updatedBill['advance_credit']===$due,'Only the outstanding January balance should be applied; the rent-minus-discount remainder stays available.');
    $check(balance($updatedBill)===0&&(int)$updatedBill['paid']===0,'The advance should clear the January balance without being counted as an ordinary bill payment.');
    $check(one('SELECT * FROM deposits WHERE tenant_id=?',[$tenantId])===$depositBefore,'Recording an advance must not modify the separate Security Deposit.');
    $collection=(int)one("SELECT COALESCE(SUM(amount),0) amount FROM payments WHERE payment_date='2025-12-20' AND voided_at IS NULL AND method<>'Deposit'")['amount'];
    $check($collection===$rent,'The advance receipt must be counted once by its real collection date; its application is not another cash collection.');

    ob_start();deposits_view(['role'=>'admin']);$after=ob_get_clean();
    $check(strpos($after,'PARTIALLY APPLIED')!==false&&strpos($after,money($rent-$due))!==false,'Advance history should show the remaining amount after the January application.');
    $check(strpos($after,'name="action" value="january_advance"')===false,'A tenant with a recorded advance must no longer have an application form.');

    $duplicateRejected=false;db()->beginTransaction();
    try {
        process_january_advance_application($billId,$rent,'January Advance Tenant','2025-12-20');
        db()->commit();
    } catch(RuntimeException $error) {
        db()->rollBack();$duplicateRejected=strpos($error->getMessage(),'already exists')!==false;
    }
    $check($duplicateRejected&&(int)one('SELECT COUNT(*) count FROM payments WHERE billing_id=? AND reference=?',[$billId,'INITIAL-ADVANCE:2026-01'])['count']===1,'Duplicate advance applications must not create another receipt or credit.');

    $linkedBillingPeriod='2026-02';
    query('INSERT INTO billing(tenant_id,assignment_id,period,cutoff,due_date,rent,electricity,water,previous_balance,total_due,created_by) VALUES(?,?,?,?,?,?,0,0,0,?,1)',[$tenantId,$assignmentId,$linkedBillingPeriod,'2026-02-15','2026-02-28',$rent,$due]);
    $linkedBillId=(int)db()->lastInsertId();
    $linkedPaymentAmount=$due+20000;
    query('INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(?,?,?,\'GCash\',?,?,?,?,?,0)',[$linkedBillId,$tenantId,$linkedPaymentAmount,'January Advance Tenant','2026-01-30','TEST-GCASH-ADVANCE-42',1,'gcash-advance-'.$tenantId]);
    $linkedPaymentId=(int)db()->lastInsertId();
    query('INSERT INTO advance_applications(advance_payment_id,tenant_id,billing_id,amount,applied_by) VALUES(?,?,?,?,1)',[$linkedPaymentId,$tenantId,$linkedBillId,$due]);
    query('UPDATE billing SET advance_credit=? WHERE id=?',[$due,$linkedBillId]);
    $linkedAdvance=initial_advance_payment_for_period($tenantId,$linkedBillingPeriod);
    $linkedBill=bill($linkedBillId);
    $linkedPayment=one('SELECT * FROM payments WHERE id=?',[$linkedPaymentId]);
    $check($linkedAdvance&&(int)$linkedAdvance['application_id']>0&&initial_advance_payment_for_bill($linkedBillId),'An existing GCash receipt with an active advance application must be recognized as an advance.');
    $check($linkedBill&&(int)$linkedBill['paid']===0&&balance($linkedBill)===0,'An advance-linked GCash receipt must not be double-counted as both payment and advance credit.');
    $check($linkedPayment['reference']==='TEST-GCASH-ADVANCE-42'&&(int)$linkedPayment['amount']===$linkedPaymentAmount,'Reclassifying an advance must preserve its original GCash transaction reference and received amount.');
    $history=(int)one('SELECT COUNT(*) count FROM payments WHERE id=? AND voided_at IS NULL',[$linkedPaymentId])['count'];
    $check($history===1,'An advance application must retain the original GCash collection as one payment transaction.');
    ob_start();deposits_view(['role'=>'admin']);$linkedHistory=ob_get_clean();
    $check(strpos($linkedHistory,'TEST-GCASH-ADVANCE-42')!==false&&strpos($linkedHistory,'PARTIALLY APPLIED')!==false,'Advance history should include linked GCash receipts and show the unused partial amount.');
    $listedPayment=payment_rows(['role'=>'tenant','tenant_id'=>$tenantId]);
    $listedAdvance=array_values(array_filter($listedPayment,fn($row)=>(int)$row['id']===$linkedPaymentId));
    $check(isset($listedAdvance[0])&&(int)$listedAdvance[0]['advance_application_recorded']===1,'Tenant payment history should identify a GCash receipt linked to an advance application.');
    echo "PASS: existing-tenant January advances require verified entry details, apply only the open bill balance, preserve deposits, and avoid duplicate collection credits.\n";
} finally {
    if(function_exists('db')) {$appDb=db();if($appDb->inTransaction())$appDb->rollBack();}
    if($db instanceof PDO) {if($db->inTransaction())$db->rollBack();$db->exec('DROP DATABASE `'.$name.'`');}
}
