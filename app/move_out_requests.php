<?php
function move_out_request_active(int $tenantId): ?array {
    ensure_move_out_requests_table();
    return one("SELECT * FROM move_out_requests WHERE tenant_id=? AND status IN ('pending','approved') ORDER BY id DESC LIMIT 1",[$tenantId]);
}

function move_out_unpaid_blocker(int $tenantId): ?string {
    $pending=one("SELECT COUNT(*) c,COALESCE(SUM(amount),0) s FROM payment_submissions WHERE tenant_id=? AND status='pending'",[$tenantId]);
    if($pending && (int)$pending['c']>0) return 'Cannot move out: you have pending payment submission(s) awaiting verification. Please wait for review or settle your balance before moving out.';
    $bills=rows('SELECT b.*,'.bill_payment_sum_sql('b').' paid FROM billing b WHERE b.tenant_id=? AND b.carried_to IS NULL',[$tenantId]);
    $unpaid=[];
    foreach($bills as $b) {
        if(balance($b)>0) $unpaid[]=$b['period'].' ('.money(balance($b)).')';
    }
    if($unpaid) return 'Cannot move out: all outstanding bills must be fully paid before requesting move-out. Unpaid bill(s): '.implode(', ',$unpaid).'.';
    return null;
}

function move_out_request_snapshot(array $u): array {
    $a=one('SELECT a.id assignment_id,a.tenant_id,r.id room_id,r.number room_number,bs.id bed_id,bs.label bed_label,d.id deposit_id,d.amount deposit_amount FROM tenant_assignments a JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id LEFT JOIN deposits d ON d.tenant_id=a.tenant_id AND d.applied_billing_id IS NULL AND d.refunded_date IS NULL WHERE a.tenant_id=? AND a.end_date IS NULL LIMIT 1',[$u['tenant_id']]);
    if(!$a) throw new RuntimeException('You must have an active room assignment before submitting a move-out request.');
    return $a;
}

function move_out_request_submit(array $u): void {
    require_role(['tenant']);
    ensure_move_out_requests_table();
    $tenantId=(int)$u['tenant_id'];
    if(move_out_request_active($tenantId)) throw new RuntimeException('You already have an active move-out request.');
    $date=date_input('requested_move_out_date');
    if($date<date('Y-m-d')) throw new RuntimeException('Move-out date cannot be in the past.');
    $depositRow=one('SELECT id,amount,applied_billing_id,refunded_date FROM deposits WHERE tenant_id=? ORDER BY id DESC LIMIT 1',[$tenantId]);
    if(!$depositRow || $depositRow['applied_billing_id'] || $depositRow['refunded_date']) throw new RuntimeException('A recorded security deposit is required before submitting a move-out request.');
    $block=move_out_unpaid_blocker($tenantId);
    if($block) throw new RuntimeException($block);
    $snap=move_out_request_snapshot($u);
    $note=trim((string)($_POST['tenant_note']??''));
    if(strlen($note)>1000) throw new RuntimeException('Note is too long.');
    query('INSERT INTO move_out_requests(tenant_id,requested_by,room_id,bed_id,room_number,bed_label,deposit_id,deposit_amount,requested_move_out_date,tenant_note) VALUES(?,?,?,?,?,?,?,?,?,?)',[
        $tenantId,$u['id'],$snap['room_id'],$snap['bed_id'],$snap['room_number'],$snap['bed_label'],$snap['deposit_id'],(int)($snap['deposit_amount']??0),$date,$note!==''?$note:null
    ]);
    $id=(int)db()->lastInsertId();
    audit('Submitted move-out request','move_out_requests',$id,'Requested move-out '.$date);
    notify($tenantId,null,'moveout','Move-out request submitted','Your move-out request for '.$date.' was submitted and is pending owner approval.');
    $_SESSION['action_message']='Move-out request submitted. Please wait for owner/admin approval.';
}

function move_out_request_cancel(array $u): void {
    require_role(['tenant']);
    ensure_move_out_requests_table();
    $id=(int)required('request_id');
    $req=one("SELECT * FROM move_out_requests WHERE id=? AND tenant_id=? FOR UPDATE",[$id,$u['tenant_id']]);
    if(!$req || $req['status']!=='pending') throw new RuntimeException('Only your own pending move-out request can be cancelled.');
    query("UPDATE move_out_requests SET status='cancelled' WHERE id=? AND status='pending'",[$id]);
    audit('Cancelled move-out request','move_out_requests',$id);
    notify((int)$u['tenant_id'],null,'moveout','Move-out request cancelled','Your pending move-out request was cancelled.');
    $_SESSION['action_message']='Move-out request cancelled.';
}

