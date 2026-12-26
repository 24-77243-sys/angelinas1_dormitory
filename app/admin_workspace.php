<?php
function admin_section_tabs(string $page,array $u): void {
    if($u['role']!=='admin') return;
    $tabs=match($page) {
        'reports','ledger'=>['reports'=>'Analytics','ledger'=>'Account Ledger'],
        'settings','notifications'=>['settings'=>'Dormitory & Billing','notifications'=>'Email / Notifications'],
        'billing','batch','new_tenant_billing','departure'=>['billing'=>'Statements','batch'=>'Billing by Room','new_tenant_billing'=>'New Tenant Billing','departure'=>'Move Out'],
        default=>[]
    };
    if(!$tabs) return;
    $class=in_array($page,['reports','ledger'],true)?' financial-primary-tabs':'';
    echo '<nav class="section-tabs no-print'.$class.'" aria-label="Section navigation">';
    foreach($tabs as $key=>$label) echo '<a '.($page===$key?'aria-current="page"':'').' href="?page='.$key.'">'.e($label).'</a>';
    echo '</nav>';
}
function dormitory_metrics(): array {
    $active=(int)query("SELECT COUNT(*) FROM tenants WHERE status='active'")->fetchColumn();
    $occupied=(int)query('SELECT COUNT(*) FROM tenant_assignments WHERE end_date IS NULL')->fetchColumn();
    $capacity=(int)query('SELECT COUNT(*) FROM bed_spaces')->fetchColumn();
    $available=count(available_beds());
    return [$active,$occupied,$available,$capacity?round($occupied/$capacity*100,1):0,$capacity];
}
function dashboard_financial_chart(string $id,string $title,string $description,array $series,bool $hasData,bool $advanceApplications=false,int $periodCount=12): void {
    echo '<section class="panel overview-chart-card"><div class="panel-heading"><div><h2>'.e($title).'</h2><p class="muted">'.e($description).'</p></div></div>';
    if(!$hasData) {
        echo '<p class="overview-chart-empty">No data for this period.</p></section>';
        return;
    }

    $series=array_values($series);
    $max=max(1,...array_map('intval',array_column($series,'amount')));
    $left=100;$right=850;$top=28;$bottom=230;$height=$bottom-$top;$count=count($series);$points=[];
    foreach($series as $index=>$month) {
        $x=$left+($count>1?$index*($right-$left)/($count-1):($right-$left)/2);
        $amount=(int)$month['amount'];
        $y=$bottom-($amount/$max)*$height;
        $points[]=['x'=>$x,'y'=>$y,'month'=>$month['month'],'label'=>$month['label'],'amount'=>$amount];
    }
    $pathParts=[];
    foreach($points as $index=>$point) $pathParts[]=($index===0?'M ':'L ').number_format($point['x'],2,'.','').' '.number_format($point['y'],2,'.','');
    $linePath=implode(' ',$pathParts);
    $amounts=array_map('intval',array_column($series,'amount'));
    $peakIndex=array_search(max($amounts),$amounts,true);$latestIndex=count($series)-1;
    $latestChange=chart_change_note($amounts[$latestIndex],$amounts[$latestIndex-1],$series[$latestIndex-1]['label']);
    $measure=$advanceApplications?'advance applications':'confirmed payments';
    $totalLabel=$advanceApplications?'Total Applied':'Total Collected';
    $totalText=$advanceApplications
        ?'A total of '.money(array_sum($amounts)).' in 1 Month Advance credits was applied to rent over the last '.$periodCount.' billing months.'
        :'A total of '.money(array_sum($amounts)).' in confirmed payments has been collected over the last '.$periodCount.' months.';
    $peakText=$advanceApplications
        ?$series[$peakIndex]['label'].' had the highest 1 Month Advance application at '.money($amounts[$peakIndex]).'.'
        :$series[$peakIndex]['label'].' achieved the highest collection total at '.money($amounts[$peakIndex]).', reflecting the strongest monthly performance in this period.';
    $latestText=$advanceApplications
        ?'The most recent billing month recorded '.money($amounts[$latestIndex]).' in advance applications, which is '.$latestChange.'.'
        :'The most recent month recorded '.money($amounts[$latestIndex]).' in collections, which is '.$latestChange.'.';
    $rangeText='the last '.$periodCount.($advanceApplications?' billing months':' months');
    chart_insights([
        ['label'=>$totalLabel,'value'=>money(array_sum($amounts)),'text'=>$totalText],
        ['label'=>'Peak Month','value'=>$series[$peakIndex]['label'],'text'=>$peakText],
        ['label'=>$advanceApplications?'Latest Billing Month':'Latest Month','value'=>money($amounts[$latestIndex]),'text'=>$latestText],
    ],'The insights below summarize '.$measure.' over '.$rangeText.'.');
    $areaPath=$linePath.' L '.number_format($points[$count-1]['x'],2,'.','').' '.$bottom.' L '.number_format($points[0]['x'],2,'.','').' '.$bottom.' Z';
    echo '<div class="overview-chart-wrap"><svg class="overview-chart" viewBox="0 0 900 320" role="img" aria-labelledby="overview-chart-title-'.$id.'"><title id="overview-chart-title-'.$id.'">'.e($title).' for '.$rangeText.'</title><defs><linearGradient id="overview-chart-fill-'.$id.'" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" class="overview-chart-fill-start"/><stop offset="100%" class="overview-chart-fill-end"/></linearGradient></defs>';
    for($tick=0;$tick<=4;$tick++) {
        $y=$bottom-$tick*$height/4;$value=(int)round($max*$tick/4);$labelX=$left-10;
        echo '<line class="overview-chart-gridline" x1="'.$left.'" y1="'.number_format($y,2,'.','').'" x2="'.$right.'" y2="'.number_format($y,2,'.','').'"/><text class="overview-chart-axis" x="'.$labelX.'" y="'.number_format($y+4,2,'.','').'" text-anchor="end">₱'.number_format((int)round($value/100)).'</text>';
    }
    echo '<path class="overview-chart-area" fill="url(#overview-chart-fill-'.$id.')" d="'.$areaPath.'"/><path class="overview-chart-line" d="'.$linePath.'"/>';
    foreach($points as $index=>$point) {
        $tooltip=$point['month'].': '.money($point['amount']);
        echo '<circle class="overview-chart-point" cx="'.number_format($point['x'],2,'.','').'" cy="'.number_format($point['y'],2,'.','').'" r="4.5" tabindex="0" aria-label="'.e($tooltip).'"><title>'.e($tooltip).'</title></circle>';
        echo '<text class="overview-chart-month" x="'.number_format($point['x'],2,'.','').'" y="270" text-anchor="middle">'.e($point['label']).'</text>';
    }
    echo '</svg></div>';
    if($advanceApplications) echo '<p class="muted">Advance applications are rent credits, not additional cash collections.</p>';
    echo '</section>';
}
function recent_room_billing_groups(): array {
    $statements=rows("SELECT b.*,t.name,r.id room_id,r.number room_number,bs.label bed_label,".bill_payment_sum_sql('b')." paid,EXISTS(SELECT 1 FROM billing_utility_waivers uw WHERE uw.billing_id=b.id) utility_waived
        FROM billing b
        JOIN tenants t ON t.id=b.tenant_id
        JOIN tenant_assignments a ON a.id=b.assignment_id
        JOIN bed_spaces bs ON bs.id=a.bed_id
        JOIN rooms r ON r.id=bs.room_id
        JOIN (
            SELECT room_beds.room_id,MAX(room_bills.period) latest_period
            FROM billing room_bills
            JOIN tenant_assignments room_assignments ON room_assignments.id=room_bills.assignment_id
            JOIN bed_spaces room_beds ON room_beds.id=room_assignments.bed_id
            GROUP BY room_beds.room_id
        ) latest ON latest.room_id=r.id AND latest.latest_period=b.period
        ORDER BY b.period DESC,r.number,t.name,b.id");
    if(!$statements) return [];

    $billIds=array_map(static fn(array $bill): int=>(int)$bill['id'],$statements);
    $placeholders=implode(',',array_fill(0,count($billIds),'?'));
    $adjustmentsByBill=[];
    foreach(rows('SELECT billing_id,type,amount,reason FROM billing_adjustments WHERE billing_id IN ('.$placeholders.') ORDER BY billing_id,id',$billIds) as $adjustment) {
        $adjustmentsByBill[(int)$adjustment['billing_id']][]=$adjustment;
    }

    $periods=array_values(array_unique(array_column($statements,'period')));
    $snapshotKeys=array_map(static fn(string $period): string=>'utility_snapshot_'.$period,$periods);
    $snapshotPlaceholders=implode(',',array_fill(0,count($snapshotKeys),'?'));
    $readingPeriods=[];
    foreach(rows('SELECT `key`,value FROM settings WHERE `key` IN ('.$snapshotPlaceholders.')',$snapshotKeys) as $stored) {
        $snapshot=json_decode($stored['value'],true,512,JSON_THROW_ON_ERROR);
        if(!is_array($snapshot)) throw new RuntimeException('Invalid stored utility snapshot.');
        $period=substr($stored['key'],strlen('utility_snapshot_'));
        if(isset($snapshot['consumption_start'],$snapshot['consumption_end'])) {
            $readingPeriods[$period]=[$snapshot['consumption_start'],$snapshot['consumption_end']];
        }
    }

    $groups=[];
    foreach($statements as $bill) {
        $roomId=(int)$bill['room_id'];
        if(!isset($groups[$roomId])) {
            $month=new DateTimeImmutable($bill['period'].'-01');
            $monthEnd=$month->modify('last day of this month');
            $groups[$roomId]=[
                'room_number'=>$bill['room_number'],
                'period'=>$bill['period'],
                'period_label'=>$month->format('F Y'),
                'coverage'=>$month->format('F j').'–'.$monthEnd->format('j, Y'),
                'bills'=>[],
                'total_billed'=>0,
                'balance_due'=>0,
            ];
        }
        $bill['adjustments']=$adjustmentsByBill[(int)$bill['id']]??[];
        $bill['reading_period']=$readingPeriods[$bill['period']]??null;
        $groups[$roomId]['bills'][]=$bill;
        $groups[$roomId]['total_billed']+=(int)$bill['total_due'];
        if(!$bill['carried_to']) $groups[$roomId]['balance_due']+=balance($bill);
    }
    return array_values($groups);
}
function admin_dashboard(array $u): void {
    $bills=aging_rows();$outstanding=0;$overdue=[];
    foreach($bills as $b){$outstanding+=balance($b);if(status($b)==='overdue')$overdue[]=$b;}
    $collected=(int)query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE voided_at IS NULL AND method<>'Deposit' AND payment_date BETWEEN ? AND ?",[date('Y-m-01'),date('Y-m-t')])->fetchColumn();
    $pending=(int)query("SELECT COUNT(*) FROM payment_submissions WHERE status='pending'")->fetchColumn();
    $maintenance=(int)query("SELECT COUNT(*) FROM maintenance_requests WHERE status!='resolved'")->fetchColumn();
    $notices=rows('SELECT * FROM announcements WHERE active=1 AND (expires_on IS NULL OR expires_on>=?) ORDER BY id DESC LIMIT 3',[date('Y-m-d')]);
    [$active,$occupied,$available,$rate,$capacity]=dormitory_metrics();
    $firstMonth=new DateTimeImmutable('first day of this month');
    $monthStart=$firstMonth->modify('-11 months');
    $nextMonth=$firstMonth->modify('+1 month');
    $series=[];
    for($i=0;$i<12;$i++) {
        $month=$monthStart->modify('+'.$i.' months');
        $key=$month->format('Y-m');
        $series[$key]=['month'=>$month->format('F Y'),'label'=>$month->format('M').' '.$month->format('y'),'amount'=>0];
    }
    $paymentMonths=rows("SELECT DATE_FORMAT(payment_date,'%Y-%m') month,SUM(amount) amount FROM payments WHERE voided_at IS NULL AND method<>'Deposit' AND payment_date>=? AND payment_date<? GROUP BY month ORDER BY month",[$monthStart->format('Y-m-d'),$nextMonth->format('Y-m-d')]);
    foreach($paymentMonths as $month)$series[$month['month']]['amount']=(int)$month['amount'];
    $collectionHasData=(bool)$paymentMonths;
    $collectionSeries=$series;
    $advanceMonthStart=$firstMonth->modify('-12 months');
    $advanceSeries=[];
    for($i=0;$i<13;$i++) {
        $month=$advanceMonthStart->modify('+'.$i.' months');
        $key=$month->format('Y-m');
        $advanceSeries[$key]=['month'=>$month->format('F Y'),'label'=>$month->format('M').' '.$month->format('y'),'amount'=>0];
    }
    $advanceMonths=rows("SELECT b.period month,SUM(aa.amount) amount
        FROM advance_applications aa
        JOIN billing b ON b.id=aa.billing_id
        JOIN payments p ON p.id=aa.advance_payment_id AND p.tenant_id=aa.tenant_id
        WHERE aa.voided_at IS NULL AND p.voided_at IS NULL AND p.method<>'Deposit'
          AND b.period>=? AND b.period<?
        GROUP BY b.period ORDER BY b.period",[$advanceMonthStart->format('Y-m'),$nextMonth->format('Y-m')]);
    foreach($advanceMonths as $month) if(isset($advanceSeries[$month['month']])) $advanceSeries[$month['month']]['amount']=(int)$month['amount'];
    $advanceHasData=(bool)$advanceMonths;
    $payments=array_slice(payment_rows($u),0,5);
    echo '<div class="admin-overview">';
    echo '<div class="overview-kpis">';
    echo '<a class="overview-kpi" href="?page=payments"><span class="overview-kpi-label">Total Collections</span><strong class="countup" data-countup-target="'.$collected.'" data-countup-format="money">'.money($collected).'</strong><span class="overview-kpi-note '.($collected?'overview-positive':'').'">'.($collected?'Confirmed this month · ':'No confirmed payments · ').e(date('F Y')).'</span></a>';
    echo '<a class="overview-kpi" href="?page=billing"><span class="overview-kpi-label">Outstanding Balance</span><strong class="countup" data-countup-target="'.$outstanding.'" data-countup-format="money">'.money($outstanding).'</strong><span class="overview-kpi-note '.($overdue?'overview-negative':'overview-positive').'">'.($overdue?count($overdue).' overdue statements':'No overdue statements').'</span></a>';
    echo '<article class="overview-kpi"><span class="overview-kpi-label">Active Tenants</span><strong class="countup" data-countup-target="'.$active.'" data-countup-format="int">'.number_format($active).'</strong><span class="overview-kpi-note">'.number_format($occupied).' occupied · '.number_format($available).' available · '.number_format($rate,1).'% occupancy</span><span class="overview-kpi-links"><a href="?page=tenants">Tenants</a><a href="?page=rooms">Rooms &amp; beds</a></span></article>';
    echo '</div><div class="overview-chart-grid">';
    dashboard_financial_chart('collections','Monthly Collections','Confirmed payments · last 12 months',$collectionSeries,$collectionHasData);
    dashboard_financial_chart('advance-applications','1 Month Advance Applied by Billing Month','Rent credits applied · Dec 2025–Dec 2026 · not additional cash collections',$advanceSeries,$advanceHasData,true,13);
    echo '</div>';
    echo '<div class="overview-report-link"><a href="?page=reports">View reports</a></div>';
    echo '<section class="panel overview-recent-billing"><div class="panel-heading"><div><h2>Recent Billing</h2><p class="muted">Latest billing month recorded for each room. Earlier statements remain in Billing History.</p></div><a href="?page=billing">Billing History</a></div>';
    $recentBilling=recent_room_billing_groups();
    if(!$recentBilling) echo '<p class="empty">No billing statements recorded yet.</p>';
    foreach($recentBilling as $group) {
        echo '<details class="recent-billing-group" data-room-number="'.e($group['room_number']).'" data-period="'.e($group['period']).'"><summary><strong>Room '.e($group['room_number']).'</strong> — '.e($group['period_label']).' · '.count($group['bills']).' tenant(s) · Total billed '.money($group['total_billed']).' · Balance due '.money($group['balance_due']).'</summary>';
        echo '<div class="table-wrap"><table><thead><tr><th>Tenant / bed</th><th>Billing month / coverage / due date</th><th>Billing breakdown</th></tr></thead><tbody>';
        foreach($group['bills'] as $bill) {
            $dueDate=(new DateTimeImmutable($bill['due_date']))->format('F j, Y');
            $readingPeriod=$bill['reading_period']
                ?'<small>Utility reading period: '.e((new DateTimeImmutable($bill['reading_period'][0]))->format('M j, Y')).' – '.e((new DateTimeImmutable($bill['reading_period'][1]))->format('M j, Y')).'</small>'
                :'';
            $otherCharges=0;
            $chargeAdjustments=[];
            $discountAdjustments=[];
            foreach($bill['adjustments'] as $adjustment) {
                if($adjustment['type']==='discount'&&(int)$adjustment['amount']>0) $discountAdjustments[]=$adjustment;
                elseif($adjustment['type']==='adjustment') {
                    $chargeAdjustments[]=$adjustment;
                    $otherCharges+=(int)$adjustment['amount'];
                }
            }
            $subtotal=(int)$bill['rent']+(int)$bill['electricity']+(int)$bill['water']+$otherCharges;
            echo '<tr><td><a href="?page=statement&id='.(int)$bill['id'].'"><strong>'.e($bill['name']).'</strong></a><small>Room '.e($bill['room_number']).' · Bed '.e($bill['bed_label']).'</small><small>Statement AD-B'.str_pad((string)$bill['id'],5,'0',STR_PAD_LEFT).' · '.badge(status($bill)).'</small></td>';
            echo '<td><strong>'.e($group['period_label']).'</strong><small>Coverage: '.e($group['coverage']).'</small><small>Due date: '.e($dueDate).'</small>'.$readingPeriod.'</td>';
            echo '<td><div class="preview-breakdown"><span>Rent: '.money($bill['rent']).'</span>'.(!empty($bill['utility_waived'])?'<span>Electricity and water: WAIVED</span>':'<span>Electricity: '.money($bill['electricity']).'</span><span>Water: '.money($bill['water']).'</span>').'</div>';
            if($chargeAdjustments) echo '<small>Other charges / adjustments: '.money($otherCharges).'</small>';
            echo '<small>Subtotal: '.money($subtotal).'</small>';
            if((int)$bill['previous_balance']>0) echo '<small>Previous balance: '.money($bill['previous_balance']).'</small>';
            foreach($bill['adjustments'] as $adjustment) {
                if($adjustment['type']==='discount'&&(int)$adjustment['amount']>0) {
                    echo '<small>Discount: −'.money((int)$adjustment['amount']).'</small><small>Discount reason: '.e($adjustment['reason']).'</small>';
                } elseif($adjustment['type']==='adjustment') {
                    echo '<small>Adjustment: '.e($adjustment['reason']).' · '.money((int)$adjustment['amount']).'</small>';
                }
            }
            if((int)$bill['deposit_credit']>0) echo '<small>Deposit credit: −'.money($bill['deposit_credit']).'</small>';
            if((int)($bill['advance_credit']??0)>0) echo '<small>1 Month Advance: −'.money($bill['advance_credit']).'</small>';
            echo '<small>Confirmed payments: '.money($bill['paid']).'</small><strong>Total bill: '.money($bill['total_due']).'</strong>';
            echo $bill['carried_to']?'<small>Carried to statement #'.(int)$bill['carried_to'].'</small>':'<small>Amount due: '.money(balance($bill)).'</small>';
            echo '</td></tr>';
        }
        echo '</tbody></table></div></details>';
    }
    echo '</section>';
    echo '<section class="panel overview-transactions"><div class="panel-heading"><div><h2>Recent confirmed payments</h2><p class="muted">Pending submissions excluded.</p></div></div>';
    payments_table($payments);echo '</section>';
    try { $pendingMoveOut=(int)query("SELECT COUNT(*) FROM move_out_requests WHERE status='pending'")->fetchColumn(); } catch(Throwable $e) { $pendingMoveOut=0; }
    echo '<div class="overview-secondary"><section class="panel"><div class="panel-heading"><div><h2>Needs attention</h2><p class="muted"></p></div></div><div class="admin-alerts">';
    foreach([['billing',count($overdue),'Overdue bills'],['payments',$pending,'Pending payment verification'],['requests',$maintenance,'Open maintenance requests'],['departure',$pendingMoveOut,'Pending move-out requests']] as [$page,$count,$label])echo '<a href="?page='.$page.'"><span>'.e($label).'</span><strong>'.$count.'</strong><span></span></a>';
    echo '</div>';foreach(array_slice($overdue,0,4) as $b)echo '<div class="history-row"><a href="?page=statement&id='.$b['id'].'">'.e($b['name']).' &middot; '.e($b['period']).'</a><strong>'.money(balance($b)).'</strong></div>';echo '</section><section class="panel"><div class="panel-heading"><div><h2>Important notices</h2><p class="muted"></p></div><a href="?page=announcements">Notice Board</a></div>';
    if(!$notices)echo '<p class="empty">No published notices.</p>';foreach($notices as $notice)echo '<article class="dashboard-notice"><h3>'.e($notice['title']).'</h3><p>'.nl2br(e($notice['message'])).'</p></article>';echo '</section></div></div>';
    admin_chatbot_widget();
}

function workspace_back_link(string $page,array $u): void {
    if(in_array($page,['dashboard','statement','receipt'],true))return;
    [$target,$label]=match($page){
        'batch','departure'=>['billing','Billing Statements'],
        'ledger'=>['reports','Financial Reports'],
        'notifications'=>['settings','Settings'],
        'pay'=>['billing','My bills'],
        'tenants'=>isset($_GET['tenant_id'])?['tenants','Tenants']:['dashboard','Overview'],
        'rooms'=>isset($_GET['bed_id'])?['rooms','Rooms & Beds']:['dashboard','Overview'],
        default=>['dashboard',$u['role']==='tenant'?'My Home':'Overview']
    };
    if($u['role']==='tenant'&&$page==='ledger')[$target,$label]=['billing','My bills'];
    echo '<a class="workspace-back no-print" href="?page='.e($target).'">Back to '.e($label).'</a>';
}
