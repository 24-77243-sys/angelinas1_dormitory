<?php
function final_rent_deposit_credit(int $depositAmount,int $rent,int $adjustments,int $paid,int $total): int {
    $eligibleRent=max(0,min($rent,$rent+min(0,$adjustments)));
    $paidAgainstRent=min($eligibleRent,max(0,$paid));
    return min(max(0,$depositAmount),$eligibleRent-$paidAgainstRent,max(0,$total-$paid));
}

function departure_quote(int $tenant,string $coveredPeriod,string $date): array {
    $moveOut=DateTime::createFromFormat('!Y-m-d',$date);
    if(!$moveOut || $moveOut->format('Y-m-d')!==$date) throw new RuntimeException('Choose a valid move-out date.');
    $a=one("SELECT a.*,t.name,t.move_in,r.rent FROM tenant_assignments a JOIN tenants t ON t.id=a.tenant_id JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id WHERE a.tenant_id=? AND a.end_date IS NULL AND t.status='active'",[$tenant]);
    if(!$a) throw new RuntimeException('Choose an active assigned tenant.');
    if($date<$a['start_date'] || $date>date('Y-m-d')) throw new RuntimeException('Choose a move-out date within the active stay and no later than today.');
    if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$coveredPeriod)) throw new RuntimeException('Choose a valid covered billing month.');
    $month=DateTimeImmutable::createFromFormat('!Y-m-d',$coveredPeriod.'-01');
    if(!$month || $month->format('Y-m')!==$coveredPeriod) throw new RuntimeException('Choose a valid covered billing month.');
    $periodEnd=$month->modify('last day of this month')->format('Y-m-d');
    if($date<$periodEnd) throw new RuntimeException('Move-out can only be finalized on or after the last day of the covered month.');
    if(one("SELECT id FROM payment_submissions WHERE tenant_id=? AND status='pending'",[$tenant])) throw new RuntimeException('Review pending payment submissions before preparing move-out.');
    $period=$coveredPeriod;
    $billed=array_column(rows('SELECT period FROM billing WHERE tenant_id=?',[$tenant]),'period');
    for($cursor=new DateTimeImmutable(substr($a['move_in'],0,7).'-01');$cursor->format('Y-m')<$period;$cursor=$cursor->modify('+1 month')) {
        if(!in_array($cursor->format('Y-m'),$billed,true)) throw new RuntimeException('Create the missing monthly statement for '.$cursor->format('Y-m').' before calculating departure.');
    }
    if(one('SELECT id FROM billing WHERE tenant_id=? AND period>?',[$tenant,$period])) throw new RuntimeException('A later billing period exists. Correct the covered month or review those statements first.');
    $existing=one('SELECT id FROM billing WHERE tenant_id=? AND period=?',[$tenant,$period]);
    $b=$existing?bill((int)$existing['id']):null;
    if($b && $b['carried_to']) throw new RuntimeException('This statement has already been carried forward.');
    if($b && (int)($b['deposit_credit']??0)>0) throw new RuntimeException('This final statement already has a deposit credit.');
    $share=$b?null:utility_share($tenant,$period);
    $water=(int)($b['water']??$share['water']);$electricity=(int)($b['electricity']??$share['electricity']);
    $rate=(int)($b['rent']??$a['rent']);
    $rent=$rate;
    $previous=$b?(int)$b['previous_balance']:(int)query('SELECT COALESCE(SUM(GREATEST(0,b.total_due-'.bill_payment_sum_sql('b').'-b.deposit_credit-b.advance_credit)),0) FROM billing b WHERE b.tenant_id=? AND b.carried_to IS NULL',[$tenant])->fetchColumn();
    $adjustments=$b?(int)$b['total_due']-(int)$b['rent']-(int)$b['water']-(int)$b['electricity']-$previous:0;
    $paid=(int)($b['paid']??0);
    $total=$rent+$water+$electricity+$previous+$adjustments;
    $deposit=one('SELECT * FROM deposits WHERE tenant_id=? FOR UPDATE',[$tenant]);
    if($deposit && ($deposit['applied_billing_id'] || $deposit['refunded_date'])) throw new RuntimeException('This tenant’s security deposit has already been settled.');
    $depositAmount=$deposit?(int)$deposit['amount']:0;
    $advanceCredit=(int)($b['advance_credit']??0);
    $depositCredit=final_rent_deposit_credit($depositAmount,$rent,$adjustments,$paid+$advanceCredit,$total);
    $depositForfeited=max(0,$depositAmount-$depositCredit);
    return ['tenant'=>$tenant,'name'=>$a['name'],'assignment'=>(int)$a['id'],'date'=>$date,'period'=>$period,'start'=>max($period.'-01',$a['move_in']),'rate'=>$rate,'rent'=>$rent,'water'=>$water,'electricity'=>$electricity,'previous'=>$previous,'adjustments'=>$adjustments,'paid'=>$paid,'advance_credit'=>$advanceCredit,'deposit_id'=>$depositAmount>0?(int)$deposit['id']:null,'deposit_amount'=>$depositAmount,'deposit_credit'=>$depositCredit,'deposit_forfeited'=>$depositForfeited,'deposit_unapplied'=>$depositForfeited,'total'=>$total,'balance'=>max(0,$total-$paid-$advanceCredit-$depositCredit),'bill_id'=>$b?(int)$b['id']:null,'original'=>$b,'utility_basis'=>$share];
}
function departure_action(string $action): bool {
    // Immediate admin move-out has been replaced by the tenant request/approval workflow.
    return false;
}
function departure_view(): void {
    $u=user();
    if($u && $u['role']==='tenant') { tenant_move_out_view($u); return; }
    admin_move_out_view($u);
}
