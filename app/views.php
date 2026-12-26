<?php
function show_flash(): void { if(isset($_SESSION['flash'])) { [$m,$type]=$_SESSION['flash']; unset($_SESSION['flash']); echo '<div role="alert" class="notice '.e($type).'">'.e($m).'</div>'; } }
function page_subtitle(string $p,string $role): string { return match($p) {
    'departure'=>'Submit or review move-out requests and scheduled move-outs.',
    'tenants'=>'Manage tenant accounts and stay history.',
    'deposits'=>$role==='tenant'?'View your security deposit status.':'Review one-month advances and security deposits.',
    'notifications'=>'View queued messages and delivery status.',
    'audit'=>'Review who made important changes.',
    'accounts'=>'Manage user access and credentials.',
    'account'=>'Update your password and account details.',
    'batch'=>'Set room utilities and per-tenant discounts.',
    'reports'=>'Review collections, expenses, and balances.',
    'settings'=>'Manage dormitory and billing preferences.',
    'pay'=>'Review payment instructions and submit proof.',
    'verification'=>'Verify payments and issue receipts.',
    'support'=>'Send questions and review replies.',
    default=>''
}; }
function form_start(string $action,string $page,string $class='form-grid'): void { echo '<form method="post" class="'.e($class).'">'.csrf().'<input type="hidden" name="action" value="'.e($action).'"><input type="hidden" name="return_page" value="'.e($page).'">'; }
function field(string $label,string $name,string $type='text',$value='',bool $required=true,string $extra=''): void { echo '<label>'.e($label).'<input type="'.e($type).'" name="'.e($name).'" value="'.e($value).'" '.($required?'required ':'').$extra.'></label>'; }
function amount_field(string $label,string $name,$value='0',bool $signed=false): void { field($label,$name,'number',$value,true,'step="0.01" '.($signed?'':'min="0"')); }
function select_field(string $label,string $name,array $options,$selected=''): void { echo '<label>'.e($label).'<select name="'.e($name).'" required>'; foreach($options as $v=>$text) echo '<option value="'.e($v).'" '.((string)$selected===(string)$v?'selected':'').'>'.e($text).'</option>'; echo '</select></label>'; }
function submit(string $label='Save record',?string $confirm=null,bool $disabled=false): void {
    echo '<div class="form-actions"><button class="primary"'.($confirm!==null?' data-confirm="'.e($confirm).'"':'').($disabled?' disabled':'').'>'.e($label).'</button></div></form>';
}
function section_start(string $title,string $hint='',string $class=''): void { $classes=trim('panel '.$class); echo '<section class="'.e($classes).'"><div class="panel-heading"><div><h2>'.e($title).'</h2>'.($hint?'<p class="muted">'.e($hint).'</p>':'').'</div></div>'; }
function empty_row(int $cols,string $text='No records yet.'): void { echo '<tr><td colspan="'.$cols.'" class="empty">'.e($text).'</td></tr>'; }
function status_label_badge(string $label,string $tone): string { return '<span class="badge '.e($tone).'">'.e($label).'</span>'; }
function tenant_options(): array { $opts=[]; foreach(rows('SELECT id,name,status FROM tenants ORDER BY name') as $t) $opts[$t['id']]=$t['name'].($t['status']==='moved_out'?' (moved out)':''); return $opts; }
function bed_options(): array { $o=[]; foreach(available_beds() as $b) $o[$b['id']]='Room '.$b['number'].' / '.$b['label']; return $o; }
function billing_rows(array $u): array { return rows('SELECT b.*,t.name,r.number,bs.label,'.bill_payment_sum_sql('b').' paid,EXISTS(SELECT 1 FROM billing_utility_waivers uw WHERE uw.billing_id=b.id) utility_waived FROM billing b JOIN tenants t ON t.id=b.tenant_id JOIN tenant_assignments a ON a.id=b.assignment_id JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id '.($u['role']==='tenant'?'WHERE b.tenant_id=? ':'').'ORDER BY b.period DESC,b.id DESC',$u['role']==='tenant'?[$u['tenant_id']]:[]); }
function payment_rows(array $u): array { return rows("SELECT p.*,t.name,COALESCE(b.period,'Unapplied advance') period,COALESCE(r.number,current_r.number) number,COALESCE(bs.label,current_bs.label) label,u.name receiver,EXISTS(SELECT 1 FROM advance_applications aa WHERE aa.advance_payment_id=p.id AND aa.voided_at IS NULL) advance_application_recorded FROM payments p JOIN tenants t ON t.id=p.tenant_id LEFT JOIN billing b ON b.id=p.billing_id AND b.tenant_id=p.tenant_id LEFT JOIN tenant_assignments a ON a.id=b.assignment_id LEFT JOIN bed_spaces bs ON bs.id=a.bed_id LEFT JOIN rooms r ON r.id=bs.room_id LEFT JOIN tenant_assignments current_a ON current_a.tenant_id=t.id AND current_a.end_date IS NULL LEFT JOIN bed_spaces current_bs ON current_bs.id=current_a.bed_id LEFT JOIN rooms current_r ON current_r.id=current_bs.room_id JOIN users u ON u.id=p.received_by ".($u['role']==='tenant'?'WHERE p.tenant_id=? ':'').'ORDER BY p.id DESC',$u['role']==='tenant'?[$u['tenant_id']]:[]); }
function render_page(string $page,array $u): void {
    if($page==='departure') { departure_view(); return; }
    if(portal_view($page,$u)) return;
    if(feature_view($page,$u)) return;
    if($page==='forbidden') { echo '<div class="notice error">This page is unavailable for your role.</div>'; return; }
    if($page==='dashboard') { dashboard($u); return; }
    if($page==='tenants') { tenants_view(); return; }
    if($page==='rooms') { rooms_view($u); return; }
    if($page==='billing') { billing_view($u); return; }
    if($page==='payments') { payments_view($u); return; }
    if($page==='verification') { verification_view($u); return; }
    if($page==='deposits') { deposits_view($u); return; }
    if($page==='notifications') { notifications_view(); return; }
    if($page==='audit') {
        section_start('Activity log','The latest 250 events. Passwords are never logged.'); echo '<div class="table-wrap"><table><thead><tr><th>Time</th><th>User</th><th>Action</th><th>Record</th><th>Details</th></tr></thead><tbody>';
        foreach(rows('SELECT a.*,u.name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 250') as $a) echo '<tr><td>'.e($a['created_at']).' UTC</td><td>'.e($a['name']??'System').'</td><td>'.e($a['action']).'</td><td>'.e($a['record_type']).' '.e($a['record_id']).'</td><td>'.e($a['details']).'</td></tr>';
        echo '</tbody></table></div></section>'; return;
    }
    if($page==='accounts') { accounts_view($u); return; }
    if($page==='account') {
        if(password_change_required($u)) echo '<div class="notice">Set a new personal password to activate your workspace. Temporary passwords must be changed on first sign-in.</div>';
        section_start('Account security',$u['username'].' · '.role_label($u['role'])); form_start('password','account'); field('Current password','current_password','password','',true,'autocomplete="current-password"'); field('New password (at least 10 characters)','new_password','password','',true,'minlength="10" autocomplete="new-password"'); field('Confirm new password','confirm_password','password','',true,'minlength="10" autocomplete="new-password"'); submit('Update password'); echo '</section>'; return;
    }
    if($page==='receipt') { receipt_view($u); return; }
    if($page==='statement') { statement_view($u); return; }
}
function staff_collection_chart(array $months): void {
    $maxRevenue=max(0,...array_column($months,'revenue'));
    $axisMax=max(500000,(int)(ceil($maxRevenue/500000)*500000));
    $totalRevenue=array_sum(array_column($months,'revenue'));
    $totalTransactions=array_sum(array_column($months,'transactions'));
    $revenueByMonth=array_column($months,'revenue');$peakIndex=$months?array_search(max($revenueByMonth),$revenueByMonth,true):null;
    $plotLeft=132;$plotRight=660;$plotTop=70;$plotBottom=260;$plotHeight=$plotBottom-$plotTop;$depthY=22;$barWidth=20;$barDepthX=11;$barDepthY=8;
    $format=static fn(float $value): string=>number_format($value,2,'.','');
    echo '<div class="staff-chart-scroll"><svg class="staff-collection-chart" viewBox="0 0 700 360" role="img" aria-labelledby="staff-collection-chart-title staff-collection-chart-description"><title id="staff-collection-chart-title">Monthly revenue and transactions</title><desc id="staff-collection-chart-description">Confirmed payment totals and transaction counts for the last six months.</desc><defs><linearGradient id="staff-revenue-front" x1="0" y1="0" x2="1" y2="0"><stop offset="0%" stop-color="#d94141"/><stop offset="100%" stop-color="#ad2424"/></linearGradient><linearGradient id="staff-transactions-front" x1="0" y1="0" x2="1" y2="0"><stop offset="0%" stop-color="#1975b5"/><stop offset="100%" stop-color="#084271"/></linearGradient></defs><rect class="staff-chart-background" width="700" height="360" rx="8"/><text class="staff-chart-title" x="350" y="31" text-anchor="middle">TOTAL REVENUE AND TRANSACTIONS</text><text class="staff-chart-subtitle" x="350" y="52" text-anchor="middle">Last six months</text>';
    for($tick=0;$tick<=4;$tick++) {
        $y=$plotBottom-$tick*$plotHeight/4;$frontY=$y+$depthY;$value=(int)round($axisMax*$tick/4/100);
        echo '<path class="staff-chart-gridline" d="M 105 '.$format($frontY).' L '.$plotLeft.' '.$format($y).' H '.$plotRight.'"/><text class="staff-chart-axis-label" x="96" y="'.$format($y+4).'" text-anchor="end">'.number_format($value).'</text>';
    }
    echo '<path class="staff-chart-axis-line" d="M 105 '.($plotBottom+$depthY).' L '.$plotLeft.' '.$plotBottom.' V '.$plotTop.'"/>';
    $slotWidth=($plotRight-$plotLeft)/max(1,count($months));
    foreach($months as $index=>$month) {
        $center=$plotLeft+($index+.5)*$slotWidth;$clusterWidth=$barWidth*2+7;$start=$center-$clusterWidth/2;
        $columns=[
            ['key'=>'transactions','label'=>'Total Transactions','value'=>(int)$month['transactions'],'display'=>number_format((int)$month['transactions']),'x'=>$start],
            ['key'=>'revenue','label'=>'Total Revenue (PHP)','value'=>(int)$month['revenue'],'display'=>money((int)$month['revenue']),'x'=>$start+$barWidth+7]
        ];
        foreach($columns as $column) {
            if($column['value']<=0) continue;
            $height=$column['key']==='revenue'
                ?max(4,(int)round($column['value']/$axisMax*$plotHeight))
                :max(7,(int)round($column['value']/$axisMax*$plotHeight));
            $x=$column['x'];$y=$plotBottom-$height;$right=$x+$barWidth;$backRight=$right+$barDepthX;
            $sidePoints=$format($right).','.$format($y).' '.$format($backRight).','.($format($y-$barDepthY)).' '.$format($backRight).','.($format($plotBottom-$barDepthY)).' '.$format($right).','.$format($plotBottom);
            $topPoints=$format($x).','.$format($y).' '.$format($x+$barDepthX).','.($format($y-$barDepthY)).' '.$format($right+$barDepthX).','.($format($y-$barDepthY)).' '.$format($right).','.$format($y);
            $tooltip=$month['label'].' — '.$column['label'].': '.$column['display'];
            echo '<g class="staff-chart-column staff-chart-column-'.$column['key'].'" role="img" aria-label="'.e($tooltip).'"><title>'.e($tooltip).'</title><polygon class="staff-chart-column-side" points="'.$sidePoints.'"/><polygon class="staff-chart-column-top" points="'.$topPoints.'"/><rect class="staff-chart-column-front" x="'.$format($x).'" y="'.$format($y).'" width="'.$barWidth.'" height="'.$format($height).'"/></g>';
        }
        echo '<text class="staff-chart-month" x="'.$format($center).'" y="303" text-anchor="middle">'.e($month['label']).'</text>';
    }
    echo '</svg></div><ul class="staff-chart-legend" aria-label="Chart legend"><li><span class="staff-chart-legend-swatch staff-chart-legend-transactions" aria-hidden="true"></span>Total Transactions</li><li><span class="staff-chart-legend-swatch staff-chart-legend-revenue" aria-hidden="true"></span>Total Revenue (PHP)</li></ul>';
    if($months) chart_insights([
        ['label'=>'Total Revenue','value'=>money($totalRevenue),'text'=>'Confirmed revenue totaling '.money($totalRevenue).' was collected across the last '.count($months).' months.'],
        ['label'=>'Total Transactions','value'=>number_format($totalTransactions),'text'=>'A total of '.number_format($totalTransactions).' confirmed payment transactions were recorded during this period.'],
        ['label'=>'Top Revenue Month','value'=>$months[$peakIndex]['label'],'text'=>$months[$peakIndex]['label'].' generated the highest revenue at '.money((int)$months[$peakIndex]['revenue']).', representing the strongest collection month in the displayed period.'],
    ],'The insights below summarize recent revenue and transaction performance for staff review.');
}
function dashboard(array $u): void {
    if($u['role']==='tenant') { tenant_dashboard($u); return; }
    if($u['role']==='admin') { admin_dashboard($u); return; }
    $bills=billing_rows($u); $due=0;$overdue=0;$paid=0;
    foreach($bills as $b) { if(!$b['carried_to']) { $due+=balance($b); if(status($b)==='overdue') $overdue++; } $paid+=$b['paid']; }
    $payments=payment_rows($u); $monthPaid=0; foreach($payments as $p) if(!$p['voided_at'] && $p['method']!=='Deposit' && substr($p['payment_date'],0,7)===date('Y-m')) $monthPaid+=$p['amount'];
    dashboard_extras($u);
    if($u['role']==='tenant') {
        $a=one('SELECT r.number,bs.label FROM tenant_assignments a JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id WHERE a.tenant_id=? AND a.end_date IS NULL',[$u['tenant_id']]);
        $deposit=one('SELECT d.amount,d.applied_amount,d.applied_billing_id,d.refund_amount,d.refunded_date,b.period FROM deposits d LEFT JOIN billing b ON b.id=d.applied_billing_id WHERE d.tenant_id=? ORDER BY d.id DESC LIMIT 1',[$u['tenant_id']]);
        $tenant=one('SELECT status FROM tenants WHERE id=?',[$u['tenant_id']]);
        $depositRefunded=(bool)($deposit['refunded_date']??null);
        $depositConsumed=(bool)($deposit['applied_billing_id']??null);
        $depositCaption=!$deposit?'No security deposit is recorded':($depositRefunded?'Refunded on '.$deposit['refunded_date']:($depositConsumed?($deposit['period']?'Historical final-statement application · '.$deposit['period']:'Historical final-statement credit'):'Refunded in full after confirmed move-out and final bill payment'));
        $depositValue=$depositRefunded?($deposit['refund_amount']??$deposit['amount']):($depositConsumed?$deposit['applied_amount']:($deposit['amount']??0));
        $depositLabel=!$deposit?'No deposit recorded':($depositRefunded?'Deposit refunded':($depositConsumed?'Deposit applied':'Security deposit'));
        $stats=[['Outstanding balance',money($due),'Across current statements','▤'],['Payments this month',money($monthPaid),'Thank you for your payments','₱'],['My bed space',$a?'Room '.$a['number']:($tenant['status']==='moved_out'?'Moved out':'Not assigned yet'),$a?$a['label']:($tenant['status']==='moved_out'?'History remains available':'Your account is ready; contact the dormitory'),'▦'],[$depositLabel,money($depositValue),$depositCaption,'◇']];
    } else {
        $occupied=(int)query('SELECT COUNT(*) FROM tenant_assignments WHERE end_date IS NULL')->fetchColumn(); $capacity=(int)query("SELECT COALESCE(SUM(capacity),0) FROM rooms WHERE status='active'")->fetchColumn();
        $stats=[['Collected this month',money($monthPaid),'Payments received in '.date('F'),'₱'],['Outstanding balance',money($due),'Across current statements','▤'],['Active tenants',(string)$occupied,$occupied.' of '.$capacity.' bed spaces occupied','♙'],['Overdue statements',(string)$overdue,'Balances needing a follow-up','◷']];
    }
    echo '<div class="stats">'; foreach($stats as $i=>$s) echo '<article class="stat"><div><span>'.e($s[0]).'</span><i class="stat-icon">'.e($s[3]).'</i></div><strong>'.e($s[1]).'</strong><small>'.e($s[2]).'</small></article>'; echo '</div>';
    echo '<div class="dashboard-grid"><section class="panel">';
    if($u['role']!=='tenant') {
        $months=[]; for($i=5;$i>=0;$i--) { $d=(new DateTime('first day of this month'))->modify('-'.$i.' months'); $months[$d->format('Y-m')]=['label'=>$d->format('M'),'revenue'=>0,'transactions'=>0]; }
        foreach($payments as $payment) { $month=substr($payment['payment_date'],0,7); if($payment['voided_at'] || $payment['method']==='Deposit' || !isset($months[$month])) continue; $months[$month]['revenue']+=(int)$payment['amount']; $months[$month]['transactions']++; }
        staff_collection_chart(array_values($months));
    } else { echo '<div class="panel-heading"><div><h2>My billing</h2><p class="muted">Your latest statements</p></div><span class="chip">'.date('Y').'</span></div><div class="table-wrap"><table><thead><tr><th>Period</th><th>Balance</th><th>Status</th></tr></thead><tbody>'; if(!$bills) empty_row(3); foreach(array_slice($bills,0,5) as $b) echo '<tr><td><a href="?page=statement&id='.$b['id'].'">'.e($b['period']).'</a></td><td>'.money(balance($b)).'</td><td>'.badge(status($b)).'</td></tr>'; echo '</tbody></table></div>'; }
    echo '</section><section class="panel room-summary"><div class="panel-heading"><div><h2>'.($u['role']==='tenant'?'Account notes':'Room availability').'</h2><p class="muted">'.($u['role']==='tenant'?'':'').'</p></div></div>';
    if($u['role']==='tenant') echo '<div class="account-notes"><p>Staff records cash payments and verifies GCash submissions.</p><p>Receipts are available after confirmation. Partial payments may leave a balance.</p><a class="text-link" href="?page=payments">View my receipts</a></div>';
    else foreach(rows('SELECT r.*, (SELECT COUNT(*) FROM tenant_assignments a JOIN bed_spaces b ON b.id=a.bed_id WHERE b.room_id=r.id AND a.end_date IS NULL) occupied FROM rooms r ORDER BY number LIMIT 5') as $r) echo '<div class="room-progress"><div><strong>Room '.e($r['number']).'</strong><small>'.$r['occupied'].' / '.$r['capacity'].' occupied</small></div><div class="progress"><span style="width:'.($r['occupied']/$r['capacity']*100).'%"></span></div></div>';
    echo '</section></div>';
    section_start('Recent payments','','overview-transactions'); payments_table(array_slice($payments,0,5)); echo '</section>';
    echo '<div class="quick-links"><a href="?page=billing"><span>▤</span><div><strong>Review billing</strong><small>Statements and outstanding balances</small></div></a><a href="?page=payments"><span></span><div><strong>'.($u['role']==='tenant'?'Payment history':'Receive a payment').'</strong><small>'.($u['role']==='staff'?'Personal payments only':($u['role']==='tenant'?'Cash or GCash submissions':'Cash recording and GCash submissions')).'</small></div></a></div>';
}
function tenants_view(): void { resident_directory(); }
function tenant_login_fields(): void {
    field('Tenant username','username','text','',true,'minlength="3" maxlength="50" pattern="[A-Za-z0-9][A-Za-z0-9._\-]{2,49}" autocomplete="off"');
    field('Temporary password','temporary_password','password','',true,'minlength="10" maxlength="72" autocomplete="new-password"');
    field('Confirm temporary password','confirm_password','password','',true,'minlength="10" maxlength="72" autocomplete="new-password"');
    echo '<p class="form-wide muted">Password must be at least 10 characters. Room assignment is handled by the office.</p>';
}
function tenant_registration_form(string $page,int $requestedRoomId=0,int $requestedBedId=0): void {
    echo '<div id="new-tenant-account"></div>';
    section_start('Create new tenant account','Register a tenant and assign a bed.');
    $rooms=active_rooms_with_bed_counts();
    $firstRoom=null;
    foreach($rooms as $room) {
        if((int)$room['available_count']<=0) continue;
        if(!$firstRoom) $firstRoom=$room;
        if($requestedRoomId>0&&(int)$room['id']===$requestedRoomId) { $firstRoom=$room;break; }
    }
    if(!$firstRoom) { echo '<div class="notice">No available beds. Add beds to an active room or record a move-out before registering a new tenant.</div></section>'; return; }
    $initialBeds=available_room_beds((int)$firstRoom['id']);
    $selectedBedId=0;
    foreach($initialBeds as $bed) if($requestedBedId>0&&(int)$bed['id']===$requestedBedId) { $selectedBedId=(int)$bed['id'];break; }
    if(!$selectedBedId&&$initialBeds) $selectedBedId=(int)$initialBeds[0]['id'];
    if($requestedRoomId>0&&$requestedBedId>0&&((int)$firstRoom['id']!==$requestedRoomId||$selectedBedId!==$requestedBedId)) echo '<div class="notice">The selected bed is no longer available. Choose an available room and bed below.</div>';
    form_start('tenant',$page);
    echo '<div class="form-wide"><h3>1. Tenant details</h3></div>';
    field('Full name','name','text','',true,'maxlength="200"'); field('Email','email','email','',true,'maxlength="254"'); field('Contact number','contact','tel','',true,'maxlength="11" minlength="11" inputmode="numeric" pattern="09[0-9]{9}"');
    field('Move-in date','move_in','date',date('Y-m-d'),true,'max="'.date('Y-m-d').'"');
    echo '<label>Available Room<select name="room_id" required data-tenant-room>';
    foreach($rooms as $room) if((int)$room['available_count']>0) echo '<option value="'.e($room['id']).'" '.((int)$room['id']===(int)$firstRoom['id']?'selected':'').'>Room '.e($room['number']).' — '.e($room['available_count']).' of '.e($room['bed_count']).' beds available</option>';
    echo '</select></label><label>Available Bed<select name="bed_id" required data-tenant-bed>';
    foreach($initialBeds as $bed) echo '<option value="'.e($bed['id']).'" '.((int)$bed['id']===$selectedBedId?'selected':'').'>'.e($bed['label']).'</option>';
    echo '</select></label><p class="form-wide muted" data-tenant-bed-status role="status">Only unoccupied beds in the selected room are shown.</p>';
    echo '<div class="form-wide"><h3>2. Personal login</h3></div>'; tenant_login_fields(); submit('Create tenant & account'); echo '</section>';
}
function rooms_view(array $u): void { if($u['role']==='staff') staff_room_inventory(); else room_inventory(); }
function billing_view(array $u): void {
    if($u['role']==='tenant') { tenant_billing_view($u); return; }
    $bills=billing_rows($u);     section_start('All statements','Carried balances are due on the latest statement.'); echo '<input class="table-search" placeholder="Search statements…" aria-label="Search statements" data-search="bill-table"><div class="table-wrap"><table id="bill-table"><thead><tr><th>Statement / tenant</th><th>Period</th><th>Due date</th><th>Total due</th><th>Security deposit credit</th><th>1 Month Advance applied</th><th>Paid</th><th>Balance</th><th>Status</th></tr></thead><tbody>';
    if(!$bills) empty_row(9); foreach($bills as $b) echo '<tr data-status="'.status($b).'"><td><a href="?page=statement&id='.$b['id'].'">AD-B'.str_pad((string)$b['id'],5,'0',STR_PAD_LEFT).'</a><small>'.e($b['name']).'</small></td><td>'.e($b['period']).'</td><td>'.e($b['due_date']).'</td><td>'.money($b['total_due']).($b['utility_waived']?'<small>Utilities waived</small>':'').'</td><td>'.money($b['deposit_credit']??0).'</td><td>'.money($b['advance_credit']??0).'</td><td>'.money($b['paid']).'</td><td>'.money(balance($b)).($b['carried_to']?'<small>Moved to bill #'.$b['carried_to'].'</small>':'').'</td><td>'.badge(status($b)).'</td></tr>'; echo '</tbody></table></div></section>';
    if($u['role']==='admin') utility_waiver_review_panel();
}
function utility_waiver_review_panel(): void {
    $waivers=rows("SELECT w.*,b.total_due,t.name,r.number room_number,bs.label bed_label FROM billing_utility_waivers w JOIN billing b ON b.id=w.billing_id JOIN tenants t ON t.id=w.tenant_id JOIN tenant_assignments a ON a.id=b.assignment_id JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id WHERE w.review_required=1 AND w.reviewed_at IS NULL ORDER BY w.period,t.name");
    if(!$waivers) return;
    echo '<div class="notice">'.count($waivers).' utility waiver record(s) require administrator review.</div><details class="panel"><summary>Review January 2026 utility waivers</summary><div class="table-wrap"><table><thead><tr><th>Tenant / room</th><th>Period</th><th>Original utilities</th><th>Adjusted total</th><th>Review status / note</th></tr></thead><tbody>';
    foreach($waivers as $waiver) echo '<tr><td><a href="?page=statement&id='.(int)$waiver['billing_id'].'">'.e($waiver['name']).'</a><small>Room '.e($waiver['room_number']).' / '.e($waiver['bed_label']).'</small></td><td>'.e($waiver['period']).'</td><td>Electricity: '.money($waiver['original_electricity']).'<small>Water: '.money($waiver['original_water']).'</small><strong>Waived: '.money($waiver['waived_amount']).'</strong></td><td>'.money($waiver['total_due']).'</td><td>'.status_label_badge('NEEDS ADMIN REVIEW','pending').'<small>'.e($waiver['review_note']).'</small></td></tr>';
    echo '</tbody></table></div></details>';
}
function payments_table(array $payments): void {
    echo '<div class="table-wrap"><table><thead><tr><th>Tenant / payer</th><th>Room / period</th><th>Date</th><th>Method</th><th>Amount</th><th>Receipt</th></tr></thead><tbody>'; if(!$payments) empty_row(6,'No payments recorded yet.');
    foreach($payments as $p) {
        $room=$p['number']!==null?'Room '.e($p['number']).($p['label']!==null?' / '.e($p['label']):''):'No current room';
        $reference=$p['reference']==='ADVANCE-RECEIPT:1M'?null:$p['reference'];
        echo '<tr class="'.($p['voided_at']?'voided-row':'').'"><td><strong>'.e($p['name']).'</strong><small>Payer: '.e($p['payer']).'</small></td><td>'.$room.'<small>'.e($p['period']).'</small></td><td>'.e($p['payment_date']).'</td><td><span class="method">'.e($p['method']).'</span>'.($reference?'<small>Reference: '.e($reference).'</small>':'').'</td><td><strong>'.money($p['amount']).'</strong>'.($p['voided_at']?'<small>Voided</small>':'').'</td><td><a href="?page=receipt&id='.$p['id'].'">AD-'.str_pad((string)$p['id'],6,'0',STR_PAD_LEFT).'</a></td></tr>';
    }
    echo '</tbody></table></div>';
}
function payments_view(array $u): void {
    if($u['role']==='tenant') { tenant_payment_history($u); return; }
    echo '<div class="report-actions payment-actions">';
    if($u['role']==='admin') echo '<a class="button" href="?page=verification">Review tenant GCash submissions</a>';
    echo '<details class="payment-office-entry" id="record-payment"><summary class="button primary">Record a Payment</summary>';
    $bills=[]; foreach(billing_rows($u) as $b) if(!$b['carried_to']&&balance($b)>0) $bills[]=$b;
    if(!$bills) echo '<p class="muted">There are no outstanding statements.</p>';
    else {
        $selected=$bills[0];
        echo $u['role']==='admin'
            ? '<p class="muted">Record a GCash payment only after verifying that the funds reached the official account. A receipt will be generated.</p>'
            : '<p class="muted">Record a cash payment for the selected statement. A receipt will be generated.</p>';
        form_start('payment','payments');
        echo '<input type="hidden" name="idempotency_key" value="'.bin2hex(random_bytes(16)).'">';
        echo '<label>Billing Statement / Billing Period<select name="billing_id" data-payment-statement required>';
        foreach($bills as $b) echo '<option value="'.(int)$b['id'].'" data-tenant="'.e($b['name']).'" data-room="'.e('Room '.$b['number'].' / '.$b['label']).'">'.e($b['name'].' · Room '.$b['number'].' / '.$b['label'].' · '.$b['period'].' · Balance '.money(balance($b))).'</option>';
        echo '</select></label>';
        echo '<label>Tenant Name<input type="text" value="'.e($selected['name']).'" data-payment-tenant readonly></label>';
        echo '<label>Room Number<input type="text" value="'.e('Room '.$selected['number'].' / '.$selected['label']).'" data-payment-room readonly></label>';
        amount_field('Amount Paid','amount');
        field('Payment Date','payment_date','date',date('Y-m-d'));
        field('Received By','received_by','text',$u['name'],false,'readonly');
        if($u['role']==='admin') {
            field('Payment Method','method','text','GCash',true,'readonly');
            field('GCash Reference Number','reference','text','',true,'maxlength="13" inputmode="numeric" pattern="[0-9]{1,13}"');
            echo '<label class="verification-check"><input type="checkbox" name="verified" value="1" required>I verified that the GCash funds were received in the official account.</label>';
        } else {
            field('Payment Method','method','text','Cash',true,'readonly');
        }
        field('Payer’s full name','payer');
        submit('Record Payment & Generate Receipt');
    }
    echo '</details></div>';
    if(in_array($u['role'],['admin','staff'],true)) cash_payment_requests_view($u);
    if($u['role']==='staff') {
        $availability=office_payment_availability();
        section_start('Office / payment hours','Fixed daily schedule: 7:00 AM to 10:00 PM. GCash submissions remain available online. Turning acceptance on does not extend these hours.');
        echo '<div class="notice'.($availability['open']?' success':($availability['enabled']?'':' error')).'" data-payment-availability data-endpoint="?payment_availability=1"><strong data-availability-status>'.e($availability['status']).'</strong><span>Accepting Payments: <span data-availability-enabled>'.($availability['enabled']?'ON':'OFF').'</span></span><small>Scheduled hours: <span data-availability-hours>'.e($availability['hours']).'</span></small></div>';
        form_start('payment_acceptance','payments','inline-form');
        echo '<input type="hidden" name="enabled" value="'.($availability['enabled']?'0':'1').'" data-acceptance-toggle-value>';
        echo '<div class="form-actions"><button data-acceptance-toggle-button>'.($availability['enabled']?'Turn Accepting Payments OFF':'Turn Accepting Payments ON').'</button></div></form>';
        echo '</section>';
    }
    section_start('Confirmed payment history',''); payments_table(payment_rows($u)); echo '</section>';
}
function deposits_view(array $u): void {
    if($u['role']==='admin') {
        section_start('Initial Payments','Review one-month advance payments and security deposits. Their financial records remain separate.');
        echo '<nav class="section-tabs no-print financial-primary-tabs" role="tablist" aria-label="Initial Payments"><a id="tab-initial-advance" role="tab" data-initial-payment-tab="advance" aria-controls="panel-initial-advance" aria-selected="true" aria-current="page" href="#panel-initial-advance">1 Month Advance</a><a id="tab-security-deposit" role="tab" data-initial-payment-tab="security" aria-controls="panel-security-deposit" aria-selected="false" aria-current="false" tabindex="-1" href="#panel-security-deposit">Security Deposit</a></nav></section>';
        echo '<div id="panel-initial-advance" data-initial-payment-panel="advance" role="tabpanel" aria-labelledby="tab-initial-advance">';
        section_start('1 Month Advance','Each recorded advance is linked to its first billing period.');
        echo '<p class="muted">The advance is applied only to the tenant’s first billing month. Its receipt remains a collection, while the separate application record covers rent on that statement. The history is available below and starts collapsed.</p>';
        $advanceCandidates=[];
        $candidateRows=rows("SELECT t.id,t.name,a.start_date,r.number room_number,r.rent FROM tenants t JOIN tenant_assignments a ON a.tenant_id=t.id AND a.end_date IS NULL JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id WHERE t.status='active' ORDER BY t.name");
        foreach($candidateRows as $candidate) if(tenant_needs_initial_billing((int)$candidate['id'])) {
            $candidate['period']=initial_billing_cycle($candidate['start_date'])['period'];
            $advanceCandidates[]=$candidate;
        }
        if($advanceCandidates) {
            section_start('Record 1 Month Advance','The form appears when a newly assigned tenant is eligible for their first-month rent advance.');
            form_start('initial_advance','deposits');
            echo '<label>Tenant<select name="tenant_id" required data-initial-advance-tenant>';
            foreach($advanceCandidates as $index=>$candidate) echo '<option value="'.(int)$candidate['id'].'" data-name="'.e($candidate['name']).'" data-room="'.e('Room '.$candidate['room_number']).'" data-start="'.e($candidate['start_date']).'" data-period="'.e($candidate['period']).'" data-rent="'.(int)$candidate['rent'].'"'.($index===0?' selected':'').'>'.e($candidate['name']).'</option>';
            echo '</select></label>';
            field('Payer full name','payer','text',$advanceCandidates[0]['name'],true,'maxlength="200" data-initial-advance-payer');
            field('Payment date','payment_date','date',date('Y-m-d'),true,'min="'.e($advanceCandidates[0]['start_date']).'" max="'.date('Y-m-d').'" data-initial-advance-date');
            echo '<div class="form-wide muted" data-initial-advance-details role="status"><strong data-advance-name>'.e($advanceCandidates[0]['name']).'</strong><span data-advance-room>'.e('Room '.$advanceCandidates[0]['room_number']).'</span><span>Move-in: <span data-advance-move-in>'.e($advanceCandidates[0]['start_date']).'</span></span><span>Billing month: <span data-advance-period>'.e($advanceCandidates[0]['period']).'</span></span><span>Monthly rent / advance: <span data-advance-rent>'.money((int)$advanceCandidates[0]['rent']).'</span></span></div>';
            echo '<p class="form-wide muted">The amount is the tenant’s monthly rent and is applied automatically to the first billing month.</p>';
            submit('Record 1 Month Advance','Record the first-month rent advance for the selected tenant?');
            echo '</section>';
        }
        $activeTenants=rows("SELECT t.id,t.name,t.move_in,a.start_date,r.number room_number,bs.label bed_label,r.rent FROM tenants t LEFT JOIN tenant_assignments a ON a.tenant_id=t.id AND a.end_date IS NULL LEFT JOIN bed_spaces bs ON bs.id=a.bed_id LEFT JOIN rooms r ON r.id=bs.room_id WHERE t.status='active' ORDER BY t.name");
        $activeAdvanceRows=rows("SELECT p.id,p.tenant_id,p.amount,p.payment_date,p.reference,aa.amount applied_amount,aa.applied_at,aa.voided_at application_voided,ab.period applied_period FROM payments p LEFT JOIN advance_applications aa ON aa.advance_payment_id=p.id LEFT JOIN billing ab ON ab.id=aa.billing_id WHERE p.voided_at IS NULL AND (p.reference LIKE 'INITIAL-ADVANCE:%' OR p.reference='ADVANCE-RECEIPT:1M' OR aa.id IS NOT NULL) ORDER BY p.id DESC");
        $advanceByTenant=[];
        foreach($activeAdvanceRows as $activeAdvanceRow) $advanceByTenant[(int)$activeAdvanceRow['tenant_id']][]=$activeAdvanceRow;
        section_start('Record 1 Month Advance for Active Tenants','Record the actual receipt for each active tenant. The balance stays unapplied to rent until separately applied.');
        echo '<p class="muted">Each entry is a Cash receipt for exactly one month of the tenant’s current room rent. Enter the actual date received. Recording it here does not change any billing statement or Security Deposit.</p>';
        echo '<div class="table-wrap"><table><thead><tr><th>Tenant / room</th><th>Monthly rent</th><th>Advance status / balance</th><th>Record receipt</th></tr></thead><tbody>';
        if(!$activeTenants) empty_row(4,'No active tenants.');
        foreach($activeTenants as $activeTenant) {
            $tenantAdvances=$advanceByTenant[(int)$activeTenant['id']]??[];
            $room=$activeTenant['room_number']!==null?'Room '.e($activeTenant['room_number']).' / '.e($activeTenant['bed_label']):'No active room assignment';
            echo '<tr><td><strong>'.e($activeTenant['name']).'</strong><small>'.$room.'</small></td><td>'.($activeTenant['rent']!==null?money($activeTenant['rent']):'—').'</td><td>';
            if(count($tenantAdvances)>1) {
                echo status_label_badge('REVIEW REQUIRED','pending').'<small>Multiple active advance receipts exist. Review history before adding another.</small>';
            } elseif($tenantAdvances) {
                $advance=$tenantAdvances[0];
                $applied=$advance['application_voided']?0:(int)($advance['applied_amount']??0);
                $remaining=max(0,(int)$advance['amount']-$applied);
                echo status_label_badge('ADVANCE ALREADY RECORDED','paid').'<small>Remaining unapplied balance: '.money($remaining).'</small>';
                if($advance['applied_period']&&!$advance['application_voided']) echo '<small>Applied to billing period '.e($advance['applied_period']).'.</small>';
            } else {
                echo status_label_badge('NOT YET RECORDED','held');
            }
            echo '</td><td>';
            if(!$tenantAdvances&&$activeTenant['start_date']&&$activeTenant['rent']!==null&&(int)$activeTenant['rent']>0) {
                form_start('record_unallocated_advance','deposits','form-grid compact-form');
                echo '<input type="hidden" name="tenant_id" value="'.(int)$activeTenant['id'].'"><input type="hidden" name="idempotency_key" value="'.bin2hex(random_bytes(16)).'">';
                field('Payer full name','payer','text',$activeTenant['name'],true,'maxlength="200"');
                field('Advance amount','amount','number',number_format((int)$activeTenant['rent']/100,2,'.',''),true,'step="0.01" min="'.number_format((int)$activeTenant['rent']/100,2,'.','').'" max="'.number_format((int)$activeTenant['rent']/100,2,'.','').'" readonly');
                echo '<label>Actual date received<input type="date" value="'.e($activeTenant['move_in']).'" readonly></label>';
                submit('Record unapplied advance','Record the Cash advance received from '.e($activeTenant['name']).' without applying it to any billing statement?');
            } elseif(!$tenantAdvances) {
                echo status_label_badge('ROOM ASSIGNMENT REQUIRED','pending');
            } else {
                echo '—';
            }
            echo '</td></tr>';
        }
        echo '</tbody></table></div></section>';
        $decemberAdvanceRows=december_2025_advance_preview();
        if($decemberAdvanceRows) {
            $decemberReady=count(array_filter($decemberAdvanceRows,fn($row)=>$row['status']==='ready'));
            $decemberReview=count(array_filter($decemberAdvanceRows,fn($row)=>$row['status']==='review'));
            $decemberComplete=count(array_filter($decemberAdvanceRows,fn($row)=>$row['status']==='complete'));
            $decemberTotal=array_sum(array_column($decemberAdvanceRows,'advance'));
            section_start('December 2025 first billing period','Use each previously recorded advance for rent; all utilities are set to ₱0.00.');
            echo '<p class="muted">This creates a rent-only December 2025 statement for each eligible tenant and applies the existing Cash advance. Fully covered statements become Paid and the original receipt is linked in Advance History. No new cash collection or Security Deposit change is made.</p>';
            if($decemberReady||$decemberReview) {
                echo '<div class="table-wrap"><table><thead><tr><th>Tenant / room</th><th>December rent</th><th>Advance</th><th>Utilities</th><th>Status</th></tr></thead><tbody>';
                foreach($decemberAdvanceRows as $decemberRow) {
                    $status=$decemberRow['status'];
                    $statusText=$status==='ready'?'READY TO APPLY':($status==='complete'?'USED / APPLIED':'REVIEW REQUIRED');
                    $tone=$status==='complete'?'paid':($status==='ready'?'held':'pending');
                    echo '<tr><td>'.e($decemberRow['name']).'<small>Room '.e($decemberRow['room_number']).'</small></td><td>'.money($decemberRow['rent']).'</td><td>'.money($decemberRow['advance']).'</td><td>'.money(0).'</td><td>'.status_label_badge($statusText,$tone).($decemberRow['reason']?'<small>'.e($decemberRow['reason']).'</small>':'').'</td></tr>';
                }
                echo '</tbody><tfoot><tr><th colspan="2">Existing advance total</th><th>'.money($decemberTotal).'</th><th>'.money(0).'</th><th>'.count($decemberAdvanceRows).' tenants</th></tr></tfoot></table></div>';
                if($decemberReview) echo '<div class="notice error">May record na kailangang i-review; hindi papayagan ang bulk application hangga’t hindi naaayos.</div>';
                elseif($decemberReady) {
                    form_start('apply_december_2025_advances','deposits');
                    submit('Apply advances to December 2025','Create the December 2025 rent-only statements and apply the existing advances? Utilities will be ₱0.00. No new payment or Security Deposit record will be created.');
                }
            } else {
                echo '<div class="notice">All '.(int)$decemberComplete.' December 2025 advances have been used. See 1 Month Advance History below for the linked billing statements.</div>';
            }
            echo '</section>';
        }
        $januaryBills=rows("SELECT b.*,t.name,t.move_in,r.number room_number,bs.label bed_label,r.rent room_rent,".bill_payment_sum_sql('b')." paid,uw.status waiver_status,uw.review_note,
                EXISTS(SELECT 1 FROM payments ap WHERE ap.billing_id=b.id AND ap.voided_at IS NULL AND ap.reference LIKE 'INITIAL-ADVANCE:%') advance_recorded,
                EXISTS(SELECT 1 FROM advance_applications aa WHERE aa.billing_id=b.id AND aa.voided_at IS NULL) advance_application_recorded,
                EXISTS(SELECT 1 FROM payment_submissions ps WHERE ps.billing_id=b.id AND ps.status='pending') pending_submission,
                EXISTS(SELECT 1 FROM cash_payment_requests cr WHERE cr.billing_id=b.id AND cr.status='pending') pending_cash_request
            FROM billing b JOIN tenants t ON t.id=b.tenant_id JOIN tenant_assignments a ON a.id=b.assignment_id JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id
            LEFT JOIN billing_utility_waivers uw ON uw.billing_id=b.id
            WHERE b.period='2026-01' AND t.move_in>='2025-12-01' AND t.move_in<'2026-01-01' ORDER BY t.name");
        if($januaryBills) {
            section_start('Record 1 Month Advance for January 2026','All December 2025 move-in tenants with a January statement are listed. Record only an advance that was actually received.');
            echo '<p class="muted">Enter each tenant separately. The recorded amount must equal one month of the statement’s rent. The system applies only the remaining January balance; any unused amount remains visible in Advance History. Security Deposits are not used.</p>';
            echo '<div class="table-wrap"><table><thead><tr><th>Tenant / room</th><th>Move-in</th><th>Monthly rent</th><th>January balance</th><th>Advance record</th></tr></thead><tbody>';
        foreach($januaryBills as $januaryBill) {
            $januaryBalance=balance($januaryBill);
            $paymentConflict=strpos((string)$januaryBill['review_note'],'Payment verification conflict:')!==false;
            echo '<tr><td><strong>'.e($januaryBill['name']).'</strong><small>Room '.e($januaryBill['room_number']).' / '.e($januaryBill['bed_label']).'</small></td><td>'.e($januaryBill['move_in']).'</td><td>'.money($januaryBill['rent']).'</td><td>'.money($januaryBalance).'</td><td>';
            if($paymentConflict) {
                echo status_label_badge('PAYMENT REVIEW REQUIRED','pending').'<small>Resolve the conflicting payment record before applying an advance.</small>';
            } elseif($januaryBill['advance_recorded']||$januaryBill['advance_application_recorded']) {
                echo status_label_badge('ADVANCE ALREADY RECORDED','paid').'<small>Review the existing receipt and application in the history below.</small>';
            } elseif($januaryBill['pending_submission']||$januaryBill['pending_cash_request']) {
                echo status_label_badge('PAYMENT REVIEW REQUIRED','pending').'<small>A payment is awaiting verification.</small>';
            } elseif($januaryBill['carried_to']) {
                echo status_label_badge('CARRIED FORWARD','pending').'<small>Review the current statement instead.</small>';
            } elseif($januaryBalance<=0) {
                echo status_label_badge('NO BALANCE DUE','paid');
            } elseif($januaryBill['due_date']>=date('Y-m-d')) {
                echo status_label_badge('NOT OVERDUE','held');
            } elseif($januaryBill['waiver_status']!=='WAIVED'||(int)$januaryBill['electricity']!==0||(int)$januaryBill['water']!==0) {
                echo status_label_badge('REVIEW REQUIRED','pending').'<small>January utility waiver is incomplete.</small>';
            } else {
                echo '<details><summary class="button primary">Record and apply advance</summary>';
                form_start('january_advance','deposits');
                echo '<input type="hidden" name="billing_id" value="'.(int)$januaryBill['id'].'">';
                field('Payer full name','payer','text',$januaryBill['name'],true,'maxlength="200"');
                field('Advance amount','amount','number',number_format((int)$januaryBill['rent']/100,2,'.',''),true,'step="0.01" min="0.01" max="'.number_format((int)$januaryBill['rent']/100,2,'.','').'"');
                field('Actual date received','payment_date','date','',true,'min="'.e($januaryBill['move_in']).'" max="'.date('Y-m-d').'"');
                echo '<small class="form-wide">Cash receipt for one month of rent. Enter the real receipt date; the January bill will receive only the credit it still needs.</small>';
                submit('Save and apply','Confirm that '.e($januaryBill['name']).' paid '.money($januaryBill['rent']).' as a 1 Month Advance. This will apply up to the January balance.');
                echo '</details>';
            }
            echo '</td></tr>';
        }
            echo '</tbody></table></div></section>';
        }
        echo '<details class="panel advance-history"><summary>View 1 Month Advance History</summary><p class="muted">Original advance receipt, amount applied to its selected billing month, remaining amount, and current application status.</p>';
        echo '<input class="table-search" type="search" data-search="initial-advance-history" aria-label="Search 1 Month Advance history" placeholder="Search tenant, room, receipt, billing statement, or status">';
        echo '<div class="table-wrap"><table id="initial-advance-history"><thead><tr><th>Tenant</th><th>Room</th><th>Advance receipt</th><th>Original advance</th><th>Amount applied</th><th>Remaining</th><th>Billing month</th><th>Billing statement</th><th>Date received</th><th>Date applied</th><th>Status</th></tr></thead><tbody>';
        $advances=rows("SELECT p.id,p.amount,p.reference,p.payment_date,p.voided_at payment_voided,COALESCE(aa.billing_id,b.id) billing_id,COALESCE(applied_bill.period,b.period) period,t.name,aa.id application_id,aa.amount applied_amount,aa.applied_at,aa.voided_at application_voided,COALESCE(bill_room.number,current_room.number) room_number FROM payments p JOIN tenants t ON t.id=p.tenant_id LEFT JOIN billing b ON b.id=p.billing_id AND b.tenant_id=p.tenant_id LEFT JOIN tenant_assignments bill_assignment ON bill_assignment.id=b.assignment_id LEFT JOIN bed_spaces bill_bed ON bill_bed.id=bill_assignment.bed_id LEFT JOIN rooms bill_room ON bill_room.id=bill_bed.room_id LEFT JOIN advance_applications aa ON aa.advance_payment_id=p.id LEFT JOIN billing applied_bill ON applied_bill.id=aa.billing_id LEFT JOIN tenant_assignments current_assignment ON current_assignment.tenant_id=t.id AND current_assignment.end_date IS NULL LEFT JOIN bed_spaces current_bed ON current_bed.id=current_assignment.bed_id LEFT JOIN rooms current_room ON current_room.id=current_bed.room_id WHERE p.voided_at IS NULL AND (p.reference LIKE 'INITIAL-ADVANCE:%' OR p.reference='ADVANCE-RECEIPT:1M' OR (aa.id IS NOT NULL AND aa.voided_at IS NULL)) ORDER BY p.payment_date DESC,p.id DESC");
        if(!$advances) empty_row(11,'No recorded one-month advance payments.');
        foreach($advances as $advance) {
            $voided=$advance['payment_voided']||$advance['application_voided'];
            $validPeriod=$advance['reference']==='ADVANCE-RECEIPT:1M'||$advance['reference']==='INITIAL-ADVANCE:'.$advance['period']||($advance['application_id']&&!$advance['application_voided']);
            if($voided) $advanceStatus='VOIDED / REVERSED';
            elseif($advance['reference']==='ADVANCE-RECEIPT:1M'&&!$advance['application_id']) $advanceStatus='AVAILABLE';
            elseif(!$advance['application_id']||!$validPeriod) $advanceStatus='REVIEW REQUIRED';
            elseif((int)$advance['applied_amount']>=(int)$advance['amount']) $advanceStatus='USED / APPLIED';
            elseif((int)$advance['applied_amount']>0) $advanceStatus='PARTIALLY APPLIED';
            else $advanceStatus='AVAILABLE';
            $advanceTone=$advanceStatus==='USED / APPLIED'?'paid':($voided?'voided':'pending');
            $applied=(int)($advance['applied_amount']??0);
            $remaining=$voided?'—':money(max(0,(int)$advance['amount']-$applied));
            $receipt='AD-'.str_pad((string)$advance['id'],6,'0',STR_PAD_LEFT);
            $statement=$advance['billing_id']!==null?'AD-B'.str_pad((string)$advance['billing_id'],5,'0',STR_PAD_LEFT):'Not applied';
            $appliedAt='—';
            if($advance['applied_at']) $appliedAt=(new DateTimeImmutable($advance['applied_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Manila'))->format('Y-m-d h:i:s A');
            echo '<tr><td>'.e($advance['name']).'</td><td>'.($advance['room_number']!==null?'Room '.e($advance['room_number']):'No Room Recorded').'</td><td><a href="?page=receipt&id='.(int)$advance['id'].'">'.e($receipt).'</a><small>Ref: '.($advance['reference']==='ADVANCE-RECEIPT:1M'?'Unapplied 1 Month Advance':e($advance['reference'])).'</small></td><td>'.money($advance['amount']).'</td><td>'.money($applied).'</td><td>'.$remaining.'</td><td>'.e($advance['period']??'Not applied').'</td><td>'.($advance['billing_id']!==null?'<a href="?page=statement&id='.(int)$advance['billing_id'].'">'.e($statement).'</a>':e($statement)).'</td><td>'.e($advance['payment_date']).'</td><td>'.e($appliedAt).'</td><td>'.status_label_badge($advanceStatus,$advanceTone).'</td></tr>';
        }
        echo '</tbody></table></div></details>';
        echo '</section></div>';
    }
    if($u['role']==='admin') echo '<div id="panel-security-deposit" data-initial-payment-panel="security" role="tabpanel" aria-labelledby="tab-security-deposit" hidden>';
    echo '<div id="security-deposit">';
    section_start('Security Deposit register','Held while the tenant is occupying the dormitory; settlement status comes from recorded refund or move-out application.');
    echo '<div class="table-wrap"><table><thead><tr><th>Tenant</th><th>Room</th><th>Date received</th><th>Deposit</th><th>Applied credit on final statement</th><th>Remaining deposit</th><th>Refund record</th><th>Status</th></tr></thead><tbody>';
    $ds=rows('SELECT d.*,t.name,t.status,b.period applied_period,b.deposit_credit actual_credit,(SELECT r.number FROM tenant_assignments a JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id WHERE a.tenant_id=t.id ORDER BY (a.end_date IS NULL) DESC,a.id DESC LIMIT 1) room_number FROM deposits d JOIN tenants t ON t.id=d.tenant_id LEFT JOIN billing b ON b.id=d.applied_billing_id '.($u['role']==='tenant'?'WHERE d.tenant_id=? ':'').'ORDER BY (d.refunded_date IS NOT NULL) DESC,d.refunded_date DESC,d.id DESC',$u['role']==='tenant'?[$u['tenant_id']]:[]);
    if(!$ds) empty_row(8); foreach($ds as $d) {
        $amount=(int)$d['amount'];
        $consumed=min($amount,max(0,(int)$d['applied_amount']));
        $credited=$d['applied_billing_id']!==null?min($amount,max(0,(int)($d['actual_credit']??0))):0;
        if($d['refunded_date']) { $status='ALREADY REFUNDED'; $statusTone='approved'; }
        elseif($d['applied_billing_id']!==null) {
            $status=$credited===0?'SETTLED / FORFEITED':($credited<$amount?'PARTIALLY USED':'USED / APPLIED');
            $statusTone=$credited===0?'voided':($credited<$amount?'partial':'paid');
        } else { $status='HELD / UNUSED'; $statusTone='held'; }
        $remaining=$d['refunded_date']?0:($d['applied_billing_id']!==null?max(0,$amount-$consumed):$amount);
        echo '<tr><td>'.e($d['name']).'</td><td>'.($d['room_number']!==null?'Room '.e($d['room_number']):'No Room Recorded').'</td><td>'.e($d['received_date']).'</td><td>'.money($amount).'</td><td>'.($d['applied_billing_id']?money($credited).'<small>'.e($d['applied_period']).'</small>':'—').'</td><td>'.money($remaining).'</td><td>'.($d['refunded_date']?money($d['refund_amount']??0).'<small>'.e($d['refunded_date']).' · '.e($d['deduction_reason']??'').'</small>':'—').'</td><td>'.status_label_badge($status,$statusTone);
        if($u['role']==='admin' && $d['applied_billing_id']===null && $d['refunded_date']===null) {
            echo '<details><summary>Edit</summary>';
            form_start('edit_deposit','deposits');
            echo '<input type="hidden" name="deposit_id" value="'.(int)$d['id'].'">';
            amount_field('Deposit amount','amount',number_format((int)$d['amount']/100,2,'.',''));
            field('Received date','received_date','date',$d['received_date'],true,'max="'.date('Y-m-d').'"');
            submit('Save changes','Edit this security deposit?');
            echo '</details>';
        }
        echo '</td></tr>';
    } echo '</tbody></table></div></section>';
    if($u['role']==='admin') echo '<p class="muted">For new move-outs, the full deposit is refunded separately after all final statements, including utilities, are fully paid and the Admin confirms the move-out. Historical deposit applications remain as recorded.</p>';
    if($u['role']==='admin') {
        section_start('Record a security deposit','For active tenants without a recorded deposit.');
        $eligibleTenants=rows("SELECT t.id,t.name,t.status,(SELECT r.number FROM tenant_assignments a JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id WHERE a.tenant_id=t.id AND a.end_date IS NULL ORDER BY a.id DESC LIMIT 1) room_number,(SELECT r.rent FROM tenant_assignments a JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id WHERE a.tenant_id=t.id AND a.end_date IS NULL ORDER BY a.id DESC LIMIT 1) rent FROM tenants t WHERE t.status='active' AND NOT EXISTS(SELECT 1 FROM deposits d WHERE d.tenant_id=t.id) ORDER BY t.name");
        if($eligibleTenants) {
            form_start('deposit','deposits');
            echo '<label>Tenant<select name="tenant_id" required data-security-deposit-tenant>';
            foreach($eligibleTenants as $index=>$tenant) echo '<option value="'.(int)$tenant['id'].'" data-rent="'.(int)($tenant['rent']??0).'"'.($index===0?' selected':'').'>'.e($tenant['name'].' — '.($tenant['room_number']!==null?'Room '.$tenant['room_number']:'No Room Assigned')).'</option>';
            echo '</select></label>';
            $defaultDeposit=(int)($eligibleTenants[0]['rent']??0);
            field('Amount received','amount','number',number_format($defaultDeposit/100,2,'.',''),true,'step="0.01" min="0" data-security-deposit-amount');
            field('Received date','received_date','date',date('Y-m-d')); submit('Record deposit');
        } else echo '<p>Every tenant already has a recorded security deposit.</p>';
        echo '</section>';
    }
    echo '</div>';
    if($u['role']==='admin') echo '</div>';
}
function notifications_view(): void {
    echo '<div class="notice">Emails queue automatically. Configure SMTP and PHP OpenSSL to send them.</div><div class="action-row">'; form_start('reminders','notifications','inline-form'); submit('Prepare due-date reminders'); form_start('send_mail','notifications','inline-form'); submit('Send queued / retry failed (up to 20)'); echo '</div>';
    section_start('Email outbox','Sent means accepted by the mail server, not delivered to the inbox.'); echo '<div class="table-wrap"><table><thead><tr><th>Created</th><th>Recipient</th><th>Message</th><th>Type</th><th>Delivery</th></tr></thead><tbody>'; $ns=rows('SELECT * FROM notifications ORDER BY id DESC LIMIT 200'); if(!$ns) empty_row(5); foreach($ns as $n) echo '<tr><td>'.e($n['created_at']).' UTC</td><td>'.e($n['email']).'</td><td><strong>'.e($n['subject']).'</strong><small>'.e($n['message']).'</small></td><td>'.e($n['type']).'</td><td>'.badge($n['status']).'<small>'.e($n['error']??$n['sent_at']).'</small></td></tr>'; echo '</tbody></table></div></section>';
}
function accounts_view(array $u): void {
    section_start('Individual accounts','Manage user details, access, and passwords.');
    echo '<div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Username</th><th>Role</th><th>Status</th><th>Manage</th></tr></thead><tbody>';
    foreach(rows('SELECT * FROM users ORDER BY id') as $a) {
        echo '<tr><td>'.e($a['name']).'</td><td>'.e($a['email']??'Not assigned').'</td><td>'.e($a['username']).'</td><td>'.e(role_label($a['role'])).'</td><td>'.badge($a['active']?'active':'disabled').(password_change_required($a)?'<small>Password change required</small>':'').'</td><td>';
        echo '<details><summary>'.($a['email']?'Update email':'Assign email').'</summary>';
        form_start('account_email','accounts'); echo '<input type="hidden" name="user_id" value="'.$a['id'].'">';
        field('Email address','email','email',$a['email']??'',true,'maxlength="254" autocomplete="email"'); submit('Save email'); echo '</details>';
        echo '<details><summary>Update username</summary>';
        form_start('account_username','accounts'); echo '<input type="hidden" name="user_id" value="'.$a['id'].'">';
        field('Username','username','text',$a['username'],true,'minlength="3" maxlength="50" pattern="[A-Za-z0-9][A-Za-z0-9._-]{2,49}" autocomplete="username"'); submit('Save username'); echo '</details>';
        if($a['id']!==$u['id']) {
            form_start('toggle_user','accounts','inline-form'); echo '<input type="hidden" name="user_id" value="'.$a['id'].'">'; submit($a['active']?'Disable access':'Enable access');
            echo '<details><summary>Reset password</summary>'; form_start('reset_password','accounts'); echo '<input type="hidden" name="user_id" value="'.$a['id'].'">'; field('Temporary password','temporary_password','password','',true,'minlength="10" maxlength="72"'); submit('Reset password'); echo '</details>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table></div></section>';
    section_start('Create Landlady or Staff account','Create an Admin or Staff account.'); form_start('staff','accounts');
    field('Name','name'); field('Email address','email','email','',true,'maxlength="254" autocomplete="email"'); field('Username','username','text','',true,'minlength="3" maxlength="50" pattern="[A-Za-z0-9][A-Za-z0-9._-]{2,49}" autocomplete="username"');
    select_field('Account role','role',['staff'=>'Staff','admin'=>'Landlady']); field('Temporary password','temporary_password','password','',true,'minlength="10" maxlength="72"'); submit('Create account'); echo '</section>';
}
function statement_view(array $u): void { professional_statement($u); }
function receipt_view(array $u): void { professional_receipt($u); }
