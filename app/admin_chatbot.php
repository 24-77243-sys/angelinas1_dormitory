<?php
require_once __DIR__ . '/tenant_chatbot.php';
require_once __DIR__ . '/features.php';

function admin_chatbot_training_examples(): array {
    return [
        ['room_billing_status', 'Which rooms have not been billed yet this month?'],
        ['room_billing_status', 'Which rooms were already billed for December 2026?'],
        ['room_billing_status', 'Has Room A1 been billed for December 2026?'],
        ['room_billing_status', 'Show all rooms by billing status.'],
        ['room_billing_status', 'Do we have any partially billed rooms this month?'],
        ['room_billing_status', 'Which rooms are partially billed for the selected month?'],
        ['room_billing_status', 'List rooms where some but not all tenants have a bill.'],
        ['room_billing_status', 'Does any room have some tenants billed and others unbilled?'],
        ['room_billing_status', 'Are any rooms partially billed this month?'],
        ['room_billing_status', 'Are any occupied rooms partially billed this month?'],
        ['room_billing_status', 'Which occupied rooms are only partly billed this month?'],
        ['room_billing_status', 'May room ba na may tenant na walang billing kahit may iba nang billed?'],
        ['room_billing_status', 'Aling rooms ang hindi pa nabibilhan ngayong December 2026?'],
        ['room_billing_status', 'Aling rooms ang already billed?'],
        ['room_billing_status', 'Na-bill na ba ang Room A1 for December 2026?'],
        ['room_billing_status', 'May partially billed room ba?'],
        ['room_billing_status', 'Ipakita lahat ng rooms na hindi pa nabibilhan.'],
        ['billing_missing', 'Which active tenants have no bill for this month?'],
        ['billing_missing', 'Which tenants are missing a statement for this billing month?'],
        ['billing_missing', 'Which active tenant has not received a bill yet?'],
        ['billing_missing', 'Which rooms have not been billed this month?'],
        ['billing_missing', 'Who is missing a statement for December 2026?'],
        ['billing_missing', 'Show tenants without billing for this period.'],
        ['billing_missing', 'Aling tenants ang wala pang bill ngayong buwan?'],
        ['billing_missing', 'Sino ang hindi pa nabibilhan this month?'],
        ['billing_missing', 'Sino sa mga active tenant ang walang bill ngayong buwan?'],
        ['billing_missing', 'May tenant bang walang statement this month?'],
        ['billing_missing', 'Aling occupied rooms ang wala pang billing?'],
        ['billing_missing', 'Sino ang hindi pa nabibilhan para sa buwang ito?'],
        ['billing_missing', 'May tenant bang walang statement para sa December 2026?'],
        ['billing_missing', 'Which residents have not received a bill for the month?'],
        ['billing_missing', 'Find active tenants without a generated statement.'],
        ['billing_missing', 'Which residents still need a statement for this billing period?'],
        ['billing_status', 'Who has an overdue balance?'],
        ['billing_status', 'Show unpaid bills by room.'],
        ['billing_status', 'Which tenants have partial payments?'],
        ['billing_status', 'Which statements are fully paid?'],
        ['billing_status', 'Sino ang may overdue na balance?'],
        ['billing_status', 'Ipakita ang mga hindi pa bayad na bill.'],
        ['billing_status', 'Sino ang may partial payment?'],
        ['billing_status', 'Aling bills ang bayad na lahat?'],
        ['billing_status', 'Show unpaid tenant balances.'],
        ['billing_status', 'List residents with outstanding statement balances.'],
        ['collections_summary', 'How much did we collect this month?'],
        ['collections_summary', 'Show confirmed collections for December 2026.'],
        ['collections_summary', 'What is the total payment collection?'],
        ['collections_summary', 'Magkano ang total na nakolekta ngayong buwan?'],
        ['collections_summary', 'Ipakita ang collections para sa November 2026.'],
        ['collections_summary', 'Magkano ang total confirmed payments?'],
        ['collections_summary', 'How much money was received from payments this month?'],
        ['collections_summary', 'Show the total amount collected in rent payments.'],
        ['collections_summary', 'What amount was received from tenant payments this month?'],
        ['collections_compare', 'Compare this month with last month collections.'],
        ['collections_compare', 'How did collections change from last month?'],
        ['collections_compare', 'Compare December 2026 and November 2026 collections.'],
        ['collections_compare', 'Ihambing ang collection ngayong buwan at noong nakaraan.'],
        ['collections_compare', 'Mas mataas ba ang collections this month kaysa last month?'],
        ['collections_compare', 'I-compare ang nakolekta nitong buwan sa nakaraang buwan.'],
        ['collections_compare', 'Did rent collections rise compared with the prior month?'],
        ['collections_compare', 'Show the difference between two months of collections.'],
        ['collections_compare', 'Was this month collected total greater than the previous month?'],
        ['collections_compare', 'Did we receive more money this month than the previous month?'],
        ['payment_pending', 'Which payments are pending verification?'],
        ['payment_pending', 'Show pending GCash submissions.'],
        ['payment_pending', 'Are there cash payment requests waiting for review?'],
        ['payment_pending', 'May payment bang hindi pa verified?'],
        ['payment_pending', 'Ipakita ang pending na bayad.'],
        ['payment_pending', 'May GCash submissions ba na kailangan i-verify?'],
        ['payment_pending', 'Which GCash payment submissions have not been approved?'],
        ['payment_pending', 'What tenant payments are waiting in the review queue?'],
        ['payment_pending', 'Show submitted GCash payments that are awaiting review.'],
        ['payment_pending', 'List GCash items awaiting administrator approval.'],
        ['payment_history', 'Show payments recorded this month.'],
        ['payment_history', 'List confirmed payments for December 2026.'],
        ['payment_history', 'Which payments were received today?'],
        ['payment_history', 'Ipakita ang mga na-record na bayad ngayong buwan.'],
        ['payment_history', 'May na-record bang bayad ngayong araw?'],
        ['payment_history', 'Ano ang payment history para sa November 2026?'],
        ['payment_history', 'List all payments recorded for the selected billing month.'],
        ['payment_history', 'How much did tenants pay during the month?'],
        ['room_availability', 'Which rooms have available beds?'],
        ['room_availability', 'Show all vacant beds.'],
        ['room_availability', 'Is there an available bed in Room 101?'],
        ['room_availability', 'Anong rooms ang may bakanteng kama?'],
        ['room_availability', 'May bakanteng bed pa ba sa Room 101?'],
        ['room_availability', 'Ilan ang available beds?'],
        ['room_availability', 'Which open beds can I assign to a new resident?'],
        ['room_availability', 'Where is there space for an additional tenant?'],
        ['room_availability', 'Which beds are free to assign to someone moving in?'],
        ['room_availability', 'Where are the vacant beds to place a new tenant?'],
        ['room_availability', 'Which rooms have space for a new resident?'],
        ['room_availability', 'Where can I assign a new tenant a bed?'],
        ['room_availability', 'Where can I place another resident?'],
        ['occupancy_summary', 'How many tenants are active?'],
        ['occupancy_summary', 'Show room occupancy and available capacity.'],
        ['occupancy_summary', 'How full is the dormitory?'],
        ['occupancy_summary', 'Ilan ang active tenants at occupied beds?'],
        ['occupancy_summary', 'Ipakita ang occupancy summary ng dorm.'],
        ['occupancy_summary', 'Ilan pa ang bakanteng beds sa buong dorm?'],
        ['occupancy_summary', 'What is the overall capacity usage across the dorm?'],
        ['occupancy_summary', 'How many beds are in use throughout the property?'],
        ['occupancy_summary', 'What proportion of all dormitory beds are currently filled?'],
        ['occupancy_summary', 'What percentage of beds are filled in the entire dorm?'],
        ['room_occupancy', 'Show occupancy by room.'],
        ['room_occupancy', 'Which rooms are fully occupied?'],
        ['room_occupancy', 'How many beds are occupied in each room?'],
        ['room_occupancy', 'Ilang occupied beds bawat room?'],
        ['room_occupancy', 'Aling rooms ang fully occupied?'],
        ['room_occupancy', 'Give the number of filled and empty beds per room.'],
        ['tenant_lookup', 'Who is assigned to Room 101?'],
        ['tenant_lookup', 'Show the tenants currently living in Room A1.'],
        ['tenant_lookup', 'Find the tenant assigned to this room.'],
        ['tenant_lookup', 'Sino-sino ang tenants sa Room 101?'],
        ['tenant_lookup', 'Ipakita ang mga tenant ayon sa room.'],
        ['tenant_lookup', 'Sino ang naka-assign sa Room A1?'],
        ['tenant_lookup', 'Find the current resident assigned to a specified room.'],
        ['tenant_lookup', 'Show who is staying in this room.'],
        ['deposit_status', 'Which security deposits are still unsettled?'],
        ['deposit_status', 'Show deposits that have not been refunded or applied.'],
        ['deposit_status', 'How much deposit is still being held?'],
        ['deposit_status', 'Aling deposits ang hindi pa naa-apply o naibabalik?'],
        ['deposit_status', 'Ipakita ang mga deposit na hindi pa settled.'],
        ['deposit_status', 'Magkano ang total na deposit na hawak pa?'],
        ['deposit_status', 'List deposits that have not been returned or used.'],
        ['utility_status', 'Are utility dates recorded for this month?'],
        ['utility_status', 'Show room utility totals for December 2026.'],
        ['utility_status', 'Which utility period has no saved snapshot?'],
        ['utility_status', 'May utility snapshot ba ngayong buwan?'],
        ['utility_status', 'Ipakita ang room utilities at reading dates.'],
        ['utility_status', 'Aling buwan ang wala pang utility dates?'],
        ['utility_status', 'Show saved electricity and water charges for each room.'],
        ['maintenance_status', 'Which urgent maintenance requests are still open?'],
        ['maintenance_status', 'Show unresolved repair requests.'],
        ['maintenance_status', 'What maintenance needs attention?'],
        ['maintenance_status', 'Aling maintenance requests ang open pa?'],
        ['maintenance_status', 'Ipakita ang urgent na repair requests.'],
        ['maintenance_status', 'May request ba na matagal nang hindi nareresolba?'],
        ['maintenance_status', 'Which repair issues are still waiting to be fixed?'],
        ['maintenance_status', 'Show building problems that have not been resolved.'],
        ['move_out_status', 'Are there pending move-out requests?'],
        ['move_out_status', 'Which tenants are scheduled to move out?'],
        ['move_out_status', 'Show move-out requests awaiting approval.'],
        ['move_out_status', 'May pending move-out ba?'],
        ['move_out_status', 'Sino ang may naka-pending na request na umalis?'],
        ['move_out_status', 'Ipakita ang mga naka-schedule mag move out.'],
        ['move_out_status', 'Show residents with a planned departure date.'],
        ['inquiry_status', 'Which tenant inquiries are still open?'],
        ['inquiry_status', 'Show inquiries that need a reply.'],
        ['inquiry_status', 'How many support questions are unresolved?'],
        ['inquiry_status', 'May inquiry ba na wala pang sagot?'],
        ['inquiry_status', 'Ipakita ang mga open na tanong ng tenants.'],
        ['inquiry_status', 'Aling inquiries ang kailangan pang sagutin?'],
        ['inquiry_status', 'Which resident messages are waiting for an answer?'],
        ['inquiry_status', 'Which tenant messages need a reply?'],
        ['announcement_status', 'Show current active announcements.'],
        ['announcement_status', 'Which notices are still published?'],
        ['announcement_status', 'May active announcement ba ngayon?'],
        ['announcement_status', 'Ipakita ang mga kasalukuyang notice.'],
        ['announcement_status', 'Ano ang mga active announcements?'],
        ['announcement_status', 'Show the announcements tenants can currently see.'],
        ['announcement_status', 'List notices that are presently published.'],
        ['audit_summary', 'Show the latest audit activity.'],
        ['audit_summary', 'Who changed records recently?'],
        ['audit_summary', 'Ipakita ang recent activity log.'],
        ['audit_summary', 'Ano ang mga huling pagbabago sa system?'],
        ['audit_summary', 'List the latest actions performed in the system.'],
        ['accounts_summary', 'How many active staff and admin accounts are there?'],
        ['accounts_summary', 'Show account totals by role.'],
        ['accounts_summary', 'Ilan ang active staff accounts?'],
        ['accounts_summary', 'Ipakita ang bilang ng admin at staff accounts.'],
        ['accounts_summary', 'Count enabled accounts for every user role.'],
        ['accounts_summary', 'How many enabled logins are there for each role?'],
        ['qr_status', 'How many tenant QR codes are active?'],
        ['qr_status', 'Show active and revoked QR code totals.'],
        ['qr_status', 'Ilan ang active tenant QR codes?'],
        ['qr_status', 'May revoked QR codes ba?'],
        ['qr_status', 'How many tenant access QR codes are disabled?'],
        ['dashboard_summary', 'Give me the dormitory status summary.'],
        ['dashboard_summary', 'What needs administrative attention today?'],
        ['dashboard_summary', 'Summarize the dashboard for this month.'],
        ['dashboard_summary', 'Ano ang kailangan kong asikasuhin ngayon?'],
        ['dashboard_summary', 'Ibuod ang status ng dorm ngayong buwan.'],
        ['dashboard_summary', 'Give me a current operational overview of the property.'],
        ['module_help', 'How do I generate monthly billing?'],
        ['module_help', 'Where can I verify a tenant payment?'],
        ['module_help', 'How does room assignment work?'],
        ['module_help', 'Paano ako gagawa ng monthly billing?'],
        ['module_help', 'Saan ko makikita ang maintenance requests?'],
        ['module_help', 'Paano iproseso ang move-out request?'],
        ['module_help', 'How can I reassign a tenant to a different room or bed?'],
        ['module_help', 'Where do I go to move a resident from one bed to another?'],
    ];
}

