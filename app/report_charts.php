<?php
function chart_insights(array $items,string $summary=''): void {
    if(!$items) return;
    echo '<aside class="chart-insights" aria-label="Key chart insights"><div class="chart-insights-header"><span class="chart-insights-heading">Key Insights</span>';
    if($summary!=='') echo '<p class="chart-insights-summary">'.e($summary).'</p>';
    echo '</div><div class="chart-insights-grid">';
    foreach($items as $item) {
        $text=trim((string)($item['text']??$item['detail']??''));
        echo '<div class="chart-insight-item"><span class="chart-insight-label">'.e($item['label']??'').'</span><strong class="chart-insight-value">'.e($item['value']??'').'</strong>';
        if($text!=='') echo '<p class="chart-insight-text">'.e($text).'</p>';
        echo '</div>';
    }
    echo '</div></aside>';
}
function chart_change_note(int $current,int $previous,string $previousLabel): string {
    if($previous===0) return $current>0?'Up from no collections in '.$previousLabel:'No collections in either month';
    if($current===$previous) return 'Unchanged from '.$previousLabel;
    return number_format(abs(($current-$previous)/$previous*100),1).'% '.($current>$previous?'higher':'lower').' than '.$previousLabel;
}
function report_bar_chart(string $title,array $values,string $description,bool $currency=true,string $tone='balance'): void {
    section_start($title,$description);
    $positiveValues=array_filter($values,static fn($value): bool=>is_numeric($value)&&(float)$value>0);
    $total=array_sum($positiveValues);
    if($total>0) {
        arsort($positiveValues,SORT_NUMERIC);
        $leaderLabel=(string)array_key_first($positiveValues);$leaderValue=(int)$positiveValues[$leaderLabel];
        chart_insights([
            ['label'=>'Leading Category','value'=>$leaderLabel,'text'=>'This category represents the highest share at '.number_format($leaderValue/$total*100,1).'% of the total, with '.($currency?money($leaderValue):number_format($leaderValue)).' recorded.'],
            ['label'=>'Combined Total','value'=>$currency?money($total):number_format((int)$total),'text'=>'A total of '.count($positiveValues).' categories show recorded activity during the selected reporting period.'],
        ],'The summary below highlights the most notable distribution patterns in this chart.');
    }
    $maximum=max(1,...array_values($values));
    echo '<div class="report-chart report-bar-chart report-bar-chart--'.e($tone).'" role="img" aria-label="'.e($title).'">';
    foreach($values as $label=>$value) {
        $width=round(max(0,$value)/$maximum*100,2);
        echo '<div class="chart-row"><span>'.e($label).'</span><div class="chart-track"><div style="width:'.$width.'%"></div></div><strong>'.($currency?money($value):(int)$value).'</strong></div>';
    }
    if(!array_sum($values)) echo '<p class="empty">No data for this chart yet.</p>';
    echo '</div></section>';
}
function collection_charts(string $from,string $to,int $cash,int $gcash): void {
    $monthly=[];
    foreach(rows("SELECT DATE_FORMAT(payment_date,'%Y-%m') month,SUM(amount) total FROM payments WHERE voided_at IS NULL AND method<>'Deposit' AND payment_date BETWEEN ? AND ? GROUP BY month ORDER BY month",[$from,$to]) as $r) $monthly[$r['month']]=(int)$r['total'];
    $start=new DateTimeImmutable(substr($from,0,7).'-01');
    $end=new DateTimeImmutable(substr($to,0,7).'-01');
    $monthlySeries=[];
    for($month=$start;$month<=$end;$month=$month->modify('+1 month')) {
        $key=$month->format('Y-m');
        $monthlySeries[$key]=$monthly[$key]??0;
    }
    echo '<div class="report-chart-grid">';
    report_line_chart($monthlySeries);
    report_3d_pie_chart(
        'Payment methods',
        'Confirmed collections within the selected reporting dates.',
        ['GCash'=>$gcash,'Cash'=>$cash],
        [
            'GCash'=>['top'=>'#35d6a0','side'=>'#16885f'],
            'Cash'=>['top'=>'#78a9ff','side'=>'#426fae'],
        ],
        true,
        ' in collections'
    );
    echo '</div>';
}
function current_statement_status_chart(array $statements): void {
    if(!$statements) {
        section_start('Current statement status','Live statuses of current statements with due dates in the selected range.');
        echo '<div class="report-chart"><p class="empty">No billing statements in the selected due-date range.</p></div></section>';
        return;
    }
    $statuses=['Paid'=>0,'Partial'=>0,'Unpaid'=>0,'Overdue'=>0];
    foreach($statements as $statement) { $label=ucfirst(status($statement)); if(isset($statuses[$label])) $statuses[$label]++; }
    report_status_pie_chart($statuses);
}
function report_status_pie_chart(array $values): void {
    report_3d_pie_chart(
        'Current statement status',
        'Live statuses of current statements with due dates in the selected range.',
        $values,
        [
            'Paid'=>['top'=>'#35d6a0','side'=>'#16885f'],
            'Partial'=>['top'=>'#e4bc62','side'=>'#aa7b28'],
            'Unpaid'=>['top'=>'#8790ff','side'=>'#555fc2'],
            'Overdue'=>['top'=>'#ff796e','side'=>'#b94642'],
        ],
        false,
        ' statements'
    );
}
function report_3d_pie_chart(string $title,string $description,array $values,array $colors,bool $currency,string $totalDescription): void {
    $values=array_map(static fn($value): int=>max(0,(int)$value),$values);
    $total=array_sum($values);
    section_start($title,$description);
    if($total<=0) {
        $emptyMessage=$currency?'No confirmed collections in the selected reporting dates.':'No billing statements in the selected due-date range.';
        echo '<div class="report-chart"><p class="empty">'.e($emptyMessage).'</p></div></section>';
        return;
    }
    $positiveValues=array_filter($values,static fn($value): bool=>$value>0);
    arsort($positiveValues,SORT_NUMERIC);
    $leaderLabel=(string)array_key_first($positiveValues);$leaderValue=$positiveValues[$leaderLabel];
    $shareLabel=$currency?'confirmed collections':'statements';
    chart_insights([
        ['label'=>'Largest Share','value'=>$leaderLabel,'text'=>$leaderLabel.' accounts for '.number_format($leaderValue/$total*100,1).'% of the total '.$shareLabel.', making it the most significant segment in this distribution.'],
        ['label'=>'Total Recorded','value'=>$currency?money($total):number_format($total),'text'=>'This chart summarizes '.count($positiveValues).' represented categories, providing a clear overview of how the '.$shareLabel.' are distributed.'],
    ],'The insights below provide a concise interpretation of the distribution shown in this chart.');

    $cx=360;$cy=155;$rx=200;$ry=96;$depth=38;$start=-90.0;$slices=[];
    foreach($values as $label=>$value) {
        $value=max(0,(int)$value);
        if(!$value) continue;
        $sweep=$value/$total*360;
        $slices[]=['label'=>$label,'value'=>$value,'start'=>$start,'end'=>$start+$sweep,'sweep'=>$sweep,'color'=>$colors[$label]['top'],'side'=>$colors[$label]['side']];
        $start+=$sweep;
    }
    $point=static function(float $angle,float $offset=0.0) use($cx,$cy,$rx,$ry): array {
        $radians=deg2rad($angle);
        return [$cx+$rx*cos($radians),$cy+$ry*sin($radians)+$offset];
    };
    $format=static fn($value): string=>number_format((float)$value,2,'.','');
    $summary=implode(', ',array_map(static fn($label,$value)=>$label.': '.$value,array_keys($values),array_values($values)));
    $formattedTotal=$currency?money($total):(string)$total;
    echo '<div class="report-chart report-pie-chart"><svg class="report-pie-chart-svg" viewBox="0 0 720 370" role="img" aria-label="'.e($title.' distribution, '.$formattedTotal.$totalDescription).'"><title>'.e($title.' distribution').'</title><desc>'.e($summary).'</desc><ellipse class="report-pie-shadow" cx="'.$cx.'" cy="'.($cy+$depth+5).'" rx="'.$rx.'" ry="'.$ry.'"/>';
    foreach($slices as $slice) {
        if($slice['sweep']>=359.999) {
            $path='M '.$format($cx+$rx).' '.$format($cy).' A '.$rx.' '.$ry.' 0 0 1 '.$format($cx-$rx).' '.$format($cy).' L '.$format($cx-$rx).' '.$format($cy+$depth).' A '.$rx.' '.$ry.' 0 0 0 '.$format($cx+$rx).' '.$format($cy+$depth).' Z';
            echo '<path class="report-pie-side" d="'.$path.'" fill="'.$slice['side'].'"/>';
            continue;
        }
        for($turn=-1;$turn<=1;$turn++) {
            $from=max(0,$slice['start']+360*$turn);$to=min(180,$slice['end']+360*$turn);
            if($to<=$from) continue;
            [$x1,$y1]=$point($from);[$x2,$y2]=$point($to);
            $path='M '.$format($x1).' '.$format($y1).' A '.$rx.' '.$ry.' 0 0 1 '.$format($x2).' '.$format($y2).' L '.$format($x2).' '.$format($y2+$depth).' A '.$rx.' '.$ry.' 0 0 0 '.$format($x1).' '.$format($y1+$depth).' Z';
            echo '<path class="report-pie-side" d="'.$path.'" fill="'.$slice['side'].'"/>';
        }
    }
    foreach($slices as $slice) {
        if($slice['sweep']>=359.999) {
            $path='M '.$format($cx-$rx).' '.$format($cy).' A '.$rx.' '.$ry.' 0 1 1 '.$format($cx+$rx).' '.$format($cy).' A '.$rx.' '.$ry.' 0 1 1 '.$format($cx-$rx).' '.$format($cy).' Z';
            $mid=-90;
        } else {
            [$x1,$y1]=$point($slice['start']);[$x2,$y2]=$point($slice['end']);
            $largeArc=$slice['sweep']>180?1:0;
            $path='M '.$format($cx).' '.$format($cy).' L '.$format($x1).' '.$format($y1).' A '.$rx.' '.$ry.' 0 '.$largeArc.' 1 '.$format($x2).' '.$format($y2).' Z';
            $mid=($slice['start']+$slice['end'])/2;
        }
        $sliceValue=$currency?money($slice['value']):(string)$slice['value'];
        echo '<path class="report-pie-segment" d="'.$path.'" fill="'.$slice['color'].'" aria-label="'.e($slice['label'].': '.$sliceValue).'"><title>'.e($slice['label'].': '.$sliceValue).'</title></path>';
        $angle=deg2rad($mid);
        $labelX=$cx+($rx+62)*cos($angle);
        $labelRadiusY=$slice['sweep']>=359.999?$ry+24:$ry+58;
        $labelY=$cy+$labelRadiusY*sin($angle)+($mid>0&&$mid<180?$depth/2:0);
        echo '<text class="report-pie-label" x="'.$format($labelX).'" y="'.$format($labelY).'" text-anchor="'.(cos(deg2rad($mid))>=0?'start':'end').'" fill="'.$slice['color'].'">'.e($slice['label']).'</text>';
    }
    echo '</svg><div class="report-pie-legend chart-legend">';
    foreach($values as $label=>$value) echo '<div><i style="background:'.$colors[$label]['top'].'"></i><span>'.e($label).'</span><strong>'.($currency?money($value):(int)$value).'</strong></div>';
    echo '</div></div></section>';
}
function report_line_chart(array $values): void {
    section_start('Monthly collections','Confirmed collections in the selected period. Hover over a point for the exact amount.');
    $amounts=array_values($values);$maxValue=max(0,...$amounts);$axisMax=max(1,(int)ceil($maxValue*1.2));$count=count($amounts);$points=[];$labels=array_keys($values);$monthLabels=[];
    foreach($labels as $label) $monthLabels[]=DateTimeImmutable::createFromFormat('!Y-m',$label)->format('M y');
    $totalCollections=array_sum(array_map(static fn($value): int=>max(0,(int)$value),$amounts));
    if($totalCollections>0) {
        $peakIndex=array_search(max($amounts),$amounts,true);$latestIndex=$count-1;
        $latestNote=$latestIndex>0?chart_change_note((int)$amounts[$latestIndex],(int)$amounts[$latestIndex-1],(string)$labels[$latestIndex-1]):'Only month in the selected period';
        $latestDetail=$latestIndex>0
            ?'The most recent month recorded '.money((int)$amounts[$latestIndex]).', which is '.chart_change_note((int)$amounts[$latestIndex],(int)$amounts[$latestIndex-1],(string)$labels[$latestIndex-1]).'.'
            :'The most recent month recorded '.money((int)$amounts[$latestIndex]).', and it is the only month available in the selected period.';
        chart_insights([
            ['label'=>'Total Collected','value'=>money($totalCollections),'text'=>'Confirmed collections totaling '.money($totalCollections).' were recorded across the selected reporting period.'],
            ['label'=>'Peak Month','value'=>(string)$labels[$peakIndex],'text'=>(string)$labels[$peakIndex].' recorded the highest collection amount at '.money((int)$amounts[$peakIndex]).', indicating the strongest collection performance in this period.'],
            ['label'=>'Latest Month','value'=>money((int)$amounts[$latestIndex]),'text'=>$latestDetail],
        ],'The insights below summarize key collection trends observed across the selected period.');
    }
    $plotLeft=68;$plotRight=600;$plotTop=58;$plotBottom=220;$plotHeight=$plotBottom-$plotTop;
    foreach($amounts as $i=>$value) {
        $x=$plotLeft+($count===1?($plotRight-$plotLeft)/2:$i*($plotRight-$plotLeft)/($count-1));
        $y=$plotBottom-max(0,$value)/$axisMax*$plotHeight;
        $points[]=[$x,$y];
    }
    $linePoints=implode(' ',array_map(fn($p)=>implode(',',$p),$points));
    echo '<div class="report-chart line-chart"><svg viewBox="0 0 640 340" role="img" aria-label="Monthly collections trend"><title>Monthly collections trend</title><rect class="report-chart-background" width="640" height="340" rx="8"/><text class="report-chart-title" x="320" y="38" text-anchor="middle">MONTHLY COLLECTIONS</text><g class="report-chart-gridlines" aria-hidden="true">';
    for($i=0;$i<=4;$i++) {
        $y=$plotBottom-$i*$plotHeight/4;$tick=(int)round($axisMax*$i/4);
        echo '<path d="M'.$plotLeft.' '.$y.'H'.$plotRight.'"/><text class="report-chart-y-label" x="'.($plotLeft-12).'" y="'.($y+4).'" text-anchor="end">'.number_format((int)round($tick/100)).'</text>';
    }
    echo '</g><path class="report-chart-axis-line" d="M'.$plotLeft.' '.$plotTop.'V'.$plotBottom.'H'.$plotRight.'"/><polyline class="report-collection-line" fill="none" points="'.$linePoints.'" pathLength="1"/>';
    foreach($points as $i=>[$x,$y]) {
        $tooltipX=max($plotLeft,min($plotRight-170,$x-85));$tooltipY=max($plotTop-8,$y-52);$tooltipText=$monthLabels[$i].': '.money($amounts[$i]);
        echo '<g class="report-data-point" tabindex="0" role="img" aria-label="'.e($tooltipText).'"><circle class="report-point-hit" cx="'.$x.'" cy="'.$y.'" r="12"/><circle class="report-point-halo" cx="'.$x.'" cy="'.$y.'" r="7"/><circle class="report-point-core" cx="'.$x.'" cy="'.$y.'" r="4.5"/><g class="report-chart-tooltip" transform="translate('.$tooltipX.' '.$tooltipY.')" aria-hidden="true"><rect width="170" height="42" rx="8"/><text class="report-tooltip-date" x="10" y="16">'.e($monthLabels[$i]).'</text><text class="report-tooltip-amount" x="10" y="33">'.e(money($amounts[$i])).'</text></g></g>';
        echo '<text class="report-chart-label" x="'.$x.'" y="250" text-anchor="middle">'.e($monthLabels[$i]).'</text>';
    }
    echo '<path class="report-chart-legend-line" d="M205 305H245"/><text class="report-chart-legend" x="253" y="310">Total collections (PHP)</text></svg><details><summary>View collection totals</summary>'; foreach($values as $label=>$amount) echo '<p>'.e($label).' <strong>'.money($amount).'</strong></p>'; echo '</details></div></section>';
}
