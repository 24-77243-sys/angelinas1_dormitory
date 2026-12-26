<?php
require __DIR__ . '/../app/tenant_chatbot.php';

$cases = [
    ['move_out', 'english', 'What should I do if I want to move out?', 'My Home > Move Out'],
    ['move_out', 'filipino', 'Ano ang proseso kapag aalis na ako?', 'My Home > Move Out'],
    ['move_out', 'taglish', 'Paano mangyayari pag nag move out ako?', 'My Home > Move Out'],
    ['move_out', 'english', 'How can I leave the dormitory?', 'My Home > Move Out'],
    ['move_out', 'filipino', 'Paano kapag lilipat na ako?', 'My Home > Move Out'],
    ['move_out', 'taglish', 'What happens kung mag move out ako?', 'My Home > Move Out'],
    ['owner_info', 'english', 'Who owns this dormitory?', 'do not provide a verified'],
    ['owner_info', 'filipino', 'Sino may-ari ng dorm?', 'Walang beripikadong pangalan'],
    ['owner_info', 'filipino', 'Sino ang may ari ng Angelina’s Dormitory?', 'Walang beripikadong pangalan'],
    ['owner_info', 'taglish', 'Sino ang owner ng dormitory?', 'Walang verified owner name'],
    ['owner_info', 'english', 'Who is the owner of Angelina’s Dormitory?', 'do not provide a verified'],
    ['billing', 'english', 'How much is my monthly bill?', 'Your latest statement'],
    ['billing', 'filipino', 'Magkano pa balance ko?', 'Ang pinakahuling statement'],
    ['billing', 'filipino', 'May utang pa ba ako?', 'Ang pinakahuling statement'],
    ['billing', 'taglish', 'How much pa ang babayaran ko?', 'Yung latest statement'],
    ['payment_status', 'english', 'Is my bill paid in full?', 'TEST_PAYMENT_STATUS'],
    ['payment_status', 'filipino', 'Bayad na ba ako?', 'TEST_PAYMENT_STATUS'],
    ['payment_status', 'taglish', 'Confirmed na ba ang payment ko?', 'TEST_PAYMENT_STATUS'],
    ['payment', 'english', 'How can I pay my bill?', 'Open Make a Payment'],
    ['payment', 'english', 'Where can I record my payment?', 'Open Make a Payment'],
    ['payment', 'filipino', 'Paano ako magbabayad?', 'Buksan ang Make a Payment'],
    ['payment', 'taglish', 'Saan ako magbabayad ng rent?', 'Buksan ang Make a Payment'],
    ['deposit', 'english', 'Can I get my deposit back?', 'TEST_DEPOSIT_STATUS'],
    ['deposit', 'english', 'How is my deposit applied when moving out?', 'TEST_DEPOSIT_STATUS'],
    ['deposit', 'taglish', 'Mababalik ba ang deposit ko?', 'TEST_DEPOSIT_STATUS'],
    ['deposit', 'taglish', 'Paano ginagamit ang deposit kapag aalis na ako?', 'TEST_DEPOSIT_STATUS'],
    ['room_assignment', 'english', 'What room am I assigned to?', 'Room 101'],
    ['room_assignment', 'filipino', 'Saang kwarto ako nakatalaga?', 'Room 101'],
    ['room_assignment', 'taglish', 'Anong room ang assigned sa akin?', 'Room 101'],
    ['bed_availability', 'english', 'Are there available beds?', 'currently available'],
    ['bed_availability', 'filipino', 'May bakanteng kama ba?', 'May 1 bakanteng kama'],
    ['bed_availability', 'taglish', 'May available bed pa ba?', 'May 1 available bed'],
    ['utilities', 'english', 'How much are my water and electricity charges?', 'TEST_UTILITY_CHARGES'],
    ['utilities', 'taglish', 'Magkano ang tubig at kuryente sa bill ko?', 'TEST_UTILITY_CHARGES'],
    ['utilities', 'taglish', 'How much yung water and electricity charges ko?', 'TEST_UTILITY_CHARGES'],
    ['maintenance', 'english', 'How do I submit a maintenance request?', 'Open Maintenance'],
    ['maintenance', 'taglish', 'Paano mag-submit ng maintenance request?', 'Buksan ang Maintenance'],
    ['maintenance', 'taglish', 'Saan ako magrereport ng repair sa room ko?', 'Buksan ang Maintenance'],
    ['payment_qr', 'english', 'Where can I find the official payment QR?', 'Make a Payment'],
    ['payment_qr', 'taglish', 'Saan makikita yung QR pangbayad?', 'Make a Payment'],
    ['payment_qr', 'taglish', 'Where ko makikita yung payment QR?', 'Make a Payment'],
    ['tenant_qr', 'english', 'How do I scan my tenant QR code?', 'Ask a Staff member'],
    ['tenant_qr', 'taglish', 'Paano gamitin ang QR scanner sa tenant portal?', 'Ask Staff to scan'],
    ['tenant_qr', 'taglish', 'Paano scan yung tenant QR sa portal?', 'Ask Staff to scan'],
    ['move_in', 'english', 'How do I move in and get a room?', 'To move in'],
    ['move_in', 'taglish', 'Paano mag-register bilang bagong tenant?', 'Para mag-move in'],
    ['move_in', 'taglish', 'What is the move-in process dito sa dorm?', 'Para mag-move in'],
    ['maintenance', 'english', 'How do I report a broken fixture in my room?', 'Open Maintenance'],
    ['support', 'filipino', 'Paano magpadala ng inquiry sa opisina?', 'Buksan ang Help & Inquiries'],
    ['announcements', 'taglish', 'Nasaan yung notice board sa portal?', 'Buksan ang Notice Board'],
    ['profile', 'english', 'How can I change my password?', 'Open My Profile'],
    ['rules', 'filipino', 'Saan mababasa ang house rules ng dorm?', 'Wala akong ma-verify'],
    ['role_help', 'english', 'Can staff change room settings?', 'Admin/Landlady'],
    ['portal_overview', 'taglish', 'Ano ang puwede kong gawin sa tenant portal?', 'Kasama sa Tenant Portal'],
    ['billing_period', 'english', 'Was my November 2026 bill generated?', 'TEST_PERIOD_ANSWER'],
    ['billing_period', 'english', 'Was my bill for 2099-12 generated?', 'TEST_PERIOD_ANSWER'],
    ['billing_period', 'taglish', 'May bill na ba ako para sa Disyembre 2026?', 'TEST_PERIOD_ANSWER'],
    ['billing_period', 'english', 'Has my statement for December 2026 been created?', 'TEST_PERIOD_ANSWER'],
    ['billing_breakdown', 'english', 'Why is my bill this amount?', 'TEST_BREAKDOWN_ANSWER'],
    ['billing_breakdown', 'english', 'Why was my bill this amount?', 'TEST_BREAKDOWN_ANSWER'],
    ['billing_breakdown', 'taglish', 'Ano ang breakdown ng statement ko?', 'TEST_BREAKDOWN_ANSWER'],
    ['billing_breakdown', 'taglish', 'Paki-explain yung charges sa bill ko.', 'TEST_BREAKDOWN_ANSWER'],
    ['payment_history', 'english', 'Show my payment history.', 'TEST_PAYMENT_HISTORY'],
    ['payment_history', 'filipino', 'Ano ang history ng mga bayad ko?', 'TEST_PAYMENT_HISTORY'],
    ['payment_history', 'english', 'List my confirmed payments.', 'TEST_PAYMENT_HISTORY'],
    ['room_occupancy', 'english', 'How many roommates do I have?', 'TEST_ROOM_OCCUPANCY'],
    ['room_occupancy', 'filipino', 'Ilan ang kasama ko sa kuwarto?', 'TEST_ROOM_OCCUPANCY'],
    ['room_occupancy', 'taglish', 'Ilang beds ang occupied sa room ko?', 'TEST_ROOM_OCCUPANCY'],
    ['maintenance_status', 'english', 'What is the status of my maintenance request?', 'TEST_MAINTENANCE_STATUS'],
    ['maintenance_status', 'taglish', 'Ano na ang status ng repair request ko?', 'TEST_MAINTENANCE_STATUS'],
    ['maintenance_status', 'taglish', 'Naayos na ba ang maintenance request ko?', 'TEST_MAINTENANCE_STATUS'],
    ['inquiry_status', 'english', 'What is the status of my inquiry?', 'TEST_INQUIRY_STATUS'],
    ['inquiry_status', 'filipino', 'May reply na ba sa tanong ko sa opisina?', 'TEST_INQUIRY_STATUS'],
    ['inquiry_status', 'filipino', 'Ipakita ang mga inquiry ko.', 'TEST_INQUIRY_STATUS'],
    ['announcements', 'english', 'What is the latest notice from the office?', 'Open Notice Board'],
    ['announcements', 'filipino', 'Ano ang bagong anunsyo ng dorm?', 'Buksan ang Notice Board'],
    ['announcements', 'filipino', 'May announcement ba sa notice board?', 'Buksan ang Notice Board'],
];