function admin_chatbot_model(): array {
    static $model = null;
    if ($model === null) {
        $model = chatbot_naive_bayes_model(
            admin_chatbot_training_examples(),
            'tenant_chatbot_tokens',
            'tenant_chatbot_features'
        );
    }
    return $model;
}

function admin_chatbot_greeting_language(string $question): ?string {
    $normalized = tenant_chatbot_normalize($question, false);
    if (!preg_match(
        '/^(?:hi|hello|hey|greetings|good (?:morning|afternoon|evening)|how are you(?: doing)?|kumusta(?: ka)?|kamusta(?: ka)?|magandang (?:araw|umaga|hapon|gabi)|mabuhay)(?: po| admin| there)?$/u',
        $normalized
    )) {
        return null;
    }
    if (preg_match('/\b(?:kumusta|kamusta|magandang|mabuhay|umaga|hapon|gabi|araw)\b/u', $normalized)) {
        return 'filipino';
    }
    return preg_match('/\bpo\b/u', $normalized) ? 'taglish' : 'english';
}

function admin_chatbot_greeting_reply(string $language): string {
    return admin_chatbot_language_text(
        $language,
        "Hello! I can help with Angelina's Dormitory system records and Admin tasks. What would you like to know about billing, payments, rooms, or another system feature?",
        "Kumusta! Matutulungan kita sa records at Admin tasks ng Angelina's Dormitory system. Ano ang gusto mong malaman tungkol sa billing, payments, rooms, o ibang bahagi ng system?",
        "Hi! I can help sa Angelina's Dormitory system records at Admin tasks. Ano ang gusto mong malaman about billing, payments, rooms, or another system feature?"
    );
}

function admin_chatbot_is_follow_up(string $question): bool {
    $normalized = tenant_chatbot_normalize($question, false);
    return (bool)preg_match(
        '/\b(?:sino sila|ilan sila|ilan lahat|show details|show all|ipakita lahat|which ones|who are they|them|compare mo|compare it|what about|how about|yung sa room|sa room|room [a-z0-9-]+ (?:lang|only)|only room [a-z0-9-]+)\b/u',
        $normalized
    );
}

function admin_chatbot_compound_intents(string $question): array {
    $parts = preg_split(
        '/\b(?:and|or|also|plus)\b|[,;]/u',
        tenant_chatbot_normalize($question, false)
    ) ?: [];
    $intents = [];
    foreach ($parts as $part) {
        if (tenant_chatbot_tokens($part) === []) continue;
        $classification = admin_chatbot_classify(trim($part), null, false);
        if ($classification['intent'] !== 'unknown' && $classification['intent'] !== 'greeting') {
            $intents[$classification['intent']] = true;
        }
    }
    return array_slice(array_keys($intents), 0, 2);
}

function admin_chatbot_classify(
    string $question,
    ?string $previousIntent = null,
    bool $detectCompound = true
): array {
    $greetingLanguage = admin_chatbot_greeting_language($question);
    if ($greetingLanguage !== null) {
        return [
            'intent' => 'greeting',
            'confidence' => 1.0,
            'margin' => 1.0,
            'language' => $greetingLanguage,
            'ambiguous' => false,
            'follow_up' => false,
            'candidates' => [],
        ];
    }
    if ($detectCompound) {
        $compoundIntents = admin_chatbot_compound_intents($question);
        if (count($compoundIntents) === 2) {
            return [
                'intent' => 'unknown',
                'confidence' => 0.0,
                'margin' => 0.0,
                'language' => admin_chatbot_language($question),
                'ambiguous' => true,
                'follow_up' => false,
                'candidates' => $compoundIntents,
            ];
        }
    }
    $tokens = tenant_chatbot_tokens($question);
    $model = admin_chatbot_model();
    $tokens = array_map(static fn(string $token): string => tenant_chatbot_correct_token($token, $model), $tokens);
    $features = tenant_chatbot_features($tokens);
    $prediction = chatbot_naive_bayes_predict($model, $features);
    $intent = (string)($prediction['ranked_intents'][0] ?? 'unknown');
    $confidence = $prediction['confidence'];
    $margin = $prediction['margin'];
    $knownTokens = count(array_filter(
        $tokens,
        static fn(string $token): bool => isset($model['word_intents'][$token])
    ));
    $exclusiveIntent = null;
    foreach ($tokens as $token) {
        $tokenIntents = array_keys($model['word_intents'][$token] ?? []);
        if (count($tokenIntents) !== 1) {
            continue;
        }
        if ($exclusiveIntent !== null && $exclusiveIntent !== $tokenIntents[0]) {
            $exclusiveIntent = false;
            break;
        }
        $exclusiveIntent = $tokenIntents[0];
    }
    $hasExclusiveEvidence = $exclusiveIntent !== null && $exclusiveIntent === $intent;
    $minimumConfidence = $hasExclusiveEvidence ? 0.20 : 0.24;
    $minimumMargin = $hasExclusiveEvidence ? 0.04 : 0.05;
    $ambiguous = $knownTokens > 0 && $confidence >= 0.15 && $margin < $minimumMargin;
    if (!$features || $knownTokens === 0 || $confidence < $minimumConfidence || $margin < $minimumMargin) {
        $intent = 'unknown';
    }

    $followUp = false;
    if ($previousIntent !== null && admin_chatbot_is_follow_up($question) && $intent !== 'room_billing_status') {
        if (preg_match('/\b(?:compare|ihambing|i-compare)\b/u', tenant_chatbot_normalize($question, false))
            && $previousIntent === 'collections_summary') {
            $intent = 'collections_compare';
        } elseif ($intent === 'unknown' || preg_match('/\b(?:sino sila|ilan sila|show details|show all|ipakita lahat|which ones|who are they|them|yung sa room|sa room|only|lang)\b/u', tenant_chatbot_normalize($question, false))) {
            $intent = $previousIntent;
        }
        $followUp = $intent === $previousIntent || $intent === 'collections_compare';
    }

    return [
        'intent' => $intent,
        'confidence' => $confidence,
        'margin' => $margin,
        'language' => admin_chatbot_language($question),
        'ambiguous' => $ambiguous,
        'follow_up' => $followUp,
        'candidates' => $ambiguous ? array_slice($prediction['ranked_intents'], 0, 2) : [],
    ];
}

