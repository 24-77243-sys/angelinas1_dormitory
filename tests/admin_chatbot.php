<?php
require __DIR__ . '/../app/admin_chatbot.php';

$cases = [
    ['tenant_lookup', 'Who is assigned to Room A1?', 'english'],
    ['billing_status', 'Which statements are fully paid?', 'english'],
    ['billing_status', 'Show unpaid bills by room.', 'english'],
    ['room_billing_status', 'Aling rooms ang hindi pa nabibilhan ngayong December 2026?', 'taglish'],
    ['room_billing_status', 'Aling rooms ang hindi pa nabibilhan ngayong December?', 'taglish'],
    ['room_billing_status', 'Na-bill na ba ang Room A1 for December 2026?', 'taglish'],
    ['room_billing_status', 'May partially billed room ba?', 'taglish'],
    ['billing_missing', 'Which active tenants have no bill for this month?', 'english'],
    ['billing_missing', 'Aling occupied rooms ang wala pang billing?', 'taglish'],
    ['billing_missing', 'Sino ang hindi pa nabibilhan this month?', 'taglish'],
    ['billing_status', 'Who has an overdue balance?', 'english'],
    ['billing_status', 'Sino ang may partial payment?', 'taglish'],
    ['collections_summary', 'How much did we collect this month?', 'english'],
    ['collections_summary', 'Magkano ang total na nakolekta ngayong buwan?', 'taglish'],
    ['collections_compare', 'Compare this month with last month collections.', 'english'],
    ['payment_pending', 'Which payments are pending verification?', 'english'],
    ['payment_pending', 'May GCash submissions ba na kailangan i-verify?', 'taglish'],
    ['payment_history', 'Ipakita ang mga na-record na bayad ngayong buwan.', 'taglish'],
    ['room_availability', 'Which rooms have available beds?', 'english'],
    ['room_availability', 'Anong rooms ang may bakanteng kama?', 'taglish'],
    ['occupancy_summary', 'Ilan ang active tenants at occupied beds?', 'taglish'],
    ['room_occupancy', 'Which rooms are fully occupied?', 'english'],
    ['tenant_lookup', 'Sino-sino ang tenants sa Room 101?', 'taglish'],
    ['deposit_status', 'Which security deposits are still unsettled?', 'english'],
    ['utility_status', 'Ipakita ang room utilities at reading dates.', 'taglish'],
    ['maintenance_status', 'Aling maintenance requests ang open pa?', 'taglish'],
    ['move_out_status', 'Show move-out requests awaiting approval.', 'english'],
    ['inquiry_status', 'May inquiry ba na wala pang sagot?', 'taglish'],
    ['announcement_status', 'Ipakita ang mga kasalukuyang notice.', 'filipino'],
    ['audit_summary', 'Show the latest audit activity.', 'english'],
    ['accounts_summary', 'Ipakita ang bilang ng admin at staff accounts.', 'taglish'],
    ['qr_status', 'How many tenant QR codes are active?', 'english'],
    ['dashboard_summary', 'Ano ang kailangan kong asikasuhin ngayon?', 'filipino'],
    ['module_help', 'Paano ako gagawa ng monthly billing?', 'taglish'],
];

foreach ($cases as [$expectedIntent, $question, $expectedLanguage]) {
    $result = admin_chatbot_classify($question);
    if ($result['intent'] !== $expectedIntent || $result['language'] !== $expectedLanguage) {
        fwrite(
            STDERR,
            'FAIL: "' . $question . '" expected ' . $expectedIntent . '/' . $expectedLanguage
                . ', got ' . $result['intent'] . '/' . $result['language'] . PHP_EOL
        );
        exit(1);
    }
}

$unknown = admin_chatbot_classify('What is the weather tomorrow?');
if ($unknown['intent'] !== 'unknown') {
    fwrite(STDERR, 'FAIL: unrelated question was classified as ' . $unknown['intent'] . PHP_EOL);
    exit(1);
}

$offTopic = admin_chatbot_classify('Tell me a joke.');
if ($offTopic['intent'] !== 'unknown') {
    fwrite(STDERR, 'FAIL: an off-topic request was classified as ' . $offTopic['intent'] . PHP_EOL);
    exit(1);
}

$greeting = admin_chatbot_classify('hi');
if ($greeting['intent'] !== 'greeting' || $greeting['language'] !== 'english') {
    fwrite(STDERR, 'FAIL: a simple greeting was not recognized.' . PHP_EOL);
    exit(1);
}

$filipinoGreeting = admin_chatbot_classify('Magandang umaga po!');
if ($filipinoGreeting['intent'] !== 'greeting' || $filipinoGreeting['language'] !== 'filipino') {
    fwrite(STDERR, 'FAIL: a Filipino greeting was not recognized.' . PHP_EOL);
    exit(1);
}

$greetingWithSystemQuestion = admin_chatbot_classify('Hi, how much did we collect this month?');
if ($greetingWithSystemQuestion['intent'] !== 'collections_summary') {
    fwrite(STDERR, 'FAIL: a greeting before a system question changed its intent.' . PHP_EOL);
    exit(1);
}

$ambiguous = admin_chatbot_classify('Show overdue bills and pending payment verification.');
if ($ambiguous['intent'] !== 'unknown' || !$ambiguous['ambiguous'] || count($ambiguous['candidates']) !== 2) {
    fwrite(STDERR, 'FAIL: a multi-topic question was not clarified.' . PHP_EOL);
    exit(1);
}

