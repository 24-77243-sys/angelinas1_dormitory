<?php
function icon(string $name): string {
    $paths=[
        'dashboard'=>'<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
        'tenants'=>'<circle cx="9" cy="8" r="3"/><path d="M3 21v-3a6 6 0 0 1 12 0v3M17 5a3 3 0 0 1 0 6m1 4a5 5 0 0 1 3 5"/>',
        'rooms'=>'<path d="M3 21V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v16M8 21v-5h8v5M7 7h2m6 0h2M7 11h2m6 0h2"/>',
        'billing'=>'<path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z M9 7h6M9 11h6M9 15h3"/>',
        'batch'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18M8 15h3m-3 3h7"/>',
        'payments'=>'<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 10h18M7 15h3"/>',
        'deposits'=>'<path d="m12 3 8 4v6c0 5-8 8-8 8s-8-3-8-8V7l8-4Z m-4 9 3 3 5-6"/>',
        'qr_management'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zm4 4h3v3h-3z"/>',
        'qr_scanner'=>'<rect x="3" y="3" width="6" height="6" rx="1"/><rect x="15" y="3" width="6" height="6" rx="1"/><rect x="3" y="15" width="6" height="6" rx="1"/><path d="M15 15h2v2h-2zm4 0h2v6h-6v-2m-4-8h2m-2 4h2"/>',
        'reports'=>'<path d="M3 3v18h18M7 16v-4m5 4V7m5 9v-6"/>',
        'requests'=>'<path d="m14 5 4 4 3-3a7 7 0 0 1-9 9l-7 7-3-3 7-7a7 7 0 0 1 9-9l-4 2Z"/>',
        'announcements'=>'<path d="m3 10 14-6v16L3 14v-4Z m4 5 2 6h3l-2-5M21 8v8"/>',
        'notifications'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'accounts'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'audit'=>'<path d="M8 3h12v18H4V7m4-4v4H4m4 4h8m-8 4h8m-8 3h5"/>',
        'settings'=>'<circle cx="12" cy="12" r="3"/><path d="m9 3-1 3-3 1-2 3 2 2-1 3 3 3 3-1 2 2 3-2 1-3 3-1 2-3-2-2 1-3-3-3-3 1-2-2-3 2Z"/>',
        'ledger'=>'<path d="M5 3h14v18H5V3Zm4 4h6m-6 4h6m-6 4h6m-6 3h3"/>',
        'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>',
    ];
    return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name]??$paths['billing']).'</svg>';
}
function textarea_field(string $label,string $name,string $value=''): void { echo '<label class="form-wide">'.e($label).'<textarea name="'.e($name).'" rows="3" required maxlength="1000">'.e($value).'</textarea></label>'; }
function feature_view(string $page,array $u): bool {
    switch($page) {
    case 'batch':batch_view(); return true;
    case 'new_tenant_billing':new_tenant_billing_view(); return true;
    case 'reports':reports_view(); return true;
    case 'requests':requests_view($u); return true;
    case 'announcements':announcements_view($u); return true;
    case 'settings':settings_view(); return true;
    case 'ledger':ledger_view($u); return true;
    case 'qr_management':qr_management_view(); return true;
    case 'qr_scanner':qr_scanner_view(); return true;
    default:return false;
    }
}
function batch_view(): void {
    $rooms=rows("SELECT r.id,r.number,(SELECT COUNT(*) FROM bed_spaces b WHERE b.room_id=r.id) bed_count FROM rooms r WHERE r.status='active' ORDER BY r.number");
    section_start('Monthly billing by room','Set the actual utility reading period and generate regular statements.');
    if(!$rooms) { echo '<div class="notice">No active rooms are available for billing.</div></section>'; return; }
    $period=(string)($_GET['period']??date('Y-m'));
    if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$period)) $period=date('Y-m');
    $roomBillingStatuses=monthly_room_billing_statuses($period);
    $availableRoomIds=[];
    foreach($roomBillingStatuses as $roomStatus) if($roomStatus['room_active']&&$roomStatus['available_for_billing']) $availableRoomIds[(int)$roomStatus['id']]=true;
    $billingRooms=array_values(array_filter($rooms,fn($room)=>isset($availableRoomIds[(int)$room['id']])));
    $selectedRoom=(int)($_GET['room_id']??0);
    if(!isset($availableRoomIds[$selectedRoom])) $selectedRoom=(int)($billingRooms[0]['id']??0);
    $savedSnapshot=one('SELECT value FROM settings WHERE `key`=?',['utility_snapshot_'.$period]);
    $savedRange=$savedSnapshot?json_decode($savedSnapshot['value'],true,512,JSON_THROW_ON_ERROR):[];
    form_start('batch_billing','batch');
    echo '<label>Select Room to Bill<select name="room_id" required data-batch-room'.(!$billingRooms?' disabled':'').'>';
    if(!$billingRooms) echo '<option value="" selected disabled>No unbilled rooms for '.$period.'</option>';
    foreach($billingRooms as $room) echo '<option value="'.e($room['id']).'" '.((int)$room['id']===$selectedRoom?'selected':'').'>Room '.e($room['number']).'</option>';
    echo '</select></label>';
    field('Billing month','period','month',$period,true,'data-billing-period data-batch-period');
    echo '<div class="form-wide" data-room-billing-statuses aria-live="polite"><h3 data-room-billing-status-period>Billing status by room — '.e($period).'</h3><div class="table-wrap"><table class="batch-table billing-status-table"><thead><tr><th>Room</th><th>Billing status</th><th>Applicable tenants billed</th></tr></thead><tbody data-room-billing-status-rows>';
    if(!$roomBillingStatuses) echo '<tr><td class="empty" colspan="3">No occupied rooms apply to this billing month.</td></tr>';
    foreach($roomBillingStatuses as $status) echo '<tr data-room-id="'.e($status['id']).'" data-billing-status="'.e($status['status']).'" data-billing-state="'.e($status['billing_state']).'"><th scope="row">Room '.e($status['number']).'</th><td><strong>'.e($status['status']).'</strong></td><td>'.e($status['billed_tenants']).' of '.e($status['applicable_tenants']).'</td></tr>';
    echo '</tbody></table></div></div>';
    field('Cutoff date','cutoff','date',billing_date($period,'cutoff_day'),true,'data-billing-date="cutoff" data-default-day="'.e(setting('cutoff_day','15')).'"');
    field('Due date','due_date','date',billing_date($period,'due_day'),true,'data-billing-date="due" data-default-day="'.e(setting('due_day','28')).'"');
    field('Utility reading starts','consumption_start','date',$savedRange['consumption_start']??'',true,'data-consumption-start');
    field('Utility reading ends','consumption_end','date',$savedRange['consumption_end']??'',true,'data-consumption-end');
    amount_field('Room utilities total (electricity + water, PHP)','room_utilities','0.00');
    amount_field('Discount per tenant (PHP)','discount',0);
    field('Discount reason','discount_reason','text','',false,'maxlength="500"');
    echo '<p class="form-wide muted">The discount applies per tenant only to selected tenants and not to initial advance statements. Utilities are split only among tenants assigned for the full reading period; tenants who move in or out mid-period are excluded. Historical bills can be added for an unbilled month; later bills and payments stay unchanged, and later balances are not carried back into that month.</p>';
    echo '<div class="form-wide table-wrap"><table class="batch-table"><thead><tr><th><input type="checkbox" data-batch-select-all checked aria-label="Select all eligible tenants"></th><th>Tenant / bed</th><th>Monthly rent</th><th>Electricity and Water share (₱)</th><th>Previous balance</th><th>Discount</th><th>Estimated total</th></tr></thead><tbody data-batch-rows><tr><td colspan="7" class="empty">Enter actual meter-reading dates above to calculate shares and enable billing.</td></tr></tbody></table></div>';
    echo '<p class="form-wide muted" data-batch-status role="status">Enter the actual utility reading start and end dates to load billing details.</p><p class="form-wide muted">'.e(utility_policy_text()).'</p>';
    echo '<div class="bill-preview form-wide"><div><span>Eligible room total (with current discount selections)</span><strong data-batch-grand-total>—</strong></div><div><span>Selected to generate</span><strong data-batch-selected-total>—</strong></div><p>Discounts are deducted per selected eligible tenant and shown in the table. Existing statements for the selected month are excluded. Historical bills keep later statements and payments unchanged; only unpaid balances from earlier months can carry forward.</p></div>';
    submit('Generate Billing','Generate monthly bills for the selected room and billing period?',true);
    echo '</section>';
}
function new_tenant_billing_view(): void {
    $candidates=rows("SELECT t.id,t.name,t.move_in,a.start_date,r.number room_number,bs.label bed_label,r.rent FROM tenants t JOIN tenant_assignments a ON a.tenant_id=t.id AND a.end_date IS NULL JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id WHERE t.status='active' ORDER BY a.start_date DESC,t.name");
    $tenants=[];
    foreach($candidates as $tenant) {
        $tenantId=(int)$tenant['id'];
        if(!tenant_eligible_for_initial_setup($tenantId)) continue;
        $cycle=initial_billing_cycle($tenant['start_date']);
        $advance=initial_advance_payment_for_period($tenantId,$cycle['period']);
        $deposit=one('SELECT * FROM deposits WHERE tenant_id=? ORDER BY id DESC LIMIT 1',[$tenantId]);
        $tenant['cycle']=$cycle;
        $tenant['advance']=$advance;
        $tenant['advance_done']=$advance && !$advance['voided_at'] && !$advance['application_voided'] && ($advance['reference']==='INITIAL-ADVANCE:'.$cycle['period'] || $advance['application_id']);
        $tenant['can_record_advance']=!$advance && tenant_needs_initial_billing($tenantId);
        $tenant['deposit']=$deposit;
        $tenant['deposit_held']=$deposit && !$deposit['refunded_date'] && $deposit['applied_billing_id']===null && (int)$deposit['amount']===(int)$tenant['rent'];
        if($tenant['advance_done'] && $tenant['deposit_held']) continue;
        $tenants[]=$tenant;
    }
    section_start('New tenant initial payments','Record the 1 Month Advance and Security Deposit separately, or record both together as separate transactions.');
    echo '<p class="muted">The advance is applied only to the first billing period after move-in. The security deposit stays separate and held. Recording both together saves a rent payment and a deposit record in one database transaction.</p>';
    if(!$tenants) { echo '<div class="notice">No new tenants pending initial billing.</div></section>'; return; }
    echo '<div class="table-wrap"><table><thead><tr><th>Tenant / room / bed</th><th>Move-in / first billing month</th><th>Monthly rent</th><th>1 Month Advance</th><th>Security Deposit</th><th>Record both</th></tr></thead><tbody>';
    foreach($tenants as $tenant) {
        $tenantId=(int)$tenant['id'];
        $rent=(int)$tenant['rent'];
        $cycle=$tenant['cycle'];
        echo '<tr><td><strong>'.e($tenant['name']).'</strong><small>Room '.e($tenant['room_number']).' / '.e($tenant['bed_label']).'</small></td><td>'.e($tenant['start_date']).'<small>'.e($cycle['period']).' · cutoff '.e($cycle['cutoff']).'</small></td><td>'.money($rent).'</td><td>'.money($rent);
        if($tenant['advance_done']) {
            echo '<small>'.status_label_badge('USED / APPLIED','paid').'</small><a href="?page=statement&id='.(int)$tenant['advance']['billing_id'].'">View first-month statement</a>';
        } elseif($tenant['advance'] && $tenant['advance']['voided_at']) {
            echo '<small>'.status_label_badge('VOIDED / NOT APPLIED','voided').'</small>';
        } elseif($tenant['can_record_advance']) {
            echo '<details><summary class="button primary">Record 1 Month Advance</summary>';
            form_start('initial_advance','new_tenant_billing');
            echo '<input type="hidden" name="tenant_id" value="'.$tenantId.'">';
            field('Payer full name','payer','text',$tenant['name'],true,'maxlength="200"');
            field('Payment date','payment_date','date',date('Y-m-d'),true,'min="'.e($tenant['start_date']).'" max="'.date('Y-m-d').'"');
            submit('Save 1 Month Advance','Record '.money($rent).' as the first-month rent advance for '.e($tenant['name']).'?');
            echo '</details>';
        } else {
            echo '<small>'.status_label_badge('REVIEW REQUIRED','pending').'</small><small>Existing billing/payment record prevents a new advance.</small>';
        }
        echo '</td><td>';
        if($tenant['deposit']) {
            $depositStatus=$tenant['deposit']['refunded_date']?'REFUNDED':($tenant['deposit']['applied_billing_id']!==null?'USED / APPLIED':'HELD / UNUSED');
            $depositTone=$depositStatus==='REFUNDED'?'approved':($depositStatus==='HELD / UNUSED'?'held':'paid');
            echo money($tenant['deposit']['amount']).'<small>'.status_label_badge($depositStatus,$depositTone).'</small>';
        } else {
            echo 'Not recorded<details><summary class="button primary">Record Security Deposit</summary>';
            form_start('deposit','new_tenant_billing');
            echo '<input type="hidden" name="tenant_id" value="'.$tenantId.'">';
            amount_field('Security Deposit amount','amount',number_format($rent/100,2,'.',''));
            field('Date received','received_date','date',date('Y-m-d'),true,'max="'.date('Y-m-d').'"');
            submit('Save Security Deposit','Record a separate security deposit for '.e($tenant['name']).'?');
            echo '</details>';
        }
        echo '</td><td>';
        if($tenant['can_record_advance'] && !$tenant['deposit']) {
            echo '<details><summary class="button">Record Both Separately</summary>';
            form_start('initial_billing','new_tenant_billing');
            echo '<input type="hidden" name="tenant_id" value="'.$tenantId.'">';
            field('Payer full name','payer','text',$tenant['name'],true,'maxlength="200"');
            field('Collection date','payment_date','date',date('Y-m-d'),true,'min="'.e($tenant['start_date']).'" max="'.date('Y-m-d').'"');
            amount_field('Security Deposit amount','deposit_amount',number_format($rent/100,2,'.',''));
            submit('Save both separate records','Record the advance payment and security deposit separately for '.e($tenant['name']).'?');
            echo '</details>';
        } else echo '<small>Use the separate action above for any remaining initial payment.</small>';
        echo '</td></tr>';
    }
    echo '</tbody></table></div></section>';
}
function reports_view(): void {
    [$from,$to]=report_dates();
    $reportTab=(string)($_GET['report_tab']??'unpaid');
    if(!in_array($reportTab,['unpaid','collections'],true)) throw new RuntimeException('Choose an available financial report.');
    $currentStatements=aging_rows();
    $allUnpaid=array_values(array_filter($currentStatements,fn($statement)=>balance($statement)>0));
    $dueDates=array_column($allUnpaid,'due_date');
    $defaultUnpaidFrom=$dueDates?min($dueDates):date('Y-m-01');
    $defaultUnpaidTo=$dueDates?max($dueDates):date('Y-m-t');
    [$unpaidFrom,$unpaidTo]=validate_report_date_range((string)($_GET['unpaid_from']??$defaultUnpaidFrom),(string)($_GET['unpaid_to']??$defaultUnpaidTo));
    $unpaidRows=array_values(array_filter($allUnpaid,fn($statement)=>$statement['due_date']>=$unpaidFrom&&$statement['due_date']<=$unpaidTo));
    $statusStatements=array_values(array_filter($currentStatements,fn($statement)=>$statement['due_date']>=$unpaidFrom&&$statement['due_date']<=$unpaidTo));
    $payments=rows("SELECT p.*,t.name,u.name receiver FROM payments p JOIN tenants t ON t.id=p.tenant_id JOIN users u ON u.id=p.received_by WHERE p.voided_at IS NULL AND p.method<>'Deposit' AND p.payment_date BETWEEN ? AND ? ORDER BY p.payment_date DESC,p.id DESC",[$from,$to]);
    $collected=array_sum(array_column($payments,'amount'));
    $cash=0;$gcash=0;foreach($payments as $payment){if($payment['method']==='GCash')$gcash+=$payment['amount'];else$cash+=$payment['amount'];}
    $allMonthsFrom=query("SELECT MIN(payment_date) FROM payments WHERE voided_at IS NULL AND method<>'Deposit'")->fetchColumn()?:date('Y-m-01');
    $allMonthsTo=date('Y-m-d');
    [$activeResidents,$occupiedBeds,$availableBeds,$occupancyRate,$totalBeds]=dormitory_metrics();
    $filterParams=['from'=>$from,'to'=>$to,'unpaid_from'=>$unpaidFrom,'unpaid_to'=>$unpaidTo];
    $unpaidHref='?'.http_build_query(['page'=>'reports','report_tab'=>'unpaid']+$filterParams);
    $collectionsHref='?'.http_build_query(['page'=>'reports','report_tab'=>'collections']+$filterParams);
    $thisMonthHref='?'.http_build_query(['page'=>'reports','report_tab'=>'collections','from'=>date('Y-m-01'),'to'=>date('Y-m-t'),'unpaid_from'=>$unpaidFrom,'unpaid_to'=>$unpaidTo]);
    $allMonthsHref='?'.http_build_query(['page'=>'reports','report_tab'=>'collections','from'=>$allMonthsFrom,'to'=>$allMonthsTo,'unpaid_from'=>$unpaidFrom,'unpaid_to'=>$unpaidTo]);
    echo '<div class="report-print"><nav class="section-tabs no-print financial-report-tabs" role="tablist" aria-label="Financial report"><a id="tab-unpaid" role="tab" data-report-tab="unpaid" aria-controls="panel-unpaid" aria-selected="'.($reportTab==='unpaid'?'true':'false').'"'.($reportTab==='unpaid'?' aria-current="page"':'').' href="'.e($unpaidHref).'">Unpaid Balances</a><a id="tab-collections" role="tab" data-report-tab="collections" aria-controls="panel-collections" aria-selected="'.($reportTab==='collections'?'true':'false').'"'.($reportTab==='collections'?' aria-current="page"':'').' href="'.e($collectionsHref).'">Collections Register</a></nav>';

    echo '<div id="panel-unpaid" class="financial-report-panel" data-report-panel="unpaid" role="tabpanel" aria-labelledby="tab-unpaid"'.($reportTab==='unpaid'?'':' hidden').'>';
    echo '<div class="report-title"><h2>'.e(setting('business_name')).' - Unpaid balances</h2><p>Due dates '.e($unpaidFrom).' through '.e($unpaidTo).'</p></div>';
    section_start('Filter unpaid balances','Filtered by due date; fully paid statements are excluded.');
    echo '<form method="get" class="report-filter"><input type="hidden" name="page" value="reports"><input type="hidden" name="report_tab" value="unpaid"><input type="hidden" name="from" value="'.e($from).'"><input type="hidden" name="to" value="'.e($to).'">';
    field('Due date from','unpaid_from','date',$unpaidFrom);field('Due date through','unpaid_to','date',$unpaidTo);echo '<button class="primary">Apply dates</button></form></section>';
    $outstanding=array_sum(array_map('balance',$unpaidRows));$overdue=0;
    foreach($unpaidRows as $statement)if(status($statement)==='overdue')$overdue+=balance($statement);
    echo '<div class="operation-summary"><div><span>Outstanding balance in selected dates</span><strong class="countup" data-countup-target="'.$outstanding.'" data-countup-format="money">'.money($outstanding).'</strong></div><div><span>Overdue balance in selected dates</span><strong class="countup" data-countup-target="'.$overdue.'" data-countup-format="money">'.money($overdue).'</strong></div><div><span>Unpaid statements</span><strong class="countup" data-countup-target="'.count($unpaidRows).'" data-countup-format="int">'.count($unpaidRows).'</strong></div></div>';
    echo '<div class="operation-summary"><div><span>Occupied beds</span><strong>'.$occupiedBeds.' / '.$totalBeds.'</strong><small>'.$activeResidents.' active tenants</small></div><div><span>Available beds</span><strong class="countup" data-countup-target="'.$availableBeds.'" data-countup-format="int">'.$availableBeds.'</strong></div><div><span>Occupancy rate</span><strong class="countup" data-countup-target="'.$occupancyRate.'" data-countup-format="percent" data-countup-decimals="1">'.$occupancyRate.'%</strong></div></div>';
    current_statement_status_chart($statusStatements);
    section_start('Unpaid balances register',count($unpaidRows).' statements');
    echo '<div class="table-wrap"><table><thead><tr><th>Tenant</th><th>Period</th><th>Due date</th><th>Days overdue</th><th>Balance</th><th>Status</th></tr></thead><tbody>';if(!$unpaidRows)empty_row(6,'No outstanding balances in this due-date range.');
    foreach($unpaidRows as $statement){$days=(int)(new DateTime($statement['due_date']))->diff(new DateTime('today'))->format('%r%a');echo '<tr><td>'.e($statement['name']).'<small>'.e($statement['contact']).'</small></td><td><a href="?page=statement&id='.$statement['id'].'">'.e($statement['period']).'</a></td><td>'.e($statement['due_date']).'</td><td>'.max(0,$days).'</td><td>'.money(balance($statement)).'</td><td>'.badge(status($statement)).'</td></tr>';}
    echo '</tbody></table></div></section></div>';

    echo '<div id="panel-collections" class="financial-report-panel" data-report-panel="collections" role="tabpanel" aria-labelledby="tab-collections"'.($reportTab==='collections'?'':' hidden').'>';
    echo '<div class="report-title"><h2>'.e(setting('business_name')).' - Financial report</h2><p>'.e($from).' through '.e($to).' - Amounts in PHP</p></div>';
    section_start('Choose a collection period','Filtered by payment date; deposits and voided payments are excluded.');
    echo '<form method="get" class="report-filter"><input type="hidden" name="page" value="reports"><input type="hidden" name="report_tab" value="collections"><input type="hidden" name="unpaid_from" value="'.e($unpaidFrom).'"><input type="hidden" name="unpaid_to" value="'.e($unpaidTo).'">';
    field('From','from','date',$from);field('Through','to','date',$to);echo '<button class="primary">Apply dates</button><a class="button" href="'.e($thisMonthHref).'">This month</a><a class="button" href="'.e($allMonthsHref).'">All months</a></form></section>';
    echo '<div class="stats">';foreach([['Payments collected',$collected],['GCash collections',$gcash],['Cash payments',$cash]] as $summary)echo '<article class="stat"><div><span>'.e($summary[0]).'</span></div><strong class="countup" data-countup-target="'.$summary[1].'" data-countup-format="money">'.money($summary[1]).'</strong><small>'.e($from).' – '.e($to).'</small></article>';echo '</div>';
    echo '<div class="notice">Collections include confirmed rent and utility payments. Pending submissions, security deposits, and voided records are excluded.</div>';
    collection_charts($from,$to,$cash,$gcash);
    monthly_collection_forecast();
    $collectionParams='&from='.urlencode($from).'&to='.urlencode($to);
    echo '<div class="report-actions no-print"><button type="button" data-print>Print report</button><a class="button" href="?export=collections'.$collectionParams.'">Export collections CSV</a></div>';
    section_start('Collections register',count($payments).' payments');echo '<div class="table-wrap"><table><thead><tr><th>Receipt</th><th>Tenant</th><th>Date</th><th>Method</th><th>Amount</th><th>Received by</th></tr></thead><tbody>';if(!$payments)empty_row(6);
    foreach($payments as $payment)echo '<tr><td><a href="?page=receipt&id='.$payment['id'].'">AD-'.$payment['id'].'</a></td><td>'.e($payment['name']).'</td><td>'.e($payment['payment_date']).'</td><td>'.e($payment['method']).'</td><td>'.money($payment['amount']).'</td><td>'.e($payment['receiver']).'</td></tr>';
    echo '</tbody></table></div></section></div></div>';
}
function requests_view(array $u): void {
    if($u['role']==='tenant') { section_start('Room maintenance','Request a repair for your room.'); if(one('SELECT id FROM tenant_assignments WHERE tenant_id=? AND end_date IS NULL',[$u['tenant_id']])) { form_start('request','requests'); field('Short title','title'); select_field('Priority','priority',['normal'=>'Normal','urgent'=>'Urgent']); textarea_field('What happened?','description'); submit('Submit request'); } else echo '<p>Assign a room before requesting a repair. For account questions, <a href="?page=support">contact the office</a>.</p>'; echo '</section>'; }
    section_start($u['role']==='tenant'?'My requests':'Tenant maintenance requests','');
    $requests=rows('SELECT m.*,t.name,r.number FROM maintenance_requests m JOIN tenants t ON t.id=m.tenant_id JOIN rooms r ON r.id=m.room_id '.($u['role']==='tenant'?'WHERE m.tenant_id=? ':'').'ORDER BY m.id DESC',$u['role']==='tenant'?[$u['tenant_id']]:[]);
    if(!$requests) echo '<p class="empty">No maintenance requests yet.</p>';
    foreach($requests as $m) { echo '<article class="request-card"><div class="request-heading"><div><span class="eyebrow">ROOM '.e($m['number']).' · '.e($m['name']).'</span><h3>'.e($m['title']).'</h3></div><div>'.badge($m['priority']).' '.badge($m['status']).'</div></div><p>'.nl2br(e($m['description'])).'</p><small>Submitted '.e($m['created_at']).' UTC</small>'; if($m['admin_note']) echo '<div class="response-note"><strong>Dormitory response</strong><p>'.nl2br(e($m['admin_note'])).'</p></div>';
        if($u['role']==='admin') { echo '<details><summary>Update request</summary>'; form_start('request_update','requests'); echo '<input type="hidden" name="request_id" value="'.$m['id'].'">'; select_field('Status','status',['open'=>'Open','in_progress'=>'In progress','resolved'=>'Resolved'],$m['status']); textarea_field('Response / work completed','admin_note',$m['admin_note']??''); submit('Update request'); echo '</details><details><summary>Request history</summary>';foreach(rows("SELECT a.*,u.name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id WHERE a.record_type='maintenance_requests' AND a.record_id=? ORDER BY a.id DESC",[$m['id']]) as $event)echo '<div class="history-row"><div><strong>'.e($event['action']).'</strong><small>'.e($event['details']).'</small></div><span>'.e($event['name']??'System').' / '.e(local_time($event['created_at'])).'</span></div>';echo '</details>'; } echo '</article>';
    } echo '</section>';
}
function announcements_view(array $u): void {
    if($u['role']==='admin') { section_start('Post an announcement','Visible to active accounts until expiry or archive.'); form_start('announcement','announcements'); field('Title','title'); field('Expires on (optional)','expires_on','date','',false); textarea_field('Message','message'); submit('Publish announcement'); echo '</section>'; }
    section_start('Dormitory notice board');
    $all=rows('SELECT a.*,u.name FROM announcements a JOIN users u ON u.id=a.created_by '.($u['role']==='admin'?'':"WHERE a.active=1 AND (a.expires_on IS NULL OR a.expires_on>=?) ").'ORDER BY a.id DESC',$u['role']==='admin'?[]:[date('Y-m-d')]); if(!$all) echo '<p class="empty">No announcements yet.</p>';
    foreach($all as $a) { $isPublished=(int)$a['active']===1; echo '<article class="announcement-card"><div class="request-heading"><h3>'.e($a['title']).'</h3>'.badge(!$isPublished?'archived':($a['expires_on'] && $a['expires_on']<date('Y-m-d')?'expired':'active')).'</div><p>'.nl2br(e($a['message'])).'</p><small>'.e($a['name']).' · '.e($a['created_at']).' UTC'.($a['expires_on']?' · Until '.e($a['expires_on']):'').'</small>'; if($u['role']==='admin') { echo '<details><summary>Edit / publish notice</summary>';form_start('edit_announcement','announcements');echo '<input type="hidden" name="announcement_id" value="'.$a['id'].'">';field('Title','title','text',$a['title']);field('Expires on (optional)','expires_on','date',$a['expires_on']??'',false);textarea_field('Message','message',$a['message']);select_field('Publication status','active',['1'=>'Published','0'=>'Archived'],$isPublished?'1':'0');submit('Save notice');echo '</details>'; } if($u['role']==='admin' && $isPublished) { form_start('archive_announcement','announcements','inline-form'); echo '<input type="hidden" name="announcement_id" value="'.$a['id'].'">'; submit('Archive','Archive this announcement? It will no longer be visible to tenants.'); } echo '</article>'; } echo '</section>';
}
function settings_view(): void {
    payment_settings_view();
    section_start('Dormitory details','Shown on receipts and statements.'); form_start('settings','settings'); field('Business name','business_name','text',setting('business_name')); field('Contact number','business_contact','text',setting('business_contact'),false); field('Address','business_address','text',setting('business_address'),false); field('Default cutoff day','cutoff_day','number',setting('cutoff_day','15'),true,'min="1" max="31"'); field('Default due day','due_day','number',setting('due_day','28'),true,'min="1" max="31"'); submit('Save settings'); echo '</section>';
}
function ledger_view(array $u): void {
    $tenant=$u['role']==='tenant'?(int)$u['tenant_id']:(int)($_GET['tenant_id']??array_key_first(tenant_options())??0);
    if($u['role']==='admin') { section_start('Choose a tenant'); echo '<form method="get" class="report-filter"><input type="hidden" name="page" value="ledger">'; select_field('Tenant','tenant_id',tenant_options(),$tenant); echo '<button class="primary">View ledger</button></form></section>'; }
    $t=one('SELECT * FROM tenants WHERE id=?',[$tenant]); if(!$t) { echo '<p class="empty">Select a tenant with an account.</p>'; return; }
    $entries=[];
    foreach(rows('SELECT * FROM billing WHERE tenant_id=?',[$tenant]) as $b) $entries[]=['date'=>$b['created_at'],'order'=>0,'id'=>$b['id'],'text'=>'Statement '.$b['period'].' · charges after adjustments','debit'=>$b['total_due']-$b['previous_balance'],'credit'=>0,'page'=>'statement','state'=>''];
    foreach(rows('SELECT * FROM payments WHERE tenant_id=?',[$tenant]) as $p) { $entries[]=['date'=>$p['created_at'],'order'=>1,'id'=>$p['id'],'text'=>'Receipt AD-'.$p['id'].' · '.$p['method'],'debit'=>0,'credit'=>$p['amount'],'page'=>'receipt','state'=>$p['voided_at']?'Voided payment; reversal below':'']; if($p['voided_at']) $entries[]=['date'=>$p['voided_at'],'order'=>2,'id'=>$p['id'],'text'=>'Payment reversal · '.$p['void_reason'],'debit'=>$p['amount'],'credit'=>0,'page'=>'receipt','state'=>'']; }
    foreach(rows('SELECT d.*,b.period FROM deposits d JOIN billing b ON b.id=d.applied_billing_id WHERE d.tenant_id=? AND d.applied_amount>0',[$tenant]) as $d) $entries[]=['date'=>$d['applied_at'],'order'=>1,'id'=>$d['applied_billing_id'],'text'=>'Security deposit credit · final rent · '.$d['period'],'debit'=>0,'credit'=>$d['applied_amount'],'page'=>'statement','state'=>'Utilities and other charges are separate'];
    usort($entries,fn($a,$b)=>[$a['date'],$a['order'],$a['id']]<=>[$b['date'],$b['order'],$b['id']]);
    section_start($t['name'].' · account ledger','Carried balances are excluded; deposit credits apply to final rent only.'); echo '<div class="table-wrap"><table><thead><tr><th>Recorded (UTC)</th><th>Transaction</th><th>Charges / debits</th><th>Payments / credits</th><th>Running balance</th></tr></thead><tbody>'; $running=0; if(!$entries) empty_row(5);
    foreach($entries as $entry) { $running+=$entry['debit']-$entry['credit']; echo '<tr><td>'.e($entry['date']).'</td><td><a href="?page='.$entry['page'].'&id='.$entry['id'].'">'.e($entry['text']).'</a><small>'.e($entry['state']).'</small></td><td>'.($entry['debit']?money($entry['debit']):'—').'</td><td>'.($entry['credit']?money($entry['credit']):'—').'</td><td><strong>'.money($running).'</strong></td></tr>'; } echo '</tbody></table></div><div class="ledger-total"><span>Current account balance</span><strong>'.money($running).'</strong></div></section>';
}
function dashboard_extras(array $u): void {
    if(in_array($u['role'],['admin','staff'],true)) {
        $pending=one("SELECT COUNT(*) count,COALESCE(SUM(amount),0) amount FROM payment_submissions WHERE status='pending'");
        $confirmed=(int)query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE voided_at IS NULL AND method<>'Deposit' AND payment_date=?",[date('Y-m-d')])->fetchColumn();
        echo '<div class="attention-banner"><div>'.icon('payments').'<strong>Payment activity</strong><span>'.$pending['count'].' awaiting verification · '.money($pending['amount']).' pending · '.money($confirmed).' confirmed today</span></div><a href="?page=verification">Review submissions</a><a href="?page=payments">Confirmed payments</a></div>';
    }
    $notices=rows('SELECT * FROM announcements WHERE active=1 AND (expires_on IS NULL OR expires_on>=?) ORDER BY id DESC LIMIT 2',[date('Y-m-d')]);
    if($notices) { echo '<div class="dashboard-notices">'; foreach($notices as $a) echo '<a href="?page=announcements">'.icon('announcements').'<div><strong>'.e($a['title']).'</strong><small>'.e(mb_strimwidth($a['message'],0,100,'…')).'</small></div><span>Read notice</span></a>'; echo '</div>'; }
    if($u['role']==='admin') {
        $overdue=array_filter(aging_rows(),fn($b)=>status($b)==='overdue');
        $open=(int)query("SELECT COUNT(*) FROM maintenance_requests WHERE status!='resolved'")->fetchColumn();
        echo '<div class="attention-banner"><div>'.icon('reports').'<strong>Needs attention</strong><span>'.count($overdue).' overdue statements · '.$open.' open maintenance requests</span></div><a href="?page=reports">Review balances</a></div>';
    }
}