$answerData = [
    'billing' => [
        'bill' => true,
        'period' => '2026-01',
        'balance' => '₱250.00',
        'total' => '₱500.00',
        'paid' => '₱250.00',
        'due_date' => 'January 31, 2026',
    ],
    'payment_status' => ['payment_status' => 'TEST_PAYMENT_STATUS: Outstanding balance is ₱250.00.'],
    'deposit' => ['deposit_status' => 'TEST_DEPOSIT_STATUS: Recorded security deposit is ₱1,000.00.'],
    'utilities' => ['utility_answer' => 'TEST_UTILITY_CHARGES: water ₱100.00; electricity ₱200.00.'],
    'room_assignment' => ['room' => '101', 'bed' => 'Bed A'],
    'bed_availability' => ['beds' => ['Room 102, Bed B']],
    'billing_period' => ['period_answer' => 'TEST_PERIOD_ANSWER: Statement 2026-11 exists.'],
    'billing_breakdown' => ['breakdown_answer' => 'TEST_BREAKDOWN_ANSWER: Rent, utilities, and total.'],
    'payment_history' => ['payment_history_answer' => 'TEST_PAYMENT_HISTORY: Cash confirmed.'],
    'room_occupancy' => ['room_occupancy_answer' => 'TEST_ROOM_OCCUPANCY: Aggregate count only.'],
    'maintenance_status' => ['maintenance_status_answer' => 'TEST_MAINTENANCE_STATUS: Request resolved.'],
    'inquiry_status' => ['inquiry_status_answer' => 'TEST_INQUIRY_STATUS: Inquiry open.'],
];

