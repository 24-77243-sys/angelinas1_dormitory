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
function monthly_forecast_fit(array $values): array {
    $n=count($values);if($n<2)return ['intercept'=>0.0,'slope'=>0.0,'prediction'=>null];$meanX=($n-1)/2;$meanY=array_sum($values)/$n;$numerator=0.0;$denominator=0.0;
    foreach($values as $i=>$value){$dx=$i-$meanX;$numerator+=$dx*((float)$value-$meanY);$denominator+=$dx*$dx;}
    $slope=$denominator>0?$numerator/$denominator:0.0;
    $intercept=$meanY-$slope*$meanX;
    // X values are zero-based; project to the next month at X=n.
    return ['intercept'=>$intercept,'slope'=>$slope,'prediction'=>$intercept+$slope*$n];
}
function monthly_forecast_linear(array $values): float {
    return (float)(monthly_forecast_fit($values)['prediction']??0.0);
}
function monthly_forecast_metrics(array $actual,array $predicted): array {
    $errors=[];$percentageErrors=[];
    foreach($actual as $i=>$value){if(!array_key_exists($i,$predicted))continue;$error=abs((float)$value-(float)$predicted[$i]);$errors[]=$error;if((float)$value>0)$percentageErrors[]=$error/(float)$value*100;}
    return ['mae'=>$errors?array_sum($errors)/count($errors):null,'mape'=>$percentageErrors?array_sum($percentageErrors)/count($percentageErrors):null,'count'=>count($errors),'mape_count'=>count($percentageErrors)];
}
function monthly_collection_forecast(): void {
    $today=new DateTimeImmutable('today');$currentStart=$today->modify('first day of this month');$end=$currentStart->modify('-1 month');
    echo '<aside class="forecast-algorithm" aria-labelledby="forecast-algorithm-title"><div class="forecast-algorithm-heading"><span class="forecast-algorithm-label">Forecasting Algorithm</span><strong id="forecast-algorithm-title">Simple Linear Regression</strong></div><dl><div><dt>Method</dt><dd>Regression</dd></div><div><dt>Input Variable (X)</dt><dd>Month Index</dd></div><div><dt>Target Variable (Y)</dt><dd>Actual Monthly Cash Collections (₱)</dd></div></dl><p>The system uses Simple Linear Regression to analyze historical monthly cash collections and estimate future collections based on the overall trend.</p></aside>';
    section_start('Monthly collection forecast','Confirmed rent and utility cash received by payment date; deposits and voided payments excluded. Advance rent is counted once on its receipt date.');
    $first=one("SELECT MIN(payment_date) first_payment FROM payments WHERE voided_at IS NULL AND method<>'Deposit' AND payment_date<?",[$end->modify('+1 month')->format('Y-m-01')]);
    if(!$first||empty($first['first_payment'])){echo '<div class="notice">No complete eligible collection history is available yet.</div></section>';return;}
    $start=(new DateTimeImmutable($first['first_payment']))->modify('first day of this month');
    // Aggregate closed months and current month-to-date together; only closed months train the model.
    $monthly=rows("SELECT DATE_FORMAT(payment_date,'%Y-%m') month,SUM(amount) total FROM payments WHERE voided_at IS NULL AND method<>'Deposit' AND payment_date>=? AND payment_date<=? GROUP BY DATE_FORMAT(payment_date,'%Y-%m') ORDER BY month",[$start->format('Y-m-01'),$today->format('Y-m-d')]);
    $actual=[];foreach($monthly as $row)$actual[$row['month']]=(float)$row['total'];
    $currentActual=$actual[$currentStart->format('Y-m')]??0.0;
    $series=[];for($month=$start;$month<=$end;$month=$month->modify('+1 month')){$key=$month->format('Y-m');$series[$key]=$actual[$key]??0.0;}
    $months=array_keys($series);$values=array_values($series);$n=count($values);
    if($n<2){echo '<div class="notice">At least two complete historical months are needed to make a forecast. The system currently has '.number_format($n).' month of eligible collection history.</div></section>';return;}
    $last=$values[$n-1];$final=monthly_forecast_fit($values);$future=[];$rawFuture=[];
    for($step=1;$step<=6;$step++){$futureMonth=$end->modify('+'.$step.' month');$x=$n-1+$step;$raw=$final['intercept']+$final['slope']*$x;$rawFuture[$futureMonth->format('Y-m')]=$raw;$future[$futureMonth->format('Y-m')]=max(0.0,$raw);}
    $validation=[];for($target=6;$target<$n;$target++)$validation[$target]=monthly_forecast_linear(array_slice($values,0,$target));
    $metrics=monthly_forecast_metrics($values,$validation);$nextKey=array_key_first($future);$next=$future[$nextKey];
    $average=array_sum($values)/$n;$stableLimit=max(100.0,$average*0.01);$trend=abs($final['slope'])<=$stableLimit?'relatively stable':($final['slope']>0?'increasing':'decreasing');
    $caution=$n<12?'Only '.number_format($n).' complete months are available, so this estimate is based on limited history. ':'';
    if($metrics['count']===0)$caution.='More historical data is needed for reliable validation. ';
    elseif($metrics['mae']!==null&&$average>0&&$metrics['mae']/$average>0.5)$caution.='Past predictions had large errors compared with typical monthly collections. ';
    if($metrics['mape']!==null&&$metrics['mape']>50)$caution.='Percentage errors were high for nonzero validation months. ';
    $negativeMonths=array_keys(array_filter($rawFuture,static fn($v):bool=>$v<0));if($negativeMonths)$caution.='Raw regression estimates for '.implode(', ',$negativeMonths).' were negative; displayed collections are floored at zero. ';
    echo '<div class="stats forecast-cards"><article class="stat"><div><span>Latest Actual Collection</span></div><strong>'.money((int)round($last)).'</strong><small>'.e($end->format('F Y')).'</small></article><article class="stat"><div><span>Next Month Predicted Collection</span></div><strong>'.money((int)round($next)).'</strong><small>'.e(DateTimeImmutable::createFromFormat('!Y-m',$nextKey)->format('F Y')).'</small></article><article class="stat"><div><span>Expected Collection Trend</span></div><strong>'.e(ucfirst($trend)).'</strong><small>Based on the direction of historical collections.</small></article></div>';
    echo '<p class="muted forecast-current-actual">Current month actual collections to date ('.e($currentStart->format('F Y')).'): <strong>'.money((int)round($currentActual)).'</strong>. This month is still in progress and is excluded from the historical model.</p>';
    $all=array_merge($values,array_values($future));$min=min(0.0,...$all);$max=max(100.0,...$all);$max=$max>0?$max*1.08:0.0;$range=max(1.0,$max-$min);$left=72;$right=790;$top=24;$bottom=270;$count=$n+6;$stepX=($right-$left)/max(1,$count-1);$scaleY=($bottom-$top)/$range;$xy=static fn(int $index,float $value):array=>[$left+$index*$stepX,$bottom-($value-$min)*$scaleY];
    $actualPts=[];foreach($values as $i=>$value)$actualPts[]=$xy($i,$value);$futurePts=[];$j=0;foreach($future as $value)$futurePts[]=$xy($n+$j++,$value);
    $labels=[];$stride=max(1,(int)ceil($count/9));for($i=0;$i<$count;$i+=$stride){$month=$i<$n?$months[$i]:array_keys($future)[$i-$n];$labels[$i]=DateTimeImmutable::createFromFormat('!Y-m',$month)->format('M Y');}if(!isset($labels[$count-1]))$labels[$count-1]=DateTimeImmutable::createFromFormat('!Y-m',array_key_last($future))->format('M Y');
    echo '<div class="report-chart line-chart forecast-chart"><svg viewBox="0 0 820 350" role="img" aria-label="Historical actual collections and six future predicted collections"><title>Monthly collections and forecast</title><rect class="report-chart-background" width="820" height="350" rx="10"/><text class="report-chart-title" x="410" y="18" text-anchor="middle">MONTHLY COLLECTIONS</text>';
    for($tick=0;$tick<=5;$tick++){$amount=$min+$range*$tick/5;$y=$bottom-($bottom-$top)*$tick/5;echo '<path class="report-chart-gridline" d="M'.$left.' '.$y.'H'.$right.'"/><text class="report-chart-y-label" x="'.($left-8).'" y="'.($y+4).'" text-anchor="end">'.e(money((int)round($amount))).'</text>';}
    echo '<path class="report-chart-axis-line" d="M'.$left.' '.$top.'V'.$bottom.'H'.$right.'"/><line x1="'.($left+($n-0.5)*$stepX).'" y1="'.$top.'" x2="'.($left+($n-0.5)*$stepX).'" y2="'.$bottom.'" stroke="#cbd5e1" stroke-dasharray="3 4"/>';
    $coords=static fn(array $points):string=>implode(' ',array_map(static fn($p)=>number_format($p[0],1,'.','').','.number_format($p[1],1,'.',''),$points));echo '<polyline fill="none" stroke="#7b263d" stroke-width="3" points="'.$coords($actualPts).'"/><polyline fill="none" stroke="#c58a24" stroke-width="3" stroke-dasharray="8 5" points="'.$coords($futurePts).'"/>';
    foreach($actualPts as $i=>$p){$tip=DateTimeImmutable::createFromFormat('!Y-m',$months[$i])->format('F Y').' - Actual collection - '.money((int)round($values[$i]));echo '<circle cx="'.$p[0].'" cy="'.$p[1].'" r="4" fill="#7b263d"><title>'.e($tip).'</title></circle>';}
    foreach($futurePts as $i=>$p){$month=array_keys($future)[$i];$tip=DateTimeImmutable::createFromFormat('!Y-m',$month)->format('F Y').' - Predicted collection - '.money((int)round(array_values($future)[$i]));if($rawFuture[$month]<0)$tip.=' - Raw regression '.money((int)round($rawFuture[$month])).'; shown as zero';echo '<circle cx="'.$p[0].'" cy="'.$p[1].'" r="4" fill="#c58a24"><title>'.e($tip).'</title></circle>';}
    foreach($labels as $i=>$label){[$x]=$xy($i,0);echo '<text class="report-chart-label" x="'.$x.'" y="290" text-anchor="middle">'.e($label).'</text>';}
    echo '<path d="M205 320h28" stroke="#7b263d" stroke-width="3"/><text x="240" y="324">Historical Actual Collections</text><path d="M470 320h28" stroke="#c58a24" stroke-width="3" stroke-dasharray="8 5"/><text x="505" y="324">Future Predicted Collections</text></svg></div>';
    $difference=$next-$last;$comparison=$difference<0?'lower':($difference>0?'higher':'the same');$comparisonText='The next-month estimate is '.e($comparison).' than the latest actual collection by '.money((int)round(abs($difference))).'.';
    if($final['slope']>0&&$difference<0)$comparisonText.=' The fitted historical trend is increasing overall, but the next-month estimate is below the latest actual because the regression follows the overall pattern across all months; the latest month can sit above that fitted trend.';
    elseif($final['slope']<0&&$difference>0)$comparisonText.=' The fitted historical trend is decreasing overall, but the next-month estimate is above the latest actual because the regression follows the overall pattern across all months; the latest month can sit below that fitted trend.';
    echo '<h3>Understanding the Forecast</h3><p>The latest recorded collection was '.money((int)round($last)).' in '.e($end->format('F Y')).'. Based on the historical monthly collection pattern, the system estimates about '.money((int)round($next)).' for '.e(DateTimeImmutable::createFromFormat('!Y-m',$nextKey)->format('F Y')).'. The overall fitted trend is '.e($trend).'. '.e($comparisonText).' This estimate follows the general direction of previous monthly collections and is not guaranteed. The forecast uses only money actually received from confirmed rent and utility payments. Unpaid bills, security deposits, expected payments, and other ineligible transactions are excluded. '.e($caution).'</p>';
    echo '<h3>How the System Calculates the Prediction</h3><ol><li>Collect stored payment records.</li><li>Keep confirmed rent and utility cash collections, exclude deposits and voided payments, and count advance rent once on its receipt date.</li><li>Add eligible collections for each calendar month, including complete months with no eligible receipt as zero.</li><li>Fit a straight line to all historical monthly totals using <strong>Y = a + bX</strong>.</li><li>Extend that same line to estimate the next six months. A positive slope trends up, a negative slope trends down, and a slope near zero is relatively stable.</li></ol><p>Y is the predicted collection, a is the model starting value, b is its average monthly change, and X is the month number in the timeline.</p>';
    echo '<details class="forecast-validation" open><summary>Model Reliability Details</summary><p>The final model used '.number_format($n).' historical monthly observations. ';
    if($metrics['count']>0){$mapeText=$metrics['mape']===null?'MAPE is unavailable because all validation actuals were zero.':'For '.number_format($metrics['mape_count']).' nonzero validation months, predictions were about '.number_format($metrics['mape'],1).'% away from actual collections on average (MAPE).';echo 'Chronological validation made '.number_format($metrics['count']).' one-month-ahead predictions, each trained using at least six previous months. MAE was '.money((int)round($metrics['mae'])).', meaning predictions differed from actuals by about this amount on average. '.$mapeText.' These errors describe past predictions and do not guarantee future accuracy.';}
    else echo 'There are '.number_format($metrics['count']).' validation observations because at least six months must precede a validation prediction. Accuracy cannot yet be reliably evaluated; more complete monthly history is needed.';
    echo '</p></details>';
    echo '<h3>Next Six Months</h3><div class="report-chart"><table><thead><tr><th>Forecast Month</th><th>Predicted Collection</th></tr></thead><tbody>';foreach($future as $month=>$amount)echo '<tr><td>'.e(DateTimeImmutable::createFromFormat('!Y-m',$month)->format('F Y')).'</td><td>'.money((int)round($amount)).($rawFuture[$month]<0?' <small>(raw regression was negative; shown as zero)</small>':'').'</td></tr>';echo '</tbody></table></div></section>';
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
