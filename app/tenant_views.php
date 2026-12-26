<?php
function portal_view(string $page,array $u): bool {
    switch($page) {
    case 'pay':pay_view($u);return true;
    case 'inbox':activity_view($u);return true;
    case 'profile':profile_view($u);return true;
    case 'support':support_view($u);return true;
    default:return false;
    }
}
function tenant_dashboard(array $u): void { tenant_home($u); }
function tenant_billing_breakdown(array $bill,array $adjustments): array {
    $other=0;$discount=0;$discounts=[];
    foreach($adjustments as $adjustment) {
        if($adjustment['type']==='discount'&&(int)$adjustment['amount']>0) {
            $discount+=(int)$adjustment['amount'];
            $discounts[]=$adjustment;
        } elseif($adjustment['type']==='adjustment') {
            $other+=(int)$adjustment['amount'];
        }
    }
    $subtotal=(int)$bill['rent']+(int)$bill['electricity']+(int)$bill['water']+$other;
    return ['discounts'=>$discounts,'subtotal'=>$subtotal,'new_charges'=>$subtotal-$discount];
}
function tenant_billing_view(array $u): void {
    $bills=billing_rows($u);
    $billIds=array_map(static fn(array $bill): int=>(int)$bill['id'],$bills);
    $adjustmentsByBill=[];
    if($billIds) {
        $placeholders=implode(',',array_fill(0,count($billIds),'?'));
        foreach(rows('SELECT billing_id,type,amount,reason FROM billing_adjustments WHERE billing_id IN ('.$placeholders.') ORDER BY billing_id,id',$billIds) as $adjustment) {
            $adjustmentsByBill[(int)$adjustment['billing_id']][]=$adjustment;
        }
    }
    $paymentsByBill=[];$payments=payment_rows($u);$paymentsTotal=0;
    foreach($payments as $payment) {
        $paymentsByBill[(int)$payment['billing_id']][]=$payment;
        if(!$payment['voided_at']&&$payment['method']!=='Deposit') $paymentsTotal+=(int)$payment['amount'];
    }
    $statementPeriods=[];$currentBills=[];$outstanding=0;
    foreach($bills as $bill) {
        $statementPeriods[(int)$bill['id']]=$bill['period'];
        if(!$bill['carried_to']) {
            $currentBills[]=$bill;
            $outstanding+=balance($bill);
        }
    }
    $recent=$bills[0]??null;
    $previous=array_slice($bills,1);
    $readingPeriods=[];
    $periods=array_values(array_unique(array_column($bills,'period')));
    if($periods) {
        $keys=array_map(static fn(string $period): string=>'utility_snapshot_'.$period,$periods);
        $placeholders=implode(',',array_fill(0,count($keys),'?'));
        foreach(rows('SELECT `key`,value FROM settings WHERE `key` IN ('.$placeholders.')',$keys) as $stored) {
            $snapshot=json_decode($stored['value'],true,512,JSON_THROW_ON_ERROR);
            if(!is_array($snapshot)) throw new RuntimeException('Invalid stored utility snapshot.');
            $period=substr($stored['key'],strlen('utility_snapshot_'));
            if(isset($snapshot['consumption_start'],$snapshot['consumption_end'])) {
                $readingPeriods[$period]=[$snapshot['consumption_start'],$snapshot['consumption_end']];
            }
        }
    }
    $view=(string)($_GET['billing_view']??'total');
    if(!in_array($view,['previous','recent','total'],true)) $view='total';

    section_start('Billing overview','Only confirmed payments reduce the amount due; pending submissions remain under Payments.','tenant-billing-overview');
    echo '<div class="tenant-billing-summary">';
    echo '<article class="tenant-billing-summary-total"><span>Total outstanding</span><strong>'.money($outstanding).'</strong><small>Active statements only; carried history is not counted twice.</small></article>';
    echo '<article><span>Confirmed payments to date</span><strong>'.money($paymentsTotal).'</strong><small>Voided payments and deposit credits are excluded.</small></article>';
    if($recent) {
        echo '<article><span>Most recent billing</span><strong>'.e(date('F Y',strtotime($recent['period'].'-01'))).'</strong><small>Due '.e(date('F j, Y',strtotime($recent['due_date']))).' · '.badge(status($recent)).'</small></article>';
    } else {
        echo '<article><span>Most recent billing</span><strong>No statement yet</strong><small>Your bills will appear here when generated.</small></article>';
    }
    echo '</div></section>';

    echo '<nav class="tenant-billing-tabs" aria-label="Billing views">';
    foreach(['previous'=>'Previous','recent'=>'Recent','total'=>'Total'] as $key=>$label) {
        echo '<a href="?page=billing&amp;billing_view='.$key.'"'.($view===$key?' class="selected" aria-current="page"':'').'>'.$label.'</a>';
    }
    echo '</nav>';

    if($view==='recent') {
        section_start('Recent billing','Latest generated statement, charges, payments, and remaining amount.');
        if($recent) tenant_billing_record($recent,$adjustmentsByBill[(int)$recent['id']]??[],$paymentsByBill[(int)$recent['id']]??[],$statementPeriods,$readingPeriods);
        else echo '<p class="empty">No billing statements yet.</p>';
        echo '</section>';
        return;
    }

    if($view==='previous') {
        section_start('Previous billing months','Older statements remain traceable. Carried balances are already included in a newer statement.');
        if(!$previous) echo '<p class="empty">There are no previous billing months yet.</p>';
        foreach($previous as $bill) {
            $label=date('F Y',strtotime($bill['period'].'-01'));
            echo '<details class="tenant-billing-history"><summary><span>'.e($label).' · '.badge(status($bill)).'</span><strong>'.money(balance($bill)).'</strong></summary>';
            tenant_billing_record($bill,$adjustmentsByBill[(int)$bill['id']]??[],$paymentsByBill[(int)$bill['id']]??[],$statementPeriods,$readingPeriods);
            echo '</details>';
        }
        echo '</section>';
        return;
    }

    section_start('Total amount to pay','The latest statement includes any previous balance carried forward.');
    if($recent) {
        $breakdown=tenant_billing_breakdown($recent,$adjustmentsByBill[(int)$recent['id']]??[]);
        echo '<div class="tenant-billing-total-breakdown">';
        echo '<div><span>Previous balance carried into latest statement</span><strong>'.money($recent['previous_balance']).'</strong></div>';
        echo '<div><span>New charges after discounts · '.e(date('F Y',strtotime($recent['period'].'-01'))).'</span><strong>'.money($breakdown['new_charges']).'</strong></div>';
        echo '<div><span>Latest statement total</span><strong>'.money($recent['total_due']).'</strong></div>';
        echo '<div><span>Payments on latest statement</span><strong>'.money($recent['paid']).'</strong></div>';
        if((int)($recent['deposit_credit']??0)>0) echo '<div><span>Security deposit credit</span><strong>−'.money($recent['deposit_credit']).'</strong></div>';
        echo '<div class="tenant-billing-total-remaining"><span>Remaining on latest statement</span><strong>'.money(balance($recent)).'</strong></div>';
        echo '<div class="tenant-billing-total-remaining"><span>Total outstanding across active statements</span><strong>'.money($outstanding).'</strong></div></div>';
    } else {
        echo '<p class="empty">No billing statements yet.</p>';
    }
    echo '<h3 class="tenant-billing-subheading">Current statements</h3><div class="table-wrap"><table><thead><tr><th>Billing month</th><th>Due date</th><th>Total bill</th><th>Paid</th><th>Remaining</th><th>Status</th></tr></thead><tbody>';
    if(!$currentBills) empty_row(6,'No current statements.');
    foreach($currentBills as $bill) {
        echo '<tr><td><a href="?page=statement&amp;id='.(int)$bill['id'].'">'.e(date('F Y',strtotime($bill['period'].'-01'))).'</a></td><td>'.e(date('F j, Y',strtotime($bill['due_date']))).'</td><td>'.money($bill['total_due']).'</td><td>'.money($bill['paid']).'</td><td>'.money(balance($bill)).'</td><td>'.badge(status($bill)).'</td></tr>';
    }
    echo '</tbody></table></div></section>';
}
function tenant_billing_record(array $bill,array $adjustments,array $payments,array $statementPeriods,array $readingPeriods): void {
    $breakdown=tenant_billing_breakdown($bill,$adjustments);
    $periodLabel=date('F Y',strtotime($bill['period'].'-01'));
    $carried=(int)($bill['carried_to']??0);
    echo '<article class="tenant-billing-record"><header><div><h3>'.e($periodLabel).'</h3>'.badge(status($bill)).'</div><div><span>Due date</span><strong>'.e(date('F j, Y',strtotime($bill['due_date']))).'</strong></div></header>';
    echo '<dl class="tenant-billing-lines">';
    if(!empty($bill['utility_waived'])) echo '<div><dt>Electricity and water <small>WAIVED under first-month policy</small></dt><dd>'.money(0).'</dd></div>';
    else foreach(['Rent'=>$bill['rent'],'Electricity'=>$bill['electricity'],'Water'=>$bill['water']] as $label=>$amount) echo '<div><dt>'.e($label).'</dt><dd>'.money($amount).'</dd></div>';
    foreach($adjustments as $adjustment) {
        if($adjustment['type']==='adjustment') echo '<div><dt>Other charge / adjustment<small>'.e($adjustment['reason']).'</small></dt><dd>'.money($adjustment['amount']).'</dd></div>';
    }
    echo '<div><dt>Subtotal before discounts</dt><dd>'.money($breakdown['subtotal']).'</dd></div>';
    foreach($breakdown['discounts'] as $discount) echo '<div><dt>Discount<small>Discount reason: '.e($discount['reason']).'</small></dt><dd>−'.money($discount['amount']).'</dd></div>';
    echo '<div><dt>New charges after discounts</dt><dd>'.money($breakdown['new_charges']).'</dd></div>';
    if((int)$bill['previous_balance']>0) echo '<div><dt>Previous balance included</dt><dd>'.money($bill['previous_balance']).'</dd></div>';
    echo '<div class="tenant-billing-line-total"><dt>Total bill</dt><dd>'.money($bill['total_due']).'</dd></div>';
    echo '<div><dt>Confirmed payments</dt><dd>'.money($bill['paid']).'</dd></div>';
    if((int)($bill['advance_credit']??0)>0) echo '<div><dt>1 Month Advance applied to rent</dt><dd>−'.money($bill['advance_credit']).'</dd></div>';
    if((int)($bill['deposit_credit']??0)>0) echo '<div><dt>Security deposit credit</dt><dd>−'.money($bill['deposit_credit']).'</dd></div>';
    $remainingLabel=$carried?'Balance at carry-forward':'Remaining balance';
    echo '<div class="tenant-billing-line-remaining"><dt>'.e($remainingLabel).'</dt><dd>'.money(balance($bill)).'</dd></div></dl>';
    if($carried) {
        $carriedPeriod=$statementPeriods[$carried]??('statement #'.$carried);
        echo '<p class="tenant-billing-carry-note">Carried into '.e(is_string($carriedPeriod)&&preg_match('/^\d{4}-\d{2}$/',$carriedPeriod)?date('F Y',strtotime($carriedPeriod.'-01')):$carriedPeriod).'; this balance is included in that statement and is not counted again in Total.</p>';
        if(balance($bill)>0&&$bill['due_date']<date('Y-m-d')) echo '<p class="tenant-billing-overdue-note">This statement was overdue when its balance was carried forward.</p>';
    }
    if(isset($readingPeriods[$bill['period']])) {
        echo '<p class="tenant-billing-reading">Utility reading period: '.e(date('F j, Y',strtotime($readingPeriods[$bill['period']][0]))).' – '.e(date('F j, Y',strtotime($readingPeriods[$bill['period']][1]))).'</p>';
    }
    echo '<div class="tenant-billing-record-actions"><a class="button" href="?page=statement&amp;id='.(int)$bill['id'].'">View statement</a>';
    if(!$carried&&balance($bill)>0) echo '<a class="button primary" href="?page=pay&amp;bill_id='.(int)$bill['id'].'">Pay this statement</a>';
    echo '</div>';
    tenant_billing_payment_history($payments);
    echo '</article>';
}
function tenant_billing_payment_history(array $payments): void {
    echo '<div class="tenant-billing-payments"><h4>Payment receipts for this statement</h4>';
    if(!$payments) echo '<p class="muted">No payment records for this statement.</p>';
    foreach($payments as $payment) {
        $voided=(bool)$payment['voided_at'];
        $kind=$voided?'Voided · not counted':(strpos((string)$payment['reference'],'INITIAL-ADVANCE:')===0||!empty($payment['advance_application_recorded'])?'1 Month Advance receipt; applied as rent credit':($payment['method']==='Deposit'?'Security deposit credit':'Confirmed'));
        echo '<div><span><strong>'.e(date('M j, Y',strtotime($payment['payment_date']))).'</strong><small>'.e($payment['method']).($payment['reference']?' · Reference '.e($payment['reference']):'').'</small></span><span>'.money($payment['amount']).' · '.e($kind).' <a href="?page=receipt&amp;id='.(int)$payment['id'].'">Receipt</a></span></div>';
    }
    echo '</div>';
}
function pay_view(array $u): void {
    ensure_cash_payment_requests_table();
    $draft=$_SESSION['payment_draft']??[];
    $paymentMethod=($draft['payment_channel']??'gcash')==='cash'?'cash':'gcash';
    $cashOptions=[];
    foreach(billing_rows($u) as $b) {
        $available=max(0,balance($b)-pending_amount((int)$b['id'])-pending_cash_amount((int)$b['id']));
        if(!$b['carried_to']&&$available>0) $cashOptions[$b['id']]=['label'=>$b['period'].' · Available '.money($available),'amount'=>$available];
    }
    $availability=office_payment_availability();
    $cashRequests=rows('SELECT c.*,b.period,p.id receipt_id FROM cash_payment_requests c JOIN billing b ON b.id=c.billing_id LEFT JOIN payments p ON p.id=c.payment_id WHERE c.tenant_id=? ORDER BY c.id DESC LIMIT 10',[$u['tenant_id']]);
    echo '<div class="notice payment-availability-card'.($availability['open']?' success':($availability['enabled']?'':' error')).'" data-payment-availability data-endpoint="?payment_availability=1"><div class="payment-availability-card__heading"><span>Office cash payment availability</span><strong data-availability-status>'.e($availability['status']).'</strong></div><div class="payment-availability-card__details"><div><span>Accepting payments</span><strong data-availability-open>'.($availability['open']?'ON':'OFF').'</strong></div><div><span>Scheduled hours</span><strong data-availability-hours>'.e($availability['hours']).'</strong></div></div></div>';
    section_start('Choose payment method','Choose GCash or cash. Submit GCash details after payment.');
    select_field('Mode of payment','payment_choice',['gcash'=>'GCash','cash'=>'Cash'],$paymentMethod);
    select_field('Payment recipient','payment_recipient',['landlady'=>'Landlady','staff'=>'Staff'],$paymentMethod==='cash'?'staff':'landlady');
    echo '<p class="muted"></p>';
    echo '<div id="office-payment-panel" data-payment-panel="cash" hidden><h3>Pay at the dormitory office</h3><p>Pay cash at the office. Your balance updates after staff confirms receiving it.</p><p>'.e(setting('business_address')).'<br>'.e(setting('business_contact')).'<br>'.e($availability['hours']).'</p>';
    if($cashOptions) {
        $selectedCash=(int)array_key_first($cashOptions);
        $cashChoices=[];foreach($cashOptions as $billId=>$option) $cashChoices[$billId]=$option['label'];
        echo '<p class="muted">Cash requests can be submitted only during the scheduled office hours while staff is accepting payments. Staff must confirm receipt before the payment is recorded.</p>';
        $cashClosedMessage=$availability['enabled']
            ?'Cash payments are closed outside the scheduled office hours ('.$availability['hours'].').'
            :'Staff has temporarily stopped accepting cash payments.';
        echo '<p class="notice error" data-cash-closed-notice'.($availability['open']?' hidden':'').'>'.e($cashClosedMessage).'</p>';
        form_start('submit_cash_request','pay');
        echo '<input type="hidden" name="request_key" value="'.bin2hex(random_bytes(16)).'"><fieldset data-cash-availability-controls'.(!$availability['open']?' disabled':'').'>';
        select_field('Billing statement','billing_id',$cashChoices,$selectedCash);
        amount_field('Cash amount (₱)','amount',number_format($cashOptions[$selectedCash]['amount']/100,2,'.',''));
        field('Payer’s full name','payer','text',$u['name'],true,'maxlength="200"');
        echo '<div class="form-actions"><button class="primary" data-cash-proceed'.(!$availability['open']?' disabled':'').'>Proceed with cash payment</button></div></fieldset></form>';
    } else echo '<p class="empty">There is no available statement balance for a cash request.</p>';
    echo '</div>';
    section_start('Cash payment requests','A request is not a payment until staff confirms receiving the cash.');
    echo '<div class="table-wrap"><table><thead><tr><th>Requested</th><th>Billing period</th><th>Amount</th><th>Status / receipt</th></tr></thead><tbody>';
    if(!$cashRequests) empty_row(4,'No cash payment requests yet.');
    foreach($cashRequests as $request) echo '<tr><td>'.e(local_time($request['created_at'])).'</td><td>'.e($request['period']).'</td><td>'.money($request['amount']).'</td><td>'.badge($request['status']).($request['receipt_id']?'<small><a href="?page=receipt&id='.$request['receipt_id'].'">View receipt</a></small>':'').($request['review_note']?'<small>'.e($request['review_note']).'</small>':'').'</td></tr>';
    echo '</tbody></table></div></section>';
    echo '<div data-payment-panel="gcash" hidden>';
    echo '<div class="payment-workspace payment-workspace--single"><div class="payment-recipient"><small>OFFICIAL RECEIVING ACCOUNT</small><strong>'.e(setting('gcash_name')?:'Not configured').'</strong><span>'.e(setting('gcash_number')?:'Ask the office for the verified account number.').'</span>';
    if(setting('gcash_number')) echo '<button type="button" data-copy="'.e(setting('gcash_number')).'">Copy number</button>';
    if(setting('gcash_qr')) echo '<img id="official-payment-qr" data-qr-panel hidden src="?payment_qr=1" alt="Official GCash QR"><a class="button" data-qr-panel hidden href="?payment_qr=1" download="Angelina-GCash-QR">Save official QR</a>';
    echo '</div></div></div></section>';
    $opts=[];$meta=[]; foreach(billing_rows($u) as $b) if(!$b['carried_to'] && balance($b)>0) { $available=max(0,balance($b)-pending_amount((int)$b['id'])-pending_cash_amount((int)$b['id'])); if($available>0) { $opts[$b['id']]=$b['period'].' · Balance '.money(balance($b)).' · Available to submit '.money($available); $meta[$b['id']]=$available; } }
    echo '<div data-digital-submission hidden>';
    section_start('Submit completed payment','Staff verifies GCash payments before updating your balance.');
    if(!$opts) echo '<p class="empty">No balance is available. Statements may be paid, not yet issued, or pending verification. <a href="?page=payments">Check payment status</a></p>';
    else {
        echo '<form method="post" enctype="multipart/form-data" class="form-grid">'.csrf().'<input type="hidden" name="payment_channel" value="gcash"><input type="hidden" name="action" value="submit_payment"><input type="hidden" name="return_page" value="pay"><input type="hidden" name="submission_key" value="'.bin2hex(random_bytes(16)).'"><input type="hidden" name="MAX_FILE_SIZE" value="2097152"><input type="hidden" id="payment-limits" value="'.e(json_encode($meta)).'">';
        $draft=$_SESSION['payment_draft']??[]; $selected=(int)($draft['billing_id']??$_GET['bill_id']??array_key_first($opts)); if(!isset($opts[$selected])) $selected=array_key_first($opts);
        select_field('Your current statement','billing_id',$opts,$selected); amount_field('Amount sent (₱)','amount',$draft['amount']??number_format($meta[$selected]/100,2,'.','')); field('Payer’s full name','payer','text',$draft['payer']??$u['name'],true,'maxlength="200"');         field('Payment date','payment_date','date',$draft['payment_date']??date('Y-m-d'),true,'max="'.date('Y-m-d').'"'); field('GCash reference number','reference','text',$draft['reference']??'',true,'maxlength="13" minlength="1" inputmode="numeric" pattern="[0-9]{1,13}"');
        field('Payment screenshot (optional, up to 2 MB)','proof','file','',false,'accept="image/jpeg,image/png,image/webp"'); field('Notes (optional)','notes','text',$draft['notes']??'',false); submit('Submit for verification');
    } echo '</section></div>';
}
function submissions_table(array $u,string $scope='all'): void {
    $pendingOnly=$scope==='pending'; $all=submitted_payments($u); if($scope==='history') $all=array_values(array_filter($all,fn($s)=>in_array($s['status'],['rejected','cancelled'],true))); if($pendingOnly) $all=array_values(array_filter($all,fn($s)=>$s['status']==='pending')); echo '<div class="table-wrap"><table><thead><tr><th>Submission / tenant</th><th>Statement / date</th><th>Amount</th><th>Reference / proof</th><th>Status</th><th>Next step</th></tr></thead><tbody>'; if(!$all) empty_row(6,$pendingOnly?'No incoming payments waiting for confirmation.':'No submitted payments yet.');
    foreach($all as $s) {
        echo '<tr><td>#'.$s['id'].'<small>'.e($s['name']).'</small></td><td>'.e($s['period']).'<small>'.e($s['payment_date']).'</small></td><td>'.money($s['amount']).'</td><td>'.e($s['reference']).($s['proof_file']?'<small><a target="_blank" rel="noopener" href="?proof='.$s['id'].'">View payment proof</a></small>':'').'</td><td>'.badge($s['status']).($s['review_note']?'<small>'.e($s['review_note']).'</small>':'').'</td><td>';
        if($s['payment_id']) echo '<a href="?page=receipt&id='.$s['payment_id'].'">View verified receipt</a>';
        elseif($s['status']==='pending' && $u['role']==='tenant') { echo '<small>Waiting for staff verification. Balance unchanged.</small>'; form_start('cancel_submission','payments','inline-form'); echo '<input type="hidden" name="submission_id" value="'.$s['id'].'"><div class="form-actions"><button data-confirm="Cancel this submission? This does not reverse a GCash transfer.">Cancel submission</button></div></form>'; }
        elseif($s['status']==='pending') { echo '<details><summary>Confirm / decline</summary><p>Payer: '.e($s['payer']).'<br>'.e($s['notes']).'</p>'; form_start('review_submission','verification'); echo '<input type="hidden" name="submission_id" value="'.$s['id'].'">'; select_field('Decision','decision',['approved'=>'Confirm received payment','rejected'=>'Decline with reason']); field('Review note (required if declined)','review_note','text','',false); echo '<label class="verification-check"><input type="checkbox" name="verified" value="1">I verified that the funds were received in the official account.</label>'; submit('Confirm decision'); echo '</details>'; }
        else echo $u['role']==='tenant'?'<a href="?page=support">Ask for help</a>':'<small>No further action</small>';
        echo '</td></tr>';
    } echo '</tbody></table></div>';
}
function verification_view(array $u): void {
    section_start('Pending GCash submissions','Verify funds before confirming payment.'); submissions_table($u,'pending'); echo '</section>';
    if((int)query("SELECT COUNT(*) FROM payment_submissions WHERE status IN ('rejected','cancelled')")->fetchColumn()) { echo '<details class="panel"><summary>Declined / cancelled submission history</summary>'; submissions_table($u,'history'); echo '</details>'; }
}
function cash_payment_requests_view(array $u): void {
    ensure_cash_payment_requests_table();
    $requests=rows("SELECT c.*,t.name,b.period FROM cash_payment_requests c JOIN tenants t ON t.id=c.tenant_id JOIN billing b ON b.id=c.billing_id WHERE c.status='pending' ORDER BY c.id ASC");
    section_start('Pending cash payment requests','Confirm only after you have physically received the cash.');
    echo '<div class="table-wrap"><table><thead><tr><th>Tenant / payer</th><th>Billing period</th><th>Amount</th><th>Requested</th><th>Review</th></tr></thead><tbody>';
    if(!$requests) empty_row(5,'No cash payment requests are waiting for confirmation.');
    foreach($requests as $request) {
        echo '<tr><td><strong>'.e($request['name']).'</strong><small>Payer: '.e($request['payer']).'</small></td><td>'.e($request['period']).'</td><td>'.money($request['amount']).'</td><td>'.e(local_time($request['created_at'])).'</td><td>';
        form_start('confirm_cash_request','payments','inline-form');
        echo '<input type="hidden" name="request_id" value="'.$request['id'].'"><label class="verification-check"><input type="checkbox" name="cash_received" value="1" required>I confirm I received this cash.</label>';
        submit('Confirm cash received');
        echo '<details><summary>Decline request</summary>';
        form_start('decline_cash_request','payments');
        echo '<input type="hidden" name="request_id" value="'.$request['id'].'">';
        textarea_field('Reason for declining','review_note');
        submit('Decline request');
        echo '</details></td></tr>';
    }
    echo '</tbody></table></div></section>';
}
function tenant_payment_history(array $u): void {
    echo '<div class="report-actions"><a class="button primary" href="?page=pay">Make a payment / Submit GCash details</a><a class="button" href="?page=billing">View my bills</a></div>';
    section_start('Submitted payments','Pending submissions appear separately from receipts. Review staff feedback if declined.'); submissions_table($u); echo '</section>';
    section_start('Confirmed payment receipts','Voided receipts remain visible but do not count as paid.'); payments_table(payment_rows($u)); echo '</section>';
}
function profile_view(array $u): void {
    tenant_room_card(tenant_current_room($u),true);
    $t=one('SELECT * FROM tenants WHERE id=?',[$u['tenant_id']]); section_start('My contact details',''); form_start('profile_update','profile'); field('Full name','name','text',$t['name'],true,'maxlength="200"'); field('Email','email','email',$t['email'],true,'maxlength="254"'); field('Contact number','contact','tel',$t['contact'],true,'maxlength="11" minlength="11" inputmode="numeric" pattern="09[0-9]{9}"'); submit('Save my details'); echo '<p class="muted">Username: '.e($u['username']).' · Account: Tenant</p><a class="button" href="?page=account">Change password</a></section>';
    section_start('My room history'); echo '<div class="table-wrap"><table><thead><tr><th>Room</th><th>Bed</th><th>Move-in</th><th>Until</th></tr></thead><tbody>'; $all=rows('SELECT a.*,r.number,b.label FROM tenant_assignments a JOIN bed_spaces b ON b.id=a.bed_id JOIN rooms r ON r.id=b.room_id WHERE tenant_id=? ORDER BY a.id DESC',[$u['tenant_id']]); if(!$all) empty_row(4,'Room not assigned. Contact the office for an update.'); foreach($all as $a) echo '<tr><td>Room '.e($a['number']).'</td><td>'.e($a['label']).'</td><td>'.e($a['start_date']).'</td><td>'.e($a['end_date']??'Current').'</td></tr>'; echo '</tbody></table></div></section>';
}
function support_view(array $u): void {
    if($u['role']==='admin') {
        section_start('Website inquiries','Reply to the sender using the listed email address.');
        $messages=rows("SELECT * FROM audit_logs WHERE record_type='public_contact' ORDER BY id DESC LIMIT 100");
        if(!$messages)echo '<p class="empty">No website inquiries yet.</p>';
        foreach($messages as $entry){$m=json_decode($entry['details'],true);if(!is_array($m))continue;echo '<article class="request-card"><h3>'.e($m['name']).'</h3><a href="mailto:'.e($m['email']).'">'.e($m['email']).'</a><p>'.nl2br(e($m['message'])).'</p><small>'.e(local_time($entry['created_at'])).'</small></article>';}
        echo '</section>';
    }

    if($u['role']==='tenant') { section_start('Ask the dormitory','For repairs, use Maintenance.'); form_start('inquiry','support'); $cats=['Billing','Payment','Room assignment','Deposit','Other']; select_field('Topic','category',array_combine($cats,$cats)); field('Subject','subject'); textarea_field('Your question','message'); submit('Send inquiry'); echo '<a href="?page=requests">Need a repair? Submit a maintenance request</a></section>'; }
    $where=$u['role']==='tenant'?'WHERE q.tenant_id=? ':($u['role']==='staff'?"WHERE q.category IN ('Payment','Billing') ":'');
    $all=rows('SELECT q.*,t.name,u.name responder FROM tenant_inquiries q JOIN tenants t ON t.id=q.tenant_id LEFT JOIN users u ON u.id=q.replied_by '.$where."ORDER BY (q.status='open') DESC,q.id DESC",$u['role']==='tenant'?[$u['tenant_id']]:[]);
    section_start($u['role']==='tenant'?'My inquiries':'Tenant inquiries'); if(!$all) echo '<p class="empty">No inquiries yet.</p>';
    foreach($all as $q) { echo '<article class="request-card"><div class="request-heading"><div><span class="eyebrow">'.e($q['category']).' · '.e($q['name']).'</span><h3>'.e($q['subject']).'</h3></div>'.badge($q['status']).'</div><p>'.nl2br(e($q['message'])).'</p><small>'.e(local_time($q['created_at'])).'</small>'; if($q['reply']) echo '<div class="response-note"><strong>'.e($q['responder']).'</strong><p>'.nl2br(e($q['reply'])).'</p></div>'; if($u['role']!=='tenant') { form_start('reply_inquiry','support'); echo '<input type="hidden" name="inquiry_id" value="'.$q['id'].'">'; textarea_field('Reply','reply',$q['reply']??''); submit('Send reply'); } echo '</article>'; } echo '</section>';
}
function payment_settings_view(): void {
    section_start('Tenant payment instructions','Shown on the Make a payment page.'); echo '<form method="post" class="form-grid">'.csrf().'<input type="hidden" name="action" value="payment_settings"><input type="hidden" name="return_page" value="settings">'; field('GCash account name','gcash_name','text',setting('gcash_name'),false); field('GCash number','gcash_number','tel',setting('gcash_number'),false,'inputmode="numeric" pattern="09[0-9]{9}" maxlength="11"'); field('Additional payment instructions','payment_instructions','text',setting('payment_instructions'),false); submit('Save payment instructions'); echo '</section>';
}