function move_out_request_review(array $u): void {
    require_role(['admin']);
    ensure_move_out_requests_table();
    $id=(int)required('request_id');
    $decision=required('decision');
    if(!in_array($decision,['approved','rejected'],true)) throw new RuntimeException('Invalid decision.');
    $req=one("SELECT r.*,t.name tenant_name FROM move_out_requests r JOIN tenants t ON t.id=r.tenant_id WHERE r.id=? FOR UPDATE",[$id]);
    if(!$req || $req['status']!=='pending') throw new RuntimeException('This move-out request was already reviewed.');
    $note=trim((string)($_POST['admin_note']??''));
    if($decision==='rejected' && $note==='') throw new RuntimeException('Please provide a reason for rejection.');
    $approvedDate=null;
    if($decision==='approved') {
        $approvedDate=date_input('approved_move_out_date');
        if($approvedDate<date('Y-m-d')) throw new RuntimeException('Approved move-out date cannot be in the past.');
        $tenant=one("SELECT id,status FROM tenants WHERE id=? AND status='active'",[$req['tenant_id']]);
        $assignment=one("SELECT id FROM tenant_assignments WHERE tenant_id=? AND end_date IS NULL",[$req['tenant_id']]);
        if(!$tenant || !$assignment) throw new RuntimeException('Tenant is no longer actively assigned.');
        $activeOther=one("SELECT id FROM move_out_requests WHERE tenant_id=? AND status='approved' AND id<>? LIMIT 1",[$req['tenant_id'],$id]);
        if($activeOther) throw new RuntimeException('This tenant already has an approved move-out request.');
        $block=move_out_unpaid_blocker((int)$req['tenant_id']);
        if($block) throw new RuntimeException($block);
        $dep=one('SELECT id,applied_billing_id,refunded_date FROM deposits WHERE tenant_id=? ORDER BY id DESC LIMIT 1',[$req['tenant_id']]);
        if(!$dep || $dep['applied_billing_id'] || $dep['refunded_date']) throw new RuntimeException('A recorded security deposit is required before approving move-out.');
    }
    query("UPDATE move_out_requests SET status=?,approved_move_out_date=?,admin_note=?,reviewed_by=?,reviewed_at=UTC_TIMESTAMP() WHERE id=? AND status='pending'",[$decision,$approvedDate,$note!==''?$note:null,$u['id'],$id]);
    if($decision==='approved') {
        audit('Approved move-out request','move_out_requests',$id,'Approved for '.$approvedDate);
        notify((int)$req['tenant_id'],null,'moveout','Move-out request approved','Your move-out request was approved for '.$approvedDate.'. You will remain assigned until that date.');
        $_SESSION['action_message']='Move-out request approved for '.$approvedDate.'.';
    } else {
        audit('Rejected move-out request','move_out_requests',$id,$note);
        notify((int)$req['tenant_id'],null,'moveout','Move-out request rejected','Your move-out request was rejected. Reason: '.$note);
        $_SESSION['action_message']='Move-out request rejected.';
    }
}