function admin_chatbot_language(string $question): string {
    $tokens = explode(' ', tenant_chatbot_normalize($question, false));
    $filipinoWords = array_fill_keys([
        'ang', 'ano', 'ba', 'bakit', 'buwan', 'gagawa', 'hindi', 'ilan', 'ipakita',
        'kailangan', 'ko', 'kuwarto', 'kwarto', 'lang', 'mga', 'magkano', 'may',
        'na', 'naman', 'ng', 'ngayong', 'pa', 'paano', 'sa', 'sino', 'sila',
        'tayo', 'wala', 'yung',
    ], true);
    $englishWords = array_fill_keys([
        'account', 'accounts', 'active', 'admin', 'available', 'audit', 'bill', 'billing', 'bed', 'beds',
        'collected', 'collections', 'compare', 'current', 'deposit', 'electricity',
        'gcash', 'history', 'how', 'inquiry', 'maintenance', 'month', 'monthly', 'open', 'overdue',
        'payment', 'payments', 'pending', 'record', 'records', 'request',
        'requests', 'room', 'rooms', 'show', 'statement', 'submission',
        'staff', 'submissions', 'tenant', 'tenants', 'this', 'total', 'utilities',
        'utility', 'verification', 'verified', 'verify', 'water', 'which', 'who',
    ], true);
    $filipino = 0;
    $english = 0;
    foreach ($tokens as $token) {
        if (isset($filipinoWords[$token])) $filipino++;
        if (isset($englishWords[$token])) $english++;
    }
    if ($filipino > 0 && $english > 0) return 'taglish';
    if ($filipino > $english) return 'filipino';
    return $english > 0 ? 'english' : tenant_chatbot_language($question);
}

function admin_chatbot_requested_period(string $question, ?string $fallback = null): array {
    $normalized = tenant_chatbot_normalize($question, false);
    if (preg_match('/\b(?:last month|previous month|nakaraang buwan|noong nakaraang buwan)\b/u', $normalized)) {
        $reference = new DateTimeImmutable(($fallback ?? date('Y-m')) . '-01');
        return ['period' => $reference->modify('-1 month')->format('Y-m')];
    }
    if (preg_match('/\b(?:this month|current month|ngayong buwan|buwang ito)\b/u', $normalized)) {
        return ['period' => date('Y-m')];
    }
    if (preg_match('/\b(?:this|ngayong)\s+([a-z]+)\b/u', $normalized, $match)) {
        $currentYearPeriod=tenant_chatbot_requested_period($match[1].' '.date('Y'));
        if(!empty($currentYearPeriod['period'])) return $currentYearPeriod;
    }

    $requested = tenant_chatbot_requested_period($question);
    if (!empty($requested['period'])) {
        return $requested;
    }
    if (!empty($requested['needs_year']) || !empty($requested['needs_month'])) {
        return $requested;
    }
    return ['period' => $fallback ?? date('Y-m')];
}

function admin_chatbot_requested_room(string $question, ?string $fallback = null): ?string {
    if (preg_match('/\b(?:room|rm|kwarto|kuwarto)\s*#?\s*([a-z0-9][a-z0-9-]*)\b/i', $question, $match)) {
        return strtoupper($match[1]);
    }
    return $fallback;
}

function admin_chatbot_language_text(string $language, string $english, string $filipino, string $taglish): string {
    return match ($language) {
        'filipino' => $filipino,
        'taglish' => $taglish,
        default => $english,
    };
}

function admin_chatbot_table_result(
    string $answer,
    array $columns,
    array $rows,
    ?array $link = null,
    float $confidence = 0.0,
    bool $followUp = false
): array {
    $limit = 40;
    return [
        'intent' => '',
        'answer' => $answer,
        'table' => [
            'columns' => $columns,
            'rows' => array_slice($rows, 0, $limit),
            'truncated' => count($rows) > $limit,
        ],
        'link' => $link,
        'confidence' => $confidence,
        'follow_up' => $followUp,
    ];
}

function admin_chatbot_billing_missing(string $period, ?string $room, string $language): array {
    $roomFilter = $room === null ? '' : ' AND r.number=?';
    $params = [$period, $period];
    if ($room !== null) $params[] = $room;
    $candidates = rows(
        "SELECT t.id,t.name,t.move_in,a.start_date,r.number room_number,bs.label bed_label
         FROM tenants t
         JOIN tenant_assignments a ON a.tenant_id=t.id AND a.end_date IS NULL
         JOIN bed_spaces bs ON bs.id=a.bed_id
         JOIN rooms r ON r.id=bs.room_id
         WHERE t.status='active' AND r.status='active' AND DATE_FORMAT(a.start_date,'%Y-%m')<=?
         AND NOT EXISTS(SELECT 1 FROM billing b WHERE b.tenant_id=t.id AND b.period=?)
         $roomFilter
         ORDER BY r.number,bs.label,t.name LIMIT 201",
        $params
    );
    $result = [];
    foreach ($candidates as $tenant) {
        $tenantId = (int)$tenant['id'];
        $initial = tenant_needs_initial_billing($tenantId);
        if ($initial) {
            $cycle = initial_billing_cycle((string)$tenant['move_in']);
            if ($period < $cycle['period']) {
                continue;
            }
        }
        $existing = one('SELECT id FROM billing WHERE tenant_id=? AND period=?', [$tenantId,$period]);
        $latest = one('SELECT MAX(period) period FROM billing WHERE tenant_id=?', [$tenantId]);
        $reason = $initial
            ? 'Initial move-in billing required first'
            : ($existing
                ? 'Already billed for this period'
                : (($latest['period'] !== null && $latest['period'] > $period)
                    ? 'Historical statement can be generated; later bills remain unchanged'
                    : 'Regular statement not generated'));
        $result[] = [
            (string)$tenant['name'],
            'Room ' . (string)$tenant['room_number'] . ' / ' . (string)$tenant['bed_label'],
            $period,
            $reason,
        ];
    }
    $count = count($result);
    return [
        admin_chatbot_table_result(
            admin_chatbot_language_text(
                $language,
                $count . ' applicable active tenant(s) have no statement for ' . $period . '.',
                'May ' . $count . ' naaangkop na active tenant na walang statement para sa ' . $period . '.',
                'May ' . $count . ' applicable active tenant na wala pang statement for ' . $period . '.'
            ),
            ['Tenant', 'Room / bed', 'Period', 'Note'],
            $result,
            ['href' => '?page=batch', 'label' => 'Open Billing by Room']
        ),
        'period' => $period,
        'room' => $room,
    ];
}

