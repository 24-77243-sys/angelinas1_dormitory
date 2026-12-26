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
    $_SESSION=['uid'=>1];
    $check=function(bool $ok,string $message):void {if(!$ok)throw new RuntimeException($message);};

    $bed=one("SELECT bs.id bed_id,r.id room_id,r.number room_number,r.rent FROM bed_spaces bs JOIN rooms r ON r.id=bs.room_id WHERE r.status='active' AND r.number='101' AND NOT EXISTS(SELECT 1 FROM tenant_assignments a WHERE a.bed_id=bs.id AND a.end_date IS NULL) ORDER BY bs.id LIMIT 1");
    $check((bool)$bed,'The test database needs an available bed in Room 101.');
    query('INSERT INTO tenants(name,email,contact,move_in) VALUES(?,?,?,?)',['Historical Billing Test','historical-billing@example.test','09170000000','2025-01-01']);
    $tenantId=(int)db()->lastInsertId();
    query('INSERT INTO tenant_assignments(tenant_id,bed_id,start_date) VALUES(?,?,?)',[$tenantId,$bed['bed_id'],'2025-01-01']);
    $assignment=one('SELECT id FROM tenant_assignments WHERE tenant_id=?',[$tenantId]);

    db()->beginTransaction();
    $laterBillId=create_statement($tenantId,'2026-02','2026-02-15','2026-02-28',(int)$bed['rent'],consumptionPeriod:['start'=>'2026-02-01','end'=>'2026-02-28']);
    db()->commit();
    $laterBillBefore=bill($laterBillId);
    db()->beginTransaction();
    query('INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(?,?,?,\'Cash\',?,?,?,?,?,0)',[$laterBillId,$tenantId,10000,'Historical Billing Test','2026-02-20','future-bill-payment',1,'historical-future-payment-'.$tenantId]);
    db()->commit();
    $laterBillBefore=bill($laterBillId);
    $laterPaidBefore=(int)$laterBillBefore['paid'];
    $laterBalanceBefore=balance($laterBillBefore);

    $preview=monthly_batch_preview((int)$bed['room_id'],'2026-01',['total'=>5000],['start'=>'2026-01-01','end'=>'2026-01-31']);
    $tenantPreview=null;
    foreach($preview['tenants'] as $candidate) if((int)$candidate['tenant_id']===$tenantId) $tenantPreview=$candidate;
    $check((bool)$tenantPreview&&$tenantPreview['eligible'],'An unbilled historical month should remain selectable despite a later statement.');
    $check($tenantPreview['historical_backfill']===true,'The preview should identify the historical backfill.');
    $check((int)$tenantPreview['previous']===0,'A later statement balance must not be carried backward into the historical preview.');
    $roomStatus=monthly_room_billing_statuses('2026-01');
    $check($roomStatus[0]['status']==='NOT YET BILLED'&&$roomStatus[0]['billing_state']==='unbilled'&&$roomStatus[0]['available_for_billing'],'A room with no statements for the selected period should be red/unbilled and selectable.');
    $_GET=['period'=>'2026-01'];
    ob_start();batch_view();$unbilledBatchPage=ob_get_clean();
    $check(strpos($unbilledBatchPage,'<option value="'.$bed['room_id'].'" selected>Room '.$bed['room_number'].'</option>')!==false,'The unbilled room should appear in the selection.');

    $staleSnapshot=utility_snapshot('2026-01',false,null,null,['start'=>'2025-12-01','end'=>'2025-12-30']);
    query('INSERT INTO settings(`key`,value) VALUES(?,?)',['utility_snapshot_2026-01',json_encode($staleSnapshot,JSON_THROW_ON_ERROR)]);
    $_POST=[
        'room_id'=>(string)$bed['room_id'],'period'=>'2026-01','cutoff'=>'2026-01-15','due_date'=>'2026-01-28',
        'selected'=>[(string)$tenantId],'room_utilities'=>'50.00','discount'=>'0','discount_reason'=>'',
        'consumption_start'=>'2026-01-01','consumption_end'=>'2026-01-31',
    ];
    db()->beginTransaction();
    feature_action('batch_billing',['id'=>1,'role'=>'admin']);
    db()->commit();
    $januaryBill=one('SELECT * FROM billing WHERE tenant_id=? AND period=?',[$tenantId,'2026-01']);
    $check((bool)$januaryBill,'Batch billing should create a historical statement for the unbilled month.');
    $check((int)$januaryBill['previous_balance']===0,'The historical statement must not include later balances.');
    $check((int)$januaryBill['total_due']===(int)$bed['rent']+5000,'The historical statement should contain only rent and January utilities.');
    $savedSnapshot=json_decode(one('SELECT value FROM settings WHERE `key`=?',['utility_snapshot_2026-01'])['value'],true,512,JSON_THROW_ON_ERROR);
    $check($savedSnapshot['consumption_start']==='2026-01-01'&&$savedSnapshot['consumption_end']==='2026-01-31','Changing the reading dates before billing should replace the existing utility snapshot instead of inserting a duplicate settings key.');
    $laterBillAfter=bill($laterBillId);
    $check((int)$laterBillAfter['total_due']===(int)$laterBillBefore['total_due'],'Creating a historical bill must not modify the later statement total.');
    $check((int)$laterBillAfter['paid']===$laterPaidBefore&&balance($laterBillAfter)===$laterBalanceBefore,'Creating a historical bill must not change later payments or balances.');
    $check($laterBillAfter['carried_to']===null,'The later statement must not be carried into the historical bill.');
    $roomStatus=monthly_room_billing_statuses('2026-01');
    $check($roomStatus[0]['status']==='ALREADY BILLED'&&$roomStatus[0]['billing_state']==='billed'&&!$roomStatus[0]['available_for_billing'],'After billing the selected period, the room status should automatically become green/billed and leave the room selector.');
    ob_start();batch_view();$billedBatchPage=ob_get_clean();
    $check(strpos($billedBatchPage,'<option value="'.$bed['room_id'].'"')===false&&strpos($billedBatchPage,'No unbilled rooms for 2026-01')!==false,'A fully billed room should disappear from the selection until the billing month changes.');
    echo "PASS: historical billing is selectable and leaves later statements and payments unchanged.\n";
} finally {
    if(function_exists('db')) {$appDb=db();if($appDb->inTransaction())$appDb->rollBack();}
    if($db instanceof PDO) {if($db->inTransaction())$db->rollBack();$db->exec('DROP DATABASE `'.$name.'`');}
}
