<?php
function period_input(): string {
    $period=required('period');
    if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$period)) throw new RuntimeException('Choose a valid billing month.');
    return $period;
}
function monthly_room_billing_statuses(string $period): array {
    if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$period)) throw new RuntimeException('Choose a valid billing month.');
    $start=DateTimeImmutable::createFromFormat('!Y-m-d',$period.'-01');
    if(!$start || $start->format('Y-m')!==$period) throw new RuntimeException('Choose a valid billing month.');
    $periodStart=$start->format('Y-m-d');
    $periodEnd=$start->modify('last day of this month')->format('Y-m-d');
    $rooms=rows(
        'SELECT r.id,r.number,r.status=\'active\' AS room_active,COUNT(DISTINCT a.tenant_id) applicable_tenants,
                COUNT(DISTINCT CASE WHEN b.id IS NOT NULL THEN a.tenant_id END) billed_tenants
         FROM rooms r
         JOIN bed_spaces bs ON bs.room_id=r.id
         JOIN tenant_assignments a ON a.bed_id=bs.id
         JOIN tenants t ON t.id=a.tenant_id
         LEFT JOIN billing b ON b.assignment_id=a.id AND b.tenant_id=t.id AND b.period=?
         WHERE a.start_date<=? AND (a.end_date IS NULL OR a.end_date>=?)
           AND t.move_in<=? AND (t.move_out IS NULL OR t.move_out>=?)
         GROUP BY r.id,r.number
         ORDER BY r.number',
        [$period,$periodEnd,$periodStart,$periodEnd,$periodStart]
    );
    $pendingInitialUtilities=[];
    foreach(rows('SELECT b.id,b.tenant_id,bs.room_id FROM billing b JOIN tenant_assignments a ON a.id=b.assignment_id JOIN bed_spaces bs ON bs.id=a.bed_id WHERE b.period=?',[$period]) as $bill) {
        if(initial_advance_payment_for_bill((int)$bill['id']) && !initial_utility_period_processed((int)$bill['tenant_id'],$period)) $pendingInitialUtilities[(int)$bill['room_id']]=true;
    }
    foreach($rooms as &$room) {
        $room['room_active']=(bool)$room['room_active'];
        $room['applicable_tenants']=(int)$room['applicable_tenants'];
        $room['billed_tenants']=(int)$room['billed_tenants'];
        $room['status']=$room['billed_tenants']===0
            ? 'NOT YET BILLED'
            : ($room['billed_tenants']===$room['applicable_tenants']?'ALREADY BILLED':'PARTIALLY BILLED');
        $room['billing_state']=$room['status']==='ALREADY BILLED'?'billed':'unbilled';
        $room['available_for_billing']=$room['billed_tenants']<$room['applicable_tenants']||isset($pendingInitialUtilities[(int)$room['id']]);
    }
    unset($room);
    return $rooms;
}
function monthly_room_billing_status_response(): never {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    try {
        $period=(string)($_GET['period']??'');
        echo json_encode(['period'=>$period,'rooms'=>monthly_room_billing_statuses($period)],JSON_THROW_ON_ERROR);
    } catch(RuntimeException $error) {
        http_response_code(422);
        echo json_encode(['error'=>$error->getMessage()]);
    }
    exit;
}
function parse_amount($value): int {
    $value=trim((string)$value);
    if(!preg_match('/^\d{1,8}(\.\d{1,2})?$/',$value)) throw new RuntimeException('Use nonnegative amounts with at most two decimal places.');
    return (int)round((float)$value*100);
}
function initial_billing_cycle(string $moveIn): array {
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$moveIn);
    if(!$date || $date->format('Y-m-d')!==$moveIn) throw new RuntimeException('Tenant move-in date is invalid.');
    $cutoffDay=(int)setting('cutoff_day','15');
    if($cutoffDay<1 || $cutoffDay>31) throw new RuntimeException('Configure a valid billing cutoff day before recording initial billing.');
    $period=$date->format('Y-m');
    for($i=0;$i<2;$i++) {
        $cutoff=billing_date($period,'cutoff_day');
        if($cutoff>=$moveIn) return ['period'=>$period,'cutoff'=>$cutoff,'due_date'=>billing_date($period,'due_day')];
        $period=DateTimeImmutable::createFromFormat('!Y-m-d',$period.'-01')->modify('+1 month')->format('Y-m');
    }
    throw new RuntimeException('Unable to determine the first billing period after move-in.');
}
function initial_billing_activation_baseline(): array {
    static $baseline=null;
    if($baseline!==null) return $baseline;
    $key='initial_billing_activation_baseline';
    $stored=one('SELECT value FROM settings WHERE `key`=?',[$key]);
    if(!$stored) {
        query("INSERT IGNORE INTO settings (`key`,value) SELECT ?,JSON_OBJECT('max_tenant_id',COALESCE(MAX(id),0),'activated_at',DATE_FORMAT(UTC_TIMESTAMP(),'%Y-%m-%d %H:%i:%s')) FROM tenants",[$key]);
        $stored=one('SELECT value FROM settings WHERE `key`=?',[$key]);
    }
    if(!$stored) throw new RuntimeException('Could not establish the New Tenant Billing activation baseline.');
    $data=json_decode($stored['value'],true,512,JSON_THROW_ON_ERROR);
    if(!is_array($data)||!isset($data['max_tenant_id'],$data['activated_at'])||!is_numeric($data['max_tenant_id'])||!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/',(string)$data['activated_at'])) throw new RuntimeException('The New Tenant Billing activation baseline is invalid.');
    $baseline=['max_tenant_id'=>(int)$data['max_tenant_id'],'activated_at'=>(string)$data['activated_at'],'activation_date'=>substr((string)$data['activated_at'],0,10)];
    $activationDate=DateTimeImmutable::createFromFormat('!Y-m-d',$baseline['activation_date']);
    if(!$activationDate||$activationDate->format('Y-m-d')!==$baseline['activation_date']) throw new RuntimeException('The New Tenant Billing activation date is invalid.');
    return $baseline;
}
function tenant_eligible_for_initial_setup(int $tenantId): bool {
    $baseline=initial_billing_activation_baseline();
    $today=date('Y-m-d');
    return (bool)one("SELECT t.id FROM tenants t JOIN tenant_assignments a ON a.tenant_id=t.id AND a.end_date IS NULL WHERE t.id=? AND t.id>? AND t.created_at>=? AND t.status='active' AND t.move_in>=? AND t.move_in<=? AND a.start_date>=? AND a.start_date<=?",[$tenantId,$baseline['max_tenant_id'],$baseline['activated_at'],$baseline['activation_date'],$today,$baseline['activation_date'],$today]);
}
function tenant_needs_initial_billing(int $tenantId): bool {
    if(!tenant_eligible_for_initial_setup($tenantId)) return false;
    return !(bool)one('SELECT id FROM billing WHERE tenant_id=? LIMIT 1',[$tenantId])
        && !(bool)one("SELECT id FROM payments WHERE tenant_id=? AND (billing_id IS NOT NULL OR reference IS NULL OR reference<>'ADVANCE-RECEIPT:1M') LIMIT 1",[$tenantId]);
}
function initial_advance_payment_for_period(int $tenantId,string $period): ?array {
    return one("SELECT p.id,p.billing_id,p.amount,p.payment_date,p.reference,p.voided_at,b.period,aa.id application_id,aa.amount applied_amount,aa.voided_at application_voided FROM payments p JOIN billing b ON b.id=p.billing_id AND b.tenant_id=p.tenant_id LEFT JOIN advance_applications aa ON aa.advance_payment_id=p.id AND aa.billing_id=b.id WHERE p.tenant_id=? AND b.period=? AND (p.reference=? OR (aa.id IS NOT NULL AND aa.voided_at IS NULL)) ORDER BY p.id DESC LIMIT 1",[$tenantId,$period,'INITIAL-ADVANCE:'.$period]);
}
function initial_advance_payment_for_bill(int $billId): ?array {
    return one("SELECT p.id FROM payments p WHERE p.billing_id=? AND (p.reference LIKE 'INITIAL-ADVANCE:%' OR EXISTS(SELECT 1 FROM advance_applications aa WHERE aa.advance_payment_id=p.id AND aa.billing_id=p.billing_id AND aa.voided_at IS NULL)) LIMIT 1",[$billId]);
}
function initial_utility_period_processed(int $tenantId,string $period): bool {
    $stored=one('SELECT value FROM settings WHERE `key`=?',['utility_snapshot_'.$period]);
    if(!$stored) return false;
    $snapshot=json_decode($stored['value'],true,512,JSON_THROW_ON_ERROR);
    return in_array($tenantId,array_map('intval',$snapshot['processed_initial_advances']??[]),true);
}
function mark_initial_utility_period_processed(int $tenantId,string $period): void {
    if(!db()->inTransaction()) throw new RuntimeException('Utility billing updates require a transaction.');
    $key='utility_snapshot_'.$period;
    $stored=one('SELECT value FROM settings WHERE `key`=? FOR UPDATE',[$key]);
    if(!$stored) throw new RuntimeException('The utility reading snapshot is missing.');
    $snapshot=json_decode($stored['value'],true,512,JSON_THROW_ON_ERROR);
    $processed=array_map('intval',$snapshot['processed_initial_advances']??[]);
    if(!in_array($tenantId,$processed,true)) $processed[]=$tenantId;
    sort($processed,SORT_NUMERIC);
    $snapshot['processed_initial_advances']=$processed;
    $json=json_encode($snapshot,JSON_THROW_ON_ERROR);
    if(strlen($json)>60000) throw new RuntimeException('The utility snapshot exceeds storage capacity.');
    query('UPDATE settings SET value=? WHERE `key`=?',[$json,$key]);
}
function process_initial_advance_payment(int $tenantId,string $payer,string $paymentDate): int {
    $u=require_role(['admin']);
    if(!db()->inTransaction()) throw new RuntimeException('Initial billing must be recorded in a transaction.');
    $assignment=one("SELECT t.id,t.name,t.status,a.id assignment_id,a.start_date,r.id room_id,r.number,bs.label,r.rent FROM tenants t JOIN tenant_assignments a ON a.tenant_id=t.id AND a.end_date IS NULL JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id WHERE t.id=? AND t.status='active' FOR UPDATE",[$tenantId]);
    if(!$assignment || !tenant_needs_initial_billing($tenantId)) throw new RuntimeException('This tenant is not eligible for initial billing or has already been billed.');
    $rent=(int)$assignment['rent'];
    if($rent<=0) throw new RuntimeException('Monthly rent must be greater than zero to record an advance and security deposit.');
    if($payer==='' || strlen($payer)>200) throw new RuntimeException('Enter the payer’s full name (up to 200 characters).');
    $paymentDateObject=DateTime::createFromFormat('!Y-m-d',$paymentDate);
    if(!$paymentDateObject || $paymentDateObject->format('Y-m-d')!==$paymentDate || $paymentDate<$assignment['start_date'] || $paymentDate>date('Y-m-d')) throw new RuntimeException('Payment date must be on or after move-in and cannot be in the future.');
    $cycle=initial_billing_cycle($assignment['start_date']);
    if(one('SELECT id FROM billing WHERE tenant_id=? AND period=?',[$tenantId,$cycle['period']])) throw new RuntimeException('An initial statement already exists for the tenant’s first billing period.');
    if(initial_advance_payment_for_period($tenantId,$cycle['period'])) throw new RuntimeException('A one-month advance is already recorded for the tenant’s first billing period.');
    $unallocatedAdvances=rows("SELECT * FROM payments WHERE tenant_id=? AND billing_id IS NULL AND reference='ADVANCE-RECEIPT:1M' AND voided_at IS NULL ORDER BY id FOR UPDATE",[$tenantId]);
    if(count($unallocatedAdvances)>1) throw new RuntimeException('Multiple unapplied 1 Month Advance receipts exist for this tenant; review them before creating the first statement.');
    $unallocatedAdvance=$unallocatedAdvances[0]??null;
    if($unallocatedAdvance && (int)$unallocatedAdvance['amount']!==$rent) throw new RuntimeException('The recorded unapplied 1 Month Advance does not match the tenant’s monthly rent; review it before creating the first statement.');
    query('INSERT INTO billing(tenant_id,assignment_id,period,cutoff,due_date,rent,electricity,water,previous_balance,total_due,created_by) VALUES(?,?,?,?,?,?,0,0,0,?,?)',[$tenantId,$assignment['assignment_id'],$cycle['period'],$cycle['cutoff'],$cycle['due_date'],$rent,$rent,$u['id']]);
    $billId=(int)db()->lastInsertId();
    query("INSERT INTO utility_charges(billing_id,type,amount) VALUES(?,'electricity',0),(?,'water',0)",[$billId,$billId]);
    $reference='INITIAL-ADVANCE:'.$cycle['period'];
    if($unallocatedAdvance) {
        $paymentId=(int)$unallocatedAdvance['id'];
        $attached=query("UPDATE payments SET billing_id=?,reference=?,balance_after=0 WHERE id=? AND billing_id IS NULL AND reference='ADVANCE-RECEIPT:1M' AND voided_at IS NULL",[$billId,$reference,$paymentId]);
        if($attached->rowCount()!==1) throw new RuntimeException('The saved advance receipt could not be attached to the new first-month statement.');
    } else {
        $idempotency='initial-advance-'.$tenantId.'-'.$cycle['period'];
        query('INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(?,?,?,\'Cash\',?,?,?,?,?,0)',[$billId,$tenantId,$rent,$payer,$paymentDate,$reference,$u['id'],$idempotency]);
        $paymentId=(int)db()->lastInsertId();
    }
    query('INSERT INTO advance_applications(advance_payment_id,tenant_id,billing_id,amount,applied_by) VALUES(?,?,?,?,?)',[$paymentId,$tenantId,$billId,$rent,$u['id']]);
    query('UPDATE billing SET advance_credit=advance_credit+? WHERE id=?',[$rent,$billId]);
    notify($tenantId,$billId,'billing','One-month rent advance recorded','Your one-month rent advance was applied to '.$cycle['period'].'.');
    audit('Recorded one-month rent advance','payments',$paymentId,'Billing period '.$cycle['period'].'; rent '.money($rent).'.'.($unallocatedAdvance?' Previously recorded unapplied receipt reused; its original payer and payment date were preserved.':''));
    return $paymentId;
}
function process_unallocated_advance_receipt(int $tenantId,int $amount,string $payer,string $idempotencyKey): int {
    $u=require_role(['admin']);
    if(!db()->inTransaction()) throw new RuntimeException('Advance receipt recording must be completed in a database transaction.');
    $assignment=one("SELECT t.id,t.name,t.status,t.move_in,a.start_date,r.rent FROM tenants t JOIN tenant_assignments a ON a.tenant_id=t.id AND a.end_date IS NULL JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id WHERE t.id=? AND t.status='active' FOR UPDATE",[$tenantId]);
    if(!$assignment) throw new RuntimeException('Choose an active tenant with a current room assignment.');
    $rent=(int)$assignment['rent'];
    if($rent<=0||$amount!==$rent) throw new RuntimeException('The 1 Month Advance must equal the tenant’s current monthly room rent of '.money($rent).'.');
    if($payer===''||strlen($payer)>200) throw new RuntimeException('Enter the payer’s full name (up to 200 characters).');
    $paymentDate=$assignment['move_in'];
    $date=DateTime::createFromFormat('!Y-m-d',$paymentDate);
    if(!$date||$date->format('Y-m-d')!==$paymentDate||$paymentDate>date('Y-m-d')) throw new RuntimeException('The tenant’s move-in date must be valid and cannot be in the future to record an advance receipt.');
    if(!preg_match('/^[a-f0-9]{32}$/D',$idempotencyKey)) throw new RuntimeException('The advance receipt submission key is invalid; reload the page and try again.');
    $existing=one("SELECT p.id FROM payments p WHERE p.tenant_id=? AND p.voided_at IS NULL AND (p.reference LIKE 'INITIAL-ADVANCE:%' OR p.reference='ADVANCE-RECEIPT:1M' OR EXISTS(SELECT 1 FROM advance_applications aa WHERE aa.advance_payment_id=p.id)) ORDER BY p.id DESC LIMIT 1 FOR UPDATE",[$tenantId]);
    if($existing) throw new RuntimeException('A 1 Month Advance is already recorded for this tenant. Review Advance History before adding another.');
    if(one('SELECT id FROM payments WHERE idempotency_key=?',[$idempotencyKey])) throw new RuntimeException('This advance receipt has already been submitted.');
    query("INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(NULL,?,?,'Cash',?,?, 'ADVANCE-RECEIPT:1M',?,?,NULL)",[$tenantId,$amount,$payer,$paymentDate,$u['id'],$idempotencyKey]);
    $paymentId=(int)db()->lastInsertId();
    audit('Recorded unapplied one-month advance','payments',$paymentId,'Available advance balance '.money($amount).'; no billing statement or security deposit was changed.');
    return $paymentId;
}
function december_2025_advance_preview(bool $lock=false): array {
    $lockClause=$lock?' FOR UPDATE':'';
    $tenantRows=rows("SELECT t.id,t.name,t.move_in,t.status,a.id assignment_id,a.start_date,r.number room_number,r.rent
        FROM tenants t JOIN tenant_assignments a ON a.tenant_id=t.id AND a.end_date IS NULL
        JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id
        WHERE t.status='active' ORDER BY t.name,t.id".$lockClause);
    $preview=[];
    foreach($tenantRows as $tenant) {
        $cycle=initial_billing_cycle((string)$tenant['move_in']);
        if($cycle['period']!=='2025-12') continue;
        $tenantId=(int)$tenant['id'];
        $issues=[];
        if($tenant['start_date']!==$tenant['move_in']) $issues[]='Room assignment date does not match move-in date.';
        if((int)$tenant['rent']<=0) $issues[]='Monthly room rent must be greater than zero.';
        $receipts=rows("SELECT p.* FROM payments p WHERE p.tenant_id=? AND p.voided_at IS NULL
            AND (p.reference='ADVANCE-RECEIPT:1M' OR p.reference='INITIAL-ADVANCE:2025-12')
            ORDER BY p.id".$lockClause,[$tenantId]);
        $receipt=count($receipts)===1?$receipts[0]:null;
        if(count($receipts)!==1) $issues[]='Expected exactly one active December 1 Month Advance receipt.';
        $bill=one('SELECT * FROM billing WHERE tenant_id=? AND period=?'.$lockClause,[$tenantId,'2025-12']);
        $february=one('SELECT rent,previous_balance FROM billing WHERE tenant_id=? AND period=?'.$lockClause,[$tenantId,'2026-02']);
        $earliest=one('SELECT MIN(period) period FROM billing WHERE tenant_id=?'.$lockClause,[$tenantId]);
        if($february && (int)$february['rent']!==(int)$tenant['rent']) $issues[]='February 2026 rent does not match the current room rent.';
        if($february && (int)$february['previous_balance']!==0) $issues[]='February 2026 has a previous balance; review the historical billing sequence.';
        if($bill) {
            $application=one('SELECT aa.*,p.amount receipt_amount,p.reference receipt_reference,p.billing_id receipt_billing_id,p.voided_at receipt_voided
                FROM advance_applications aa JOIN payments p ON p.id=aa.advance_payment_id
                WHERE aa.billing_id=? AND aa.voided_at IS NULL'.$lockClause,[(int)$bill['id']]);
            $utilityRows=rows('SELECT type,amount FROM utility_charges WHERE billing_id=? ORDER BY type'.$lockClause,[(int)$bill['id']]);
            $utilityAmounts=['electricity'=>null,'water'=>null];
            foreach($utilityRows as $utilityRow) if(array_key_exists($utilityRow['type'],$utilityAmounts)) {
                if($utilityAmounts[$utilityRow['type']]!==null) $utilityAmounts[$utilityRow['type']]=-1;
                else $utilityAmounts[$utilityRow['type']]=(int)$utilityRow['amount'];
            }
            $zeroUtilities=count($utilityRows)===2&&(int)$utilityAmounts['electricity']===0&&(int)$utilityAmounts['water']===0;
            $isComplete=$receipt && $application
                && (int)$bill['rent']===(int)$receipt['amount']
                && (int)$bill['electricity']===0 && (int)$bill['water']===0
                && (int)$bill['previous_balance']===0 && (int)$bill['total_due']===(int)$bill['rent']
                && (int)$bill['advance_credit']===(int)$receipt['amount']
                && (int)$application['advance_payment_id']===(int)$receipt['id']
                && (int)$application['amount']===(int)$receipt['amount']
                && (int)$application['receipt_amount']===(int)$receipt['amount']
                && $application['receipt_reference']==='INITIAL-ADVANCE:2025-12'
                && (int)$application['receipt_billing_id']===(int)$bill['id']
                && $application['receipt_voided']===null && $zeroUtilities;
            if($isComplete) {
                $preview[]=['tenant_id'=>$tenantId,'name'=>$tenant['name'],'room_number'=>$tenant['room_number'],'rent'=>(int)$bill['rent'],'advance'=>(int)$receipt['amount'],'bill_id'=>(int)$bill['id'],'status'=>'complete','reason'=>''];
                continue;
            }
            $issues[]='A December 2025 statement already exists but does not match the required rent-only, fully-applied advance record.';
        } elseif(!$february || $earliest['period']!=='2026-02') {
            $issues[]='The retained billing history does not begin in February 2026; review before adding a historical statement.';
        }
        if($receipt) {
            if($receipt['reference']!=='ADVANCE-RECEIPT:1M'||$receipt['billing_id']!==null) $issues[]='The advance receipt is already linked or has an unexpected reference.';
            if((int)$receipt['amount']!==(int)$tenant['rent']) $issues[]='The advance amount does not match the current monthly rent.';
            if($receipt['payment_date']!==$tenant['move_in']) $issues[]='The advance receipt date does not match the recorded move-in date.';
            if($receipt['method']!=='Cash') $issues[]='The original advance receipt is not recorded as Cash.';
            if(one('SELECT id FROM advance_applications WHERE advance_payment_id=? AND voided_at IS NULL'.$lockClause,[(int)$receipt['id']])) $issues[]='The advance already has an active application.';
        }
        if(one('SELECT id FROM billing WHERE tenant_id=? AND period=?'.$lockClause,[$tenantId,'2026-01'])) $issues[]='A January 2026 statement exists; review the historical sequence before applying December.';
        $preview[]=[
            'tenant_id'=>$tenantId,'name'=>$tenant['name'],'room_number'=>$tenant['room_number'],
            'rent'=>(int)$tenant['rent'],'advance'=>(int)($receipt['amount']??0),
            'bill_id'=>null,'status'=>$issues?'review':'ready','reason'=>implode(' ',$issues),
        ];
    }
    return $preview;
}
function apply_december_2025_advances(int $adminId): array {
    if(!db()->inTransaction()) throw new RuntimeException('December 2025 advance applications must run inside a database transaction.');
    if(!one("SELECT id FROM users WHERE id=? AND role='admin' AND active=1 FOR UPDATE",[$adminId])) throw new RuntimeException('An active admin account is required to apply December 2025 advances.');
    $preview=december_2025_advance_preview(true);
    if(!$preview) throw new RuntimeException('No active tenants with a December 2025 first billing period were found.');
    foreach($preview as $tenant) {
        if($tenant['status']==='review') throw new RuntimeException($tenant['name'].': '.$tenant['reason'].' No December records were changed.');
    }
    $result=['bills_created'=>0,'already_applied'=>0,'advance_total'=>0,'bill_ids'=>[]];
    foreach($preview as $tenant) {
        if($tenant['status']==='complete') {
            $result['already_applied']++;
            $result['advance_total']+=(int)$tenant['advance'];
            $result['bill_ids'][]=(int)$tenant['bill_id'];
            continue;
        }
        $cycle=['period'=>'2025-12','cutoff'=>billing_date('2025-12','cutoff_day'),'due_date'=>billing_date('2025-12','due_day')];
        $receipt=one("SELECT p.* FROM payments p WHERE p.tenant_id=? AND p.reference='ADVANCE-RECEIPT:1M' AND p.billing_id IS NULL AND p.voided_at IS NULL FOR UPDATE",[(int)$tenant['tenant_id']]);
        if(!$receipt) throw new RuntimeException($tenant['name'].': the unapplied advance receipt could not be locked. No December records were changed.');
        query('INSERT INTO billing(tenant_id,assignment_id,period,cutoff,due_date,rent,electricity,water,previous_balance,total_due,created_by) VALUES(?,?,?,?,?,?,0,0,0,?,?)',[(int)$tenant['tenant_id'],(int)one('SELECT id FROM tenant_assignments WHERE tenant_id=? AND end_date IS NULL FOR UPDATE',[(int)$tenant['tenant_id']])['id'],$cycle['period'],$cycle['cutoff'],$cycle['due_date'],(int)$tenant['rent'],(int)$tenant['rent'],$adminId]);
        $billId=(int)db()->lastInsertId();
        query("INSERT INTO utility_charges(billing_id,type,amount) VALUES(?,'electricity',0),(?,'water',0)",[$billId,$billId]);
        $attached=query("UPDATE payments SET billing_id=?,reference='INITIAL-ADVANCE:2025-12',balance_after=0 WHERE id=? AND billing_id IS NULL AND reference='ADVANCE-RECEIPT:1M' AND voided_at IS NULL",[$billId,(int)$receipt['id']]);
        if($attached->rowCount()!==1) throw new RuntimeException($tenant['name'].': the original advance receipt could not be linked to December. The transaction was stopped.');
        query('INSERT INTO advance_applications(advance_payment_id,tenant_id,billing_id,amount,applied_by) VALUES(?,?,?,?,?)',[(int)$receipt['id'],(int)$tenant['tenant_id'],$billId,(int)$receipt['amount'],$adminId]);
        query('UPDATE billing SET advance_credit=? WHERE id=?',[(int)$receipt['amount'],$billId]);
        audit('Applied 1 Month Advance to December 2025','billing',$billId,'Receipt AD-'.str_pad((string)$receipt['id'],6,'0',STR_PAD_LEFT).'; rent '.money((int)$tenant['rent']).'; utilities ₱0.00; statement fully paid by advance.');
        $result['bills_created']++;
        $result['advance_total']+=(int)$receipt['amount'];
        $result['bill_ids'][]=$billId;
    }
    return $result;
}
function process_january_advance_application(int $billId,int $amount,string $payer,string $paymentDate): int {
    $u=require_role(['admin']);
    if(!db()->inTransaction()) throw new RuntimeException('January advance recording must be completed in a database transaction.');
    $bill=one("SELECT b.*,t.name,t.move_in,a.start_date,r.rent room_rent,uw.status waiver_status,uw.review_note FROM billing b JOIN tenants t ON t.id=b.tenant_id JOIN tenant_assignments a ON a.id=b.assignment_id JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id LEFT JOIN billing_utility_waivers uw ON uw.billing_id=b.id WHERE b.id=? AND b.period='2026-01' AND t.move_in>='2025-12-01' AND t.move_in<'2026-01-01' FOR UPDATE",[$billId]);
    if(!$bill) throw new RuntimeException('Choose a January 2026 bill for a tenant who moved in during December 2025.');
    if($bill['carried_to']) throw new RuntimeException('This January bill was carried forward; review the current statement instead.');
    if($bill['due_date']>=date('Y-m-d')) throw new RuntimeException('Only overdue January 2026 bills can receive this advance.');
    if($bill['waiver_status']!=='WAIVED'||(int)$bill['electricity']!==0||(int)$bill['water']!==0) throw new RuntimeException('The January utility waiver must be complete before applying an advance.');
    if(stripos((string)$bill['review_note'],'Payment verification conflict:')!==false) throw new RuntimeException('This bill has a conflicting payment verification record and requires Admin review before an advance can be applied.');
    if($payer===''||strlen($payer)>200) throw new RuntimeException('Enter the payer’s full name (up to 200 characters).');
    $paymentDateObject=DateTime::createFromFormat('!Y-m-d',$paymentDate);
    if(!$paymentDateObject||$paymentDateObject->format('Y-m-d')!==$paymentDate||$paymentDate<$bill['move_in']||$paymentDate>date('Y-m-d')) throw new RuntimeException('Payment date must be on or after move-in and cannot be in the future.');
    if($amount!==(int)$bill['rent']) throw new RuntimeException('The 1 Month Advance amount must equal the tenant’s January monthly rent of '.money((int)$bill['rent']).'.');
    $advancePayment=one("SELECT p.id FROM payments p WHERE p.billing_id=? AND p.tenant_id=? AND (p.reference LIKE 'INITIAL-ADVANCE:%' OR EXISTS(SELECT 1 FROM advance_applications aa WHERE aa.advance_payment_id=p.id AND aa.billing_id=p.billing_id AND aa.voided_at IS NULL)) ORDER BY p.id LIMIT 1 FOR UPDATE",[$billId,$bill['tenant_id']]);
    if($advancePayment) throw new RuntimeException('An advance receipt already exists for this January bill.');
    $application=one('SELECT id FROM advance_applications WHERE billing_id=? LIMIT 1 FOR UPDATE',[$billId]);
    if($application) throw new RuntimeException('An advance application already exists for this January bill.');
    if(one("SELECT id FROM payment_submissions WHERE billing_id=? AND status='pending' LIMIT 1 FOR UPDATE",[$billId])) throw new RuntimeException('A payment submission is awaiting verification for this bill.');
    if(one("SELECT id FROM cash_payment_requests WHERE billing_id=? AND status='pending' LIMIT 1 FOR UPDATE",[$billId])) throw new RuntimeException('A cash payment request is awaiting verification for this bill.');
    $payments=rows('SELECT p.amount,p.method,p.reference,p.voided_at,EXISTS(SELECT 1 FROM advance_applications aa WHERE aa.advance_payment_id=p.id AND aa.voided_at IS NULL) is_advance FROM payments p WHERE p.billing_id=? FOR UPDATE',[$billId]);
    $paid=0;
    foreach($payments as $payment) {
        if($payment['voided_at']||$payment['method']==='Deposit'||strpos((string)$payment['reference'],'INITIAL-ADVANCE:')===0||(int)$payment['is_advance']===1) continue;
        $paid+=(int)$payment['amount'];
    }
    $balance=max(0,(int)$bill['total_due']-$paid-(int)$bill['deposit_credit']-(int)$bill['advance_credit']);
    if($balance===0) throw new RuntimeException('This January bill has no remaining balance; an advance would risk a duplicate credit.');
    $appliedAmount=min($amount,$balance);
    $idempotency='january-2026-advance-'.$billId;
    if(one('SELECT id FROM payments WHERE idempotency_key=?',[$idempotency])) throw new RuntimeException('An advance receipt was already submitted for this bill.');
    $reference='INITIAL-ADVANCE:2026-01';
    query('INSERT INTO payments(billing_id,tenant_id,amount,method,payer,payment_date,reference,received_by,idempotency_key,balance_after) VALUES(?,?,?,\'Cash\',?,?,?,?,?,?)',[$billId,$bill['tenant_id'],$amount,$payer,$paymentDate,$reference,$u['id'],$idempotency,max(0,$balance-$appliedAmount)]);
    $paymentId=(int)db()->lastInsertId();
    query('INSERT INTO advance_applications(advance_payment_id,tenant_id,billing_id,amount,applied_by) VALUES(?,?,?,?,?)',[$paymentId,$bill['tenant_id'],$billId,$appliedAmount,$u['id']]);
    query('UPDATE billing SET advance_credit=advance_credit+? WHERE id=?',[$appliedAmount,$billId]);
    $remaining=$amount-$appliedAmount;
    notify((int)$bill['tenant_id'],$billId,'billing','One-month rent advance recorded','Your one-month rent advance was recorded. '.money($appliedAmount).' was applied to the January 2026 statement.'.($remaining>0?' Remaining advance: '.money($remaining).'.':''));
    audit('Recorded one-month rent advance for January bill','payments',$paymentId,'January 2026; received '.money($amount).'; applied '.money($appliedAmount).'; remaining '.money($remaining).'.');
    return $paymentId;
}
function process_security_deposit_record(int $tenantId,int $amount,string $receivedDate): int {
    $u=require_role(['admin']);
    if(!db()->inTransaction()) throw new RuntimeException('Security deposit recording must be part of a transaction.');
    if(!one("SELECT id FROM tenants WHERE id=? AND status='active' FOR UPDATE",[$tenantId])) throw new RuntimeException('Choose an active tenant.');
    if(one('SELECT id FROM deposits WHERE tenant_id=? LIMIT 1 FOR UPDATE',[$tenantId])) throw new RuntimeException('This tenant already has a recorded security deposit.');
    if($amount<=0) throw new RuntimeException('Deposit must be positive.');
    $received=DateTime::createFromFormat('!Y-m-d',$receivedDate);
    if(!$received || $received->format('Y-m-d')!==$receivedDate || $receivedDate>date('Y-m-d')) throw new RuntimeException('Deposit date cannot be in the future.');
    query('INSERT INTO deposits(tenant_id,amount,received_date,recorded_by) VALUES(?,?,?,?)',[$tenantId,$amount,$receivedDate,$u['id']]);
    $depositId=(int)db()->lastInsertId();
    audit('Recorded security deposit','deposits',$depositId);
    return $depositId;
}
function process_initial_movein_billing(int $tenantId,string $payer,string $paymentDate,?int $depositAmount=null): int {
    $u=require_role(['admin']);
    if(!db()->inTransaction()) throw new RuntimeException('Initial billing must be recorded in a transaction.');
    $assignment=one("SELECT t.id,t.status,a.id assignment_id,a.start_date,r.rent FROM tenants t JOIN tenant_assignments a ON a.tenant_id=t.id AND a.end_date IS NULL JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id WHERE t.id=? AND t.status='active' FOR UPDATE",[$tenantId]);
    if(!$assignment || !tenant_needs_initial_billing($tenantId)) throw new RuntimeException('This tenant is not eligible for initial billing or has already been billed.');
    $rent=(int)$assignment['rent'];
    $depositAmount=$depositAmount??$rent;
    if($depositAmount<=0) throw new RuntimeException('Deposit must be positive.');
    $deposit=one('SELECT * FROM deposits WHERE tenant_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE',[$tenantId]);
    if($deposit && ($deposit['applied_billing_id']!==null || $deposit['refunded_date']!==null || (int)$deposit['amount']!==$depositAmount)) throw new RuntimeException('The existing security deposit is settled or does not match the amount selected. Review it before recording both payments.');
    $paymentId=process_initial_advance_payment($tenantId,$payer,$paymentDate);
    if(!$deposit) process_security_deposit_record($tenantId,$depositAmount,$paymentDate);
    audit('Completed initial payment recording','billing',(int)one('SELECT billing_id FROM payments WHERE id=?',[$paymentId])['billing_id'],'Advance and security deposit were stored as separate records.');
    return $paymentId;
}
function apply_january_2026_policy_adjustment(int $adminId): array {
    if(!db()->inTransaction()) throw new RuntimeException('The January 2026 adjustment must run inside a database transaction.');
    if(!one("SELECT id FROM users WHERE id=? AND role='admin' AND active=1 FOR UPDATE",[$adminId])) throw new RuntimeException('An active admin account is required to apply the January adjustment.');
    $bills=rows("SELECT b.* FROM billing b JOIN tenants t ON t.id=b.tenant_id WHERE t.move_in>='2025-12-01' AND t.move_in<'2026-01-01' AND b.period='2026-01' ORDER BY b.id FOR UPDATE");
    if(!$bills) throw new RuntimeException('No January 2026 statements for December 2025 move-ins were found.');
    $result=['bills_updated'=>0,'bills_already_adjusted'=>0,'demo_payments_voided'=>0,'waived_total'=>0,'review_required'=>0];
    foreach($bills as $bill) {
        $billId=(int)$bill['id'];
        $paymentRows=rows("SELECT p.*,
            EXISTS(SELECT 1 FROM audit_logs al WHERE al.record_type='payments' AND al.record_id=p.id AND (LOWER(CONCAT(COALESCE(al.action,''),' ',COALESCE(al.details,''))) LIKE '%demo only%' OR LOWER(CONCAT(COALESCE(al.action,''),' ',COALESCE(al.details,''))) LIKE '%simulated payment%')) demo_only,
            EXISTS(SELECT 1 FROM audit_logs al WHERE al.record_type='payments' AND al.record_id=p.id AND LOWER(CONCAT(COALESCE(al.action,''),' ',COALESCE(al.details,''))) LIKE '%verified submitted payment and generated receipt%') verified
            FROM payments p WHERE p.billing_id=? ORDER BY p.id FOR UPDATE",[$billId]);
        $verifiedPaid=0;$demoPayments=[];
        foreach($paymentRows as $payment) {
            if($payment['voided_at']||$payment['method']==='Deposit') continue;
            if($payment['demo_only']&&$payment['verified']) throw new RuntimeException('Payment AD-'.$payment['id'].' has conflicting demo and verified audit markers.');
            if($payment['demo_only']) $demoPayments[]=$payment;
            elseif($payment['verified']) $verifiedPaid+=(int)$payment['amount'];
            else throw new RuntimeException('Payment AD-'.$payment['id'].' has no verified real-payment or explicit demo-only audit record; no financial changes were applied.');
        }
        $applicationRows=rows('SELECT amount FROM advance_applications WHERE billing_id=? AND voided_at IS NULL FOR UPDATE',[$billId]);
        $activeAdvance=array_sum(array_map(static fn(array $application):int=>(int)$application['amount'],$applicationRows));
        if($activeAdvance!==(int)$bill['advance_credit']) throw new RuntimeException('The recorded advance application total does not match January bill AD-B'.str_pad((string)$billId,5,'0',STR_PAD_LEFT).'.');
        $charges=rows('SELECT type,amount FROM utility_charges WHERE billing_id=? ORDER BY type FOR UPDATE',[$billId]);
        $utilityAmounts=['electricity'=>null,'water'=>null];
        foreach($charges as $charge) if(array_key_exists($charge['type'],$utilityAmounts)) {
            if($utilityAmounts[$charge['type']]!==null) throw new RuntimeException('Duplicate utility charge rows were found for billing record '.$billId.'.');
            $utilityAmounts[$charge['type']]=(int)$charge['amount'];
        }
        if($utilityAmounts['electricity']===null||$utilityAmounts['water']===null) throw new RuntimeException('Both utility charge records are required for billing record '.$billId.'.');
        $waiver=one('SELECT * FROM billing_utility_waivers WHERE billing_id=? FOR UPDATE',[$billId]);
        $adjustments=rows('SELECT type,amount FROM billing_adjustments WHERE billing_id=? ORDER BY id FOR UPDATE',[$billId]);
        $adjustmentTotal=0;
        foreach($adjustments as $adjustment) {
            if($adjustment['type']==='discount') $adjustmentTotal-=(int)$adjustment['amount'];
            elseif($adjustment['type']==='adjustment') $adjustmentTotal+=(int)$adjustment['amount'];
        }
        $expectedTotal=(int)$bill['rent']+(int)$bill['electricity']+(int)$bill['water']+(int)$bill['previous_balance']+$adjustmentTotal;
        if($expectedTotal!==(int)$bill['total_due']) throw new RuntimeException('The bill total does not reconcile with its recorded rent, utilities, balance, and adjustments; no financial changes were applied.');
        if($waiver) {
            if((int)$bill['electricity']!==0||(int)$bill['water']!==0||(int)$utilityAmounts['electricity']!==0||(int)$utilityAmounts['water']!==0||(int)$waiver['waived_amount']!==(int)$waiver['original_electricity']+(int)$waiver['original_water']) throw new RuntimeException('An existing utility waiver does not match the January bill; no financial changes were applied.');
            $result['bills_already_adjusted']++;
            $result['waived_total']+=(int)$waiver['waived_amount'];
            if((int)$waiver['review_required']) $result['review_required']++;
        } else {
            if((int)$utilityAmounts['electricity']!==(int)$bill['electricity']||(int)$utilityAmounts['water']!==(int)$bill['water']) throw new RuntimeException('The utility ledger does not match the January bill; no financial changes were applied.');
            $originalElectricity=(int)$bill['electricity'];$originalWater=(int)$bill['water'];
            $waivedAmount=$originalElectricity+$originalWater;
            $newTotal=(int)$bill['total_due']-$waivedAmount;
            if($newTotal<0) throw new RuntimeException('Waiving utilities would make the January bill total negative.');
            $credits=$activeAdvance;
            $overpayment=max(0,$verifiedPaid+$credits-$newTotal);
            $unpaid=max(0,$newTotal-$verifiedPaid-$credits);
            $reviewParts=[];
            if($activeAdvance===0) $reviewParts[]='No verified 1 Month Advance collection is recorded; no advance credit was created.';
            if($overpayment>0) $reviewParts[]='Retained verified payment(s) exceed the adjusted total by '.money($overpayment).'. No refund or credit was created.';
            elseif($unpaid>0) $reviewParts[]=money($unpaid).' remains due after verified payments and recorded 1 Month Advance credits.';
            else $reviewParts[]='Review the January utility waiver and payment allocation; no automatic refund or additional credit was created.';
            $reviewNote=implode(' ',$reviewParts).' Admin review is required.';
            query("INSERT INTO billing_utility_waivers(billing_id,tenant_id,period,original_electricity,original_water,waived_amount,status,reason,review_required,review_note,applied_by) VALUES(?,?, '2026-01',?,?,?,'WAIVED',?,1,?,?)",[$billId,$bill['tenant_id'],$originalElectricity,$originalWater,$waivedAmount,'First-month utility waiver for tenants who moved in during December 2025; original charges are retained for audit.',$reviewNote,$adminId]);
            $waiverId=(int)db()->lastInsertId();
            query("UPDATE utility_charges SET amount=0 WHERE billing_id=? AND type IN ('electricity','water')",[$billId]);
            query('UPDATE billing SET electricity=0,water=0,total_due=? WHERE id=?',[$newTotal,$billId]);
            query('INSERT INTO audit_logs(user_id,action,record_type,record_id,details) VALUES(?,?,?,?,?)',[$adminId,'Applied January 2026 utility waiver','billing_utility_waivers',$waiverId,'Bill AD-B'.str_pad((string)$billId,5,'0',STR_PAD_LEFT).'; original utilities '.money($waivedAmount).'; '. $reviewNote]);
            $result['bills_updated']++;
            $result['waived_total']+=$waivedAmount;
            $result['review_required']++;
        }
        foreach($demoPayments as $payment) {
            $reason='DEMO ONLY: simulated payment; no real funds were received.';
            $updated=query('UPDATE payments SET voided_at=UTC_TIMESTAMP(),voided_by=?,void_reason=? WHERE id=? AND voided_at IS NULL',[$adminId,$reason,$payment['id']]);
            if($updated->rowCount()===1) {
                query('INSERT INTO audit_logs(user_id,action,record_type,record_id,details) VALUES(?,?,?,?,?)',[$adminId,'Voided demo-only simulated payment','payments',$payment['id'],$reason.' Excluded from January 2026 collections; original receipt retained.']);
                $result['demo_payments_voided']++;
            }
        }
    }
    return $result;
}
function monthly_batch_preview(int $roomId,string $period,?array $utilityTotals=null,?array $consumptionPeriod=null): array {
    utility_period($period);
    $room=one("SELECT id,number,rent FROM rooms WHERE id=? AND status='active'",[$roomId]);
    if(!$room) throw new RuntimeException('Choose an active room for this billing run.');
    $consumptionPeriod=utility_consumption_period($consumptionPeriod);
    $snapshot=utility_snapshot($period,false,$roomId,$utilityTotals,$consumptionPeriod);
    $snapshotRoom=$snapshot['rooms'][(string)$roomId]??['electricity'=>0,'water'=>0,'legacy'=>true];
    $roomBills=rows('SELECT b.tenant_id FROM billing b JOIN tenant_assignments a ON a.id=b.assignment_id JOIN bed_spaces bs ON bs.id=a.bed_id WHERE b.period=? AND bs.room_id=?',[$period,$roomId]);
    $locked=false;
    foreach($roomBills as $bill) {
        $tenantId=(int)$bill['tenant_id'];
        if(!initial_advance_payment_for_period($tenantId,$period) || initial_utility_period_processed($tenantId,$period)) { $locked=true; break; }
    }
    $tenants=[];
    foreach(rows("SELECT a.id assignment_id,a.tenant_id,a.start_date,t.name,b.label,r.rent FROM tenant_assignments a JOIN tenants t ON t.id=a.tenant_id JOIN bed_spaces b ON b.id=a.bed_id JOIN rooms r ON r.id=b.room_id WHERE a.end_date IS NULL AND t.status='active' AND r.id=? ORDER BY t.name,a.tenant_id",[$roomId]) as $tenant) {
        $id=(int)$tenant['tenant_id'];$share=utility_share_from_snapshot($id,$snapshot);
        $old=rows('SELECT b.*,'.bill_payment_sum_sql('b').' paid FROM billing b WHERE tenant_id=? AND period<? AND carried_to IS NULL',[$id,$period]);
        $previous=array_sum(array_map('balance',$old));
        $latest=one('SELECT MAX(period) period FROM billing WHERE tenant_id=?',[$id]);
        $existing=one('SELECT id FROM billing WHERE tenant_id=? AND period=?',[$id,$period]);
        $pending=one("SELECT id FROM payment_submissions WHERE tenant_id=? AND status='pending' LIMIT 1",[$id]);
        $initialAdvance=initial_advance_payment_for_period($id,$period);
        $initialProcessed=$initialAdvance && initial_utility_period_processed($id,$period);
        $reason='';
        if($pending) $reason='A payment submission is awaiting verification.';
        elseif($initialAdvance && !$initialProcessed && $latest['period']===$period) $reason='';
        elseif($existing) $reason='Already billed for this period.';
        elseif(tenant_needs_initial_billing($id)) $reason='Complete initial move-in billing before regular room billing.';
        elseif($period<substr($tenant['start_date'],0,7)) $reason='Tenant moved in after this billing month.';
        $electricity=(int)$share['electricity'];$water=(int)$share['water'];
        $rent=(int)$tenant['rent'];
        $historicalBackfill=$latest['period']!==null && $latest['period']>$period;
        $tenants[]=['tenant_id'=>$id,'name'=>$tenant['name'],'bed'=>$tenant['label'],'rent'=>$rent,'electricity'=>$electricity,'water'=>$water,'previous'=>$previous,'total'=>$rent+$electricity+$water+$previous,'eligible'=>$reason==='','initial_advance'=>(bool)($initialAdvance&&!$initialProcessed),'historical_backfill'=>$historicalBackfill,'reason'=>$reason];
    }
    return ['room'=>['id'=>(int)$room['id'],'number'=>$room['number'],'utilities'=>(int)$snapshotRoom['electricity']+(int)$snapshotRoom['water'],'utility_locked'=>$locked||$snapshotRoom['legacy']],'period'=>$period,'consumption_start'=>$consumptionPeriod['start'],'consumption_end'=>$consumptionPeriod['end'],'tenants'=>$tenants,'total'=>array_sum(array_map(fn($tenant)=>$tenant['eligible']?$tenant['total']:0,$tenants))];
}
function monthly_batch_preview_response(): never {
    require_role(['admin']);
    header('Content-Type: application/json; charset=utf-8');
    try {
        $roomId=filter_var($_GET['room_id']??null,FILTER_VALIDATE_INT);
        if(!$roomId || $roomId<1) throw new RuntimeException('Choose a valid room.');
        $totals=null;
        if(array_key_exists('room_utilities',$_GET)) {
            if(!is_scalar($_GET['room_utilities'])) throw new RuntimeException('Enter a valid room utilities total.');
            $totals=['total'=>parse_amount($_GET['room_utilities'])];
        }
        $range=utility_consumption_period(['start'=>(string)($_GET['consumption_start']??''),'end'=>(string)($_GET['consumption_end']??'')]);
        $preview=monthly_batch_preview((int)$roomId,(string)($_GET['period']??''),$totals,$range);
        echo json_encode($preview,JSON_THROW_ON_ERROR);
    } catch(RuntimeException $error) { http_response_code(422);echo json_encode(['error'=>$error->getMessage()]); }
    exit;
}
function create_statement(int $tenant,string $period,string $cutoff,string $due,int $rent,int $discount=0,int $adjustment=0,string $discountReason='',string $adjustmentReason='',?array $utilityOverrides=null,bool $internal=false,?array $consumptionPeriod=null): int {
    $u=$internal?(user()??['id'=>null,'role'=>'admin']):require_role(['admin']);
    $a=one('SELECT * FROM tenant_assignments WHERE tenant_id=? AND end_date IS NULL',[$tenant]);
    if(!$a) throw new RuntimeException('Only actively assigned tenants can receive new monthly bills.');
    if(tenant_needs_initial_billing($tenant)) throw new RuntimeException('Complete initial move-in billing before creating a regular statement.');
    if(one("SELECT id FROM payment_submissions WHERE tenant_id=? AND status='pending'",[$tenant])) throw new RuntimeException('Review this tenant’s pending payment submissions before generating the next bill.');
    if($due<$cutoff) throw new RuntimeException('Due date must be on or after cutoff.');
    if($period<substr($a['start_date'],0,7)) throw new RuntimeException('Billing period cannot be before this stay began.');
    if(one('SELECT id FROM billing WHERE tenant_id=? AND period=?',[$tenant,$period])) throw new RuntimeException('This tenant has already been billed for this month.');
    $share=utility_share($tenant,$period,true,$consumptionPeriod);$electricity=$utilityOverrides['electricity']??$share['electricity'];$water=$utilityOverrides['water']??$share['water'];
    $old=rows('SELECT b.*,'.bill_payment_sum_sql('b').' paid FROM billing b WHERE tenant_id=? AND period<? AND carried_to IS NULL',[$tenant,$period]);
    $prev=array_sum(array_map('balance',$old)); $total=$rent+$electricity+$water+$prev-$discount+$adjustment;
    if($total<0) throw new RuntimeException('Discounts cannot exceed charges and previous balance.');
    if($discount>0 && trim($discountReason)==='') throw new RuntimeException('Please provide a discount reason.');
    if($adjustment!==0 && trim($adjustmentReason)==='') throw new RuntimeException('Please provide an adjustment reason.');
    query('INSERT INTO billing(tenant_id,assignment_id,period,cutoff,due_date,rent,electricity,water,previous_balance,total_due,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$tenant,$a['id'],$period,$cutoff,$due,$rent,$electricity,$water,$prev,$total,$u['id']]); $id=(int)db()->lastInsertId();
    foreach($old as $b) if(balance($b)>0) query('UPDATE billing SET carried_to=? WHERE id=?',[$id,$b['id']]);
    foreach([['electricity',$electricity],['water',$water]] as $charge) query('INSERT INTO utility_charges(billing_id,type,amount) VALUES(?,?,?)',[$id,...$charge]);
    if($discount>0) query("INSERT INTO billing_adjustments(billing_id,type,amount,reason,created_by) VALUES(?,'discount',?,?,?)",[$id,$discount,$discountReason,$u['id']]);
    if($adjustment!==0) query("INSERT INTO billing_adjustments(billing_id,type,amount,reason,created_by) VALUES(?,'adjustment',?,?,?)",[$id,$adjustment,$adjustmentReason,$u['id']]);
    notify($tenant,$id,'billing','Your statement is ready','Billing period: '.$period.'. Amount due: '.money($total).'. Due date: '.$due.'.');
    audit('Created billing statement','billing',$id,'Previous balance '.money($prev)); return $id;
}
function feature_action(string $action,array $u): bool {
    if(move_out_request_action($action,$u)) return true;
    if(departure_action($action)) return true;
    if(qr_management_action($action,$u)) return true;
    switch($action) {
    case 'initial_advance':
        require_role(['admin']);
        $paymentId=process_initial_advance_payment((int)required('tenant_id'),required('payer'),date_input('payment_date'));
        $_SESSION['action_return']='receipt&id='.$paymentId;
        return true;
    case 'record_unallocated_advance':
        require_role(['admin']);
        $paymentId=process_unallocated_advance_receipt((int)required('tenant_id'),cents('amount'),required('payer'),required('idempotency_key'));
        $_SESSION['action_message']='1 Month Advance recorded as an unapplied available balance. No bill or Security Deposit was changed.';
        $_SESSION['action_return']='deposits';
        return true;
    case 'january_advance':
        require_role(['admin']);
        process_january_advance_application((int)required('billing_id'),cents('amount'),required('payer'),date_input('payment_date'));
        $_SESSION['action_message']='1 Month Advance recorded and applied to the January balance. Any unused amount appears in Advance History.';
        $_SESSION['action_return']='deposits';
        return true;
    case 'apply_december_2025_advances':
        require_role(['admin']);
        $result=apply_december_2025_advances((int)$u['id']);
        $_SESSION['action_message']=$result['bills_created'].' December 2025 rent-only statements created; '.money($result['advance_total']).' in advances applied; utilities are ₱0.00. Existing statements were left unchanged.';
        $_SESSION['action_return']='deposits';
        return true;
    case 'initial_billing':
        require_role(['admin']);
        $depositAmount=isset($_POST['deposit_amount'])?cents('deposit_amount'):null;
        $paymentId=process_initial_movein_billing((int)required('tenant_id'),required('payer'),date_input('payment_date'),$depositAmount);
        $payment=one('SELECT billing_id FROM payments WHERE id=?',[$paymentId]);
        audit('Completed initial move-in billing','billing',(int)$payment['billing_id']);
        $_SESSION['action_return']='receipt&id='.$paymentId;
        return true;
    case 'batch_billing':
        require_role(['admin']); $roomId=(int)required('room_id'); $period=period_input(); $cutoff=date_input('cutoff'); $due=date_input('due_date');
        if(!one("SELECT id FROM rooms WHERE id=? AND status='active' FOR UPDATE",[$roomId])) throw new RuntimeException('Choose an active room for this billing run.');
        if($due<$cutoff) throw new RuntimeException('Due date must be on or after cutoff.');
        $selected=$_POST['selected']??[]; if(!is_array($selected)||!$selected) throw new RuntimeException('Select at least one tenant to bill.');
        $utilityTotals=['total'=>cents('room_utilities')];
        $consumptionPeriod=utility_consumption_period(['start'=>date_input('consumption_start'),'end'=>date_input('consumption_end')]);
        $discount=cents('discount');
        $discountReason=(string)($_POST['discount_reason']??'');
        if($discount>0 && trim($discountReason)==='') throw new RuntimeException('Please provide a discount reason.');
        $snapshot=utility_snapshot($period,true,$roomId,$utilityTotals,$consumptionPeriod);
        $count=0; $skipped=0;
        foreach(array_unique(array_map('intval',$selected)) as $tenant) {
            $a=one("SELECT a.*,r.rent,r.id room_id,t.status tenant_status FROM tenant_assignments a JOIN tenants t ON t.id=a.tenant_id JOIN bed_spaces b ON b.id=a.bed_id JOIN rooms r ON r.id=b.room_id WHERE a.tenant_id=? AND a.end_date IS NULL FOR UPDATE",[$tenant]);
            if(!$a || $a['tenant_status']!=='active' || (int)$a['room_id']!==$roomId) throw new RuntimeException('A selected tenant is not actively assigned to this room. Reload the billing run.');
            $last=one('SELECT period FROM billing WHERE tenant_id=? ORDER BY period DESC LIMIT 1',[$tenant]);
            $pending=one("SELECT id FROM payment_submissions WHERE tenant_id=? AND status='pending' LIMIT 1",[$tenant]);
            $initialBill=one('SELECT * FROM billing WHERE tenant_id=? AND period=? FOR UPDATE',[$tenant,$period]);
            $initialPending=$initialBill && initial_advance_payment_for_bill((int)$initialBill['id']) && !initial_utility_period_processed($tenant,$period);
            if($pending) { $skipped++; continue; }
            if($initialPending && $last && $last['period']===$period) {
                $share=utility_share_from_snapshot($tenant,$snapshot);
                $electricity=(int)$share['electricity'];$water=(int)$share['water'];
                $total=(int)$initialBill['total_due']+$electricity+$water;
                query('UPDATE billing SET electricity=?,water=?,total_due=? WHERE id=?',[$electricity,$water,$total,$initialBill['id']]);
                foreach([['electricity',$electricity],['water',$water]] as $charge) query('INSERT INTO utility_charges(billing_id,type,amount) VALUES(?,?,?) ON DUPLICATE KEY UPDATE amount=VALUES(amount)',[$initialBill['id'],...$charge]);
                mark_initial_utility_period_processed($tenant,$period);
                notify($tenant,(int)$initialBill['id'],'billing','Utility charges added','Eligible utilities for '.$consumptionPeriod['start'].' to '.$consumptionPeriod['end'].' were added to your initial statement.');
                audit('Finalized utilities on initial advance statement','billing',(int)$initialBill['id'],'Reading period '.$consumptionPeriod['start'].' to '.$consumptionPeriod['end'].'; utility share '.money($electricity+$water));
                $count++;
                continue;
            }
            if($initialBill || ($last && $last['period']===$period) || $period<substr($a['start_date'],0,7) || tenant_needs_initial_billing($tenant)) { $skipped++; continue; }
            create_statement($tenant,$period,$cutoff,$due,(int)$a['rent'],$discount,discountReason:$discountReason,consumptionPeriod:$consumptionPeriod); $count++;
        }
        audit('Generated monthly billing batch','billing',null,"$count statements created or initial statements completed; $skipped skipped (existing/newer statements).");
        $_SESSION['action_message']="$count statements created or completed; $skipped skipped (already billed or awaiting initial billing)."; return true;
    case 'void_payment':
        require_role(['admin']); $id=(int)required('payment_id'); $p=one('SELECT * FROM payments WHERE id=?',[$id]);
        if(!$p || $p['voided_at']) throw new RuntimeException('Payment is missing or already voided.');
        $b=$p['billing_id']?bill((int)$p['billing_id']):null;
        if($b && $b['carried_to']) throw new RuntimeException('This bill has been carried forward. Apply a documented correction on the current statement instead.');
        $reason=required('reason');
        $application=one('SELECT * FROM advance_applications WHERE advance_payment_id=? AND voided_at IS NULL FOR UPDATE',[$id]);
        if($application) {
            query('UPDATE billing SET advance_credit=GREATEST(0,advance_credit-?) WHERE id=?',[$application['amount'],$application['billing_id']]);
            query('UPDATE advance_applications SET voided_at=UTC_TIMESTAMP(),voided_by=?,void_reason=? WHERE id=?',[$u['id'],$reason,$application['id']]);
        }
        query('UPDATE payments SET voided_at=UTC_TIMESTAMP(),voided_by=?,void_reason=? WHERE id=?',[$u['id'],$reason,$id]);
        if($b) {
            $updatedBill=bill((int)$p['billing_id']);
            notify((int)$p['tenant_id'],(int)$p['billing_id'],'correction','Payment receipt corrected','Receipt AD-'.str_pad((string)$id,6,'0',STR_PAD_LEFT).' was voided. Reason: '.$reason.'. Updated balance: '.money(balance($updatedBill)).'.');
        } else {
            notify((int)$p['tenant_id'],null,'correction','Advance receipt corrected','Unapplied 1 Month Advance receipt AD-'.str_pad((string)$id,6,'0',STR_PAD_LEFT).' was voided. Reason: '.$reason.'.');
        }
        audit('Voided payment; original retained','payments',$id,$reason); return true;
    case 'request':
        require_role(['tenant']);
        $a=one('SELECT bs.room_id FROM tenant_assignments a JOIN bed_spaces bs ON bs.id=a.bed_id WHERE a.tenant_id=? AND a.end_date IS NULL',[$u['tenant_id']]);
        if(!$a) throw new RuntimeException('A current room assignment is needed to create a maintenance request.');
        $priority=required('priority'); if(!in_array($priority,['normal','urgent'],true)) throw new RuntimeException('Invalid priority.');
        query('INSERT INTO maintenance_requests(tenant_id,room_id,title,description,priority) VALUES(?,?,?,?,?)',[$u['tenant_id'],$a['room_id'],required('title'),required('description'),$priority]);
        audit('Submitted maintenance request','maintenance_requests',(int)db()->lastInsertId()); return true;
    case 'request_update':
        require_role(['admin']); $status=required('status'); $id=(int)required('request_id');
        if(!in_array($status,['open','in_progress','resolved'],true)||!one('SELECT id FROM maintenance_requests WHERE id=?',[$id])) throw new RuntimeException('Invalid request or status.');
        query('UPDATE maintenance_requests SET status=?,admin_note=?,updated_at=UTC_TIMESTAMP() WHERE id=?',[$status,required('admin_note'),$id]);
        audit('Updated maintenance request','maintenance_requests',$id,$status.' - '.required('admin_note')); return true;
    case 'announcement':
        require_role(['admin']); $expires=trim($_POST['expires_on']??'')!==''?date_input('expires_on'):null;
        if($expires && $expires<date('Y-m-d')) throw new RuntimeException('Choose an expiry date today or later.');
        query('INSERT INTO announcements(title,message,expires_on,created_by) VALUES(?,?,?,?)',[required('title'),required('message'),$expires,$u['id']]);
        audit('Published dormitory announcement','announcements',(int)db()->lastInsertId()); return true;
    case 'edit_announcement':
        require_role(['admin']);$id=(int)required('announcement_id');
        if(!one('SELECT id FROM announcements WHERE id=?',[$id]))throw new RuntimeException('Notice not found.');
        $expires=trim($_POST['expires_on']??'')!==''?date_input('expires_on'):null;
        $active=required('active');if(!in_array($active,['0','1'],true))throw new RuntimeException('Choose a valid publication status.');
        if($active==='1'&&$expires&&$expires<date('Y-m-d'))throw new RuntimeException('Published notices need an expiry date today or later.');
        query('UPDATE announcements SET title=?,message=?,expires_on=?,active=? WHERE id=?',[required('title'),required('message'),$expires,(int)$active,$id]);
        audit('Edited dormitory notice','announcements',$id);$_SESSION['action_message']=$active==='1'?'Notice published successfully.':'Notice archived successfully.';return true;
    case 'archive_announcement':
        require_role(['admin']); $id=(int)required('announcement_id'); query('UPDATE announcements SET active=0 WHERE id=?',[$id]); audit('Archived announcement','announcements',$id); return true;
    case 'settings':
        require_role(['admin']); $cutoff=(int)required('cutoff_day'); $due=(int)required('due_day');
        if($cutoff<1||$due<$cutoff||$due>31) throw new RuntimeException('Use day numbers 1–31, with the due day on or after cutoff.');
        foreach(['business_name'=>required('business_name'),'business_contact'=>trim($_POST['business_contact']??''),'business_address'=>trim($_POST['business_address']??''),'cutoff_day'=>(string)$cutoff,'due_day'=>(string)$due] as $k=>$v) query('INSERT INTO settings(`key`,value) VALUES(?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)',[$k,$v]);
        audit('Updated dormitory settings'); return true;
    default:return portal_action($action,$u);
    }
}
function billing_date(string $period,string $key): string {
    $day=min((int)setting($key,$key==='cutoff_day'?'15':'28'),(int)date('t',strtotime($period.'-01')));
    return $period.'-'.str_pad((string)$day,2,'0',STR_PAD_LEFT);
}
function validate_report_date_range(string $from,string $to): array {
    foreach([$from,$to] as $value) { $date=DateTime::createFromFormat('!Y-m-d',$value); if(!$date || $date->format('Y-m-d')!==$value) throw new RuntimeException('Invalid report date.'); }
    if($from>$to) throw new RuntimeException('Start date must be on or before end date.'); return [$from,$to];
}
function report_dates(): array {
    return validate_report_date_range((string)($_GET['from']??date('Y-m-01')),(string)($_GET['to']??date('Y-m-t')));
}
function aging_rows(): array {
    return rows('SELECT b.*,t.name,t.contact,t.email,'.bill_payment_sum_sql('b').' paid FROM billing b JOIN tenants t ON t.id=b.tenant_id WHERE b.carried_to IS NULL ORDER BY b.due_date,t.name');
}
function export_report(array $u): never {
    require_role(['admin']);
    if(password_change_required($u)) redirect('account');
    try { [$from,$to]=report_dates(); } catch(RuntimeException $e) { http_response_code(422); exit(e($e->getMessage())); }
    $type=$_GET['export']??''; $data=[];
    if($type==='collections') {
        $head=['Receipt','Tenant','Payer','Date','Method','Reference','Amount (PHP)','Received by'];
        foreach(rows("SELECT p.*,t.name,u.name receiver FROM payments p JOIN tenants t ON t.id=p.tenant_id JOIN users u ON u.id=p.received_by WHERE p.voided_at IS NULL AND p.method<>'Deposit' AND p.payment_date BETWEEN ? AND ? ORDER BY p.payment_date,p.id",[$from,$to]) as $p) $data[]=['AD-'.$p['id'],$p['name'],$p['payer'],$p['payment_date'],$p['method'],$p['reference'],number_format($p['amount']/100,2,'.',''),$p['receiver']];
    } elseif($type==='aging') {
        $head=['Bill','Tenant','Contact','Period','Due date','Balance (PHP)','Days past due','Status'];
        $unpaidFrom=$unpaidTo=null;
        if(array_key_exists('unpaid_from',$_GET)||array_key_exists('unpaid_to',$_GET)) [$unpaidFrom,$unpaidTo]=validate_report_date_range((string)($_GET['unpaid_from']??date('Y-m-01')),(string)($_GET['unpaid_to']??date('Y-m-t')));
        foreach(aging_rows() as $b) if(balance($b)>0 && ($unpaidFrom===null || ($b['due_date']>=$unpaidFrom && $b['due_date']<=$unpaidTo))) $data[]=[$b['id'],$b['name'],$b['contact'],$b['period'],$b['due_date'],number_format(balance($b)/100,2,'.',''),max(0,(int)(new DateTime($b['due_date']))->diff(new DateTime('today'))->format('%r%a')),status($b)];
    } else { http_response_code(400); exit('Invalid export.'); }
    audit('Exported financial report','reports',null,$type.' '.$from.' to '.$to);
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="dormitory-'.$type.'-'.date('Ymd').'.csv"');
    $out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF"); fputcsv($out,$head);
    foreach($data as $row) { $row=array_map(function($v) { $v=(string)($v??''); return preg_match('/^[=+@\-\t\r]/',$v)?"'".$v:$v; },$row); fputcsv($out,$row); }
    fclose($out); exit;
}