function admin_chatbot_room_billing_status(string $period, ?string $room, string $question, string $language): array {
    $statuses=monthly_room_billing_statuses($period);
    if($room!==null) $statuses=array_values(array_filter($statuses,static fn(array $status): bool=>strcasecmp((string)$status['number'],$room)===0));
    $applicableRooms=count($statuses);
    $normalized=tenant_chatbot_normalize($question,false);
    $filter=null;
    if(str_contains($normalized,'partial')||str_contains($normalized,'kulang')) $filter='PARTIALLY BILLED';
    elseif(str_contains($normalized,'not billed')||str_contains($normalized,'not been billed')||str_contains($normalized,'wala pang bill')||str_contains($normalized,'hindi pa nabibilhan')||str_contains($normalized,'hindi pa na bill')) $filter='not billed';
    elseif(str_contains($normalized,'already billed')||str_contains($normalized,'have been billed')||str_contains($normalized,'na bill na')||str_contains($normalized,'na billed na')) $filter='ALREADY BILLED';
    if($room===null && $filter!==null) {
        $statuses=array_values(array_filter($statuses,static function(array $status) use($filter): bool {
            return $filter==='not billed'
                ? $status['status']!=='ALREADY BILLED'
                : $status['status']===$filter;
        }));
    }
    $result=array_map(static fn(array $status): array=>[
        'Room '.(string)$status['number'],
        (string)$status['status'],
        $status['billed_tenants'].' / '.$status['applicable_tenants'],
        $period,
    ],$statuses);
    $count=count($statuses);
    if($room!==null && !$count) {
        $answer=admin_chatbot_language_text($language,
            'No applicable occupied tenant assignment was found for Room '.$room.' in '.$period.'.',
            'Walang naaangkop na tenant assignment sa Room '.$room.' noong '.$period.'.',
            'Walang applicable na tenant assignment sa Room '.$room.' noong '.$period.'.'
        );
    } elseif(!$applicableRooms) {
        $answer=admin_chatbot_language_text($language,
            'No occupied rooms apply to '.$period.'.',
            'Walang occupied na room na naaangkop sa '.$period.'.',
            'Walang occupied na room na applicable sa '.$period.'.'
        );
    } elseif(!$statuses && $filter==='PARTIALLY BILLED') {
        $answer=admin_chatbot_language_text($language,
            'No occupied rooms are partially billed for '.$period.'.',
            'Walang occupied na room na partially billed noong '.$period.'.',
            'Walang occupied na room na partially billed for '.$period.'.'
        );
    } elseif(!$statuses && $filter==='ALREADY BILLED') {
        $answer=admin_chatbot_language_text($language,
            'No occupied rooms are already billed for '.$period.'.',
            'Walang occupied na room na already billed noong '.$period.'.',
            'Walang occupied na room na already billed for '.$period.'.'
        );
    } elseif(!$statuses && $filter==='not billed') {
        $answer=admin_chatbot_language_text($language,
            'All occupied rooms are already billed for '.$period.'.',
            'Already billed na ang lahat ng occupied room noong '.$period.'.',
            'Already billed na ang lahat ng occupied room for '.$period.'.'
        );
    } elseif($filter==='PARTIALLY BILLED') {
        $answer=admin_chatbot_language_text($language,
            $count.' occupied room(s) are partially billed for '.$period.'.',
            $count.' occupied room(s) ang partially billed noong '.$period.'.',
            $count.' occupied room(s) ang partially billed for '.$period.'.'
        );
    } elseif($filter==='ALREADY BILLED') {
        $answer=admin_chatbot_language_text($language,
            $count.' occupied room(s) are already billed for '.$period.'.',
            $count.' occupied room(s) ang already billed noong '.$period.'.',
            $count.' occupied room(s) ang already billed for '.$period.'.'
        );
    } elseif($filter==='not billed') {
        $answer=admin_chatbot_language_text($language,
            $count.' occupied room(s) still need billing for '.$period.'. Partial billing is shown separately in the status column.',
            $count.' occupied room(s) ang kailangan pang i-bill para sa '.$period.'. Makikita sa status kung partially billed.',
            $count.' occupied room(s) pa ang kailangang i-bill for '.$period.'. Makikita sa status kung partially billed.'
        );
    } else {
        $already=count(array_filter($statuses,static fn(array $status): bool=>$status['status']==='ALREADY BILLED'));
        $partial=count(array_filter($statuses,static fn(array $status): bool=>$status['status']==='PARTIALLY BILLED'));
        $missing=count(array_filter($statuses,static fn(array $status): bool=>$status['status']==='NOT YET BILLED'));
        $answer=admin_chatbot_language_text($language,
            'Billing status for '.$period.': '.$already.' already billed, '.$partial.' partially billed, and '.$missing.' not yet billed occupied room(s).',
            'Billing status noong '.$period.': '.$already.' already billed, '.$partial.' partially billed, at '.$missing.' not yet billed na occupied room(s).',
            'Billing status for '.$period.': '.$already.' already billed, '.$partial.' partially billed, at '.$missing.' not yet billed na occupied room(s).'
        );
    }
    return [
        admin_chatbot_table_result($answer,['Room','Billing status','Billed / applicable tenants','Period'],$result,['href'=>'?page=batch','label'=>'Open Billing by Room']),
        'period'=>$period,
        'room'=>$room,
    ];
}

function admin_chatbot_billing_status(string $period, ?string $room, string $question): array {
    $roomFilter = $room === null ? '' : ' AND r.number=?';
    $params = [$period];
    if ($room !== null) $params[] = $room;
    $rows = rows(
        "SELECT b.*,t.name,r.number room_number,bs.label bed_label,".bill_payment_sum_sql('b')." paid,
                (SELECT COUNT(*) FROM payment_submissions ps
                 WHERE ps.billing_id=b.id AND ps.status='pending') pending_verification
         FROM billing b
         JOIN tenants t ON t.id=b.tenant_id
         JOIN tenant_assignments a ON a.id=b.assignment_id
         JOIN bed_spaces bs ON bs.id=a.bed_id
         JOIN rooms r ON r.id=bs.room_id
         WHERE b.period=? AND b.carried_to IS NULL
         $roomFilter
         ORDER BY r.number,t.name LIMIT 201",
        $params
    );
    $filter = null;
    $normalized = tenant_chatbot_normalize($question, false);
    if (preg_match('/\b(?:overdue|past due|late|lampas sa due)\b/u', $normalized)) $filter = 'overdue';
    elseif (preg_match('/\b(?:partial|partially|kulang|may balance)\b/u', $normalized)) $filter = 'partial';
    elseif (preg_match('/\b(?:fully paid|paid in full|bayad na lahat|fully settled)\b/u', $normalized)) $filter = 'paid';
    elseif (preg_match('/\b(?:unpaid|not paid|hindi pa bayad|di pa bayad)\b/u', $normalized)) $filter = 'unpaid';

    $result = [];
    $totalBalance = 0;
    foreach ($rows as $bill) {
        $billStatus = status($bill);
        if ($filter === 'unpaid' && !in_array($billStatus, ['unpaid', 'overdue'], true)) continue;
        if ($filter !== null && $filter !== 'unpaid' && $billStatus !== $filter) continue;
        $totalBalance += balance($bill);
        $result[] = [
            (string)$bill['name'],
            'Room ' . (string)$bill['room_number'] . ' / ' . (string)$bill['bed_label'],
            (string)$bill['period'],
            ucfirst($billStatus),
            money(balance($bill)),
            (int)$bill['pending_verification'] > 0 ? 'Pending verification' : 'None',
        ];
    }
    $count = count($result);
    return [
        admin_chatbot_table_result(
            $count . ' statement(s) match the requested billing status for ' . $period . '; listed balance total: ' . money($totalBalance) . '. Pending verification is shown separately from bill status.',
            ['Tenant', 'Room / bed', 'Period', 'Bill status', 'Balance', 'Payment verification'],
            $result,
            ['href' => '?page=billing', 'label' => 'Open Billing Statements']
        ),
        'period' => $period,
        'room' => $room,
    ];
}

function admin_chatbot_collections(string $period, string $language): array {
    $start = $period . '-01';
    $end = (new DateTimeImmutable($start))->modify('last day of this month')->format('Y-m-d');
    $total = (int)query(
        "SELECT COALESCE(SUM(p.amount),0) FROM payments p
         WHERE p.voided_at IS NULL AND p.method<>'Deposit' AND p.payment_date BETWEEN ? AND ?",
        [$start, $end]
    )->fetchColumn();
    $count = (int)query(
        "SELECT COUNT(*) FROM payments p
         WHERE p.voided_at IS NULL AND p.method<>'Deposit' AND p.payment_date BETWEEN ? AND ?",
        [$start, $end]
    )->fetchColumn();
    $label = (new DateTimeImmutable($start))->format('F Y');
    return [
        admin_chatbot_table_result(
            admin_chatbot_language_text(
                $language,
                'Confirmed collections for ' . $label . ': ' . money($total) . ' across ' . $count . ' payment(s). Voided payments and deposit records are excluded.',
                'Nakolekta para sa ' . $label . ': ' . money($total) . ' mula sa ' . $count . ' bayad. Hindi kasama ang voided payments at deposits.',
                'Confirmed collections for ' . $label . ': ' . money($total) . ' mula sa ' . $count . ' payments. Excluded ang voided at deposit records.'
            ),
            ['Period', 'Confirmed collections', 'Payments'],
            [[$label, money($total), $count]],
            ['href' => '?page=reports', 'label' => 'Open Financial Reports']
        ),
        'period' => $period,
    ];
}

function admin_chatbot_collection_comparison(string $period, string $language): array {
    $current = new DateTimeImmutable($period . '-01');
    $previous = $current->modify('-1 month');
    $result = [];
    foreach ([$current, $previous] as $month) {
        $start = $month->format('Y-m-01');
        $end = $month->modify('last day of this month')->format('Y-m-d');
        $total = (int)query(
            "SELECT COALESCE(SUM(p.amount),0) FROM payments p
             WHERE p.voided_at IS NULL AND p.method<>'Deposit' AND p.payment_date BETWEEN ? AND ?",
            [$start, $end]
        )->fetchColumn();
        $count = (int)query(
            "SELECT COUNT(*) FROM payments p
             WHERE p.voided_at IS NULL AND p.method<>'Deposit' AND p.payment_date BETWEEN ? AND ?",
            [$start, $end]
        )->fetchColumn();
        $result[] = [$month->format('F Y'), money($total), $count];
    }
    $amountDelta = (int)query(
        "SELECT COALESCE(SUM(CASE WHEN p.payment_date BETWEEN ? AND ? THEN p.amount ELSE 0 END),0)
         - COALESCE(SUM(CASE WHEN p.payment_date BETWEEN ? AND ? THEN p.amount ELSE 0 END),0)
         FROM payments p WHERE p.voided_at IS NULL AND p.method<>'Deposit'",
        [
            $current->format('Y-m-01'),
            $current->modify('last day of this month')->format('Y-m-d'),
            $previous->format('Y-m-01'),
            $previous->modify('last day of this month')->format('Y-m-d'),
        ]
    )->fetchColumn();
    $delta = (int)$amountDelta;
    return [
        admin_chatbot_table_result(
            admin_chatbot_language_text(
                $language,
                'Collections are compared by payment date. The difference is ' . ($delta >= 0 ? 'up ' : 'down ') . money(abs($delta)) . '; this comparison does not infer a cause.',
                'Paghahambing ito ayon sa payment date. Ang diperensya ay ' . ($delta >= 0 ? 'tumaas ng ' : 'bumaba ng ') . money(abs($delta)) . '; hindi nito hinuhulaan ang dahilan.',
                'Payment date ang batayan ng comparison. Ang difference ay ' . ($delta >= 0 ? 'up ' : 'down ') . money(abs($delta)) . '; hindi ito nag-iimbento ng dahilan.'
            ),
            ['Period', 'Confirmed collections', 'Payments'],
            $result,
            ['href' => '?page=reports', 'label' => 'Open Financial Reports']
        ),
        'period' => $period,
    ];
}

