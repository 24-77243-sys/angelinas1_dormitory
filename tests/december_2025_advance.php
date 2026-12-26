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
    require dirname(__DIR__).'/app/feature_views.php';
    require dirname(__DIR__).'/app/operations_views.php';
    $_SESSION=['uid'=>1];
    $check=function(bool $ok,string $message):void {if(!$ok)throw new RuntimeException($message);};
    $bed=one("SELECT bs.id,r.rent,r.number FROM bed_spaces bs JOIN rooms r ON r.id=bs.room_id
        WHERE r.status='active' AND r.rent>0
        AND NOT EXISTS(SELECT 1 FROM tenant_assignments a WHERE a.bed_id=bs.id AND a.end_date IS NULL)
        ORDER BY bs.id LIMIT 1");
    $check((bool)$bed,'The test database needs an available bed in an active room.');
    $moveIn='2025-11-20';$rent=(int)$bed['rent'];
    query('INSERT INTO tenants(name,email,contact,move_in) VALUES(?,?,?,?)',['December Advance Tenant','december-advance@example.test','09170000000',$moveIn]);
    $tenantId=(int)db()->lastInsertId();
    query('INSERT INTO tenant_assignments(tenant_id,bed_id,start_date) VALUES(?,?,?)',[$tenantId,$bed['id'],$moveIn]);
    $assignmentId=(int)db()->lastInsertId();
    query('INSERT INTO billing(tenant_id,assignment_id,period,cutoff,due_date,rent,electricity,water,previous_balance,total_due,created_by) VALUES(?,?,?,?,?,?,0,0,0,?,1)',[$tenantId,$assignmentId,'2026-02','2026-02-15','2026-02-28',$rent,$rent]);
    $februaryId=(int)db()->lastInsertId();
    query("INSERT INTO utility_charges(billing_id,type,amount) VALUES(?,'electricity',0),(?,'water',0)",[$februaryId,$februaryId]);
    query("INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(NULL,?,?,'Cash',?,?, 'ADVANCE-RECEIPT:1M',?,?,NULL)",[$tenantId,$rent,'December Advance Tenant',$moveIn,1,'december-advance-'.$tenantId]);
    $paymentId=(int)db()->lastInsertId();
    query('INSERT INTO deposits(tenant_id,amount,received_date,recorded_by) VALUES(?,?,?,1)',[$tenantId,$rent,$moveIn]);
    $depositBefore=one('SELECT * FROM deposits WHERE tenant_id=?',[$tenantId]);
    $februaryBefore=one('SELECT * FROM billing WHERE id=?',[$februaryId]);

    $preview=december_2025_advance_preview();
    $check(count($preview)===1&&$preview[0]['status']==='ready'&&(int)$preview[0]['rent']===$rent&&(int)$preview[0]['advance']===$rent,'The preview should identify the exact verified December first-period advance.');
    $_POST=[];
    db()->beginTransaction();
    $handled=feature_action('apply_december_2025_advances',['id'=>1,'role'=>'admin']);
    db()->commit();
    $check($handled&&($_SESSION['action_return']??'')==='deposits','The apply action should return to Initial Payments.');
    $bill=one('SELECT * FROM billing WHERE tenant_id=? AND period=?',[$tenantId,'2025-12']);
    $check((bool)$bill,'The action should create the December 2025 statement.');
    $billId=(int)$bill['id'];
    $payment=one('SELECT * FROM payments WHERE id=?',[$paymentId]);
    $application=one('SELECT * FROM advance_applications WHERE advance_payment_id=? AND voided_at IS NULL',[$paymentId]);
    $statement=bill($billId);
    $check((int)$bill['rent']===$rent&&(int)$bill['total_due']===$rent&&(int)$bill['electricity']===0&&(int)$bill['water']===0&&(int)$bill['previous_balance']===0,'The December statement must charge rent only and set utilities to zero.');
    $charges=rows('SELECT type,amount FROM utility_charges WHERE billing_id=? ORDER BY type',[$billId]);
    $chargeAmounts=[];foreach($charges as $charge)$chargeAmounts[$charge['type']]=(int)$charge['amount'];
    $check(count($charges)===2&&($chargeAmounts['electricity']??null)===0&&($chargeAmounts['water']??null)===0,'Both utility ledger entries must be zero.');
    $check($application&&(int)$application['amount']===$rent&&(int)$statement['advance_credit']===$rent&&balance($statement)===0&&status($statement)==='paid'&&(int)$statement['paid']===0,'The existing advance must fully pay rent without being counted as a second cash payment.');
    $check((int)$payment['billing_id']===$billId&&$payment['reference']==='INITIAL-ADVANCE:2025-12'&&$payment['payment_date']===$moveIn&&(int)$payment['amount']===$rent&&$payment['method']==='Cash','The original receipt must be linked to December without changing its collection date or amount.');
    $check(one('SELECT * FROM deposits WHERE tenant_id=?',[$tenantId])===$depositBefore,'Applying the advance must not change the separate Security Deposit.');
    $check(one('SELECT * FROM billing WHERE id=?',[$februaryId])===$februaryBefore,'The retained February statement must remain unchanged.');
    $check((int)one('SELECT COUNT(*) count FROM payments WHERE tenant_id=? AND voided_at IS NULL',[$tenantId])['count']===1,'Applying the advance must not create another payment transaction.');
    $check((int)one('SELECT COUNT(*) count FROM billing_utility_waivers WHERE billing_id=?',[$billId])['count']===0,'Zero utilities should not be misrepresented as a waived billed amount.');

    ob_start();deposits_view(['role'=>'admin']);$history=ob_get_clean();
    $receipt='AD-'.str_pad((string)$paymentId,6,'0',STR_PAD_LEFT);
    $statementReference='AD-B'.str_pad((string)$billId,5,'0',STR_PAD_LEFT);
    $check(strpos($history,'December 2025 first billing period')!==false&&strpos($history,'USED / APPLIED')!==false&&strpos($history,$receipt)!==false&&strpos($history,$statementReference)!==false,'Advance history should show the advance as used and link its original receipt and December statement.');
    $_GET=['id'=>$billId];
    ob_start();professional_statement(['role'=>'admin']);$statementHtml=ob_get_clean();
    $check(strpos($statementHtml,'Billing period: 2025-12')!==false&&strpos($statementHtml,'1 Month Advance applied to rent')!==false&&strpos($statementHtml,'Application status')!==false&&strpos($statementHtml,'Paid')!==false,'The statement should display the applied advance and paid status.');
    $_GET=[];

    $rerunPreview=december_2025_advance_preview();
    $check(count($rerunPreview)===1&&$rerunPreview[0]['status']==='complete','The preview should recognize an already completed application.');
    db()->beginTransaction();
    $rerun=apply_december_2025_advances(1);
    db()->commit();
    $check($rerun['bills_created']===0&&$rerun['already_applied']===1&&(int)one('SELECT COUNT(*) count FROM billing WHERE tenant_id=? AND period=?',[$tenantId,'2025-12'])['count']===1,'Repeating the action must not create duplicate bills or applications.');

    query('INSERT INTO tenants(name,email,contact,move_in) VALUES(?,?,?,?)',['Review December Tenant','review-december@example.test','09170000001','2025-11-21']);
    $reviewTenantId=(int)db()->lastInsertId();
    $reviewBed=one("SELECT bs.id,r.rent FROM bed_spaces bs JOIN rooms r ON r.id=bs.room_id WHERE r.status='active' AND r.rent>0 AND NOT EXISTS(SELECT 1 FROM tenant_assignments a WHERE a.bed_id=bs.id AND a.end_date IS NULL) ORDER BY bs.id LIMIT 1");
    query('INSERT INTO tenant_assignments(tenant_id,bed_id,start_date) VALUES(?,?,?)',[$reviewTenantId,$reviewBed['id'],'2025-11-21']);
    $reviewRent=(int)$reviewBed['rent'];
    query('INSERT INTO billing(tenant_id,assignment_id,period,cutoff,due_date,rent,electricity,water,previous_balance,total_due,created_by) VALUES(?,?,?,?,?,?,0,0,0,?,1)',[$reviewTenantId,(int)db()->lastInsertId(),'2026-02','2026-02-15','2026-02-28',$reviewRent,$reviewRent]);
    $reviewAssignmentId=(int)one('SELECT id FROM tenant_assignments WHERE tenant_id=?',[$reviewTenantId])['id'];
    query("INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(NULL,?,?,'Cash',?,?, 'ADVANCE-RECEIPT:1M',?,?,NULL)",[$reviewTenantId,$reviewRent-1,'Review December Tenant','2025-11-21',1,'review-december-'.$reviewTenantId]);
    $reviewPreview=december_2025_advance_preview();
    $reviewRow=array_values(array_filter($reviewPreview,fn($row)=>(int)$row['tenant_id']===$reviewTenantId))[0]??null;
    $check($reviewRow&&$reviewRow['status']==='review','A mismatched advance should be blocked for Admin review.');
    $blocked=false;db()->beginTransaction();
    try {apply_december_2025_advances(1);db()->commit();}
    catch(RuntimeException $error) {if(db()->inTransaction())db()->rollBack();$blocked=strpos($error->getMessage(),'does not match the current monthly rent')!==false;}
    $check($blocked&&(int)one('SELECT COUNT(*) count FROM billing WHERE tenant_id=? AND period=?',[$reviewTenantId,'2025-12'])['count']===0,'A review-required tenant must prevent bulk changes and keep its December records untouched.');
    echo "PASS: December 2025 advances create rent-only paid statements, preserve original receipts and deposits, appear in history, and reject mismatched records.\n";
} finally {
    if(function_exists('db')) {$appDb=db();if($appDb->inTransaction())$appDb->rollBack();}
    if($db instanceof PDO) {if($db->inTransaction())$db->rollBack();$db->exec('DROP DATABASE `'.$name.'`');}
}
