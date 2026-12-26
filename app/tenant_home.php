<?php
function tenant_current_room(array $u): ?array {
    return one('SELECT r.number,r.rent,r.capacity,r.status,r.fixed_electricity,r.fixed_water,bs.label,a.start_date FROM tenant_assignments a JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id WHERE a.tenant_id=? AND a.end_date IS NULL',[$u['tenant_id']]);
}
function tenant_room_type(array $room): string { return (int)$room['capacity']===1?'Single (1 bed)':'Shared ('.$room['capacity'].' beds)'; }
function tenant_room_card(?array $room,bool $full=false): void {
    echo '<section class="panel home-room-card"'.($full?' id="room-details"':'').'><span class="eyebrow">MY ROOM</span><h2>'.($room?'Room '.e($room['number']):'Room not assigned').'</h2>';
    if($room){echo '<dl class="room-facts">';foreach(['Room'=>$room['number'],'Bed'=>$room['label'],'Room Type'=>tenant_room_type($room),'Monthly Rent'=>money($room['rent']),'Room utilities estimate'=>money((int)$room['fixed_electricity']+(int)$room['fixed_water']),'Move-in date'=>date('F j, Y',strtotime($room['start_date'])),'Status'=>ucfirst($room['status'])] as $label=>$value)echo '<div><dt>'.e($label).'</dt><dd>'.e($value).'</dd></div>';echo '</dl>';if($full)echo '<p class="muted">Room type reflects the number of configured bed spaces. Room utilities are whole-room estimates, shared among the monthly snapshot occupants. Your statement shows your allocated share. Issued charges remain unchanged when rates change.</p>';else echo '<a class="button" href="?page=profile#room-details">View Room Details</a>';}
    else echo '<p>'.($full?'Your current room information will appear after assignment.':'Admin will confirm your room and bed.').'</p><a class="button" href="?page=support">Ask about room assignment</a>';
    echo '</section>';
}
function tenant_home(array $u): void {
    $room=tenant_current_room($u);
    $bills=array_values(array_filter(billing_rows($u),fn($b)=>!$b['carried_to']));$bill=$bills[0]??null;$due=$bill?balance($bill):0;
    $pending=$bill?one("SELECT COUNT(*) count,COALESCE(SUM(amount),0) amount FROM payment_submissions WHERE tenant_id=? AND billing_id=? AND status='pending'",[$u['tenant_id'],$bill['id']]):['count'=>0,'amount'=>0];
    $payments=array_values(array_filter(payment_rows($u),fn($p)=>!$p['voided_at']));usort($payments,fn($a,$b)=>strcmp($b['payment_date'],$a['payment_date'])?:((int)$b['id']<=>(int)$a['id']));
    echo '<div class="tenant-home-grid tenant-current-statement-grid"><section class="panel home-current-bill"><span class="eyebrow">CURRENT STATEMENT</span>';
    if($bill){
        $period=date('F Y',strtotime($bill['period'].'-01'));
        echo '<h2 class="countup" data-countup-target="'.($due>0?$due:$bill['total_due']).'" data-countup-format="money">'.money($due>0?$due:$bill['total_due']).'</h2>'.($due>0?'<span class="outstanding-label">Outstanding</span>':'').'<p>'.e($period).' &bull; '.badge(status($bill)).'</p><p class="home-due">Due: '.e(date('F j, Y',strtotime($bill['due_date']))).'</p><div class="home-bill-lines">';
        $adjustments=rows('SELECT type,amount,reason FROM billing_adjustments WHERE billing_id=? ORDER BY id',[$bill['id']]);$other=0;$discounts=[];
        foreach($adjustments as $adjustment){if($adjustment['type']==='discount'&&(int)$adjustment['amount']>0)$discounts[]=$adjustment;elseif($adjustment['type']==='adjustment')$other+=(int)$adjustment['amount'];}
        $utilities=(int)$bill['electricity']+(int)$bill['water'];
        foreach(['Rent'=>$bill['rent'],'Utilities'=>$utilities] as $label=>$amount)echo '<div><span>'.$label.'</span><strong>'.money($amount).'</strong></div>';
        if($other!==0)echo '<div><span>Other charges</span><strong>'.money($other).'</strong></div>';
        echo '<div><span>Subtotal</span><strong>'.money((int)$bill['rent']+$utilities+$other).'</strong></div>';
        if((int)$bill['previous_balance']>0)echo '<div><span>Previous balance</span><strong>'.money($bill['previous_balance']).'</strong></div>';
        foreach($discounts as $discount)echo '<div class="home-discount-row"><span>Discount</span><strong>−'.money((int)$discount['amount']).'</strong><small>Discount reason: '.e($discount['reason']).'</small></div>';
        echo '<div class="home-total"><span>Final total</span><strong>'.money($bill['total_due']).'</strong></div>';
        $depositCredit=(int)($bill['deposit_credit']??0);if($depositCredit>0)echo '<div><span>Security deposit credit (rent only)</span><strong>-'.money($depositCredit).'</strong></div>';
        if($due>0&&$bill['paid']>0)echo '<div><span>Confirmed payments</span><strong>'.money($bill['paid']).'</strong></div>';
        echo '</div><div class="home-actions">';if($due>0&&(int)$pending['amount']<$due)echo '<a class="button primary" href="?page=pay&bill_id='.$bill['id'].'">Pay Now</a>';elseif($pending['count'])echo '<a class="button primary" href="?page=payments">Track Submitted Payment</a>';
        echo '<a class="button'.($due===0?' primary':'').'" href="?page=statement&id='.$bill['id'].'">View Bill Details</a></div>';
    }else echo '<h2>No statement yet</h2><p>'.($room?'Your first statement is pending.':'A statement will appear after room assignment.').'</p><a class="button" href="?page=support">Contact the office</a>';
    echo '</section></div><div class="tenant-home-grid home-detail-grid">';tenant_room_card($room);
    echo '<section class="panel home-payments"><span class="eyebrow">RECENT PAYMENTS</span><h2>Recent transactions</h2>';
    if(!$payments)echo '<p class="empty">No confirmed payments yet. Pending submissions appear under Payments &amp; receipts.</p>';
    foreach(array_slice($payments,0,3) as $p)echo '<a class="home-payment-row" href="?page=receipt&id='.$p['id'].'"><div><strong>'.e(date('F Y',strtotime($p['period'].'-01'))).' Rent &amp; Utilities</strong><small>'.e(date('M j, Y',strtotime($p['payment_date']))).' &bull; AD-'.str_pad((string)$p['id'],6,'0',STR_PAD_LEFT).'</small></div><div><strong>'.money($p['amount']).'</strong><span class="badge paid">Paid</span></div></a>';
    echo '<p class="muted payment-caption">Partial payments may leave a balance due.</p><a class="button" href="?page=payments">View All Payments</a></section></div><section class="panel home-notice-board"><div class="panel-heading"><div><span class="eyebrow">NOTICE BOARD</span><h2>Announcements</h2></div><a class="button" href="?page=announcements">View All Notices</a></div>';
    $notices=rows('SELECT * FROM announcements WHERE active=1 AND (expires_on IS NULL OR expires_on>=?) ORDER BY id DESC LIMIT 3',[date('Y-m-d')]);
    if(!$notices)echo '<p class="empty">No active announcements.</p>';
    foreach($notices as $notice)echo '<article class="home-notice"><span class="notice-mark" aria-hidden="true">'.icon('announcements').'</span><div><h3>'.e($notice['title']).'</h3><small>Posted '.e(local_time($notice['created_at'])).($notice['expires_on']?' &bull; Until '.e(date('M j, Y',strtotime($notice['expires_on']))):'').'</small><p>'.nl2br(e($notice['message'])).'</p></div></article>';
    echo '</section>';
}