function admin_chatbot_payment_history(string $period, string $question, ?string $room): array {
    $today = (bool)preg_match('/\b(?:today|ngayong araw|ngayong date)\b/u', tenant_chatbot_normalize($question, false));
    $start = $today ? date('Y-m-d') : $period . '-01';
    $end = $today ? $start : (new DateTimeImmutable($start))->modify('last day of this month')->format('Y-m-d');
    $roomFilter = $room === null ? '' : ' AND r.number=?';
    $params = [$start, $end];
    if ($room !== null) $params[] = $room;
    $rows = rows(
        "SELECT t.name,r.number room_number,bs.label bed_label,b.period,p.amount,p.method,p.payment_date,p.reference
         FROM payments p
         JOIN tenants t ON t.id=p.tenant_id
         JOIN billing b ON b.id=p.billing_id
         JOIN tenant_assignments a ON a.id=b.assignment_id
         JOIN bed_spaces bs ON bs.id=a.bed_id
         JOIN rooms r ON r.id=bs.room_id
         WHERE p.voided_at IS NULL AND p.method<>'Deposit' AND p.payment_date BETWEEN ? AND ?
         $roomFilter
         ORDER BY p.payment_date DESC,p.id DESC LIMIT 201",
        $params
    );
    $result = [];
    foreach ($rows as $payment) {
        $result[] = [
            (string)$payment['name'],
            'Room ' . (string)$payment['room_number'] . ' / ' . (string)$payment['bed_label'],
            (string)$payment['period'],
            ucfirst((string)$payment['method']),
            money($payment['amount']),
            (string)$payment['payment_date'],
        ];
    }
    return [
        admin_chatbot_table_result(
            count($result) . ' confirmed payment(s) recorded ' . ($today ? 'on ' . (new DateTimeImmutable($start))->format('F j, Y') : 'in ' . (new DateTimeImmutable($start))->format('F Y')) . ($room === null ? '.' : ' for Room ' . $room . '.') . ' Voided payments and deposit records are excluded.',
            ['Tenant', 'Room / bed', 'Billing period', 'Method', 'Amount', 'Payment date'],
            $result,
            ['href' => '?page=payments', 'label' => 'Open Payments']
        ),
        'period' => $period,
        'room' => $room,
    ];
}

function admin_chatbot_pending_payments(?string $room): array {
    $roomFilter = $room === null ? '' : ' AND r.number=?';
    $roomParams = $room === null ? [] : [$room];
    $submissions = rows(
        "SELECT t.name,r.number room_number,bs.label bed_label,b.period,ps.amount,ps.payer,ps.payment_date,ps.created_at,'GCash submission' source
         FROM payment_submissions ps
         JOIN tenants t ON t.id=ps.tenant_id
         JOIN billing b ON b.id=ps.billing_id
         JOIN tenant_assignments a ON a.id=b.assignment_id
         JOIN bed_spaces bs ON bs.id=a.bed_id
         JOIN rooms r ON r.id=bs.room_id
         WHERE ps.status='pending'
         $roomFilter
         ORDER BY ps.created_at LIMIT 101",
        $roomParams
    );
    $cashRequests = rows(
        "SELECT t.name,r.number room_number,bs.label bed_label,b.period,cr.amount,cr.payer,cr.created_at,cr.created_at,'Cash request' source
         FROM cash_payment_requests cr
         JOIN tenants t ON t.id=cr.tenant_id
         JOIN billing b ON b.id=cr.billing_id
         JOIN tenant_assignments a ON a.id=b.assignment_id
         JOIN bed_spaces bs ON bs.id=a.bed_id
         JOIN rooms r ON r.id=bs.room_id
         WHERE cr.status='pending'
         $roomFilter
         ORDER BY cr.created_at LIMIT 101",
        $roomParams
    );
    $result = [];
    foreach (array_merge($submissions, $cashRequests) as $payment) {
        $result[] = [
            (string)$payment['name'],
            'Room ' . (string)$payment['room_number'] . ' / ' . (string)$payment['bed_label'],
            (string)$payment['period'],
            (string)$payment['source'],
            money($payment['amount']),
            (string)$payment['created_at'],
        ];
    }
    return [
        admin_chatbot_table_result(
            count($result) . ' payment request(s) are awaiting review. These are not confirmed collections.',
            ['Tenant', 'Room / bed', 'Period', 'Request type', 'Amount', 'Submitted'],
            $result,
            ['href' => '?page=verification', 'label' => 'Open Payment Verification']
        ),
        'room' => $room,
    ];
}

function admin_chatbot_room_availability(?string $room): array {
    $result = [];
    foreach (available_beds() as $bed) {
        if ($room !== null && strcasecmp((string)$bed['number'], $room) !== 0) continue;
        $result[] = ['Room ' . (string)$bed['number'], (string)$bed['label'], 'Available'];
    }
    return [
        admin_chatbot_table_result(
            count($result) . ' available bed(s) found. Rooms under maintenance are excluded.',
            ['Room', 'Bed', 'Availability'],
            $result,
            ['href' => '?page=rooms', 'label' => 'Open Rooms & Beds']
        ),
        'room' => $room,
    ];
}

function admin_chatbot_occupancy(): array {
    $active = (int)query("SELECT COUNT(*) FROM tenants WHERE status='active'")->fetchColumn();
    $occupied = (int)query('SELECT COUNT(*) FROM tenant_assignments WHERE end_date IS NULL')->fetchColumn();
    $capacity = (int)query('SELECT COUNT(*) FROM bed_spaces')->fetchColumn();
    $available = count(available_beds());
    $rate = $capacity ? round($occupied / $capacity * 100, 1) : 0.0;
    return [
        admin_chatbot_table_result(
            $active . ' active tenant(s), ' . $occupied . ' occupied bed(s), and ' . $available . ' available bed(s). Occupancy rate: ' . number_format($rate, 1) . '% of ' . $capacity . ' configured bed spaces.',
            ['Active tenants', 'Occupied beds', 'Available beds', 'Configured beds', 'Occupancy'],
            [[$active, $occupied, $available, $capacity, number_format($rate, 1) . '%']],
            ['href' => '?page=rooms', 'label' => 'Open Rooms & Beds']
        ),
        'room' => null,
    ];
}

function admin_chatbot_room_occupancy(?string $room): array {
    $roomFilter = $room === null ? '' : ' WHERE r.number=?';
    $rows = rows(
        "SELECT r.number,r.status,COUNT(DISTINCT bs.id) capacity,
                COUNT(DISTINCT CASE WHEN a.end_date IS NULL THEN bs.id END) occupied
         FROM rooms r
         LEFT JOIN bed_spaces bs ON bs.room_id=r.id
         LEFT JOIN tenant_assignments a ON a.bed_id=bs.id AND a.end_date IS NULL
         $roomFilter
         GROUP BY r.id,r.number,r.status ORDER BY r.number LIMIT 201",
        $room === null ? [] : [$room]
    );
    $result = [];
    foreach ($rows as $item) {
        $capacity = (int)$item['capacity'];
        $occupied = (int)$item['occupied'];
        $roomStatus = (string)$item['status'];
        $available = $roomStatus === 'active' ? max(0, $capacity - $occupied) : 0;
        $result[] = [
            'Room ' . (string)$item['number'],
            ucfirst($roomStatus),
            $capacity,
            $occupied,
            $available,
            $roomStatus === 'maintenance' ? 'Maintenance' : ($capacity > 0 && $occupied >= $capacity ? 'Full' : 'Has space'),
        ];
    }
    return [
        admin_chatbot_table_result(
            count($result) . ' room(s) shown with occupancy based on active bed assignments.',
            ['Room', 'Room status', 'Beds', 'Occupied', 'Available', 'Occupancy'],
            $result,
            ['href' => '?page=rooms', 'label' => 'Open Rooms & Beds']
        ),
        'room' => $room,
    ];
}

function admin_chatbot_tenants(?string $room): array {
    $result = [];
    $query = "SELECT t.name,t.status,t.move_in,r.number room_number,bs.label bed_label
              FROM tenants t
              LEFT JOIN tenant_assignments a ON a.tenant_id=t.id AND a.end_date IS NULL
              LEFT JOIN bed_spaces bs ON bs.id=a.bed_id
              LEFT JOIN rooms r ON r.id=bs.room_id";
    $params = [];
    if ($room !== null) {
        $query .= ' WHERE r.number=?';
        $params[] = $room;
    }
    $query .= ' ORDER BY r.number,bs.label,t.name LIMIT 201';
    foreach (rows($query, $params) as $tenant) {
        $result[] = [
            (string)$tenant['name'],
            $tenant['room_number'] === null ? 'Not assigned' : 'Room ' . (string)$tenant['room_number'] . ' / ' . (string)$tenant['bed_label'],
            ucfirst((string)$tenant['status']),
            (string)$tenant['move_in'],
        ];
    }
    return [
        admin_chatbot_table_result(
            count($result) . ' tenant record(s) found.' . ($room ? ' Filtered to Room ' . $room . '.' : ''),
            ['Tenant', 'Current assignment', 'Status', 'Move-in'],
            $result,
            ['href' => '?page=tenants', 'label' => 'Open Tenants']
        ),
        'room' => $room,
    ];
}

