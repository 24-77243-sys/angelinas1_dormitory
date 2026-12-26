<?php
/** Monthly occupancy snapshot and room utility totals, stored in the existing settings table. */
function utility_period(string $period): string {
    if(!preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/',$period)) throw new RuntimeException('Choose a billing month between 2000 and 2099.');
    return $period;
}
function utility_consumption_period(?array $requested, ?array $snapshot=null): array {
    $start=$requested['start']??($snapshot['consumption_start']??null);
    $end=$requested['end']??($snapshot['consumption_end']??null);
    foreach([$start,$end] as $value) {
        $date=is_string($value)?DateTime::createFromFormat('!Y-m-d',$value):false;
        if(!$date || $date->format('Y-m-d')!==$value) throw new RuntimeException('Enter the actual utility reading start and end dates before billing.');
    }
    if($start>$end) throw new RuntimeException('Utility reading start date must be on or before its end date.');
    if($end>date('Y-m-d')) throw new RuntimeException('Utility reading end date cannot be in the future.');
    return ['start'=>$start,'end'=>$end];
}
function utility_snapshot(string $period, bool $save=false, ?int $overrideRoom=null, ?array $utilityTotals=null, ?array $consumptionPeriod=null): array {
    utility_period($period);
    $key='utility_snapshot_'.$period;
    $stored=one('SELECT value FROM settings WHERE `key`=?',[$key]);
    if($save && !db()->inTransaction()) throw new RuntimeException('Utility snapshots require the billing transaction.');
    $snapshot=$stored?json_decode($stored['value'],true,512,JSON_THROW_ON_ERROR):null;
    if($snapshot && (!isset($snapshot['consumption_start'],$snapshot['consumption_end']))) {
        if(one('SELECT id FROM billing WHERE period=? LIMIT 1',[$period])) throw new RuntimeException('This billing month has older utility data without reading dates. Preserve it and use a new billing month.');
        $snapshot=null;
    }
    $range=utility_consumption_period($consumptionPeriod,$snapshot);
    if($snapshot && ($snapshot['consumption_start']!==$range['start'] || $snapshot['consumption_end']!==$range['end'])) {
        if(one('SELECT id FROM billing WHERE period=? LIMIT 1',[$period])) throw new RuntimeException('Utility reading dates cannot be changed after a statement has been created for this month.');
        $snapshot=null;
    }
    if($snapshot) {
        $changed=false;
        if(!isset($snapshot['processed_initial_advances'])) { $snapshot['processed_initial_advances']=[];$changed=true; }
    } else {
        $asOf=$range['end'];
        $rooms=[];$people=[];
        foreach(rows('SELECT id,number FROM rooms ORDER BY id') as $r) {
            $rooms[$r['id']]=['number'=>$r['number'],'electricity'=>0,'water'=>0,'occupants'=>[],'legacy'=>false];
        }
        foreach(rows('SELECT a.id,a.tenant_id,a.start_date,a.end_date,b.room_id FROM tenant_assignments a JOIN bed_spaces b ON b.id=a.bed_id WHERE a.start_date<=? AND (a.end_date IS NULL OR a.end_date>=?) ORDER BY a.start_date,a.id',[$range['end'],$range['start']]) as $a) {
            if($a['start_date']<=$range['start'] && ($a['end_date']===null || $a['end_date']>=$range['end'])) {
                $people[$a['tenant_id']]=['room'=>(int)$a['room_id'],'assignment'=>(int)$a['id']];
            }
        }
        // Migration periods keep historical charges. Do not charge that room's pool a second time.
        $legacy=[];
        foreach(rows('SELECT x.tenant_id,x.electricity,x.water,x.assignment_id,b.room_id FROM billing x JOIN tenant_assignments a ON a.id=x.assignment_id JOIN bed_spaces b ON b.id=a.bed_id WHERE x.period=?',[$period]) as $b) {
            if(initial_advance_payment_for_period((int)$b['tenant_id'],$period) && !initial_utility_period_processed((int)$b['tenant_id'],$period)) continue;
            $people[$b['tenant_id']]=['room'=>(int)$b['room_id'],'assignment'=>(int)$b['assignment_id']];
            $legacy[$b['tenant_id']]=['electricity'=>(int)$b['electricity'],'water'=>(int)$b['water']];
            $rooms[$b['room_id']]['legacy']=true;
        }
        foreach($people as $tenant=>$p) $rooms[$p['room']]['occupants'][]=(int)$tenant;
        $shares=[];
        foreach($rooms as $room=>$r) {
            sort($r['occupants'],SORT_NUMERIC);$rooms[$room]=$r;$count=count($r['occupants']);
            if($count && !$r['legacy'] && ($r['electricity']===null || $r['water']===null) && $overrideRoom===null) throw new RuntimeException('Room '.$r['number'].' has no monthly utility totals. Enter this month’s utilities amount before creating statements.');
            foreach($r['occupants'] as $index=>$tenant) {
                $shares[$tenant]=['room'=>(int)$room,'assignment'=>$people[$tenant]['assignment'],'occupants'=>$count,'electricity'=>0,'water'=>0,'legacy'=>$r['legacy']];
                foreach(['electricity','water'] as $type) {
                    $total=(int)($r[$type]??0);
                    $shares[$tenant][$type]=$r['legacy']?($legacy[$tenant][$type]??0):intdiv($total,$count)+($index<$total%$count?1:0);
                }
            }
        }
        $snapshot=['version'=>2,'period'=>$period,'as_of'=>$asOf,'consumption_start'=>$range['start'],'consumption_end'=>$range['end'],'processed_initial_advances'=>[],'rooms'=>$rooms,'shares'=>$shares];
        $changed=true;
    }

    if($overrideRoom!==null && $utilityTotals!==null) {
        if(!$utilityTotals || !isset($utilityTotals['total'])) throw new RuntimeException('Enter the room utilities total.');
        $roomKey=(string)$overrideRoom;
        if(!isset($snapshot['rooms'][$roomKey])) {
            if((int)$utilityTotals['total']!==0) throw new RuntimeException('This room was added after the month’s utility snapshot; utilities start next month.');
            return $snapshot;
        }
        $room=$snapshot['rooms'][$roomKey];
        $currentTotal=(int)($room['electricity']??0)+(int)($room['water']??0);
        if($room['legacy']) {
            if($currentTotal!==(int)$utilityTotals['total']) throw new RuntimeException('Historical room utilities for this month cannot be changed.');
        } else {
            $roomBills=rows('SELECT b.tenant_id FROM billing b JOIN tenant_assignments a ON a.id=b.assignment_id JOIN bed_spaces bs ON bs.id=a.bed_id WHERE b.period=? AND bs.room_id=?',[$period,$overrideRoom]);
            $processed=array_map('intval',$snapshot['processed_initial_advances']??[]);
            $hasBills=false;
            foreach($roomBills as $bill) {
                $tenantId=(int)$bill['tenant_id'];
                if(!initial_advance_payment_for_period($tenantId,$period) || in_array($tenantId,$processed,true)) { $hasBills=true; break; }
            }
            $same=$currentTotal===(int)$utilityTotals['total'];
            if($hasBills && !$same) throw new RuntimeException('This room already has a statement for this month, so its utility totals are locked.');
            if(!$hasBills && (!$same || (int)($room['electricity']??-1)!==0 || (int)($room['water']??-1)!==(int)$utilityTotals['total'])) {
                $snapshot['rooms'][$roomKey]['electricity']=0;
                $snapshot['rooms'][$roomKey]['water']=(int)$utilityTotals['total'];
                $occupants=$snapshot['rooms'][$roomKey]['occupants'];
                $count=count($occupants);
                foreach($occupants as $index=>$tenant) {
                    $snapshot['shares'][$tenant]['electricity']=0;
                    $total=(int)$utilityTotals['total'];
                    $snapshot['shares'][$tenant]['water']=$count?intdiv($total,$count)+($index<$total%$count?1:0):0;
                }
                $changed=true;
            }
        }
    }

    if($save && $changed) {
        $json=json_encode($snapshot,JSON_THROW_ON_ERROR);
        if(strlen($json)>60000) throw new RuntimeException('The utility snapshot exceeds storage capacity. No bills were saved.');
        query('INSERT INTO settings(`key`,value) VALUES(?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)',[$key,$json]);
        $roomDetails=$overrideRoom===null?'':' Room '.$snapshot['rooms'][(string)$overrideRoom]['number'].' utilities total: '.money((int)$snapshot['rooms'][(string)$overrideRoom]['electricity']+(int)$snapshot['rooms'][(string)$overrideRoom]['water']).'.';
        audit('Locked monthly room utility allocation','settings',null,$period.'; occupancy as of '.$snapshot['as_of'].'; room totals with equal shares and remainder in tenant ID order.'.$roomDetails);
    }
    return $snapshot;
}
function utility_share(int $tenant,string $period,bool $save=false,?array $consumptionPeriod=null): array {
    return utility_share_from_snapshot($tenant,utility_snapshot($period,$save,null,null,$consumptionPeriod));
}
function utility_share_from_snapshot(int $tenant,array $s): array {
    $share=$s['shares'][$tenant]??['room'=>null,'assignment'=>null,'occupants'=>0,'electricity'=>0,'water'=>0,'legacy'=>false];
    $share['eligible']=isset($s['shares'][$tenant]);
    $share['note']=$share['legacy']?'Historical room billing retained; no additional utility pool is charged this month.':($share['occupants']?'Room utilities divided among '.$share['occupants'].' tenants present for the full reading period.':'Not present for the full utility reading period; no utility share is charged.');
    $share['as_of']=$s['as_of'];
    $share['consumption_start']=$s['consumption_start']??null;
    $share['consumption_end']=$s['consumption_end']??null;
    return $share;
}
function utility_policy_text(): string {
    return 'Enter the actual meter-reading start and end dates and each room’s combined electricity and water total. Only tenants assigned for the entire reading period share the room total; tenants who move in or out mid-period are excluded until a full eligible period. A room’s total and reading dates lock when its first statement is finalized. Historical room bills remain unchanged.';
}
function utility_preview_response(): never {
    require_role(['admin']);
    header('Content-Type: application/json');
    try {
        $period=utility_period((string)($_GET['period']??''));$range=utility_consumption_period(['start'=>(string)($_GET['consumption_start']??''),'end'=>(string)($_GET['consumption_end']??'')]);$s=utility_snapshot($period,false,null,null,$range);$result=[];
        foreach(assigned() as $a) {
            $id=(int)$a['tenant_id'];$share=utility_share_from_snapshot($id,$s);
            $last=one('SELECT MAX(period) period FROM billing WHERE tenant_id=?',[$id]);
            $result[$id]=$share+['skip'=>($last['period']!==null && $last['period']>=$period),'rent'=>(int)$a['rent']];
        }
        echo json_encode(['period'=>$period,'shares'=>$result,'as_of'=>$s['as_of']]);
    } catch(RuntimeException $e) { http_response_code(422);echo json_encode(['error'=>$e->getMessage()]); }
    exit;
}
function utility_statement_note(array $bill): void {
    $waiver=one('SELECT original_electricity,original_water,reason FROM billing_utility_waivers WHERE billing_id=?',[$bill['id']]);
    if($waiver) {
        echo '<p class="document-note">Electricity and water utilities are WAIVED for this billing period. The original recorded utility amounts (electricity '.money($waiver['original_electricity']).'; water '.money($waiver['original_water']).') remain in the waiver history. '.e($waiver['reason']).'</p>';
        return;
    }
    if(initial_advance_payment_for_period((int)$bill['tenant_id'],(string)$bill['period']) && !initial_utility_period_processed((int)$bill['tenant_id'],(string)$bill['period'])) {
        echo '<p class="document-note">Utility charges are not finalized on this initial advance statement. They will be added only through Billing by Room when actual reading dates are recorded; no pre-move-in utility share is assumed.</p>';
        return;
    }
    $stored=one('SELECT value FROM settings WHERE `key`=?',['utility_snapshot_'.$bill['period']]);
    if(!$stored) return;
    $s=json_decode($stored['value'],true,512,JSON_THROW_ON_ERROR);$share=$s['shares'][$bill['tenant_id']]??null;
    $room=$share?($s['rooms'][$share['room']]??null):null;
    $range=isset($s['consumption_start'],$s['consumption_end'])?' Reading period: '.$s['consumption_start'].' to '.$s['consumption_end'].'.':'';
    $text=$share && !$share['legacy'] && $room?'Room utilities total: '.money((int)$room['electricity']+(int)$room['water']).', split among '.$share['occupants'].' tenant(s) present for the full reading period.':($share?'Historical utility charges retained.':'No utility share: tenant was not present for the full reading period.');
    $text.=$range;
    echo '<p class="document-note">'.e($text).' Charges on issued statements are preserved; corrections appear as audited adjustments.</p>';
}