function process_move_out_request_row(array $req): void {
    $id=(int)$req['id'];
    $tenantId=(int)$req['tenant_id'];
    $tenant=one("SELECT * FROM tenants WHERE id=? FOR UPDATE",[$tenantId]);
    $reqRow=one("SELECT * FROM move_out_requests WHERE id=? FOR UPDATE",[$id]);
    if(!$tenant || !$reqRow || $reqRow['status']!=='approved') return;
    if($tenant['status']==='moved_out') {
        $deposit=one('SELECT refunded_date FROM deposits WHERE tenant_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE',[$tenantId]);
        if(!$deposit || !$deposit['refunded_date']) throw new RuntimeException('This tenant is already marked moved out. Verify the security deposit refund before completing the request.');
        query("UPDATE move_out_requests SET status='completed',processed_at=UTC_TIMESTAMP(),actual_move_out_date=COALESCE(actual_move_out_date,move_out,?) WHERE id=? AND status='approved'",[date('Y-m-d'),$id]);
        return;
    }
    if($tenant['status']!=='active') throw new RuntimeException('Only an active tenant can be moved out.');
    $assignment=one("SELECT a.*,r.rent FROM tenant_assignments a JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id WHERE a.tenant_id=? AND a.end_date IS NULL LIMIT 1 FOR UPDATE",[$tenantId]);
    if(!$assignment) throw new RuntimeException('The tenant no longer has an active bed assignment. Review the move-out and deposit records before proceeding.');
    $block=move_out_unpaid_blocker($tenantId);
    if($block) throw new RuntimeException($block);
    $deposit=one('SELECT * FROM deposits WHERE tenant_id=? FOR UPDATE',[$tenantId]);
    if(!$deposit || $deposit['applied_billing_id']!==null || $deposit['refunded_date']!==null || (int)$deposit['applied_amount']>0) throw new RuntimeException('A recorded, unsettled security deposit is required before processing move-out.');
    $depositAmount=(int)$deposit['amount'];
    if($depositAmount<=0) throw new RuntimeException('The security deposit amount must be positive before it can be refunded.');
    $actualDate=date('Y-m-d');
    $refundReason='Full security deposit refund; final rent and utilities were settled separately.';
    $refunded=query('UPDATE deposits SET refund_amount=?,deduction_reason=?,refunded_date=? WHERE id=? AND applied_billing_id IS NULL AND applied_amount=0 AND refunded_date IS NULL',[$depositAmount,$refundReason,$actualDate,$deposit['id']]);
    if($refunded->rowCount()!==1) throw new RuntimeException('The security deposit could not be recorded as refunded.');
    $released=query('UPDATE tenant_assignments SET end_date=? WHERE id=? AND tenant_id=? AND end_date IS NULL',[$actualDate,$assignment['id'],$tenantId]);
    if($released->rowCount()!==1) throw new RuntimeException('Assignment could not be released for move-out request #'.$id.'.');
    $moved=query("UPDATE tenants SET status='moved_out',move_out=?,final_covered_period=NULL WHERE id=? AND status='active'",[$actualDate,$tenantId]);
    if($moved->rowCount()!==1) throw new RuntimeException('Tenant could not be moved out for request #'.$id.'.');
    query("UPDATE move_out_requests SET status='completed',processed_at=UTC_TIMESTAMP(),actual_move_out_date=?,billing_id=NULL,deposit_id=COALESCE(deposit_id,?),deposit_amount=?,room_id=COALESCE(room_id,?),bed_id=COALESCE(bed_id,?),room_number=COALESCE(room_number,?),bed_label=COALESCE(bed_label,?) WHERE id=? AND status='approved'",[$actualDate,$deposit['id']??null,$depositAmount,$assignment['room_id']??$reqRow['room_id'],$assignment['bed_id']??$reqRow['bed_id'],$reqRow['room_number'],$reqRow['bed_label'],$id]);
    audit('Processed move-out request','move_out_requests',$id,json_encode(['approved_move_out_date'=>$reqRow['approved_move_out_date'],'actual_move_out_date'=>$actualDate,'deposit_refund_amount'=>$depositAmount,'deposit_refunded_date'=>$actualDate],JSON_UNESCAPED_UNICODE));
    notify($tenantId,null,'moveout','Move-out completed','Your approved move-out was processed on '.$actualDate.'. Full security deposit refund: '.money($depositAmount).', recorded on '.$actualDate.'. All recorded rent and utility bills were paid separately.');
}