function admin_chatbot_deposits(): array {
    $result = [];
    foreach (rows(
        "SELECT t.name,d.amount,d.applied_amount,d.refund_amount,d.refunded_date,d.applied_billing_id,d.received_date,r.number room_number
         FROM deposits d
         JOIN tenants t ON t.id=d.tenant_id
         LEFT JOIN tenant_assignments a ON a.tenant_id=t.id AND a.end_date IS NULL
         LEFT JOIN bed_spaces bs ON bs.id=a.bed_id
         LEFT JOIN rooms r ON r.id=bs.room_id
         WHERE d.applied_billing_id IS NULL AND d.refunded_date IS NULL
         ORDER BY d.received_date,d.id LIMIT 201"
    ) as $deposit) {
        $result[] = [
            (string)$deposit['name'],
            $deposit['room_number'] === null ? 'No active room' : 'Room ' . (string)$deposit['room_number'],
            money($deposit['amount']),
            money($deposit['applied_amount']),
            (string)$deposit['received_date'],
            'Unsettled',
        ];
    }
    return [
        admin_chatbot_table_result(
            count($result) . ' unsettled security deposit(s) found. A deposit is separate from rent collections.',
            ['Tenant', 'Room', 'Recorded deposit', 'Applied amount', 'Received', 'Status'],
            $result,
            ['href' => '?page=deposits', 'label' => 'Open Security Deposits']
        ),
        'room' => null,
    ];
}

function admin_chatbot_utilities(string $period): array {
    $stored = one('SELECT value FROM settings WHERE `key`=?', ['utility_snapshot_' . $period]);
    $result = [];
    $readingPeriod = '';
    if ($stored) {
        $snapshot = json_decode((string)$stored['value'], true, 512, JSON_THROW_ON_ERROR);
        $readingPeriod = (string)($snapshot['consumption_start'] ?? '') . ' – ' . (string)($snapshot['consumption_end'] ?? '');
        foreach (($snapshot['rooms'] ?? []) as $room) {
            $occupants = count($room['occupants'] ?? []);
            $result[] = [
                'Room ' . (string)($room['number'] ?? ''),
                money((int)($room['electricity'] ?? 0)),
                money((int)($room['water'] ?? 0)),
                money((int)($room['electricity'] ?? 0) + (int)($room['water'] ?? 0)),
                $occupants,
            ];
        }
    }
    $answer = $stored
        ? 'Saved utility allocation for ' . $period . '. Reading dates: ' . $readingPeriod . '. These are room totals and allocated charges, not meter-consumption readings.'
        : 'No utility allocation snapshot is recorded for ' . $period . '. The database stores room totals and reading dates, not raw meter readings or kWh/m³ consumption.';
    return [
        admin_chatbot_table_result(
            $answer,
            ['Room', 'Electricity total', 'Water total', 'Combined total', 'Snapshot occupants'],
            $result,
            ['href' => '?page=batch', 'label' => 'Open Billing by Room']
        ),
        'period' => $period,
    ];
}

function admin_chatbot_maintenance(?string $room): array {
    $roomFilter = $room === null ? '' : ' AND r.number=?';
    $requests = rows(
        "SELECT mr.title,mr.priority,mr.status,mr.created_at,t.name,r.number room_number
         FROM maintenance_requests mr
         JOIN tenants t ON t.id=mr.tenant_id
         JOIN rooms r ON r.id=mr.room_id
         WHERE mr.status<>'resolved'
         $roomFilter
         ORDER BY (mr.priority='urgent') DESC,mr.created_at LIMIT 201",
        $room === null ? [] : [$room]
    );
    $result = [];
    foreach ($requests as $request) {
        $result[] = [
            (string)$request['title'],
            (string)$request['name'],
            'Room ' . (string)$request['room_number'],
            ucfirst((string)$request['priority']),
            ucfirst(str_replace('_', ' ', (string)$request['status'])),
            (string)$request['created_at'],
        ];
    }
    return [
        admin_chatbot_table_result(
            count($result) . ' unresolved maintenance request(s) found. Urgent requests are listed first.',
            ['Request', 'Tenant', 'Room', 'Priority', 'Status', 'Submitted'],
            $result,
            ['href' => '?page=requests', 'label' => 'Open Maintenance Requests']
        ),
        'room' => $room,
    ];
}

function admin_chatbot_move_out(): array {
    $rows = rows(
        "SELECT mor.status,mor.requested_move_out_date,mor.approved_move_out_date,
                mor.created_at,t.name,COALESCE(mor.room_number,r.number) room_number
         FROM move_out_requests mor
         JOIN tenants t ON t.id=mor.tenant_id
         LEFT JOIN rooms r ON r.id=mor.room_id
         WHERE mor.status IN ('pending','approved')
         ORDER BY CASE mor.status WHEN 'pending' THEN 0 ELSE 1 END,mor.requested_move_out_date LIMIT 201"
    );
    $result = [];
    foreach ($rows as $request) {
        $result[] = [
            (string)$request['name'],
            $request['room_number'] ? 'Room ' . (string)$request['room_number'] : 'Room not recorded',
            ucfirst((string)$request['status']),
            (string)$request['requested_move_out_date'],
            (string)($request['approved_move_out_date'] ?? ''),
        ];
    }
    return [
        admin_chatbot_table_result(
            count($result) . ' pending or approved move-out request(s) found. All recorded bills must be paid before Admin confirms the move-out and records the separate full deposit refund. No future covered-month bill is required.',
            ['Tenant', 'Room', 'Request status', 'Requested date', 'Approved date'],
            $result,
            ['href' => '?page=departure', 'label' => 'Open Move Out']
        ),
        'room' => null,
    ];
}

function admin_chatbot_inquiries(): array {
    $rows = rows(
        "SELECT ti.category,ti.subject,ti.created_at,t.name
         FROM tenant_inquiries ti JOIN tenants t ON t.id=ti.tenant_id
         WHERE ti.status='open' ORDER BY ti.created_at LIMIT 201"
    );
    $result = [];
    foreach ($rows as $inquiry) {
        $result[] = [(string)$inquiry['name'], (string)$inquiry['category'], (string)$inquiry['subject'], (string)$inquiry['created_at']];
    }
    return [
        admin_chatbot_table_result(
            count($result) . ' open tenant inquiry(ies) found.',
            ['Tenant', 'Category', 'Subject', 'Submitted'],
            $result,
            ['href' => '?page=support', 'label' => 'Open Help & Inquiries']
        ),
        'room' => null,
    ];
}

function admin_chatbot_announcements(): array {
    $rows = rows(
        'SELECT title,expires_on,created_at FROM announcements WHERE active=1 AND (expires_on IS NULL OR expires_on>=?) ORDER BY id DESC LIMIT 201',
        [date('Y-m-d')]
    );
    $result = [];
    foreach ($rows as $notice) {
        $result[] = [(string)$notice['title'], $notice['expires_on'] ?? 'No expiry', (string)$notice['created_at']];
    }
    return [
        admin_chatbot_table_result(
            count($result) . ' active announcement(s) are currently published.',
            ['Announcement', 'Expires', 'Posted'],
            $result,
            ['href' => '?page=announcements', 'label' => 'Open Notice Board']
        ),
        'room' => null,
    ];
}

function admin_chatbot_audit(): array {
    $rows = rows(
        'SELECT a.created_at,a.action,a.record_type,u.name actor
         FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id
         ORDER BY a.id DESC LIMIT 40'
    );
    $result = [];
    foreach ($rows as $entry) {
        $result[] = [(string)$entry['created_at'], (string)$entry['actor'], (string)$entry['action'], (string)$entry['record_type']];
    }
    return [
        admin_chatbot_table_result(
            'Showing the latest ' . count($result) . ' audit entries. Sensitive detail fields are not included.',
            ['Time', 'Actor', 'Action', 'Record type'],
            $result,
            ['href' => '?page=audit', 'label' => 'Open Audit Trail']
        ),
        'room' => null,
    ];
}

function admin_chatbot_accounts(): array {
    $rows = rows('SELECT role,COUNT(*) account_count FROM users WHERE active=1 GROUP BY role ORDER BY role');
    $result = [];
    foreach ($rows as $row) {
        $result[] = [role_label((string)$row['role']), (int)$row['account_count']];
    }
    return [
        admin_chatbot_table_result(
            'Active account counts by role. Passwords, hashes, reset codes, and credentials are never returned.',
            ['Role', 'Active accounts'],
            $result,
            ['href' => '?page=accounts', 'label' => 'Open User Accounts']
        ),
        'room' => null,
    ];
}

function admin_chatbot_qr_codes(): array {
    $rows = rows('SELECT status,COUNT(*) total FROM tenant_qr_codes GROUP BY status ORDER BY status');
    $result = [];
    foreach ($rows as $row) {
        $result[] = [ucfirst((string)$row['status']), (int)$row['total']];
    }
    return [
        admin_chatbot_table_result(
            'Tenant QR code counts by status. QR tokens are never returned.',
            ['QR status', 'Codes'],
            $result,
            ['href' => '?page=qr_management', 'label' => 'Open QR Code Management']
        ),
        'room' => null,
    ];
}

