<?php
if(PHP_SAPI!=='cli') exit;
$name='angelinas_test_'.bin2hex(random_bytes(6));putenv('DORMITORY_DB_NAME='.$name);
$db=null;
try {
    require dirname(__DIR__).'/database/setup.php';
    require dirname(__DIR__).'/app/utilities.php';
    require dirname(__DIR__).'/app/features.php';
    require dirname(__DIR__).'/app/views.php';
    $_SESSION=['uid'=>1];
    $check=function(bool $ok,string $message):void {if(!$ok)throw new RuntimeException($message);};
    $makeTenant=function(string $name,string $email):array {
        $bed=one("SELECT bs.id FROM bed_spaces bs JOIN rooms r ON r.id=bs.room_id WHERE r.status='active' AND NOT EXISTS(SELECT 1 FROM tenant_assignments a WHERE a.bed_id=bs.id AND a.end_date IS NULL) ORDER BY bs.id LIMIT 1");
        if(!$bed) throw new RuntimeException('The test database needs another available bed.');
        query('INSERT INTO tenants(name,email,contact,move_in) VALUES(?,?,?,?)',[$name,$email,'09170000000','2025-12-20']);
        $tenantId=(int)db()->lastInsertId();
        query('INSERT INTO tenant_assignments(tenant_id,bed_id,start_date) VALUES(?,?,?)',[$tenantId,$bed['id'],'2025-12-20']);
        return [$tenantId,(int)one('SELECT id FROM tenant_assignments WHERE tenant_id=?',[$tenantId])['id']];
    };
    $makeBill=function(int $tenantId,int $assignmentId,string $period):int {
        $rent=700000;$water=25000;$electricity=0;$discount=50000;
        $total=$rent+$water+$electricity-$discount;
        query('INSERT INTO billing(tenant_id,assignment_id,period,cutoff,due_date,rent,electricity,water,previous_balance,total_due,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,1)',[$tenantId,$assignmentId,$period,'2026-01-15','2026-01-30',$rent,$electricity,$water,0,$total]);
        $billId=(int)db()->lastInsertId();
        query("INSERT INTO utility_charges(billing_id,type,amount) VALUES(?,'electricity',?),(?,'water',?)",[$billId,$electricity,$billId,$water]);
        if($period==='2026-01') query("INSERT INTO billing_adjustments(billing_id,type,amount,reason,created_by) VALUES(?,'discount',?,'Christmas discount',1)",[$billId,$discount]);
        return $billId;
    };
    [$paidTenant,$paidAssignment]=$makeTenant('Waiver Paid Tenant','waiver-paid@example.test');
    [$unpaidTenant,$unpaidAssignment]=$makeTenant('Waiver Unpaid Tenant','waiver-unpaid@example.test');
    $paidBill=$makeBill($paidTenant,$paidAssignment,'2026-01');
    $unpaidBill=$makeBill($unpaidTenant,$unpaidAssignment,'2026-01');
    $protectedBill=$makeBill($unpaidTenant,$unpaidAssignment,'2026-02');
    query('INSERT INTO deposits(tenant_id,amount,received_date,recorded_by) VALUES(?,?,?,1)',[$paidTenant,700000,'2025-12-20']);
    $depositBefore=one('SELECT * FROM deposits WHERE tenant_id=?',[$paidTenant]);
    $janSnapshot='{"as_of":"2026-01-15","meters":{"preserve":true}}';
    $febSnapshot='{"as_of":"2026-02-15","meters":{"preserve":true}}';
    query('INSERT INTO settings(`key`,value) VALUES(?,?),(?,?)',['utility_snapshot_2026-01',$janSnapshot,'utility_snapshot_2026-02',$febSnapshot]);
    $insertPayment=function(int $tenantId,int $billId,int $amount,string $method,string $reference,string $key) {
        query('INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(?,?,?,?,?,?,?,?,?,0)',[$billId,$tenantId,$amount,$method,'Test payer','2026-01-30',$reference,1,$key]);
        return (int)db()->lastInsertId();
    };
    $verifiedId=$insertPayment($paidTenant,$paidBill,675000,'GCash','verified-gcash-'.$paidTenant,'verified-'.$paidTenant);
    audit('Verified submitted payment and generated receipt','payments',$verifiedId,'Verified submitted payment and generated receipt.');
    $demoPaidId=$insertPayment($paidTenant,$paidBill,675000,'Cash','demo-paid-'.$paidTenant,'demo-paid-'.$paidTenant);
    audit('Recorded DEMO ONLY simulated payment','payments',$demoPaidId,'DEMO ONLY: simulated payment; no real funds were received.');
    $demoUnpaidId=$insertPayment($unpaidTenant,$unpaidBill,675000,'Cash','demo-unpaid-'.$unpaidTenant,'demo-unpaid-'.$unpaidTenant);
    audit('Recorded DEMO ONLY simulated payment','payments',$demoUnpaidId,'DEMO ONLY: simulated payment; no real funds were received.');
    $protectedBillBefore=one('SELECT * FROM billing WHERE id=?',[$protectedBill]);
    db()->beginTransaction();
    $result=apply_january_2026_policy_adjustment(1);
    db()->commit();
    $check($result['bills_updated']===2&&$result['demo_payments_voided']===2&&$result['waived_total']===50000&&$result['review_required']===2,'The adjustment should update both eligible bills, void only demo receipts, and flag both for review.');
    $paidAfter=bill($paidBill);$unpaidAfter=bill($unpaidBill);
    $check((int)$paidAfter['water']===0&&(int)$paidAfter['electricity']===0&&(int)$paidAfter['total_due']===650000,'The verified bill should retain rent and its discount while removing the waived utilities.');
    $check((int)$unpaidAfter['total_due']===650000&&balance($unpaidAfter)===650000,'Voiding a simulated receipt must leave the unpaid rent due.');
    $check((int)one('SELECT amount FROM utility_charges WHERE billing_id=? AND type=?',[$paidBill,'water'])['amount']===0,'The active water-charge row should show zero after waiver.');
    $waived=one('SELECT * FROM billing_utility_waivers WHERE billing_id=?',[$paidBill]);
    $unpaidWaiver=one('SELECT * FROM billing_utility_waivers WHERE billing_id=?',[$unpaidBill]);
    $check($waived&&(int)$waived['original_water']===25000&&(int)$waived['waived_amount']===25000&&(int)$waived['review_required']===1,'The waiver ledger should preserve the original utility amount and review status.');
    $check(strpos($waived['review_note'],money(25000))!==false&&strpos($waived['review_note'],'No refund or credit')!==false,'The verified overpayment should be flagged without creating a refund or credit.');
    $check(strpos($unpaidWaiver['review_note'],'No verified 1 Month Advance collection is recorded')!==false,'Unpaid rent with no verified advance must be flagged for admin review.');
    $check(strpos($waived['review_note'],'No verified 1 Month Advance collection is recorded')!==false&&strpos($waived['review_note'],'No refund or credit was created')!==false,'A verified direct-payment overage without an advance must remain flagged without a refund or credit.');
    $check(one('SELECT id FROM payments WHERE id=? AND voided_at IS NULL',[$verifiedId])!==null,'The verified GCash receipt must remain unchanged.');
    $check(one('SELECT id FROM payments WHERE id=? AND voided_at IS NOT NULL',[$demoPaidId])!==null&&one('SELECT id FROM payments WHERE id=? AND voided_at IS NOT NULL',[$demoUnpaidId])!==null,'Only demo-marked receipts should be voided.');
    $check(one('SELECT * FROM deposits WHERE tenant_id=?',[$paidTenant])===$depositBefore,'The security deposit record must remain unchanged.');
    $check((int)one('SELECT amount FROM billing_adjustments WHERE billing_id=?',[$paidBill])['amount']===50000,'The Christmas discount adjustment must remain unchanged.');
    $check(one('SELECT value FROM settings WHERE `key`=?',['utility_snapshot_2026-01'])['value']===$janSnapshot&&one('SELECT value FROM settings WHERE `key`=?',['utility_snapshot_2026-02'])['value']===$febSnapshot,'January and protected February utility snapshots must remain unchanged.');
    $check(one('SELECT * FROM billing WHERE id=?',[$protectedBill])===$protectedBillBefore&&one('SELECT id FROM billing_utility_waivers WHERE billing_id=?',[$protectedBill])===null,'The February bill must remain unchanged and have no waiver.');
    $collectionTotal=(int)query('SELECT COALESCE(SUM(amount),0) FROM payments WHERE voided_at IS NULL AND method<>\'Deposit\' AND payment_date BETWEEN ? AND ?',['2026-01-01','2026-01-31'])->fetchColumn();
    $check($collectionTotal===675000,'Only the verified GCash payment should remain in January collections.');
    ob_start();utility_waiver_review_panel();$reviewHtml=ob_get_clean();
    $check(strpos($reviewHtml,'2 utility waiver record(s) require administrator review')!==false&&strpos($reviewHtml,'NEEDS ADMIN REVIEW')!==false,'The admin billing page should surface the outstanding waiver review flags.');
    db()->beginTransaction();
    $rerun=apply_january_2026_policy_adjustment(1);
    db()->commit();
    $check($rerun['bills_updated']===0&&$rerun['bills_already_adjusted']===2&&$rerun['demo_payments_voided']===0,'Re-running the adjustment must not apply waivers or void payments twice.');
    $check((int)one('SELECT COUNT(*) count FROM billing_utility_waivers WHERE period=?',['2026-01'])['count']===2,'Re-running must not create duplicate waiver records.');
    echo "PASS: January waivers, verified/demo payment handling, review flags, protected deposits/snapshots, and idempotence verified.\n";
} finally {
    if(function_exists('db')) {$appDb=db();if($appDb->inTransaction())$appDb->rollBack();}
    if($db instanceof PDO) {if($db->inTransaction())$db->rollBack();$db->exec('DROP DATABASE `'.$name.'`');}
}