foreach ($cases as [$expectedIntent, $expectedLanguage, $question, $answerMarker]) {
    $result = tenant_chatbot_classify($question);
    if ($result['intent'] !== $expectedIntent || $result['language'] !== $expectedLanguage) {
        fwrite(
            STDERR,
            'FAIL: "' . $question . '" expected ' . $expectedIntent . '/' . $expectedLanguage
                . ', got ' . $result['intent'] . '/' . $result['language'] . PHP_EOL
        );
        exit(1);
    }

    $answer = tenant_chatbot_format_answer(
        $result['intent'],
        $result['language'],
        $answerData[$expectedIntent] ?? []
    );
    if (stripos($answer['answer'], $answerMarker) === false) {
        fwrite(STDERR, 'FAIL: answer for "' . $question . '" did not contain "' . $answerMarker . '"' . PHP_EOL);
        exit(1);
    }
}

$announcementAnswer = tenant_chatbot_format_answer('announcements', 'english', [
    'announcement_answer' => 'TEST_ANNOUNCEMENTS: Active notice.',
]);
if (stripos($announcementAnswer['answer'], 'TEST_ANNOUNCEMENTS') === false) {
    fwrite(STDERR, 'FAIL: live announcement answer was not preserved.' . PHP_EOL);
    exit(1);
}