function admin_chatbot_dashboard_summary(string $period): array {
    $metrics = admin_chatbot_occupancy();
    $collections = admin_chatbot_collections($period, 'english');
    $aging = aging_rows();
    $outstanding = array_sum(array_map('balance', $aging));
    $overdue = count(array_filter($aging, static fn(array $bill): bool => status($bill) === 'overdue'));
    $pending = (int)query("SELECT COUNT(*) FROM payment_submissions WHERE status='pending'")->fetchColumn()
        + (int)query("SELECT COUNT(*) FROM cash_payment_requests WHERE status='pending'")->fetchColumn();
    $maintenance = (int)query("SELECT COUNT(*) FROM maintenance_requests WHERE status<>'resolved'")->fetchColumn();
    $moveOut = (int)query("SELECT COUNT(*) FROM move_out_requests WHERE status='pending'")->fetchColumn();
    $metricsRow = $metrics[0]['table']['rows'][0];
    return [
        admin_chatbot_table_result(
            'Administrative snapshot for ' . $period . '. Financial amounts use confirmed, non-voided payments and current statements.',
            ['Active tenants', 'Occupied beds', 'Available beds', 'Collections for period', 'Outstanding balance', 'Overdue statements', 'Pending payment reviews', 'Open maintenance', 'Pending move-outs'],
            [[
                $metricsRow[0],
                $metricsRow[1],
                $metricsRow[2],
                $collections[0]['table']['rows'][0][1],
                money($outstanding),
                $overdue,
                $pending,
                $maintenance,
                $moveOut,
            ]],
            ['href' => '?page=dashboard', 'label' => 'Return to Overview']
        ),
        'period' => $period,
    ];
}

function admin_chatbot_help(string $question, string $language): array {
    $normalized = tenant_chatbot_normalize($question, false);
    $help = [
        ['billing', ['bill', 'billing', 'statement', 'monthly'], 'For monthly billing, open Billing Statements or Billing by Room. Review the period, cutoff, due date, room utility totals, and eligible tenants before creating statements.', 'Para sa monthly billing, buksan ang Billing Statements o Billing by Room. Suriin ang period, cutoff, due date, room utilities, at eligible tenants bago gumawa ng statements.', 'For monthly billing, buksan ang Billing Statements o Billing by Room. I-review ang period, cutoff, due date, room utilities, at eligible tenants bago gumawa ng statements.', '?page=billing', 'Open Billing Statements'],
        ['payments', ['payment', 'verify', 'gcash', 'cash'], 'Open Payments → Incoming tenant payments / Verification to review submissions. Only approved records become confirmed payments; the system does not verify a transfer with GCash automatically.', 'Buksan ang Payments → Verification para suriin ang submissions. Nagiging confirmed payment lang ang aprubadong record; hindi awtomatikong nagve-verify ng transfer ang system.', 'Open Payments → Verification para i-review ang submissions. Confirmed lang ang approved records; walang automatic GCash verification.', '?page=verification', 'Open Payment Verification'],
        ['rooms', ['room', 'bed', 'assignment', 'tenant'], 'Open Residents to register or manage tenants and assign beds. Rooms & Beds shows configured bed spaces and current availability; assignments are protected against duplicate occupancy.', 'Buksan ang Residents para mag-manage ng tenants at mag-assign ng bed. Ipinapakita ng Rooms & Beds ang bed spaces at availability; pinoprotektahan ng system laban sa dobleng assignment.', 'Open Residents para i-manage ang tenants at mag-assign ng bed. Makikita sa Rooms & Beds ang availability at pinipigilan ng system ang duplicate assignment.', '?page=tenants', 'Open Tenants'],
        ['deposits', ['deposit'], 'Open Security Deposits to review deposits and their application/refund status. Deposits are tracked separately from rent collections.', 'Buksan ang Security Deposits para tingnan ang deposits at application/refund status. Hiwalay ang deposits sa rent collections.', 'Open Security Deposits para makita ang deposit status. Separate ang deposits sa rent collections.', '?page=deposits', 'Open Security Deposits'],
        ['utilities', ['utility', 'water', 'electricity', 'reading'], 'Billing by Room records room-level utility totals and the reading period, then allocates charges using the saved occupancy snapshot. Raw meter readings and kWh/m³ consumption are not stored.', 'Sa Billing by Room itinatala ang room utility totals at reading period, pagkatapos ay hinahati ang charges ayon sa saved occupancy snapshot. Hindi iniimbak ang raw meter readings at kWh/m³ consumption.', 'Sa Billing by Room nilalagay ang room utility totals at reading period, tapos hinahati ayon sa occupancy snapshot. Walang raw meter readings o kWh/m³ consumption na naka-store.', '?page=batch', 'Open Billing by Room'],
        ['maintenance', ['maintenance', 'repair', 'request'], 'Open Maintenance to review, update, and respond to tenant maintenance requests.', 'Buksan ang Maintenance para tingnan at i-update ang maintenance requests ng tenants.', 'Open Maintenance para i-review at i-update ang tenant requests.', '?page=requests', 'Open Maintenance'],
        ['moveout', ['moveout', 'move', 'departure'], 'Open Move Out to review requests. All final rent and utility bills must be paid separately; an Admin confirms the actual move-out and records the full security deposit refund before the bed is released. The assistant does not approve or process move-outs.', 'Buksan ang Move Out para suriin ang requests. Kailangang bayaran nang hiwalay ang final rent at utilities; kinukumpirma ng Admin ang move-out at itinatala ang buong refund ng security deposit bago i-release ang bed. Hindi nag-aapruba o nagpo-process ng move-out ang assistant.', 'Open Move Out para i-review ang requests. Separate ang payment ng final rent/utilities; Admin ang nagko-confirm ng actual move-out at nagre-record ng full deposit refund bago i-release ang bed.', '?page=departure', 'Open Move Out'],
        ['reports', ['report', 'collection', 'analytics'], 'Open Financial Reports for date-filtered collections, balances, aging, and exports. Report totals follow the existing application calculations.', 'Buksan ang Financial Reports para sa collections, balances, aging, at exports ayon sa date filter. Sinusunod ng totals ang kasalukuyang system calculations.', 'Open Financial Reports para sa date-filtered collections, balances, aging, at exports. Existing system calculations ang ginagamit.', '?page=reports', 'Open Financial Reports'],
        ['inquiries', ['inquiry', 'support', 'question', 'reply'], 'Open Help & Inquiries to read tenant questions and send replies.', 'Buksan ang Help & Inquiries para basahin at sagutin ang tanong ng tenants.', 'Open Help & Inquiries para basahin at sagutin ang tenant questions.', '?page=support', 'Open Help & Inquiries'],
    ];
    foreach ($help as [$key, $terms, $english, $filipino, $taglish, $href, $label]) {
        foreach ($terms as $term) {
            if (str_contains($normalized, $term)) {
                return [
                    admin_chatbot_table_result(
                        admin_chatbot_language_text($language, $english, $filipino, $taglish),
                        [],
                        [],
                        ['href' => $href, 'label' => $label]
                    ),
                    'period' => null,
                    'room' => null,
                ];
            }
        }
    }
    return [
        admin_chatbot_table_result(
            admin_chatbot_language_text(
                $language,
                'I can explain the billing, payments, rooms, deposits, utilities, maintenance, move-out, inquiries, or reports workflows. Which module do you mean?',
                'Maaari kong ipaliwanag ang billing, payments, rooms, deposits, utilities, maintenance, move-out, inquiries, o reports. Aling module ang tinutukoy mo?',
                'Maaari kong i-explain ang billing, payments, rooms, deposits, utilities, maintenance, move-out, inquiries, o reports. Anong module ang tinutukoy mo?'
            ),
            [],
            []
        ),
        'period' => null,
        'room' => null,
    ];
}

function admin_chatbot_answer(string $question, array $classification, array $context = []): array {
    $intent = (string)$classification['intent'];
    $language = (string)$classification['language'];
    $fallbackPeriod = $classification['follow_up'] ? ($context['period'] ?? null) : null;
    $periodRequest = admin_chatbot_requested_period($question, is_string($fallbackPeriod) ? $fallbackPeriod : null);
    if (!empty($periodRequest['needs_year'])) {
        return [
            'intent' => $intent,
            'answer' => admin_chatbot_language_text($language, 'Which year do you mean? Please include the month and year.', 'Anong taon ang tinutukoy mo? Pakisabi ang buwan at taon.', 'Anong year ang tinutukoy mo? Pakisabi ang month at year.'),
            'table' => ['columns' => [], 'rows' => [], 'truncated' => false],
            'link' => null,
            'confidence' => $classification['confidence'],
            'follow_up' => false,
            'context' => $context,
        ];
    }
    if (!empty($periodRequest['needs_month'])) {
        return [
            'intent' => $intent,
            'answer' => admin_chatbot_language_text($language, 'Which month in ' . $periodRequest['year'] . ' should I check?', 'Anong buwan ng ' . $periodRequest['year'] . ' ang gusto mong tingnan?', 'Which month sa ' . $periodRequest['year'] . ' ang iche-check ko?'),
            'table' => ['columns' => [], 'rows' => [], 'truncated' => false],
            'link' => null,
            'confidence' => $classification['confidence'],
            'follow_up' => false,
            'context' => $context,
        ];
    }
    $period = (string)($periodRequest['period'] ?? date('Y-m'));
    $room = admin_chatbot_requested_room($question, $classification['follow_up'] ? ($context['room'] ?? null) : null);
    $result = match ($intent) {
        'billing_missing' => admin_chatbot_billing_missing($period, $room, $language),
        'room_billing_status' => admin_chatbot_room_billing_status($period, $room, $question, $language),
        'billing_status' => admin_chatbot_billing_status($period, $room, $question),
        'collections_summary' => admin_chatbot_collections($period, $language),
        'collections_compare' => admin_chatbot_collection_comparison($period, $language),
        'payment_pending' => admin_chatbot_pending_payments($room),
        'payment_history' => admin_chatbot_payment_history($period, $question, $room),
        'room_availability' => admin_chatbot_room_availability($room),
        'occupancy_summary' => admin_chatbot_occupancy(),
        'room_occupancy' => admin_chatbot_room_occupancy($room),
        'tenant_lookup' => admin_chatbot_tenants($room),
        'deposit_status' => admin_chatbot_deposits(),
        'utility_status' => admin_chatbot_utilities($period),
        'maintenance_status' => admin_chatbot_maintenance($room),
        'move_out_status' => admin_chatbot_move_out(),
        'inquiry_status' => admin_chatbot_inquiries(),
        'announcement_status' => admin_chatbot_announcements(),
        'audit_summary' => admin_chatbot_audit(),
        'accounts_summary' => admin_chatbot_accounts(),
        'qr_status' => admin_chatbot_qr_codes(),
        'dashboard_summary' => admin_chatbot_dashboard_summary($period),
        'module_help' => admin_chatbot_help($question, $language),
        default => [
            admin_chatbot_table_result(
                admin_chatbot_language_text(
                    $language,
                    'I could not confidently identify that system question. Try asking about billing, payments, rooms, deposits, utilities, maintenance, move-out, inquiries, or reports.',
                    'Hindi ko matukoy nang may kumpiyansa ang tanong. Subukan ang tungkol sa billing, payments, rooms, deposits, utilities, maintenance, move-out, inquiries, o reports.',
                    'Hindi ko matukoy nang sigurado ang tanong. Subukan ang tungkol sa billing, payments, rooms, deposits, utilities, maintenance, move-out, inquiries, o reports.'
                ),
                [],
                []
            ),
            'period' => null,
            'room' => null,
        ],
    };

    $response = $result[0];
    $response['intent'] = $intent;
    $response['confidence'] = $classification['confidence'];
    $response['follow_up'] = $classification['follow_up'];
    $response['context'] = ['period' => $result['period'] ?? $period, 'room' => $result['room'] ?? $room];
    return $response;
}

