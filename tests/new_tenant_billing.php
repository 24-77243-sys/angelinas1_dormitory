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
    $today=date('Y-m-d');
    $bed=one("SELECT bs.id,r.rent FROM bed_spaces bs JOIN rooms r ON r.id=bs.room_id WHERE r.status='active' AND r.rent>0 AND NOT EXISTS(SELECT 1 FROM tenant_assignments a WHERE a.bed_id=bs.id AND a.end_date IS NULL) ORDER BY r.id,bs.id LIMIT 1");
    $check((bool)$bed,'The test database needs one available bed in an active room with rent configured.');

    query('INSERT INTO tenants(name,email,contact,move_in) VALUES(?,?,?,?)',['Legacy Without Bills','legacy@example.test','09170000000','2025-12-20']);
    $legacyId=(int)db()->lastInsertId();
    query('INSERT INTO tenant_assignments(tenant_id,bed_id,start_date) VALUES(?,?,?)',[$legacyId,$bed['id'],'2025-12-20']);

    $baseline=initial_billing_activation_baseline();
    $check($baseline['max_tenant_id']>=$legacyId,'Activation baseline should include all tenants already stored.');
    $check(initial_billing_activation_baseline()===$baseline,'Activation baseline should remain stable.');
    $check(!tenant_needs_initial_billing($legacyId),'A legacy tenant without financial records must not be classified as new.');
    query('UPDATE tenants SET move_in=? WHERE id=?',[$today,$legacyId]);
    query('UPDATE tenant_assignments SET start_date=? WHERE tenant_id=?',[$today,$legacyId]);
    $check(!tenant_needs_initial_billing($legacyId),'Editing a legacy move-in date must not make the tenant eligible.');
    $render=function():string {ob_start();new_tenant_billing_view();return ob_get_clean();};
    $emptyPage=$render();
    $check(strpos($emptyPage,'No new tenants pending initial billing.')!==false,'The initial page should show the required empty state.');
    $check(strpos($emptyPage,'<option value="'.$legacyId.'" data-name=')===false,'Legacy tenants must not appear in the initial billing queue.');
    ob_start();batch_view();$batchPage=ob_get_clean();
    $check(strpos($batchPage,'name="room_utilities" value="0.00"')!==false,'Room utilities should display 0.00 before an amount is entered.');
    $check(strpos($batchPage,'Enter actual meter-reading dates above to calculate shares and enable billing.')!==false&&strpos($batchPage,'<th>Discount</th>')!==false&&strpos($batchPage,'<button class="primary" data-confirm="Generate monthly bills for the selected room and billing period?" disabled>Generate Billing</button>')!==false,'Room billing should explain the date requirement, show a discount column, and start with generation disabled until preview data is ready.');
    $check((int)one('SELECT COUNT(*) count FROM billing WHERE tenant_id=?',[$legacyId])['count']===0,'The legacy tenant must not receive a bill.');
    $check((int)one('SELECT COUNT(*) count FROM payments WHERE tenant_id=?',[$legacyId])['count']===0,'The legacy tenant must not receive an advance payment.');
    $check((int)one('SELECT COUNT(*) count FROM deposits WHERE tenant_id=?',[$legacyId])['count']===0,'The legacy tenant must not receive a new deposit.');
    $legacyAssignment=one('SELECT id FROM tenant_assignments WHERE tenant_id=?',[$legacyId]);
    $legacyRent=(int)$bed['rent'];
    query('UPDATE tenants SET status=?,move_in=? WHERE id=?',['moved_out','2025-12-20',$legacyId]);
    query('UPDATE tenant_assignments SET start_date=?,end_date=? WHERE id=?',['2025-12-20','2026-01-19',$legacyAssignment['id']]);
    query('INSERT INTO billing(tenant_id,assignment_id,period,cutoff,due_date,rent,electricity,water,previous_balance,total_due,created_by) VALUES(?,?,?,?,?,?,0,0,0,?,?)',[$legacyId,$legacyAssignment['id'],'2025-12','2025-12-31','2026-01-05',$legacyRent,$legacyRent,1]);
    $legacyBillId=(int)db()->lastInsertId();
    query('INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(?,?,?,\'Cash\',?,?,?,?,?,0)',[$legacyBillId,$legacyId,$legacyRent,'Legacy Without Bills','2025-12-20','INITIAL-ADVANCE:2025-12',1,'history-advance-'.$legacyId]);
    $legacyPaymentId=(int)db()->lastInsertId();
    query('INSERT INTO advance_applications(advance_payment_id,tenant_id,billing_id,amount,applied_by) VALUES(?,?,?,?,1)',[$legacyPaymentId,$legacyId,$legacyBillId,$legacyRent]);
    query('UPDATE billing SET advance_credit=? WHERE id=?',[$legacyRent,$legacyBillId]);
    ob_start();deposits_view(['role'=>'admin']);$noCandidateAdvancePage=ob_get_clean();
    $check(strpos($noCandidateAdvancePage,'name="action" value="initial_advance"')===false,'The advance recording form should not appear when there is no eligible new tenant.');

    $futureBed=one("SELECT bs.id,r.id room_id,r.number room_number,r.rent FROM bed_spaces bs JOIN rooms r ON r.id=bs.room_id WHERE r.status='active' AND r.rent>0 AND NOT EXISTS(SELECT 1 FROM tenant_assignments a WHERE a.bed_id=bs.id AND a.end_date IS NULL) ORDER BY r.id,bs.id LIMIT 1");
    $check((bool)$futureBed,'The test database needs a second available bed for a future tenant.');
    query('INSERT INTO tenants(name,email,contact,move_in) VALUES(?,?,?,?)',['Future New Tenant','future@example.test','09170000001',$today]);
    $newId=(int)db()->lastInsertId();
    query('INSERT INTO tenant_assignments(tenant_id,bed_id,start_date) VALUES(?,?,?)',[$newId,$futureBed['id'],$today]);
    $rent=(int)$futureBed['rent'];
    $check($newId>$baseline['max_tenant_id']&&tenant_needs_initial_billing($newId),'A genuinely new tenant with a current move-in and assignment should be eligible.');
    $newPage=$render();
    $check(strpos($newPage,'Future New Tenant')!==false,'A future new tenant should appear automatically.');
    $check(strpos($newPage,money($rent))!==false&&strpos($newPage,'Record 1 Month Advance')!==false&&strpos($newPage,'Record Security Deposit')!==false&&strpos($newPage,'Record Both Separately')!==false,'The initial payment page must show independent actions using the assigned room rent.');
    ob_start();deposits_view(['role'=>'admin']);$depositPage=ob_get_clean();
    $check(strpos($depositPage,'name="action" value="initial_advance"')!==false&&strpos($depositPage,'Record 1 Month Advance')!==false&&strpos($depositPage,'<option value="'.$newId.'" data-name="Future New Tenant"')!==false,'The Initial Payments advance tab should provide a direct record action for eligible tenants.');
    $check(strpos($depositPage,'<span data-advance-room>'.e('Room '.$futureBed['room_number']).'</span>')!==false&&strpos($depositPage,'Move-in: <span data-advance-move-in>'.e($today).'</span>')!==false&&strpos($depositPage,'Monthly rent / advance: <span data-advance-rent>'.money($rent).'</span>')!==false,'The selected tenant’s room, move-in date, and rent should be displayed before saving the advance.');
    $advanceFormPosition=strpos($depositPage,'name="action" value="initial_advance"');
    $advanceHistoryPosition=strpos($depositPage,'<details class="panel advance-history">');
    $check($advanceFormPosition!==false&&$advanceHistoryPosition>$advanceFormPosition&&strpos($depositPage,'<details class="panel advance-history" open')===false,'The new-tenant advance form should remain visible while history stays collapsed below it.');
    $check(preg_match('/<option value="\d+" data-rent="(\d+)" selected>/',$depositPage,$selectedRent)===1,'The deposit form should expose the selected tenant’s monthly rent.');
    $check(preg_match('/name="amount" value="([0-9.]+)"[^>]*data-security-deposit-amount/',$depositPage,$depositAmount)===1&&(int)round((float)$depositAmount[1]*100)===(int)$selectedRent[1],'The deposit amount should default to the selected tenant’s rent.');
    $readingPeriod=['start'=>$today,'end'=>$today];
    $emptyUtilityPreview=monthly_batch_preview((int)$futureBed['room_id'],'2099-12',null,$readingPeriod);
    $enteredUtilityPreview=monthly_batch_preview((int)$futureBed['room_id'],'2099-12',['total'=>10000],$readingPeriod);
    $check($emptyUtilityPreview['room']['utilities']===0,'Room utilities should stay at zero until entered for the billing period.');
    $check($enteredUtilityPreview['room']['utilities']===10000,'Entering the room utilities total should populate the billing preview.');

    $cycle=initial_billing_cycle($today);
    db()->beginTransaction();
    try {
        create_statement($newId,$cycle['period'],$cycle['cutoff'],$cycle['due_date'],$rent);
        throw new RuntimeException('Regular billing should be blocked before initial billing.');
    } catch(RuntimeException $error) {
        db()->rollBack();
        $check(strpos($error->getMessage(),'Complete initial move-in billing')!==false,'The initial billing safeguard should reject regular billing.');
    }

    db()->beginTransaction();
    $standaloneDepositId=process_security_deposit_record($newId,$rent,$today);
    $standaloneDeposit=one('SELECT * FROM deposits WHERE id=?',[$standaloneDepositId]);
    $check((int)$standaloneDeposit['amount']===$rent,'A standalone security deposit must store its own amount.');
    $check((int)one('SELECT COUNT(*) count FROM billing WHERE tenant_id=?',[$newId])['count']===0,'Recording a standalone security deposit must not create a rent bill.');
    $check((int)one('SELECT COUNT(*) count FROM payments WHERE tenant_id=?',[$newId])['count']===0,'Recording a standalone security deposit must not create an advance payment.');
    db()->rollBack();

    db()->beginTransaction();
    $standaloneAdvanceId=process_initial_advance_payment($newId,'Future New Tenant',$today);
    $standaloneAdvance=one('SELECT * FROM payments WHERE id=?',[$standaloneAdvanceId]);
    $check((int)$standaloneAdvance['amount']===$rent&&$standaloneAdvance['reference']==='INITIAL-ADVANCE:'.$cycle['period'],'A standalone advance must be recorded against the first-month rent bill.');
    $check((int)one('SELECT COUNT(*) count FROM deposits WHERE tenant_id=?',[$newId])['count']===0,'Recording a standalone advance must not create a security deposit.');
    db()->rollBack();

    $advanceKey=bin2hex(random_bytes(16));
    $_POST=['tenant_id'=>(string)$newId,'amount'=>number_format($rent/100,2,'.',''),'payer'=>'Future New Tenant','idempotency_key'=>$advanceKey,'payment_date'=>'2000-01-01'];
    db()->beginTransaction();
    feature_action('record_unallocated_advance',['id'=>1,'role'=>'admin']);
    db()->commit();
    $unallocatedPayment=one("SELECT * FROM payments WHERE tenant_id=? AND reference='ADVANCE-RECEIPT:1M' AND voided_at IS NULL ORDER BY id DESC LIMIT 1",[$newId]);
    $unallocatedPaymentId=(int)($unallocatedPayment['id']??0);
    $check($unallocatedPayment&&$unallocatedPayment['billing_id']===null&&$unallocatedPayment['payment_date']===$today&&(int)$unallocatedPayment['amount']===$rent,'An unapplied advance should be recorded as a real collection with the tenant’s move-in date, ignoring any submitted date.');
    $check(tenant_needs_initial_billing($newId),'An unapplied advance should not block the tenant’s first billing setup.');
    $unallocatedRows=payment_rows(['role'=>'admin']);
    $unallocatedRow=null;
    foreach($unallocatedRows as $row) if((int)$row['id']===$unallocatedPaymentId) {$unallocatedRow=$row;break;}
    $check($unallocatedRow&&$unallocatedRow['period']==='Unapplied advance','The payment register should show an unapplied receipt without inventing a billing period.');
    $_GET=['id'=>$unallocatedPaymentId];
    ob_start();professional_receipt(['role'=>'admin']);$unallocatedReceipt=ob_get_clean();
    $check(strpos($unallocatedReceipt,'Unapplied 1 Month Advance balance')!==false&&strpos($unallocatedReceipt,'Not applied to a billing statement')!==false&&strpos($unallocatedReceipt,'View billing statement')===false,'An unapplied advance receipt should render without requiring a billing statement.');
    $_GET=[];
    ob_start();deposits_view(['role'=>'admin']);$unallocatedPage=ob_get_clean();
    $check(strpos($unallocatedPage,'Future New Tenant')!==false&&strpos($unallocatedPage,'ADVANCE ALREADY RECORDED')!==false&&strpos($unallocatedPage,'name="tenant_id" value="'.$newId.'"')===false,'The active-tenant advance table should show the recorded balance and prevent another receipt.');
    $check(strpos($depositPage,'<input type="date" value="'.e($today).'" readonly>')!==false,'The displayed receipt date should be filled from move-in and read-only.');
    $unallocatedHistoryStart=strpos($unallocatedPage,'id="initial-advance-history"');
    preg_match('/<tr><td>Future New Tenant.*?<\/tr>/s',$unallocatedHistoryStart===false?'':substr($unallocatedPage,$unallocatedHistoryStart),$unallocatedHistoryRow);
    $unallocatedReceipt='AD-'.str_pad((string)$unallocatedPaymentId,6,'0',STR_PAD_LEFT);
    $check(isset($unallocatedHistoryRow[0])&&strpos($unallocatedHistoryRow[0],$unallocatedReceipt)!==false&&strpos($unallocatedHistoryRow[0],money($rent))!==false&&strpos($unallocatedHistoryRow[0],money(0))!==false&&strpos($unallocatedHistoryRow[0],'Not applied')!==false&&strpos($unallocatedHistoryRow[0],'AVAILABLE')!==false,'Advance history should display the unallocated receipt as available with no billing period or application.');
    $wrongRentRejected=false;
    db()->beginTransaction();
    try {
        process_unallocated_advance_receipt($newId,$rent-1,'Future New Tenant',bin2hex(random_bytes(16)));
        db()->commit();
    } catch(RuntimeException $error) {
        db()->rollBack();
        $wrongRentRejected=strpos($error->getMessage(),'monthly room rent')!==false;
    }
    $check($wrongRentRejected,'An unapplied advance must equal the tenant’s current monthly room rent.');
    $duplicateAdvanceRejected=false;
    db()->beginTransaction();
    try {
        process_unallocated_advance_receipt($newId,$rent,'Future New Tenant',bin2hex(random_bytes(16)));
        db()->commit();
    } catch(RuntimeException $error) {
        db()->rollBack();
        $duplicateAdvanceRejected=strpos($error->getMessage(),'already recorded')!==false;
    }
    $check($duplicateAdvanceRejected,'An active advance receipt must not be recorded twice for the same tenant.');

    db()->beginTransaction();
    $paymentId=process_initial_movein_billing($newId,'Future New Tenant',$today);
    db()->commit();
    $bill=one('SELECT * FROM billing WHERE tenant_id=? AND period=?',[$newId,$cycle['period']]);
    $payment=one('SELECT * FROM payments WHERE id=?',[$paymentId]);
    $deposit=one('SELECT * FROM deposits WHERE tenant_id=?',[$newId]);
    $check((int)$bill['rent']===$rent&&(int)$bill['total_due']===$rent,'The initial statement should charge one month of configured rent.');
    $check($paymentId===$unallocatedPaymentId&&(int)$payment['amount']===$rent&&$payment['reference']==='INITIAL-ADVANCE:'.$cycle['period']&&(int)$payment['billing_id']===(int)$bill['id'],'Initial billing should reuse the saved receipt and apply it once to the first billing period.');
    $application=one('SELECT * FROM advance_applications WHERE advance_payment_id=?',[$paymentId]);
    $check($application&&(int)$application['amount']===$rent&&(int)$bill['advance_credit']===$rent,'The first-month advance must have its own application record and billing credit.');
    $billView=bill((int)$bill['id']);
    $check((int)$billView['paid']===0,'The advance receipt must not also be counted as an ordinary payment against the bill.');
    $check((int)$deposit['amount']===$rent&&$deposit['applied_billing_id']===null,'The security deposit must be recorded separately and remain unapplied.');
    $check(balance(bill((int)$bill['id']))===0,'The one-month advance should fully cover initial rent.');
    $cycleRooms=monthly_room_billing_statuses($cycle['period']);
    $cycleRoomStatus=null;
    foreach($cycleRooms as $roomStatus) if((int)$roomStatus['id']===(int)$futureBed['room_id']) $cycleRoomStatus=$roomStatus;
    $check($cycleRoomStatus&&$cycleRoomStatus['status']==='ALREADY BILLED'&&$cycleRoomStatus['available_for_billing'],'Keep a room selectable when its initial advance bill still needs its utility reading finalized.');
    ob_start();deposits_view(['role'=>'admin']);$initialPaymentsPage=ob_get_clean();
    $check(strpos($initialPaymentsPage,'Initial Payments')!==false&&strpos($initialPaymentsPage,'1 Month Advance')!==false&&strpos($initialPaymentsPage,'Security Deposit register')!==false,'The Initial Payments page should expose the separate advance and deposit sections.');
    $check(strpos($initialPaymentsPage,'USED / APPLIED')!==false&&strpos($initialPaymentsPage,'HELD / UNUSED')!==false,'Recorded advance and held security deposit statuses should be shown from their separate records.');
    $check(strpos($initialPaymentsPage,'<option value="'.$newId.'" data-name="Future New Tenant"')===false&&strpos($initialPaymentsPage,'name="action" value="initial_advance"')===false,'A tenant with a recorded advance must no longer be selectable or leave the advance form visible.');
    $check(strpos($initialPaymentsPage,'role="tablist"')!==false&&strpos($initialPaymentsPage,'aria-current="page" href="#panel-initial-advance"')!==false,'The advance tab should be selected by default.');
    $check(strpos($initialPaymentsPage,'id="panel-security-deposit" data-initial-payment-panel="security" role="tabpanel" aria-labelledby="tab-security-deposit" hidden')!==false,'Only the security deposit panel should be hidden initially.');
    $check(strpos($initialPaymentsPage,'id="panel-initial-advance" data-initial-payment-panel="advance" role="tabpanel" aria-labelledby="tab-initial-advance">')!==false,'The selected advance panel should be visible initially.');
    $securityPanelStart=strpos($initialPaymentsPage,'id="panel-security-deposit"');
    $check($securityPanelStart!==false&&strpos(substr($initialPaymentsPage,$securityPanelStart),'Security Deposit register')!==false&&strpos(substr($initialPaymentsPage,$securityPanelStart),'Record a security deposit')!==false,'The security register and recording form should both belong to the security tab.');
    $check(strpos($initialPaymentsPage,'id="initial-advance-history"')!==false&&strpos($initialPaymentsPage,'Date applied')!==false,'The advance history should expose an applied-date column.');
    $historyReceipt='AD-'.str_pad((string)$paymentId,6,'0',STR_PAD_LEFT);
    $historyStatement='AD-B'.str_pad((string)$bill['id'],5,'0',STR_PAD_LEFT);
    $localAppliedAt=(new DateTimeImmutable($application['applied_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Manila'))->format('Y-m-d h:i:s A');
    $historyStart=strpos($initialPaymentsPage,'id="initial-advance-history"');
    preg_match('/<tr><td>Future New Tenant.*?<\/tr>/s',$historyStart===false?'':substr($initialPaymentsPage,$historyStart),$historyRow);
    $check(isset($historyRow[0])&&strpos($historyRow[0],$historyReceipt)!==false&&strpos($historyRow[0],'INITIAL-ADVANCE:'.$cycle['period'])!==false&&strpos($historyRow[0],$historyStatement)!==false,'Advance history should link the preserved collection receipt and the applied billing statement.');
    $check(isset($historyRow[0])&&strpos($historyRow[0],money($rent))!==false&&strpos($historyRow[0],money(0))!==false&&strpos($historyRow[0],$localAppliedAt)!==false&&strpos($historyRow[0],'USED / APPLIED')!==false,'Advance history should show full application, zero remaining, actual application time, and used status.');
    $check(strpos($initialPaymentsPage,'Legacy Without Bills')!==false&&strpos($initialPaymentsPage,'2025-12-20')!==false,'The advance history must include a former tenant and historical billing period.');
    $partialStart=(new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d');
    $partialSnapshot=utility_snapshot($cycle['period'],false,(int)$futureBed['room_id'],['total'=>10000],['start'=>$partialStart,'end'=>$today]);
    $partialShare=utility_share_from_snapshot($newId,$partialSnapshot);
    $check(!$partialShare['eligible']&&(int)$partialShare['electricity']===0&&(int)$partialShare['water']===0,'A new tenant must not be charged for utilities before moving in.');
    $nextPeriod=DateTimeImmutable::createFromFormat('!Y-m-d',$cycle['period'].'-01')->modify('+1 month')->format('Y-m');
    $fullSnapshot=utility_snapshot($nextPeriod,false,(int)$futureBed['room_id'],['total'=>10000],['start'=>$today,'end'=>$today]);
    $fullShare=utility_share_from_snapshot($newId,$fullSnapshot);
    $check($fullShare['eligible'],'The tenant should qualify after a complete reading period during occupancy.');
    $check(!tenant_needs_initial_billing($newId),'A processed tenant should leave the initial billing queue.');
    $afterPayment=$render();
    $check(strpos($afterPayment,'No new tenants pending initial billing.')!==false,'The queue should return to the empty state after initial billing.');
    $check(strpos($afterPayment,'<option value="'.$newId.'" data-name="Future New Tenant"')===false,'A processed tenant must not remain in the initial billing queue.');

    db()->beginTransaction();
    try {
        process_initial_movein_billing($newId,'Future New Tenant',$today);
        throw new RuntimeException('Duplicate initial billing should be rejected.');
    } catch(RuntimeException $error) {
        db()->rollBack();
        $check(strpos($error->getMessage(),'not eligible')!==false,'Duplicate processing should be rejected as ineligible.');
    }
    $check((int)one('SELECT COUNT(*) count FROM payments WHERE tenant_id=?',[$newId])['count']===1,'Duplicate processing must not create another payment.');
    $check((int)one('SELECT COUNT(*) count FROM deposits WHERE tenant_id=?',[$newId])['count']===1,'Duplicate processing must not create another deposit.');

    $_POST=['payment_id'=>$paymentId,'reason'=>'Test advance reversal'];
    db()->beginTransaction();
    feature_action('void_payment',['id'=>1,'role'=>'admin']);
    db()->commit();
    $reversedBill=bill((int)$bill['id']);
    $reversedApplication=one('SELECT * FROM advance_applications WHERE advance_payment_id=?',[$paymentId]);
    $check((int)$reversedBill['advance_credit']===0&&balance($reversedBill)===$rent,'Voiding an advance receipt must remove its credit and restore the rent balance.');
    $check((bool)$reversedApplication['voided_at'],'Voiding an advance receipt must retain a reversed application history record.');
    $duplicateRejected=false;
    db()->beginTransaction();
    try {
        query('INSERT INTO advance_applications(advance_payment_id,tenant_id,billing_id,amount,applied_by) VALUES(?,?,?,?,1)',[$paymentId,$newId,$bill['id'],$rent]);
        db()->commit();
    } catch(PDOException $error) {
        db()->rollBack();
        $duplicateRejected=true;
    }
    $check($duplicateRejected,'A voided advance receipt must not be recorded as a second application.');

    echo "PASS: legacy tenants stay excluded; future tenant rent, advance, deposit, and duplicate protection verified.\n";
} finally {
    if(function_exists('db')) {$appDb=db();if($appDb->inTransaction())$appDb->rollBack();}
    if($db instanceof PDO) {if($db->inTransaction())$db->rollBack();$db->exec('DROP DATABASE `'.$name.'`');}
}