function ensure_move_out_requests_table(): void {
    static $ready=false;
    if($ready) return;
    if(db()->inTransaction()) {
        try { query("SELECT 1 FROM move_out_requests LIMIT 1"); $ready=true; } catch(Throwable $e) {}
        return;
    }
    $dbName=db()->query('SELECT DATABASE()')->fetchColumn();
    $col=db()->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND COLUMN_NAME=?');
    foreach([
        ['tenants','final_covered_period','CHAR(7) NULL'],
        ['billing','deposit_credit','BIGINT NOT NULL DEFAULT 0'],
        ['billing','advance_credit','BIGINT NOT NULL DEFAULT 0'],
        ['deposits','applied_billing_id','INT UNSIGNED NULL'],
        ['deposits','applied_amount','BIGINT NOT NULL DEFAULT 0'],
        ['deposits','applied_at','DATETIME NULL'],
    ] as [$table,$column,$definition]) {
        $col->execute([$dbName,$table,$column]);
        if(!(int)$col->fetchColumn()) db()->exec('ALTER TABLE `'.$table.'` ADD COLUMN `'.$column.'` '.$definition);
    }
    $idx=db()->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=? AND TABLE_NAME='deposits' AND INDEX_NAME='uq_deposits_applied_billing_id'");
    $idx->execute([$dbName]);
    if(!(int)$idx->fetchColumn()) {
        try { db()->exec('ALTER TABLE deposits ADD UNIQUE KEY uq_deposits_applied_billing_id (applied_billing_id)'); } catch(Throwable $e) {}
    }
    $fk=db()->prepare("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=? AND TABLE_NAME='deposits' AND CONSTRAINT_NAME='fk_deposits_applied_billing'");
    $fk->execute([$dbName]);
    if(!(int)$fk->fetchColumn()) {
        try { db()->exec('ALTER TABLE deposits ADD CONSTRAINT fk_deposits_applied_billing FOREIGN KEY (applied_billing_id) REFERENCES billing(id)'); } catch(Throwable $e) {}
    }
    db()->exec("CREATE TABLE IF NOT EXISTS move_out_requests (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL, requested_by INT UNSIGNED NOT NULL,
 room_id INT UNSIGNED NULL, bed_id INT UNSIGNED NULL, room_number VARCHAR(50) NULL, bed_label VARCHAR(50) NULL,
 deposit_id INT UNSIGNED NULL, deposit_amount BIGINT NOT NULL DEFAULT 0,
 covered_month CHAR(7) NULL, requested_move_out_date DATE NOT NULL, approved_move_out_date DATE NULL, actual_move_out_date DATE NULL,
 status ENUM('pending','approved','rejected','cancelled','completed') NOT NULL DEFAULT 'pending',
 tenant_note TEXT NULL, admin_note TEXT NULL, reviewed_by INT UNSIGNED NULL, reviewed_at DATETIME NULL, processed_at DATETIME NULL,
 billing_id INT UNSIGNED NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 KEY ix_move_out_requests_tenant (tenant_id,status,id), KEY ix_move_out_requests_status (status,approved_move_out_date),
 FOREIGN KEY(tenant_id) REFERENCES tenants(id), FOREIGN KEY(requested_by) REFERENCES users(id), FOREIGN KEY(room_id) REFERENCES rooms(id),
 FOREIGN KEY(bed_id) REFERENCES bed_spaces(id), FOREIGN KEY(deposit_id) REFERENCES deposits(id), FOREIGN KEY(reviewed_by) REFERENCES users(id), FOREIGN KEY(billing_id) REFERENCES billing(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pm=one("SHOW COLUMNS FROM payments LIKE 'method'");
    if($pm && strpos((string)$pm['Type'],"'Deposit'")===false) db()->exec("ALTER TABLE payments MODIFY method ENUM('GCash','Cash','Personal Payment','Deposit') NOT NULL");
    $ready=true;
}

function move_out_request_processing_blocker(array $request): ?string {
    $tenantId=(int)$request['tenant_id'];
    $tenant=one('SELECT status FROM tenants WHERE id=?',[$tenantId]);
    if(!$tenant) return 'Tenant record not found.';
    if($tenant['status']==='moved_out') {
        $deposit=one('SELECT refunded_date FROM deposits WHERE tenant_id=? ORDER BY id DESC LIMIT 1',[$tenantId]);
        return $deposit && $deposit['refunded_date']?null:'Tenant is already marked moved out. Verify the deposit refund record before completing this request.';
    }
    if($tenant['status']!=='active') return 'Only an active tenant can be moved out.';
    if(!one('SELECT id FROM tenant_assignments WHERE tenant_id=? AND end_date IS NULL',[$tenantId])) return 'The tenant no longer has an active bed assignment.';
    $unpaid=move_out_unpaid_blocker($tenantId);
    if($unpaid) return $unpaid;
    $deposit=one('SELECT applied_billing_id,applied_amount,refunded_date FROM deposits WHERE tenant_id=? ORDER BY id DESC LIMIT 1',[$tenantId]);
    if(!$deposit || $deposit['applied_billing_id']!==null || (int)$deposit['applied_amount']>0 || $deposit['refunded_date']!==null) {
        return 'A recorded, unsettled security deposit is required before move-out.';
    }
    return null;
}

function move_out_request_finalize(array $u): void {
    require_role(['admin']);
    if(!db()->inTransaction()) throw new RuntimeException('Move-out finalization must run in a database transaction.');
    $id=(int)required('request_id');
    $request=one('SELECT * FROM move_out_requests WHERE id=? FOR UPDATE',[$id]);
    if(!$request || $request['status']!=='approved') throw new RuntimeException('Only an approved move-out request can be finalized.');
    if(!$request['approved_move_out_date'] || $request['approved_move_out_date']>date('Y-m-d')) {
        throw new RuntimeException('You can confirm move-out only on or after the approved move-out date.');
    }
    $blocker=move_out_request_processing_blocker($request);
    if($blocker) throw new RuntimeException($blocker);
    process_move_out_request_row($request);
    $completed=one("SELECT r.status request_status,t.status tenant_status,EXISTS(SELECT 1 FROM tenant_assignments a WHERE a.tenant_id=r.tenant_id AND a.end_date IS NULL) active_assignment FROM move_out_requests r JOIN tenants t ON t.id=r.tenant_id WHERE r.id=?",[$id]);
    if(!$completed || $completed['request_status']!=='completed' || $completed['tenant_status']!=='moved_out' || (bool)$completed['active_assignment']) {
        throw new RuntimeException('Move-out was not fully completed. The tenant must be moved out and the bed assignment released.');
    }
    $_SESSION['action_message']='Move-out completed, the full security deposit refund was recorded, and the tenant’s bed is available for reassignment.';
    $_SESSION['action_return']='departure';
}

function move_out_request_action(string $action,array $u): bool {
    switch($action) {
    case 'submit_move_out_request':
        move_out_request_submit($u); return true;
    case 'cancel_move_out_request':
        move_out_request_cancel($u); return true;
    case 'review_move_out_request':
        move_out_request_review($u); return true;
    case 'finalize_move_out_request':
        move_out_request_finalize($u); return true;
    default: return false;
    }
}

function tenant_move_out_view(array $u): void {
    ensure_move_out_requests_table();
    $room=one('SELECT r.number,bs.label FROM tenant_assignments a JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id WHERE a.tenant_id=? AND a.end_date IS NULL',[$u['tenant_id']]);
    $deposit=one('SELECT amount,refund_amount,applied_billing_id,refunded_date FROM deposits WHERE tenant_id=? ORDER BY id DESC LIMIT 1',[$u['tenant_id']]);
    $active=move_out_request_active((int)$u['tenant_id']);
    $requests=rows('SELECT r.*,d.refund_amount,d.refunded_date FROM move_out_requests r LEFT JOIN deposits d ON d.id=r.deposit_id WHERE r.tenant_id=? ORDER BY r.id DESC LIMIT 20',[$u['tenant_id']]);
    $bills=rows('SELECT b.*,'.bill_payment_sum_sql('b').' paid FROM billing b WHERE b.tenant_id=? AND b.carried_to IS NULL ORDER BY b.period DESC',[$u['tenant_id']]);
    $unpaid=[]; foreach($bills as $b){ $bal=balance($b); if($bal>0) $unpaid[]=['period'=>$b['period'],'balance'=>$bal]; }
    $pendingSubs=(int)one("SELECT COUNT(*) c FROM payment_submissions WHERE tenant_id=? AND status='pending'",[$u['tenant_id']])['c'];

    section_start('My move-out status','Submit a move-out request and wait for owner/admin approval.');
    echo '<div class="table-wrap"><table><tbody>';
    echo '<tr><th scope="row">Current room</th><td>'.($room?e('Room '.$room['number'].' / '.$room['label']):'Not assigned').'</td></tr>';
    $depositStatus='No deposit record';
    if($deposit){
        if($deposit['refunded_date']) $depositStatus=money($deposit['refund_amount']??$deposit['amount']).' (Already refunded on '.$deposit['refunded_date'].')';
        elseif($deposit['applied_billing_id']) $depositStatus=money($deposit['amount']).' (Applied/Used)';
        else $depositStatus=money($deposit['amount']).' (Available)';
    }
    echo '<tr><th scope="row">Deposit</th><td>'.e($depositStatus).'</td></tr>';
    echo '<tr><th scope="row">Unpaid bills</th><td>'.($unpaid?'<span class="status-pill status-pending">'.count($unpaid).' unpaid</span>':'<span class="status-pill status-active">None</span>').'</td></tr>';
    if($active) {
        echo '<tr><th scope="row">Request status</th><td>'.badge($active['status']).'</td></tr>';
        echo '<tr><th scope="row">Requested move-out date</th><td>'.e($active['requested_move_out_date']).'</td></tr>';
        echo '<tr><th scope="row">Approved move-out date</th><td>'.e($active['approved_move_out_date']?:'Pending approval').'</td></tr>';
    } else {
        echo '<tr><th scope="row">Active request</th><td>None</td></tr>';
    }
    echo '</tbody></table></div>';
    if($unpaid) {
        echo '<div class="notice" style="margin-top:12px"><strong>Pending / unpaid bills:</strong> Settle all recorded statements before move-out confirmation. The security deposit is refunded separately and cannot pay rent or utilities.</div>';
        echo '<div class="table-wrap"><table><thead><tr><th>Period</th><th>Outstanding balance</th></tr></thead><tbody>';
        foreach($unpaid as $ub) echo '<tr><td>'.e($ub['period']).'</td><td>'.money($ub['balance']).'</td></tr>';
        echo '</tbody></table></div>';
    }
    if($active && $active['status']==='pending') {
        form_start('cancel_move_out_request','departure','inline-form');
        echo '<input type="hidden" name="request_id" value="'.(int)$active['id'].'">';
        echo '<div class="form-actions"><button data-confirm="Cancel this move-out request?">Cancel request</button></div></form>';
    }
    echo '</section>';

    if(!$active) {
        section_start('Submit move-out request','Your move-out will be processed only after owner/admin approval and on the approved scheduled date.');
        if(!$room) {
            echo '<p class="empty">You need an active room assignment before submitting a move-out request.</p></section>';
        } else {
            $hasDeposit=$deposit && !$deposit['applied_billing_id'] && !$deposit['refunded_date'];
            if(!$hasDeposit) {
                echo '<div class="notice"><strong>Deposit required:</strong> A recorded security deposit is required before you can submit a move-out request. Please contact the dormitory office.</div></section>';
            } elseif($pendingSubs>0) {
                echo '<div class="notice"><strong>Not eligible for move-out:</strong> You have pending payment submission(s) awaiting verification. Please settle or wait for review before submitting a move-out request.</div></section>';
            } elseif($unpaid) {
                echo '<div class="notice"><strong>Not eligible for move-out:</strong> You must fully settle all recorded bills before submitting a move-out request. The security deposit is refunded separately after Admin confirmation.</div></section>';
            } else {
                form_start('submit_move_out_request','departure');
                field('Requested move-out date','requested_move_out_date','date',date('Y-m-d'),true,'min="'.date('Y-m-d').'"');
                echo '<label>Note (optional)<textarea name="tenant_note" rows="3" maxlength="1000"></textarea></label>';
                echo '<p class="form-wide muted">After Admin approval and on or after the approved date, an Admin must confirm the actual move-out. All recorded bills must be fully paid first; the system does not require a separate future covered-month bill. The full security deposit is refunded separately and the refund date is recorded when the Admin confirms the refund.</p>';
                submit('Submit move-out request','Submit this move-out request?');
                echo '</section>';
            }
        }
    } else {
        section_start('Submit move-out request');
        echo '<p class="empty">You already have an active move-out request. You can submit a new one after it is completed, rejected, or cancelled.</p></section>';
    }

    section_start('Move-out request history','Your previous move-out requests and their status.');
    echo '<div class="table-wrap"><table><thead><tr><th>Submitted</th><th>Requested date</th><th>Approved date</th><th>Status</th><th>Deposit refund</th><th>Notes</th></tr></thead><tbody>';
    if(!$requests) empty_row(6,'No move-out requests yet.');
    foreach($requests as $r) {
        $note=trim(($r['admin_note']?('Admin: '.$r['admin_note']):'').($r['tenant_note']?((($r['admin_note']?' ':'')).'You: '.$r['tenant_note']):''));
        $refundRecord=$r['refunded_date']?money($r['refund_amount']??0).'<small>Already refunded · '.e($r['refunded_date']).'</small>':'—';
        echo '<tr><td>'.e(substr((string)$r['created_at'],0,10)).'</td><td>'.e($r['requested_move_out_date']).'</td><td>'.e($r['approved_move_out_date']?:'—').'</td><td>'.badge($r['status']).'</td><td>'.$refundRecord.'</td><td>'.e($note?:'—').'</td></tr>';
    }
    echo '</tbody></table></div></section>';
}

function admin_move_out_view(array $u): void {
    ensure_move_out_requests_table();
    $pending=rows("SELECT r.*,t.name tenant_name,t.email tenant_email,t.contact tenant_contact FROM move_out_requests r JOIN tenants t ON t.id=r.tenant_id WHERE r.status='pending' ORDER BY r.created_at ASC,r.id ASC");
    $approved=rows("SELECT r.*,t.name tenant_name,t.email tenant_email,t.contact tenant_contact FROM move_out_requests r JOIN tenants t ON t.id=r.tenant_id WHERE r.status='approved' ORDER BY r.approved_move_out_date ASC,r.id ASC");
    $q=trim((string)($_GET['q']??''));
    $historySql="SELECT r.*,t.name tenant_name,t.email tenant_email,t.contact tenant_contact,ru.name reviewer_name,d.refund_amount,d.refunded_date FROM move_out_requests r JOIN tenants t ON t.id=r.tenant_id LEFT JOIN users ru ON ru.id=r.reviewed_by LEFT JOIN deposits d ON d.id=r.deposit_id WHERE r.status IN ('rejected','cancelled','completed')";
    $params=[];
    if($q!=='') { $historySql.=" AND (t.name LIKE ? OR CAST(r.tenant_id AS CHAR) LIKE ? OR r.room_number LIKE ? OR r.bed_label LIKE ?)"; $like='%'.$q.'%'; $params=[$like,$like,$like,$like]; }
    $historySql.=" ORDER BY r.id DESC LIMIT 200";
    $history=rows($historySql,$params);

    $eligible=[]; $ineligible=[];
    foreach($pending as $r) {
        $block=move_out_unpaid_blocker((int)$r['tenant_id']);
        $dep=one('SELECT id,applied_billing_id,refunded_date FROM deposits WHERE tenant_id=? ORDER BY id DESC LIMIT 1',[$r['tenant_id']]);
        $hasDeposit=$dep && !$dep['applied_billing_id'] && !$dep['refunded_date'];
        if($block || !$hasDeposit) { $r['_block']=$block ?: 'A recorded security deposit is required before move-out.'; $ineligible[]=$r; }
        else $eligible[]=$r;
    }
    section_start('Eligible move-out requests','Only tenants who are financially cleared and eligible for move-out are shown here.');
    if(!$eligible) echo '<p class="empty">No eligible move-out requests.</p>';
    foreach($eligible as $r) {
        echo '<article class="request-card"><div class="request-heading"><div><span class="eyebrow">Tenant ID #'.(int)$r['tenant_id'].'</span><h3>'.e($r['tenant_name']).'</h3></div>'.badge($r['status']).'</div>';
        echo '<div class="table-wrap"><table><tbody>';
        $rows=['Tenant full name'=>$r['tenant_name'],'Tenant ID'=>(string)$r['tenant_id'],'Current room'=>($r['room_number']?'Room '.$r['room_number']:'—'),'Current bed'=>($r['bed_label']?:'—'),'Requested move-out date'=>$r['requested_move_out_date'],'Request submission date'=>substr((string)$r['created_at'],0,10),'Deposit amount'=>money($r['deposit_amount']),'Contact'=>trim(($r['tenant_email']?:'').(($r['tenant_contact']??'')?' / '.$r['tenant_contact']:'')),'Outstanding bills'=>'None','Eligibility'=>'Eligible'];
        foreach($rows as $k=>$v) echo '<tr><th scope="row">'.e($k).'</th><td>'.e($v).'</td></tr>';
        echo '</tbody></table></div>';
        if($r['tenant_note']) echo '<p><strong>Tenant note:</strong> '.nl2br(e($r['tenant_note'])).'</p>';
        form_start('review_move_out_request','departure');
        echo '<input type="hidden" name="request_id" value="'.(int)$r['id'].'">';
        select_field('Decision','decision',['approved'=>'Approve','rejected'=>'Reject'],'approved');
        field('Approved move-out date','approved_move_out_date','date',$r['requested_move_out_date'],false,'min="'.date('Y-m-d').'"');
        echo '<label>Admin note / rejection reason<textarea name="admin_note" rows="2" maxlength="1000"></textarea></label>';
        echo '<p class="muted">If approved, the tenant stays assigned until the approved date. On or after that date, an Admin confirms the actual move-out and records the full security deposit refund. All final rent and utility statements must already be paid; the bed is released only if all checks succeed.</p>';
        submit('Save decision','Save this move-out request decision?');
        echo '</article>';
    }
    echo '</section>';
    if($ineligible) {
        section_start('Move-out requests pending payment/eligibility','These requests are not eligible for move-out until outstanding bills are fully paid and a deposit is recorded.');
        foreach($ineligible as $r) {
            echo '<article class="request-card"><div class="request-heading"><div><span class="eyebrow">Tenant ID #'.(int)$r['tenant_id'].'</span><h3>'.e($r['tenant_name']).'</h3></div><span class="badge pending">Not eligible</span></div>';
            echo '<div class="table-wrap"><table><tbody>';
            $rows=['Tenant full name'=>$r['tenant_name'],'Tenant ID'=>(string)$r['tenant_id'],'Requested move-out date'=>$r['requested_move_out_date'],'Deposit amount'=>money($r['deposit_amount']),'Reason'=>$r['_block']];
            foreach($rows as $k=>$v) echo '<tr><th scope="row">'.e($k).'</th><td>'.e($v).'</td></tr>';
            echo '</tbody></table></div></article>';
        }
        echo '</section>';
    }

    section_start('Approved move-outs','Approval does not free the bed. After the approved date and full payment of all statements, confirm the actual move-out and full deposit refund to release the bed.');
    echo '<div class="table-wrap"><table><thead><tr><th>Tenant</th><th>Room / bed</th><th>Approved date</th><th>Deposit refund</th><th>Status / blocker</th><th>Action</th></tr></thead><tbody>';
    if(!$approved) empty_row(6,'No approved move-outs scheduled.');
    foreach($approved as $r) {
        $due=(string)$r['approved_move_out_date']<=date('Y-m-d');
        $processingNote=$due?move_out_request_processing_blocker($r):null;
        echo '<tr><td>'.e($r['tenant_name']).'<small>ID #'.(int)$r['tenant_id'].'</small></td><td>'.e(($r['room_number']?'Room '.$r['room_number']:'—').' / '.($r['bed_label']?:'—')).'</td><td>'.e($r['approved_move_out_date']).'</td><td>'.money($r['deposit_amount']).'<small>Full refund</small></td><td>'.badge($r['status']).($processingNote?'<small>'.e($processingNote).'</small>':'').(!$due?'<small>Waiting for the approved date.</small>':'').'</td><td>';
        if(!$due) {
            echo '<small>Available on or after '.e($r['approved_move_out_date']).'.</small>';
        } elseif($processingNote) {
            echo '<span class="badge pending">Resolve blocker first</span>';
        } else {
            form_start('finalize_move_out_request','departure','inline-form');
            echo '<input type="hidden" name="request_id" value="'.(int)$r['id'].'">';
            submit('Confirm Move-Out & Refund Deposit','Confirm that '.(string)$r['tenant_name'].' has moved out and that the full security deposit was actually refunded? All bills must be paid. This records the refund date and releases the bed.');
        }
        echo '</td></tr>';
    }
    echo '</tbody></table></div></section>';

    section_start('Move-out history','Completed, rejected, and cancelled move-out records.');
    echo '<form method="get" class="inline-form" style="margin-bottom:12px"><input type="hidden" name="page" value="departure"><label>Search history<input type="text" name="q" value="'.e($q).'" placeholder="Tenant, ID, room, or bed"></label><div class="form-actions"><button>Search</button></div></form>';
    echo '<div class="table-wrap"><table><thead><tr><th>Tenant</th><th>Former room / bed</th><th>Deposit</th><th>Refund amount / date</th><th>Requested / Approved / Actual</th><th>Status</th><th>Review / Processing</th></tr></thead><tbody>';
    if(!$history) empty_row(7,'No move-out history yet.');
    foreach($history as $r) {
        $review=$r['reviewer_name']?($r['reviewer_name'].($r['reviewed_at']?' · '.substr((string)$r['reviewed_at'],0,16):'')):'—';
        if($r['admin_note']) $review.=' · '.$r['admin_note'];
        $processing=$r['processed_at']?('Processed '.substr((string)$r['processed_at'],0,16)):'Not processed';
        $refundRecord=$r['refunded_date']?money($r['refund_amount']??0).'<small>'.e($r['refunded_date']).'</small>':'—';
        echo '<tr><td>'.e($r['tenant_name']).'<small>ID #'.(int)$r['tenant_id'].' · '.e(trim(($r['tenant_email']?:'').(($r['tenant_contact']??'')?' / '.$r['tenant_contact']:''))).'</small></td><td>'.e(($r['room_number']?'Room '.$r['room_number']:'—').' / '.($r['bed_label']?:'—')).'</td><td>'.money($r['deposit_amount']).'</td><td>'.$refundRecord.'</td><td><small>Submitted: '.e(substr((string)$r['created_at'],0,10)).'</small><small>Requested: '.e($r['requested_move_out_date']).'</small><small>Approved: '.e($r['approved_move_out_date']?:'—').'</small><small>Actual: '.e($r['actual_move_out_date']?:'—').'</small></td><td>'.badge($r['status']).'</td><td><small>'.e($review).'</small><small>'.e($processing).'</small></td></tr>';
    }
    echo '</tbody></table></div></section>';
}