function admin_chatbot_endpoint(): never {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Use POST to ask a question.']);
        exit;
    }
    $admin = user();
    if (!$admin || $admin['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Sign in to an Admin account to use this assistant.']);
        exit;
    }
    if (!hash_equals(token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        echo json_encode(['error' => 'Your session expired. Reload the page and try again.']);
        exit;
    }
    if (($_POST['clear'] ?? '') === '1') {
        unset($_SESSION['admin_chatbot_context']);
        echo json_encode(['cleared' => true], JSON_THROW_ON_ERROR);
        exit;
    }
    $question = $_POST['question'] ?? null;
    if (!is_string($question) || strlen($question) > 2000) {
        http_response_code(422);
        echo json_encode(['error' => 'Enter a question of 1 to 500 characters.']);
        exit;
    }
    $question = trim($question);
    $length = preg_match_all('/./us', $question, $characters);
    if ($length === false || $length < 1 || $length > 500) {
        http_response_code(422);
        echo json_encode(['error' => 'Enter a question of 1 to 500 characters.']);
        exit;
    }

    $storedContext = $_SESSION['admin_chatbot_context'] ?? null;
    $context = is_array($storedContext)
        && (int)($storedContext['admin_id'] ?? 0) === (int)$admin['id']
        && (int)($storedContext['expires_at'] ?? 0) >= time()
        ? $storedContext
        : [];
    $previousIntent = is_string($context['intent'] ?? null) ? $context['intent'] : null;
    $classification = admin_chatbot_classify($question, $previousIntent);
    if ($classification['intent'] === 'greeting') {
        unset($_SESSION['admin_chatbot_context']);
        echo json_encode([
            'intent' => 'greeting',
            'answer' => admin_chatbot_greeting_reply($classification['language']),
            'table' => ['columns' => [], 'rows' => [], 'truncated' => false],
            'link' => null,
            'confidence' => $classification['confidence'],
            'follow_up' => false,
        ], JSON_THROW_ON_ERROR);
        exit;
    }
    if ($classification['intent'] === 'unknown') {
        unset($_SESSION['admin_chatbot_context']);
        $candidates = $classification['candidates'] ?? [];
        if ($candidates) {
            $clarification = ' I detected two possible topics: ' . implode(' or ', array_map(
                static fn(string $candidate): string => str_replace('_', ' ', $candidate),
                $candidates
            )) . '.';
            $unknownAnswer = admin_chatbot_language_text(
                $classification['language'],
                'I detected more than one system topic. Which one should I check?',
                'May higit sa isang system topic sa tanong mo. Alin ang gusto mong ipasuri?',
                'May higit sa isang system topic sa tanong mo. Alin ang gusto mong ipacheck?'
            ) . $clarification;
        } else {
            $unknownAnswer = admin_chatbot_language_text(
                $classification['language'],
                "I can only help with Angelina's Dormitory system. Ask me about billing, payments, rooms, deposits, utilities, maintenance, move-outs, inquiries, reports, or Admin workflows.",
                "Tungkol lamang sa Angelina's Dormitory system ang masasagot ko. Maaari kang magtanong tungkol sa billing, payments, rooms, deposits, utilities, maintenance, move-out, inquiries, reports, o Admin workflows.",
                "Tungkol lang sa Angelina's Dormitory system ang masasagot ko. Magtanong tungkol sa billing, payments, rooms, deposits, utilities, maintenance, move-out, inquiries, reports, o Admin workflows."
            );
        }
        http_response_code(200);
        echo json_encode([
            'intent' => 'unknown',
            'answer' => $unknownAnswer,
            'table' => ['columns' => [], 'rows' => [], 'truncated' => false],
            'link' => null,
            'confidence' => $classification['confidence'],
            'follow_up' => false,
        ], JSON_THROW_ON_ERROR);
        exit;
    }

    try {
        $answer = admin_chatbot_answer($question, $classification, $context);
    } catch (PDOException $error) {
        error_log('Admin chatbot database query failed: ' . $error->getCode());
        http_response_code(500);
        echo json_encode(['error' => 'The assistant could not retrieve system records. Try again or open the related module.'], JSON_THROW_ON_ERROR);
        exit;
    } catch (JsonException $error) {
        error_log('Admin chatbot stored data could not be decoded.');
        http_response_code(500);
        echo json_encode(['error' => 'The assistant could not read a saved system record. Contact an Admin if the issue continues.'], JSON_THROW_ON_ERROR);
        exit;
    } catch (RuntimeException $error) {
        http_response_code(422);
        echo json_encode(['error' => $error->getMessage()], JSON_THROW_ON_ERROR);
        exit;
    }
    $nextContext = $answer['context'] ?? [];
    if ($nextContext) {
        $_SESSION['admin_chatbot_context'] = [
            'admin_id' => (int)$admin['id'],
            'intent' => $answer['intent'],
            'period' => $nextContext['period'] ?? null,
            'room' => $nextContext['room'] ?? null,
            'expires_at' => time() + 1200,
        ];
    } else {
        unset($_SESSION['admin_chatbot_context']);
    }
    unset($answer['context']);
    echo json_encode($answer, JSON_THROW_ON_ERROR);
    exit;
}

function admin_chatbot_widget(): void {
    $questions = [
        'Who is assigned to Room A1?',
        'Which statements are fully paid?',
        'Show unpaid bills by room.',
        'Which tenants have not been billed this month?',
        'Who has an overdue balance?',
        'Are there pending payments that need verification?',
        'How much have we collected this month?',
        'Which beds are available?',
    ];
    ?>
    <div class="admin-chatbot" data-admin-chatbot>
        <button class="admin-chatbot-launcher primary" type="button" data-admin-chat-open aria-expanded="false" aria-controls="admin-chat-panel">
            <img src="assets/system-logo.png" alt="">
            <span>Ask Admin Assistant</span>
        </button>
        <section class="admin-chatbot-panel" id="admin-chat-panel" data-admin-chat-panel role="dialog" aria-labelledby="admin-chat-title" aria-hidden="true" inert hidden>
            <header class="admin-chatbot-header">
                <img src="assets/system-logo.png" alt="">
                <div>
                    <h2 id="admin-chat-title">Angelina’s Admin Assistant</h2>
                    <p>                    <span class="admin-chatbot-status-dot" aria-hidden="true"></span> Ready to help with system records</p>
                </div>
                    <button class="admin-chatbot-icon-button" type="button" data-admin-chat-clear aria-label="Clear conversation">Clear</button>
                <button class="admin-chatbot-icon-button" type="button" data-admin-chat-minimize aria-label="Minimize assistant">−</button>
                <button class="admin-chatbot-icon-button" type="button" data-admin-chat-close aria-label="Close assistant">×</button>
            </header>
            <div class="admin-chatbot-messages" data-admin-chat-messages role="log" aria-live="polite" aria-relevant="additions text">
                <article class="admin-chatbot-message assistant" data-admin-chat-welcome>
                    <p>Ask me about billing, collections, rooms, payments, deposits, utilities, and other admin workflows. I only report records available in this system.</p>
                </article>
            </div>
            <div class="admin-chatbot-suggestions" data-admin-chat-suggestions aria-label="Suggested questions">
                <?php foreach ($questions as $question): ?>
                    <button type="button" data-admin-chat-suggestion="<?=e($question)?>"><?=e($question)?></button>
                <?php endforeach; ?>
            </div>
            <form class="admin-chatbot-form" data-admin-chat-form data-csrf="<?=e(token())?>">
                <label class="admin-chatbot-visually-hidden" for="admin-chat-question">Ask a question</label>
                <input id="admin-chat-question" name="question" maxlength="500" required autocomplete="off" placeholder="Ask a question about the system…">
                <button class="primary" type="submit" aria-label="Send question">Send</button>
            </form>
            <p class="admin-chatbot-error" data-admin-chat-error role="status" aria-live="polite" hidden></p>
        </section>
    </div>
    <?php
}
