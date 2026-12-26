<?php
function assignment_panel(?int $tenantId=null,?int $bedId=null,string $return='tenants'): void {
    $beds=available_beds();$tenants=rows("SELECT t.* FROM tenants t WHERE t.status='active' AND NOT EXISTS(SELECT 1 FROM tenant_assignments a WHERE a.tenant_id=t.id AND a.end_date IS NULL) ORDER BY t.name");
    section_start('Assign a tenant','Select a tenant, bed, and move-in date.');
    if(!$beds||!$tenants) { echo '<p class="empty">'.(!$beds?'No beds are available in active rooms.':'All active tenants are assigned. Register new tenants from the login page.').'</p></section>'; return; }
    $rooms=rows("SELECT r.id,r.number,(SELECT COUNT(*) FROM bed_spaces b WHERE b.room_id=r.id) bed_count FROM rooms r WHERE r.status='active' ORDER BY r.number");
    $bedsByRoom=[];$roomByBed=[];
    foreach($beds as $bed) { $roomId=(int)$bed['room_id'];$bedsByRoom[$roomId][]=$bed;$roomByBed[(int)$bed['id']]=$roomId; }
    $selectedRoom=$bedId&&isset($roomByBed[$bedId])?$roomByBed[$bedId]:0;
    if(!$selectedRoom) foreach($rooms as $room) if(!empty($bedsByRoom[(int)$room['id']])) { $selectedRoom=(int)$room['id'];break; }
    form_start('assign_tenant',$return);$options=[];foreach($tenants as $t)$options[$t['id']]=$t['name'].' · '.$t['email'];select_field('Tenant awaiting assignment','tenant_id',$options,$tenantId??array_key_first($options));
    echo '<label>Room<select name="room_id" required data-assignment-room>';
    foreach($rooms as $room) { $available=count($bedsByRoom[(int)$room['id']]??[]);$total=(int)$room['bed_count'];$text=$available?$available.' of '.$total.' beds available':'No available beds';echo '<option value="'.e($room['id']).'" '.((int)$room['id']===$selectedRoom?'selected':'').'>Room '.e($room['number']).' — '.e($text).'</option>'; }
    echo '</select></label><label>Available bed<select name="bed_id" required data-assignment-bed>';
    foreach($rooms as $room) foreach($bedsByRoom[(int)$room['id']]??[] as $bed) echo '<option value="'.e($bed['id']).'" data-room="'.e($room['id']).'"'.((int)$room['id']!==$selectedRoom?' hidden':'').($bedId===(int)$bed['id']?' selected':'').'>'.e($bed['label']).'</option>';
    echo '</select></label><p class="form-wide muted" data-assignment-status role="status">Available beds in the selected room.</p>';
    field('Move-in date','move_in','date',date('Y-m-d'),true,'max="'.date('Y-m-d').'"');echo '<p class="form-wide muted">Assignment applies to future bills; it does not create a bill or payment.</p>';submit('Confirm room assignment');echo '</section>';
}
function resident_directory(): void {
    $all=rows('SELECT t.*,r.number,b.label,u.username FROM tenants t LEFT JOIN tenant_assignments a ON a.tenant_id=t.id AND a.end_date IS NULL LEFT JOIN bed_spaces b ON b.id=a.bed_id LEFT JOIN rooms r ON r.id=b.room_id LEFT JOIN users u ON u.tenant_id=t.id ORDER BY t.name');
    $selected=(int)($_GET['tenant_id']??0);$resident=null;foreach($all as $t)if((int)$t['id']===$selected)$resident=$t;
    $requestedRoomId=(int)($_GET['room_id']??0);$requestedBedId=(int)($_GET['bed_id']??0);$openNewTenant=!$resident&&$requestedRoomId>0&&$requestedBedId>0;
    $unassigned=count(array_filter($all,fn($t)=>$t['status']==='active'&&!$t['number']));
    echo '<div class="operation-summary"><div><span>Awaiting assignment</span><strong>'.$unassigned.'</strong></div><div><span>Assigned tenants</span><strong>'.count(assigned()).'</strong></div><div><span>Available beds</span><strong>'.count(available_beds()).'</strong></div></div>';
    if(!$resident) { echo '<details class="panel" id="assign-resident"><summary>Assign room / bed</summary>'; assignment_panel(); echo '</details>'; }
    if($resident) {
        $t=$resident;section_start($t['name'],'');echo '<div class="resident-profile"><div><span class="eyebrow">CURRENT ACCOMMODATION</span><h3>'.($t['number']?'Room '.e($t['number']).' / '.e($t['label']):'Awaiting room assignment').'</h3>'.badge($t['status']).'<p>'.e($t['email']).'<br>'.e($t['contact']).'</p></div><a class="button" href="?page=tenants">Back to tenants</a></div>';form_start('tenant_update','tenants');echo '<input type="hidden" name="tenant_id" value="'.$t['id'].'">';field('Full name','name','text',$t['name']);field('Email','email','email',$t['email']);field('Contact number','contact','tel',$t['contact'],true,'maxlength="11" minlength="11" inputmode="numeric" pattern="09[0-9]{9}"');submit('Save tenant details');echo '</section>';
        if($t['status']==='active'&&!$t['number']) assignment_panel((int)$t['id']);
        if($t['status']==='active'&&$t['number']) { section_start('Change accommodation','Existing bills and assignment history are retained.');$beds=bed_options();if($beds){form_start('transfer','tenants');echo '<input type="hidden" name="tenant_id" value="'.$t['id'].'">';select_field('New room / bed','bed_id',$beds);field('Transfer date','transfer_date','date',date('Y-m-d'),true,'max="'.date('Y-m-d').'"');submit('Confirm transfer');}echo '<a class="button" href="?page=departure&tenant_id='.$t['id'].'">Calculate move-out bill</a></section>'; }
        section_start('Accommodation history');foreach(rows('SELECT a.*,r.number,b.label FROM tenant_assignments a JOIN bed_spaces b ON b.id=a.bed_id JOIN rooms r ON r.id=b.room_id WHERE tenant_id=? ORDER BY a.id DESC',[$t['id']]) as $a)echo '<div class="history-row"><strong>Room '.e($a['number']).' / '.e($a['label']).'</strong><span>'.e($a['start_date']).' — '.e($a['end_date']??'Current').'</span></div>';echo '<p>Account: '.($t['username']?e($t['username']):'No linked account').'</p></section>';
    }
    $balances=[];$states=[];
    foreach(aging_rows() as $b) { $id=$b['tenant_id'];$balances[$id]=($balances[$id]??0)+balance($b);$state=status($b);if(!isset($states[$id])||$state==='overdue'||($state==='partial'&&$states[$id]!=='overdue')||($state==='unpaid'&&$states[$id]==='paid'))$states[$id]=$state; }
    section_start('Tenant directory','Balances include confirmed payments only.');
    echo '<div class="directory-toolbar"><input class="table-search" data-search="tenant-table" placeholder="Search name, room, or contact" aria-label="Search tenants"><a class="button primary" href="#add-resident">Add Tenant</a></div><div class="table-wrap"><table id="tenant-table"><thead><tr><th>Tenant / contact</th><th>Room &amp; bed</th><th>Move-in date</th><th>Status</th><th>Current balance</th><th>Payment status</th><th>Actions</th></tr></thead><tbody>';
    if(!$all)empty_row(7);
    foreach($all as $t)echo '<tr><td><strong>'.e($t['name']).'</strong><small>'.e($t['contact']).'</small><small>'.e($t['email']).'</small></td><td>'.($t['number']?'Room '.e($t['number']).' / '.e($t['label']):'<span class="assignment-waiting">Awaiting assignment</span>').'</td><td>'.e($t['move_in']?:'Not moved in').'</td><td>'.badge($t['status']).'</td><td>'.money($balances[$t['id']]??0).'</td><td>'.(isset($states[$t['id']])?badge($states[$t['id']]):'No statement').'</td><td><div class="resident-actions"><a href="?page=tenants&tenant_id='.$t['id'].'">View / Edit</a>'.($t['status']==='active'?'<a href="?page=tenants&tenant_id='.$t['id'].'">'.($t['number']?'Transfer bed':'Assign room').'</a>':'').'<a href="?page=ledger&tenant_id='.$t['id'].'">Billing History</a></div></td></tr>';
    echo '</tbody></table></div></section><details class="panel" id="add-resident"'.($openNewTenant?' open':'').'><summary>Add Tenant</summary>';tenant_registration_form('tenants',$requestedRoomId,$requestedBedId);echo '</details>';

}
function room_inventory(): void {
    $bedId=(int)($_GET['bed_id']??0);
    if($bedId) {
        $bed=one('SELECT b.*,r.number,r.rent,r.status,t.name,t.id tenant_id FROM bed_spaces b JOIN rooms r ON r.id=b.room_id LEFT JOIN tenant_assignments a ON a.bed_id=b.id AND a.end_date IS NULL LEFT JOIN tenants t ON t.id=a.tenant_id WHERE b.id=?',[$bedId]);
        if($bed) {
            echo '<section class="panel bed-selection"><span class="eyebrow">SELECTED BED</span><h2>Room '.e($bed['number']).' / '.e($bed['label']).'</h2><p>'.money($bed['rent']).' monthly rent</p>';
            if($bed['tenant_id']) echo '<p>Occupied by <strong>'.e($bed['name']).'</strong></p><a class="button" href="?page=tenants&tenant_id='.$bed['tenant_id'].'">Open tenant / transfer</a>';
            elseif($bed['status']!=='active') echo '<div class="notice">This room is under maintenance. Assignment is unavailable.</div>';
            echo '</section>';
            if(!$bed['tenant_id']&&$bed['status']==='active') echo '<a class="button primary" href="?page=tenants&room_id='.(int)$bed['room_id'].'&bed_id='.(int)$bed['id'].'#add-resident">Register tenant for this bed</a>';
        }
    }
    echo '<div class="room-grid">';
    foreach(rows('SELECT * FROM rooms ORDER BY number') as $r) {
        $beds=rows('SELECT b.*,t.name FROM bed_spaces b LEFT JOIN tenant_assignments a ON a.bed_id=b.id AND a.end_date IS NULL LEFT JOIN tenants t ON t.id=a.tenant_id WHERE b.room_id=? ORDER BY b.id',[$r['id']]);
        $occupied=count(array_filter($beds,fn($b)=>$b['name']!==null));
        $bedCount=count($beds);
        echo '<section class="panel room-card"><div class="panel-heading"><div><h2>Room '.e($r['number']).'</h2><p class="muted">'.money($r['rent']).' per bed / month &middot; '.($bedCount===1?'Single room':'Shared room').'</p></div>'.badge($r['status']).'</div>';
        echo '<div class="bed-grid">';
        foreach($beds as $b) { $target=$r['status']==='active'&&!$b['name']?'?page=tenants&room_id='.(int)$r['id'].'&bed_id='.(int)$b['id'].'#add-resident':'?page=rooms&bed_id='.(int)$b['id'];echo '<a href="'.e($target).'" class="bed bed-link '.($b['name']?'occupied':'available').'" aria-label="'.e($b['label'].': '.($b['name']??'Available')).'"><span>▰</span><strong>'.e($b['label']).'</strong><small>'.e($b['name']??($r['status']==='active'?'Assign tenant':'Maintenance')).'</small></a>'; }
        echo '</div><div class="room-capacity"><strong>'.$occupied.' / '.$bedCount.' occupied</strong><span>'.($r['status']==='active'?$bedCount-$occupied:0).' available</span></div><details><summary>Room settings</summary>';
        form_start('room_update','rooms');
        echo '<input type="hidden" name="room_id" value="'.$r['id'].'">';
        field('Room name / number','number','text',$r['number'],true,'maxlength="50"');
        field('Bed capacity','capacity','number',$bedCount,true,'min="1" max="30"');
        amount_field('Monthly rent per bed','rent',$r['rent']/100);
        select_field('Status','status',['active'=>'Active','maintenance'=>'Maintenance'],$r['status']);
        submit('Save room settings');
        form_start('room_delete','rooms');
        echo '<input type="hidden" name="room_id" value="'.$r['id'].'">';
        submit('Remove room','Remove this room only if it has no tenant history or linked records.');
        echo '</details></section>';
    }
    echo '</div><details class="panel"><summary>Add a room</summary>';
    form_start('room','rooms');
    field('Room name / number','number','text','',true,'maxlength="50"');
    field('Bed capacity','capacity','number',4,true,'min="1" max="30"');
    amount_field('Monthly rent per bed','rent',5000);
    submit('Create room');
    echo '</details>';
}
function staff_room_inventory(): void {
    echo '<div class="room-grid">';
    foreach(rows('SELECT * FROM rooms ORDER BY number') as $r) {
        $beds=rows('SELECT b.*,t.name FROM bed_spaces b LEFT JOIN tenant_assignments a ON a.bed_id=b.id AND a.end_date IS NULL LEFT JOIN tenants t ON t.id=a.tenant_id WHERE b.room_id=? ORDER BY b.id',[$r['id']]);
        $occupied=count(array_filter($beds,fn($b)=>$b['name']!==null));
        $bedCount=count($beds);
        echo '<section class="panel room-card"><div class="panel-heading"><div><h2>Room '.e($r['number']).'</h2><p class="muted">'.money($r['rent']).' per bed / month &middot; '.($bedCount===1?'Single room':'Shared room').'</p></div>'.badge($r['status']).'</div><div class="bed-grid">';
        foreach($beds as $b) echo '<div class="bed '.($b['name']?'occupied':'available').'"><span>▰</span><strong>'.e($b['label']).'</strong><small>'.e($b['name']??($r['status']==='active'?'Available':'Maintenance')).'</small></div>';
        echo '</div><div class="room-capacity"><strong>'.$occupied.' / '.$bedCount.' occupied</strong><span>'.($r['status']==='active'?$bedCount-$occupied:0).' available</span></div></section>';
    }
    echo '</div>';
}
function document_header(string $title,string $reference,string $date): void {
    echo '<header class="document-header"><div><div class="document-brand"><img class="system-logo" src="assets/system-logo.png" alt=""></div><h2>'.e(setting('business_name','Angelina’s Dormitory')).'</h2><p>'.e(setting('business_address')?:'Dormitory administration office').'<br>'.e(setting('business_contact')).'</p></div><div class="document-number"><span>'.e($title).'</span><strong>'.e($reference).'</strong><small>'.e($date).'</small></div></header>';
}
function professional_statement(array $u): void {
    $b=bill((int)($_GET['id']??0));if(!$b||($u['role']==='tenant'&&(int)$b['tenant_id']!==(int)$u['tenant_id'])){http_response_code(404);echo '<div class="notice error">Statement not found.</div>';return;}
    $a=one('SELECT r.number,bs.label FROM tenant_assignments a JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id WHERE a.id=?',[$b['assignment_id']]);$ref='AD-B'.str_pad((string)$b['id'],5,'0',STR_PAD_LEFT);
    echo '<div class="document-toolbar no-print"><a class="button" href="?page=billing">Back to statements</a><button type="button" class="primary" data-print>Print / save PDF</button></div><section class="panel printable business-document">';document_header('STATEMENT OF ACCOUNT',$ref,'Billing period: '.$b['period']);echo '<div class="document-parties"><div><span>BILLED TO</span><strong>'.e($b['name']).'</strong><p>'.e($b['email']).'<br>Room '.e($a['number']).' · '.e($a['label']).'</p></div><div><span>PAYMENT SCHEDULE</span><p>Cutoff: <strong>'.e($b['cutoff']).'</strong><br>Due date: <strong>'.e($b['due_date']).'</strong></p>'.badge(status($b)).'</div></div><table class="document-table"><thead><tr><th>Description</th><th>Amount (PHP)</th></tr></thead><tbody>';
    $adjustments=rows('SELECT * FROM billing_adjustments WHERE billing_id=? ORDER BY id',[$b['id']]);$otherCharges=0;$discounts=[];
    foreach($adjustments as $adj){if($adj['type']==='discount'&&(int)$adj['amount']>0)$discounts[]=$adj;elseif($adj['type']==='adjustment')$otherCharges+=(int)$adj['amount'];}
    $utilityWaiver=one('SELECT original_electricity,original_water FROM billing_utility_waivers WHERE billing_id=?',[$b['id']]);
    echo '<tr><td>Monthly bed rental</td><td>'.money($b['rent']).'</td></tr>';
    if($utilityWaiver) echo '<tr><td>Electricity and water — WAIVED</td><td>'.money(0).'</td></tr>';
    else echo '<tr><td>Electricity</td><td>'.money($b['electricity']).'</td></tr><tr><td>Water</td><td>'.money($b['water']).'</td></tr>';
    foreach($adjustments as $adj)if($adj['type']==='adjustment')echo '<tr><td>Other charge / adjustment<small>'.e($adj['reason']).'</small></td><td>'.money($adj['amount']).'</td></tr>';
    echo '<tr><td>Subtotal</td><td>'.money((int)$b['rent']+(int)$b['electricity']+(int)$b['water']+$otherCharges).'</td></tr>';
    if((int)$b['previous_balance']>0)echo '<tr><td>Balance brought forward</td><td>'.money($b['previous_balance']).'</td></tr>';
    foreach($discounts as $discount)echo '<tr><td>Discount<small>Discount reason: '.e($discount['reason']).'</small></td><td>−'.money((int)$discount['amount']).'</td></tr>';
    echo '</tbody></table><div class="document-totals"><p><span>Final total</span><strong>'.money($b['total_due']).'</strong></p>';if((int)($b['advance_credit']??0)>0)echo '<p><span>1 Month Advance applied to rent</span><strong>−'.money($b['advance_credit']).'</strong></p>';if((int)($b['deposit_credit']??0)>0)echo '<p><span>Security deposit credit (final rent only)</span><strong>−'.money($b['deposit_credit']).'</strong></p>';echo '<p><span>Confirmed payments</span><strong>'.money($b['paid']).'</strong></p><p class="amount-due"><span>Remaining balance</span><strong>'.money(balance($b)).'</strong></p></div>';
    utility_statement_note($b);
    if($b['carried_to'])echo '<p class="document-note">This balance was carried to statement #'.$b['carried_to'].'. Payment must be applied to the current statement.</p>';
    if($u['role']==='tenant' && one('SELECT id FROM tenant_assignments WHERE tenant_id=? AND end_date IS NULL',[(int)$u['tenant_id']])) echo '<p class="document-note no-print"><a class="button" href="?page=departure">Move-Out Request / Status</a></p>';
    $advancePayment=one("SELECT p.*,aa.amount applied_amount,aa.applied_at,aa.voided_at application_voided FROM payments p LEFT JOIN advance_applications aa ON aa.advance_payment_id=p.id WHERE p.billing_id=? AND (p.reference LIKE 'INITIAL-ADVANCE:%' OR aa.id IS NOT NULL) ORDER BY p.id DESC LIMIT 1",[$b['id']]);
    if($advancePayment) {
        $advanceState=$advancePayment['voided_at']?'VOIDED':($advancePayment['application_voided']?'REVERSED':($advancePayment['applied_amount']?'APPLIED':'REVIEW REQUIRED'));
        echo '<h3 class="document-section-title">1 Month Advance receipt and application</h3><table class="document-table"><tbody><tr><td>Advance receipt AD-'.str_pad((string)$advancePayment['id'],6,'0',STR_PAD_LEFT).' · '.e($advancePayment['payment_date']).'</td><td>'.money($advancePayment['amount']).'</td></tr><tr><td>Applied to first-month rent · '.e($advancePayment['applied_at']??'not recorded').'</td><td>'.money($advancePayment['applied_amount']??0).'</td></tr><tr><td>Application status</td><td>'.e($advanceState).'</td></tr></tbody></table>';
    }
    $payments=rows("SELECT * FROM payments p WHERE p.billing_id=? AND p.voided_at IS NULL AND p.method<>'Deposit' AND (p.reference IS NULL OR p.reference NOT LIKE 'INITIAL-ADVANCE:%') AND NOT EXISTS(SELECT 1 FROM advance_applications aa WHERE aa.advance_payment_id=p.id AND aa.voided_at IS NULL) ORDER BY p.payment_date,p.id",[$b['id']]);if($payments){echo '<h3 class="document-section-title">Confirmed payment receipts</h3><table class="document-table"><thead><tr><th>Date / receipt</th><th>Method</th><th>Amount</th></tr></thead><tbody>';foreach($payments as $p)echo '<tr><td>'.e($p['payment_date']).' · AD-'.str_pad((string)$p['id'],6,'0',STR_PAD_LEFT).'</td><td>'.e($p['method']).'</td><td>'.money($p['amount']).'</td></tr>';echo '</tbody></table>';}
    echo '<div class="document-note"><strong>Payment terms</strong><p>Please settle the current balance by the due date. Partial payments are applied after verification. The full security deposit is refunded separately after Admin confirms move-out and all final statements, including utilities, are paid. It cannot be used to pay rent or utilities. This statement is a billing record, not a payment receipt.</p></div><footer class="document-footer"><span>Prepared by dormitory administration</span><span>'.$ref.' · Generated '.date('M j, Y').'</span></footer></section>';if($u['role']==='tenant'&&!$b['carried_to']&&balance($b)>0)echo '<a class="button primary no-print" href="?page=pay&bill_id='.$b['id'].'">Make a payment</a>';
    if($u['role']==='admin'&&!$b['carried_to']){echo '<div class="no-print">';section_start('Statement correction','Corrections require a reason and remain in the audit history.');form_start('adjust_bill','billing');echo '<input type="hidden" name="billing_id" value="'.$b['id'].'">';select_field('Correction type','type',['adjustment'=>'Adjustment','discount'=>'Discount']);amount_field('Amount','amount',0,true);field('Reason','reason');submit('Apply correction');echo '</section></div>';}
}
function professional_receipt(array $u): void {
    $p=one("SELECT p.*,t.name,COALESCE(b.period,applied_bill.period) period,COALESCE(b.id,applied_bill.id) statement_id,COALESCE(bill_room.number,applied_room.number,current_room.number) number,COALESCE(bill_bed.label,applied_bed.label,current_bed.label) label,u.name receiver,EXISTS(SELECT 1 FROM advance_applications active_aa WHERE active_aa.advance_payment_id=p.id AND active_aa.voided_at IS NULL) advance_application_recorded FROM payments p JOIN tenants t ON t.id=p.tenant_id LEFT JOIN billing b ON b.id=p.billing_id AND b.tenant_id=p.tenant_id LEFT JOIN tenant_assignments bill_assignment ON bill_assignment.id=b.assignment_id LEFT JOIN bed_spaces bill_bed ON bill_bed.id=bill_assignment.bed_id LEFT JOIN rooms bill_room ON bill_room.id=bill_bed.room_id LEFT JOIN advance_applications aa ON aa.advance_payment_id=p.id AND aa.voided_at IS NULL LEFT JOIN billing applied_bill ON applied_bill.id=aa.billing_id LEFT JOIN tenant_assignments applied_assignment ON applied_assignment.id=applied_bill.assignment_id LEFT JOIN bed_spaces applied_bed ON applied_bed.id=applied_assignment.bed_id LEFT JOIN rooms applied_room ON applied_room.id=applied_bed.room_id LEFT JOIN tenant_assignments current_assignment ON current_assignment.tenant_id=t.id AND current_assignment.end_date IS NULL LEFT JOIN bed_spaces current_bed ON current_bed.id=current_assignment.bed_id LEFT JOIN rooms current_room ON current_room.id=current_bed.room_id JOIN users u ON u.id=p.received_by WHERE p.id=?",[(int)($_GET['id']??0)]);
    if(!$p||($u['role']==='tenant'&&(int)$p['tenant_id']!==(int)$u['tenant_id'])){http_response_code(404);echo '<div class="notice error">Receipt not found.</div>';return;}
    $statementId=$p['statement_id']!==null?(int)$p['statement_id']:null;
    $b=$statementId!==null?bill($statementId):null;
    $ref='AD-'.str_pad((string)$p['id'],6,'0',STR_PAD_LEFT);
    $isAdvance=strpos((string)$p['reference'],'INITIAL-ADVANCE:')===0||$p['reference']==='ADVANCE-RECEIPT:1M'||(int)$p['advance_application_recorded']===1;
    $appliedTo=$isAdvance?($p['advance_application_recorded']?'One-month rent advance · '.($p['period']??'applied to statement'):'Unapplied 1 Month Advance balance'):(($p['method']==='Deposit')?'Security deposit':'Rent and utilities').($p['period']?' · '.$p['period']:'');
    $room=$p['number']!==null?'Room '.e($p['number']).($p['label']!==null?' · '.e($p['label']):''):'No current room recorded';
    $billingText=$statementId!==null?'AD-B'.str_pad((string)$statementId,5,'0',STR_PAD_LEFT):'Not applied';
    $transactionReference=$p['reference']==='ADVANCE-RECEIPT:1M'?'Unapplied 1 Month Advance':($p['reference']?:'Office payment');
    echo '<div class="document-toolbar no-print"><a class="button" href="?page=payments">Back to payments</a><button class="primary" type="button" data-print>Print / save PDF</button></div><section class="panel printable business-document receipt-document">';
    document_header('PAYMENT RECEIPT',$ref,'Payment date: '.$p['payment_date']);
    echo '<div class="document-parties"><div><span>RECEIVED FROM</span><strong>'.e($p['payer']).'</strong><p>Tenant: '.e($p['name']).'<br>'.e($room).'</p></div><div><span>Payment confirmation</span>'.badge($p['voided_at']?'voided':'paid').'<p>Billing period: '.e($p['period']??'Unapplied advance').'<br>Statement: '.e($billingText).'</p></div></div><div class="receipt-amount"><span>AMOUNT RECEIVED</span><strong>'.money($p['amount']).'</strong></div><table class="document-table"><tbody>';
    foreach(['Payment method'=>$p['method'],'Transaction reference'=>$transactionReference,'Received / verified by'=>$p['receiver'],'Applied to'=>$appliedTo,'Balance when payment was received'=>$p['balance_after']!==null?money($p['balance_after']):'Not applied to a billing statement','Current statement balance'=>$b?money(balance($b)):'Not applied to a billing statement'] as $label=>$value) echo '<tr><td>'.e($label).'</td><td>'.e($value).'</td></tr>';
    echo '</tbody></table><p class="document-note">The current statement balance can change after later payments or corrections. The balance at receipt time is preserved.</p>';
    if($p['voided_at']) echo '<div class="document-void">VOIDED — '.e($p['void_reason']).'<br>'.e($p['voided_at']).' UTC. This payment is excluded from collections.</div>';
    echo '<footer class="document-footer"><span>System-generated dormitory payment acknowledgement</span><span>'.$ref.'</span></footer></section>';
    if($statementId!==null) echo '<a class="button no-print" href="?page=statement&id='.$statementId.'">View billing statement</a>';
    if($u['role']==='admin'&&!$p['voided_at']&&(!$b||!$b['carried_to'])){echo '<div class="no-print">';section_start('Receipt correction','Corrections require a reason and remain in the audit history.');form_start('void_payment','payments');echo '<input type="hidden" name="payment_id" value="'.$p['id'].'">';field('Reason','reason');submit('Void payment');echo '</section></div>';}
}