$heldOutCases = [
    ['room_billing_status', 'Which rooms have already been billed for January 2027?'],
    ['room_billing_status', 'Do any occupied rooms have partial billing this month?'],
    ['billing_missing', 'Which residents still need statements for March 2027?'],
    ['billing_status', 'List residents with an unpaid balance.'],
    ['collections_summary', 'What confirmed amount came in during March 2027?'],
    ['collections_compare', 'Did we collect more in March 2027 than in February 2027?'],
    ['payment_pending', 'Show GCash items awaiting approval.'],
    ['payment_history', 'What payments came in during March 2027?'],
    ['room_availability', 'Where can I place another resident?'],
    ['occupancy_summary', 'What percentage of dorm beds are occupied?'],
    ['room_occupancy', 'Show the occupancy count for each room.'],
    ['tenant_lookup', 'Who lives in Room 101 right now?'],
    ['deposit_status', 'Which residents still have deposits on hold?'],
    ['utility_status', 'What utility amounts were saved for March 2027?'],
    ['maintenance_status', 'Show repair jobs that are not resolved yet.'],
    ['move_out_status', 'Are any residents scheduled to leave soon?'],
    ['inquiry_status', 'Which tenant messages still need a response?'],
    ['announcement_status', 'What notices are currently posted for residents?'],
    ['audit_summary', 'Who edited records most recently?'],
    ['accounts_summary', 'How many enabled logins does each role have?'],
    ['qr_status', 'Are any resident QR passes revoked?'],
    ['dashboard_summary', 'Summarize what needs attention across the property today.'],
    ['module_help', 'How do I move an existing resident to a different bed?'],
];
$labels = array_values(array_unique(array_column($heldOutCases, 0)));
$confusion = [];
$truePositives = array_fill_keys($labels, 0);
$falsePositives = array_fill_keys($labels, 0);
$falseNegatives = array_fill_keys($labels, 0);
$correct = 0;
foreach ($heldOutCases as [$expected, $question]) {
    $predicted = admin_chatbot_classify($question)['intent'];
    $confusion[$expected][$predicted] = ($confusion[$expected][$predicted] ?? 0) + 1;
    if ($predicted === $expected) {
        $correct++;
        $truePositives[$expected]++;
    } else {
        $falseNegatives[$expected]++;
        if (isset($falsePositives[$predicted])) $falsePositives[$predicted]++;
    }
}
$accuracy = $correct / count($heldOutCases);
$macroPrecision = 0.0;
$macroRecall = 0.0;
$macroF1 = 0.0;
foreach ($labels as $label) {
    $precision = $truePositives[$label] / max(1, $truePositives[$label] + $falsePositives[$label]);
    $recall = $truePositives[$label] / max(1, $truePositives[$label] + $falseNegatives[$label]);
    $macroPrecision += $precision;
    $macroRecall += $recall;
    $macroF1 += $precision + $recall > 0 ? 2 * $precision * $recall / ($precision + $recall) : 0.0;
}
$macroPrecision /= count($labels);
$macroRecall /= count($labels);
$macroF1 /= count($labels);
if ($accuracy < 0.80 || $macroF1 < 0.75) {
    fwrite(STDERR, 'FAIL: held-out evaluation accuracy=' . round($accuracy, 3) . ', macro-F1=' . round($macroF1, 3) . ', confusion=' . json_encode($confusion) . PHP_EOL);
    exit(1);
}

$followUp = admin_chatbot_classify('Sino sila?', 'billing_missing');
if ($followUp['intent'] !== 'billing_missing' || !$followUp['follow_up']) {
    fwrite(STDERR, 'FAIL: billing follow-up context was not retained.' . PHP_EOL);
    exit(1);
}
$explicitRoomBilling = admin_chatbot_classify('Show all rooms by billing status this month.', 'billing_missing');
if ($explicitRoomBilling['intent'] !== 'room_billing_status' || $explicitRoomBilling['follow_up']) {
    fwrite(STDERR, 'FAIL: an explicit room billing question was treated as a follow-up.' . PHP_EOL);
    exit(1);
}

$compareFollowUp = admin_chatbot_classify('Compare mo sa last month.', 'collections_summary');
if ($compareFollowUp['intent'] !== 'collections_compare') {
    fwrite(STDERR, 'FAIL: collection comparison follow-up was not recognized.' . PHP_EOL);
    exit(1);
}

$periodCases = [
    ['Show missing bills for December 2026.', null, '2026-12'],
    ['Aling rooms ang hindi pa nabibilhan ngayong December?', null, date('Y') . '-12'],
    ['Which bills are missing this month?', null, date('Y-m')],
    ['What about last month?', '2026-12', '2026-11'],
];
foreach ($periodCases as [$question, $fallback, $expected]) {
    $period = admin_chatbot_requested_period($question, $fallback);
    if (($period['period'] ?? null) !== $expected) {
        fwrite(STDERR, 'FAIL: period extraction for "' . $question . '"' . PHP_EOL);
        exit(1);
    }
}

echo 'Admin chatbot tests passed: ' . count($cases) . ' intent/language checks, held-out accuracy=' . round($accuracy, 3)
    . ', macro-precision=' . round($macroPrecision, 3) . ', macro-recall=' . round($macroRecall, 3)
    . ', macro-F1=' . round($macroF1, 3) . ', confusion=' . json_encode($confusion)
    . ', unknown handling, follow-ups, and period extraction.' . PHP_EOL;