$unknown = tenant_chatbot_classify('What is the weather tomorrow?');
if ($unknown['intent'] !== 'unknown') {
    fwrite(STDERR, 'FAIL: unrelated question was assigned to ' . $unknown['intent'] . PHP_EOL);
    exit(1);
}

$ambiguous = tenant_chatbot_classify('What is my bill and how can I pay?');
if (
    $ambiguous['intent'] !== 'unknown'
    || empty($ambiguous['ambiguous'])
    || count($ambiguous['candidates']) !== 2
) {
    fwrite(STDERR, 'FAIL: compound billing/payment question should request clarification.' . PHP_EOL);
    exit(1);
}
$clarification = tenant_chatbot_format_answer('unknown', 'english', [
    'ambiguous' => true,
    'candidates' => $ambiguous['candidates'],
]);
if (
    stripos($clarification['answer'], 'Do you mean') === false
    || stripos($clarification['answer'], 'or') === false
) {
    fwrite(STDERR, 'FAIL: ambiguous question did not produce a clarification.' . PHP_EOL);
    exit(1);
}

$followUp = tenant_chatbot_classify('What about that?', 'move_out');
if ($followUp['intent'] !== 'move_out' || empty($followUp['follow_up'])) {
    fwrite(STDERR, 'FAIL: clear follow-up did not use the prior move-out topic.' . PHP_EOL);
    exit(1);
}
$newTopic = tenant_chatbot_classify('Who owns this dorm?', 'move_out');
if ($newTopic['intent'] !== 'owner_info' || !empty($newTopic['follow_up'])) {
    fwrite(STDERR, 'FAIL: explicit new question inherited the prior topic.' . PHP_EOL);
    exit(1);
}

$typo = tenant_chatbot_classify('How much is my montly bil?');
if ($typo['intent'] !== 'billing') {
    fwrite(STDERR, 'FAIL: typo-tolerant billing question was classified as ' . $typo['intent'] . PHP_EOL);
    exit(1);
}

$period = tenant_chatbot_requested_period('Was my bill for December 2026 generated?');
if (($period['period'] ?? null) !== '2026-12') {
    fwrite(STDERR, 'FAIL: month/year extraction did not return 2026-12.' . PHP_EOL);
    exit(1);
}
$unseenYearClassification = tenant_chatbot_classify('Was my bill for 2099-12 generated?');
if (($unseenYearClassification['intent'] ?? null) !== 'billing_period') {
    fwrite(STDERR, 'FAIL: numeric month/year phrasing should classify as billing_period for an unseen year.' . PHP_EOL);
    exit(1);
}
$filipinoPeriod = tenant_chatbot_requested_period('May bill na ba ako para sa Disyembre 2026?');
if (($filipinoPeriod['period'] ?? null) !== '2026-12') {
    fwrite(STDERR, 'FAIL: Filipino sentence prefix "May" was mistaken for the month May.' . PHP_EOL);
    exit(1);
}
$missingYear = tenant_chatbot_requested_period('May bill na ba ako para sa Disyembre?');
if (empty($missingYear['needs_year'])) {
    fwrite(STDERR, 'FAIL: month without a year should request clarification.' . PHP_EOL);
    exit(1);
}
$currentMonth = tenant_chatbot_requested_period('Has my bill for this month been created?');
if (($currentMonth['period'] ?? null) !== date('Y-m')) {
    fwrite(STDERR, 'FAIL: current-month phrasing did not resolve to the current period.' . PHP_EOL);
    exit(1);
}

foreach (['english', 'filipino', 'taglish'] as $language) {
    $unknownAnswer = tenant_chatbot_format_answer('unknown', $language, []);
    if ($unknownAnswer['answer'] === '' || $unknownAnswer['link'] !== null) {
        fwrite(STDERR, 'FAIL: unknown-intent response missing for ' . $language . PHP_EOL);
        exit(1);
    }
}

echo 'Tenant chatbot tests passed: ' . count($cases)
    . ' intent/language/answer checks plus unknown, ambiguity, follow-up, and typo checks.' . PHP_EOL;
