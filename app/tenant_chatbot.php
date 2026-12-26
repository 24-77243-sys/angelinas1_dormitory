<?php
require_once __DIR__ . '/chatbot_nlp.php';

function tenant_chatbot_training_examples(): array {
    return [
        ['billing', 'How much is my monthly bill?'],
        ['billing', 'How much do I still owe on my bill?'],
        ['billing', 'What is my current outstanding balance?'],
        ['billing', 'What is my balance?'],
        ['billing', 'Do I still owe money?'],
        ['billing', 'How much is left to pay on my statement?'],
        ['billing', 'Magkano ang monthly bill ko?'],
        ['billing', 'Magkano pa balance ko?'],
        ['billing', 'Magkano pa ang utang ko?'],
        ['billing', 'May utang pa ba ako?'],
        ['billing', 'How much pa ang due ko this month?'],

        ['payment_status', 'Is my bill paid in full?'],
        ['payment_status', 'Have you confirmed my payment?'],
        ['payment_status', 'What is the status of my payment?'],
        ['payment_status', 'Bayad na ba ako?'],
        ['payment_status', 'Confirmed na ba ang payment ko?'],
        ['payment_status', 'Settled na ba ang payment ko?'],
        ['payment_status', 'Na-verify na ba yung GCash payment ko?'],
        ['payment_status', 'Is my payment confirmed?'],
        ['payment_status', 'Has my payment been verified by staff?'],
        ['payment_status', 'Did the office receive and confirm my payment?'],
        ['payment_status', 'Is my bill already paid?'],
        ['payment_status', 'Is my account fully paid?'],
        ['payment_status', 'Bayad na ba ang bill ko?'],
        ['payment_status', 'Paid na ba ako?'],
        ['payment_status', 'Kumpirmado na ba ang bayad ko?'],
        ['payment_status', 'Na-confirm na ba ng staff yung bayad ko?'],
        ['payment_status', 'Nareceive na ba ang payment ko?'],

        ['payment', 'How can I pay my bill?'],
        ['payment', 'Where can I record my payment?'],
        ['payment', 'What payment methods can I use?'],
        ['payment', 'How do I submit my GCash payment proof?'],
        ['payment', 'Paano ako magbabayad ng bill?'],
        ['payment', 'Saan ako magbabayad ng rent?'],
        ['payment', 'Paano mag-submit ng GCash proof?'],
        ['payment', 'How do I magbayad ng rent?'],
        ['payment', 'How can I pay?'],
        ['payment', 'Paano magbayad?'],
        ['payment', 'Can I make a payment in the tenant portal?'],
        ['payment', 'Saan ako mag-submit ng payment details?'],
        ['payment', 'Where can I pay?'],
        ['payment', 'Where do I record my payment?'],
        ['payment', 'Where do I submit payment details?'],
        ['payment', 'Saan ako magbabayad?'],
        ['payment', 'Saan ko ire-record ang bayad?'],
        ['payment', 'Saan ko isusumite ang payment details?'],

        ['payment_qr', 'How do I pay using the official GCash QR?'],
        ['payment_qr', 'Where can I find the payment QR code?'],
        ['payment_qr', 'Can I scan the QR to pay my rent?'],
        ['payment_qr', 'Paano magbayad gamit ang GCash QR?'],
        ['payment_qr', 'Saan makikita yung QR pangbayad?'],
        ['payment_qr', 'How do I scan the dorm payment QR?'],

        ['tenant_qr', 'How do I scan my tenant QR code in the portal?'],
        ['tenant_qr', 'What does the tenant QR scanner show?'],
        ['tenant_qr', 'Can I scan another tenant QR code?'],
        ['tenant_qr', 'Paano gamitin ang QR scanner sa tenant portal?'],
        ['tenant_qr', 'Ano ang makikita kapag scan ko yung tenant QR?'],
        ['tenant_qr', 'Can I scan another tenant’s QR?'],

        ['room_assignment', 'What room am I assigned to?'],
        ['room_assignment', 'Which room and bed are assigned to me?'],
        ['room_assignment', 'Where is my room assignment?'],
        ['room_assignment', 'Anong room ang assigned sa akin?'],
        ['room_assignment', 'Saang kwarto ako nakatalaga?'],
        ['room_assignment', 'Anong kama ko?'],
        ['room_assignment', 'Saan ako naka-assign na room?'],
        ['room_assignment', 'Can I ask to change my room assignment?'],
        ['room_assignment', 'Puwede bang magpalit ng assigned room?'],

        ['bed_availability', 'Are there any available beds?'],
        ['bed_availability', 'Is there an available bed in the dormitory?'],
        ['bed_availability', 'Are any rooms or beds vacant?'],
        ['bed_availability', 'May available bed pa ba?'],
        ['bed_availability', 'May bakanteng kama ba?'],
        ['bed_availability', 'May bakante pang room?'],
        ['bed_availability', 'May bakanteng bed sa dorm?'],
        ['bed_availability', 'Which beds are available right now?'],

        ['utilities', 'How much are my water and electricity charges?'],
        ['utilities', 'What is my utility bill for this month?'],
        ['utilities', 'How much electricity and water was billed to me?'],
        ['utilities', 'Magkano ang tubig at kuryente sa bill ko?'],
        ['utilities', 'Magkano utility charges ko ngayong buwan?'],
        ['utilities', 'How much yung water and electricity charges ko?'],
        ['utilities', 'Can I see my water and power bill?'],

        ['deposit', 'Can I get my deposit back?'],
        ['deposit', 'How is my deposit applied when moving out?'],
        ['deposit', 'Will I receive a cash refund for my security deposit?'],
        ['deposit', 'Mababalik ba ang deposit ko?'],
        ['deposit', 'Paano ginagamit ang deposit kapag aalis na ako?'],
        ['deposit', 'Saan ibabawas ang deposit ko pag move out?'],
        ['deposit', 'May makukuha ba akong refund sa deposit?'],

        ['move_out', 'How do I request to move out of the dorm?'],
        ['move_out', 'What is the move out process?'],
        ['move_out', 'What should I do if I want to move out?'],
        ['move_out', 'How can I leave the dormitory?'],
        ['move_out', 'What happens when I move out?'],
        ['move_out', 'Paano ako mag-move out?'],
        ['move_out', 'Ano ang process kapag aalis na ako?'],
        ['move_out', 'Paano kapag lilipat na ako?'],
        ['move_out', 'Paano mangyayari pag nag move out ako?'],
        ['move_out', 'What happens kung mag move out ako?'],

        ['move_out_status', 'What is the status of my move out request?'],
        ['move_out_status', 'Has my departure request been approved?'],
        ['move_out_status', 'May update ba sa move-out request ko?'],
        ['move_out_status', 'Approved na ba yung request ko na umalis?'],
        ['move_out_status', 'Can I check my move out request status?'],

        ['move_in', 'How do I move in and get a room?'],
        ['move_in', 'How can I register as a new tenant?'],
        ['move_in', 'How do I register as a new tenant?'],
        ['move_in', 'What do I do before moving into the dorm?'],
        ['move_in', 'Paano mag-register bilang bagong tenant?'],
        ['move_in', 'Paano mag-register para magkaroon ng room sa dorm?'],
        ['move_in', 'Paano ako magkakaroon ng room at bed assignment?'],
        ['move_in', 'What is the move-in process dito sa dorm?'],

        ['maintenance', 'How do I submit a maintenance request?'],
        ['maintenance', 'How can I report a repair in my room?'],
        ['maintenance', 'Where do I ask for a room repair?'],
        ['maintenance', 'Paano mag-submit ng maintenance request?'],
        ['maintenance', 'Saan magrereport ng sira sa kwarto?'],
        ['maintenance', 'Paano mag-request ng repair sa room ko?'],
        ['maintenance', 'Can I report a broken fixture in my room?'],

        ['support', 'How can I contact the dormitory office?'],
        ['support', 'Where can I send an inquiry or ask for help?'],
        ['support', 'How do I send a question to the office?'],
        ['support', 'Paano magpadala ng inquiry sa opisina?'],
        ['support', 'Saan ako hihingi ng tulong tungkol sa account ko?'],
        ['support', 'How do I contact support sa portal?'],

        ['announcements', 'Where can I read dorm announcements?'],
        ['announcements', 'Are there any notices on the notice board?'],
        ['announcements', 'Where can I see announcements from the dorm?'],
        ['announcements', 'Saan makikita ang mga announcement?'],
        ['announcements', 'May bagong notice ba sa dormitory?'],
        ['announcements', 'Nasaan yung notice board sa portal?'],
        ['announcements', 'Show the latest dorm announcements.'],
        ['announcements', 'What is the latest notice from the office?'],
        ['announcements', 'May announcement ba sa notice board?'],
        ['announcements', 'Ipakita ang latest announcement.'],
        ['announcements', 'Ano ang bagong anunsyo ng dorm?'],

        ['profile', 'How do I update my profile or contact details?'],
        ['profile', 'Where can I change my phone number or email?'],
        ['profile', 'How can I change my password?'],
        ['profile', 'Paano baguhin ang contact details ko?'],
        ['profile', 'Saan ko i-update ang profile ko?'],
        ['profile', 'Paano magpalit ng password sa account?'],

        ['rules', 'Where can I read the dormitory rules?'],
        ['rules', 'What are the dorm house rules?'],
        ['rules', 'Do you have written dorm policies?'],
        ['rules', 'Ano ang mga patakaran sa dormitory?'],
        ['rules', 'Saan mababasa ang house rules ng dorm?'],
        ['rules', 'May rules ba tungkol sa curfew?'],

        ['role_help', 'What can the staff do in this system?'],
        ['role_help', 'What does the administrator manage?'],
        ['role_help', 'Can tenants edit room assignments or billing settings?'],
        ['role_help', 'Ano ang trabaho ng staff sa portal?'],
        ['role_help', 'Anong functions ang admin lang ang puwedeng gumawa?'],
        ['role_help', 'Can staff change room settings?'],

        ['portal_overview', 'What can I do in the tenant portal?'],
        ['portal_overview', 'What features are available to tenants?'],
        ['portal_overview', 'What modules can I access as a tenant?'],
        ['portal_overview', 'Ano ang puwede kong gawin sa tenant portal?'],
        ['portal_overview', 'Anong features meron sa portal ko?'],
        ['portal_overview', 'What can I do with this website?'],

        ['owner_info', 'Who owns this dormitory?'],
        ['owner_info', 'Who is the owner of Angelina’s Dormitory?'],
        ['owner_info', 'Who is the dormitory proprietor?'],
        ['owner_info', 'Sino may-ari ng dorm?'],
        ['owner_info', 'Sino ang may ari ng Angelina’s Dormitory?'],
        ['owner_info', 'Sino ang owner ng dormitory?'],
        ['owner_info', 'Who owns the dorm?'],

        ['billing_period', 'Was my November 2026 bill generated?'],
        ['billing_period', 'Was my bill for December generated?'],
        ['billing_period', 'Does my account have a statement for December 2026?'],
        ['billing_period', 'Has my bill for this month been created?'],
        ['billing_period', 'May bill na ba ako para sa Disyembre 2026?'],
        ['billing_period', 'Na-generate na ba ang statement ko para sa Nobyembre 2026?'],
        ['billing_period', 'May statement na ba ako ngayong buwan?'],

        ['billing_breakdown', 'Why is my bill this amount?'],
        ['billing_breakdown', 'Why was my bill this amount?'],
        ['billing_breakdown', 'Can you explain the charges on my statement?'],
        ['billing_breakdown', 'Show me the breakdown of my bill.'],
        ['billing_breakdown', 'Bakit ganito ang total ng bill ko?'],
        ['billing_breakdown', 'Ano ang breakdown ng statement ko?'],
        ['billing_breakdown', 'Paki-explain ang mga charge sa bill ko.'],

        ['payment_history', 'Show my payment history.'],
        ['payment_history', 'What payments have I made?'],
        ['payment_history', 'List my confirmed payments.'],
        ['payment_history', 'Ano ang history ng mga bayad ko?'],
        ['payment_history', 'Anong mga payment ang na-record sa account ko?'],
        ['payment_history', 'Ilista ang mga kumpirmadong bayad ko.'],
        ['payment_history', 'List my confirmed payments.'],
        ['payment_history', 'Show all confirmed payments on my account.'],
        ['payment_history', 'Which payments were confirmed?'],
        ['payment_history', 'Ilista ang mga confirmed payments ko.'],
        ['payment_history', 'Paano makita ang payment history ko?'],

        ['room_occupancy', 'How many people share my room?'],
        ['room_occupancy', 'How many beds are occupied in my room?'],
        ['room_occupancy', 'How many roommates do I have?'],
        ['room_occupancy', 'Ilan ang kasama ko sa kuwarto?'],
        ['room_occupancy', 'Ilang kama ang occupied sa room ko?'],
        ['room_occupancy', 'Ilan ang ibang tenant sa kuwarto ko?'],

        ['maintenance_status', 'What is the status of my maintenance request?'],
        ['maintenance_status', 'Has my repair request been resolved?'],
        ['maintenance_status', 'Show my maintenance request updates.'],
        ['maintenance_status', 'Ano na ang status ng repair request ko?'],
        ['maintenance_status', 'Naayos na ba ang maintenance request ko?'],
        ['maintenance_status', 'May update ba sa request ko sa repair?'],

        ['inquiry_status', 'What is the status of my inquiry?'],
        ['inquiry_status', 'Did the office reply to my inquiry?'],
        ['inquiry_status', 'Show my help requests.'],
        ['inquiry_status', 'Ano na ang status ng inquiry ko?'],
        ['inquiry_status', 'May reply na ba sa tanong ko sa opisina?'],
        ['inquiry_status', 'Ipakita ang mga inquiry ko.'],
    ];
}

function tenant_chatbot_stop_words(): array {
    return array_fill_keys([
        'a', 'an', 'am', 'and', 'ang', 'are', 'ba', 'can', 'do', 'does', 'for',
        'i', 'if', 'in', 'is', 'ko', 'mo', 'my', 'na', 'nag', 'ng', 'of', 'pa',
        'pag', 'kapag', 'sa', 'the', 'to', 'what', 'when', 'where', 'which',
        'yung', 'ako', 'akin', 'kami', 'kayo', 'this', 'that', 'me', 'our',
        'please', 'you',
        'dorm', 'dormitory', 'angelina', 'angelinas',
    ], true);
}

function tenant_chatbot_normalize(string $text, bool $canonicalize = true): string {
    $text = strtolower($text);
    $monthNames = [
        1 => 'january', 2 => 'february', 3 => 'march', 4 => 'april',
        5 => 'may', 6 => 'june', 7 => 'july', 8 => 'august',
        9 => 'september', 10 => 'october', 11 => 'november', 12 => 'december',
    ];
    $text = preg_replace_callback(
        '/\b20[0-9]{2}-(0?[1-9]|1[0-2])\b/',
        static fn(array $matches): string => ' ' . $monthNames[(int)$matches[1]] . ' ',
        $text
    ) ?? $text;
    $text = strtr($text, [
        'á' => 'a', 'à' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e',
        'ë' => 'e', 'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'ó' => 'o',
        'ò' => 'o', 'ö' => 'o', 'ú' => 'u', 'ù' => 'u', 'ü' => 'u',
        'ñ' => 'n',
    ]);
    $text = preg_replace('/[^a-z0-9]+/', ' ', $text) ?? '';
    $text = preg_replace('/\s+/', ' ', trim($text)) ?? '';

    if (!$canonicalize) {
        return $text;
    }

    $text = preg_replace('/\b(?:move[\s-]*out|moving[\s-]+out)\b/u', ' moveout ', $text) ?? '';
    $text = preg_replace('/\b(?:move|moving)[\s-]+in(?:to)?\b/u', ' movein ', $text) ?? '';
    $text = preg_replace('/\bmay[\s-]+ari\b/u', ' owner ', $text) ?? '';
    $text = preg_replace('/\b(?:bayad na|paid in full|fully paid|fully settled|settled na|payment status)\b/u', ' paidstatus ', $text) ?? '';
    $text = preg_replace('/\b(?:what can i do|what can i access|what features|what modules|ano ang puwede kong gawin)\b/u', ' portalfeature ', $text) ?? '';
    $text = preg_replace('/\b(?:where can i|where do i|where should i) (?:pay|record|submit)\b/u', ' paymentlocation ', $text) ?? '';
    $text = preg_replace('/\b(?:saan ako|saan ko) (?:magbayad|magbabayad|irecord|isumite)\b/u', ' paymentlocation ', $text) ?? '';
    $text = preg_replace('/\s+/', ' ', trim($text)) ?? '';
    $aliases = [
        'aalis' => 'moveout', 'alis' => 'moveout', 'depart' => 'moveout',
        'departure' => 'moveout', 'leaving' => 'moveout', 'leave' => 'moveout',
        'movein' => 'movein',
        'lilipat' => 'moveout', 'lumipat' => 'moveout', 'umalis' => 'moveout',
        'owner' => 'owner', 'owners' => 'owner', 'owns' => 'owner', 'own' => 'owner',
        'landlord' => 'owner', 'proprietor' => 'owner',
        'bayadna' => 'paidstatus', 'paid' => 'paidstatus', 'settled' => 'paidstatus',
        'paymentstatus' => 'paidstatus', 'verify' => 'verify', 'verified' => 'verify',
        'confirmed' => 'paidstatus', 'confirm' => 'paidstatus',
        'utang' => 'balance', 'owe' => 'balance', 'owed' => 'balance',
        'babayaran' => 'bayad', 'magbabayad' => 'bayad', 'magbayad' => 'bayad',
        'nagbayad' => 'bayad', 'binayaran' => 'bayad',
        'kwarto' => 'room', 'kuwarto' => 'room',
        'mababalik' => 'balik', 'ibabalik' => 'balik', 'babalik' => 'balik',
        'refunds' => 'refund', 'refunded' => 'refund', 'refundable' => 'refund',
        'payments' => 'payment', 'bills' => 'bill', 'beds' => 'bed',
        'utilities' => 'utility', 'electric' => 'electricity', 'power' => 'electricity',
        'maintenance' => 'maintenance', 'repairs' => 'repair',
        'announcements' => 'announcement', 'notices' => 'notice',
        'profiles' => 'profile', 'policies' => 'policy', 'rules' => 'rule',
    ];
    $tokens = explode(' ', $text);
    foreach ($tokens as &$token) {
        $token = $aliases[$token] ?? $token;
    }
    unset($token);
    return implode(' ', $tokens);
}

function tenant_chatbot_tokens(string $text): array {
    $normalized = tenant_chatbot_normalize($text);
    if ($normalized === '') {
        return [];
    }

    $stopWords = tenant_chatbot_stop_words();
    $tokens = [];
    $aliases = [
        'fully' => 'fully', 'fullypaid' => 'paidstatus', 'fullysettled' => 'paidstatus',
        'moveout' => 'moveout', 'mag' => '',
    ];
    foreach (explode(' ', $normalized) as $token) {
        $token = $aliases[$token] ?? $token;
        if ($token !== '' && strlen($token) > 1 && !ctype_digit($token) && !isset($stopWords[$token])) {
            $tokens[] = $token;
        }
    }

    return $tokens;
}

function tenant_chatbot_features(array $tokens): array {
    $features = [];
    foreach ($tokens as $index => $token) {
        $features[] = 'w:' . $token;
        if (isset($tokens[$index + 1])) {
            $features[] = 'p:' . $token . '_' . $tokens[$index + 1];
        }
    }

    return $features;
}

function tenant_chatbot_model(): array {
    static $model = null;
    if ($model !== null) {
        return $model;
    }

    $model = chatbot_naive_bayes_model(
        tenant_chatbot_training_examples(),
        'tenant_chatbot_tokens',
        'tenant_chatbot_features'
    );
    return $model;
}

function tenant_chatbot_correct_token(string $token, array $model): string {
    if ($token === '' || strlen($token) < 4 || isset($model['word_intents'][$token])) {
        return $token;
    }

    $best = $token;
    $bestDistance = PHP_INT_MAX;
    $tied = false;
    foreach ($model['word_intents'] as $candidate => $_) {
        if (abs(strlen($candidate) - strlen($token)) > 1) {
            continue;
        }
        $distance = levenshtein($token, $candidate);
        if ($distance < $bestDistance) {
            $best = $candidate;
            $bestDistance = $distance;
            $tied = false;
        } elseif ($distance === $bestDistance) {
            $tied = true;
        }
    }

    return $bestDistance === 1 && !$tied ? $best : $token;
}

function tenant_chatbot_language(string $question): string {
    $tokens = explode(' ', tenant_chatbot_normalize($question, false));
    $filipinoWords = array_fill_keys([
        'ang', 'ako', 'akin', 'alis', 'ba', 'balik', 'bayad', 'bakit', 'bukas',
        'kama', 'ko', 'magkano', 'may', 'mo', 'na', 'ng', 'paano', 'pa', 'pag',
        'saan', 'sa', 'sino', 'wala', 'yung', 'ari', 'lilipat', 'umalis',
        'utang', 'ano', 'kuryente', 'tubig', 'para', 'bagong',
    ], true);
    $englishWords = array_fill_keys([
        'am', 'are', 'available', 'back', 'bill', 'can', 'deposit', 'do', 'how',
        'is', 'my', 'much',         'payment', 'pay', 'room', 'what', 'where', 'which', 'utility', 'utilities',
        'bed', 'beds', 'assigned', 'move', 'moving', 'out', 'owner', 'owns',
        'who', 'maintenance', 'request', 'water', 'electricity', 'profile',
        'tenant', 'portal', 'scanner', 'qr', 'gcash', 'charges', 'statement', 'rent',
    ], true);
    $filipino = 0;
    $english = 0;
    foreach ($tokens as $token) {
        if (isset($filipinoWords[$token])) {
            $filipino++;
        }
        if (isset($englishWords[$token])) {
            $english++;
        }
    }

    if ($filipino > 0 && $english > 0) {
        return 'taglish';
    }
    return $filipino > $english ? 'filipino' : 'english';
}

function tenant_chatbot_is_follow_up(string $question): bool {
    return (bool)preg_match(
        '/\b(?:what about|how about|and then|what next|paano naman|ano naman|paano yun|paano iyon|how does that|does that|what does that|it|that|ito|iyon|yun|ganun)\b/u',
        tenant_chatbot_normalize($question, false)
    );
}

function tenant_chatbot_compound_intents(string $question): array {
    $parts = preg_split(
        '/\b(?:and|or|also|plus)\b|[,;]/u',
        tenant_chatbot_normalize($question, false)
    ) ?: [];
    $intents = [];
    foreach ($parts as $part) {
        if (tenant_chatbot_tokens($part) === []) {
            continue;
        }
        $classification = tenant_chatbot_classify(trim($part), null, false);
        if ($classification['intent'] !== 'unknown') {
            $intents[$classification['intent']] = true;
        } elseif (!empty($classification['ambiguous'])) {
            foreach ($classification['candidates'] as $candidate) {
                $intents[$candidate] = true;
            }
        }
    }

    return array_slice(array_keys($intents), 0, 2);
}

function tenant_chatbot_classify(
    string $question,
    ?string $previousIntent = null,
    bool $detectCompound = true
): array {
    $model = tenant_chatbot_model();
    $compoundIntents = $detectCompound ? tenant_chatbot_compound_intents($question) : [];
    if (count($compoundIntents) === 2) {
        return [
            'intent' => 'unknown',
            'confidence' => 0.0,
            'margin' => 0.0,
            'language' => tenant_chatbot_language($question),
            'ambiguous' => true,
            'follow_up' => false,
            'candidates' => $compoundIntents,
        ];
    }
    $tokens = tenant_chatbot_tokens($question);
    $tokens = array_map(fn(string $token): string => tenant_chatbot_correct_token($token, $model), $tokens);
    $features = tenant_chatbot_features($tokens);
    $prediction = chatbot_naive_bayes_predict($model, $features);
    $scores = $prediction['scores'];
    $rankedIntents = $prediction['ranked_intents'];
    $intent = (string)($rankedIntents[0] ?? 'unknown');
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
    $minimumConfidence = $hasExclusiveEvidence ? 0.20 : 0.42;
    $minimumMargin = $hasExclusiveEvidence ? 0.04 : 0.08;
    $ambiguous = $knownTokens > 0 && $confidence >= 0.15 && $margin < $minimumMargin;
    if (!$features || $knownTokens === 0 || $confidence < $minimumConfidence || $margin < $minimumMargin) {
        $intent = 'unknown';
    }
    $followUp = false;
    if (
        $intent === 'unknown'
        && $previousIntent !== null
        && isset($model['documents'][$previousIntent])
        && tenant_chatbot_is_follow_up($question)
    ) {
        $intent = $previousIntent;
        $followUp = true;
    }

    return [
        'intent' => $intent,
        'confidence' => $confidence,
        'margin' => $margin,
        'language' => tenant_chatbot_language($question),
        'ambiguous' => $ambiguous,
        'follow_up' => $followUp,
        'candidates' => $ambiguous ? array_slice($rankedIntents, 0, 2) : [],
    ];
}

function tenant_chatbot_format_answer(string $intent, string $language, array $data): array {
    $data += [
        'bill' => null,
        'period' => '',
        'balance' => '',
        'total' => '',
        'paid' => '',
        'due_date' => '',
        'room' => null,
        'bed' => '',
        'beds' => [],
        'deposit_status' => '',
        'payment_status' => '',
        'utility_answer' => '',
        'move_out_status' => '',
        'period_answer' => '',
        'breakdown_answer' => '',
        'payment_history_answer' => '',
        'room_occupancy_answer' => '',
        'maintenance_status_answer' => '',
        'inquiry_status_answer' => '',
        'announcement_answer' => '',
        'candidates' => [],
        'ambiguous' => false,
    ];
    $hasBill = !empty($data['bill']);
    $answers = [
        'billing' => [
            'english' => $hasBill
                ? 'Your latest statement (' . $data['period'] . ') has ' . $data['balance'] . ' remaining. Total bill: ' . $data['total'] . '; confirmed payments: ' . $data['paid'] . '; due date: ' . $data['due_date'] . '.'
                : 'There is no current statement on your account yet. Check again after the office prepares your bill.',
            'filipino' => $hasBill
                ? 'Ang pinakahuling statement mo (' . $data['period'] . ') ay may natitirang balanse na ' . $data['balance'] . '. Kabuuang bill: ' . $data['total'] . '; kumpirmadong bayad: ' . $data['paid'] . '; due date: ' . $data['due_date'] . '.'
                : 'Wala ka pang kasalukuyang statement. Tingnan ulit kapag naihanda na ng opisina ang bill mo.',
            'taglish' => $hasBill
                ? 'Yung latest statement mo (' . $data['period'] . ') ay may remaining balance na ' . $data['balance'] . '. Total bill: ' . $data['total'] . '; confirmed payments: ' . $data['paid'] . '; due date: ' . $data['due_date'] . '.'
                : 'Wala ka pang current statement. Check ulit kapag naihanda na ng office ang bill mo.',
        ],
        'billing_period' => [
            'english' => $data['period_answer'],
            'filipino' => $data['period_answer'],
            'taglish' => $data['period_answer'],
        ],
        'billing_breakdown' => [
            'english' => $data['breakdown_answer'],
            'filipino' => $data['breakdown_answer'],
            'taglish' => $data['breakdown_answer'],
        ],
        'payment_status' => [
            'english' => $data['payment_status'],
            'filipino' => $data['payment_status'],
            'taglish' => $data['payment_status'],
        ],
        'payment_history' => [
            'english' => $data['payment_history_answer'],
            'filipino' => $data['payment_history_answer'],
            'taglish' => $data['payment_history_answer'],
        ],
        'payment' => [
            'english' => 'Open Make a Payment and choose GCash or cash. For GCash, use the official account/QR details shown there, then submit the amount, payer, date, reference number, and optional proof for staff verification. For cash, submit a request during office hours while acceptance is open. A balance changes only after staff confirms receiving the funds.',
            'filipino' => 'Buksan ang Make a Payment at piliin ang GCash o cash. Para sa GCash, gamitin ang opisyal na account/QR details na ipinapakita roon, saka isumite ang halaga, payer, petsa, reference number, at optional na proof para ma-verify ng staff. Para sa cash, magsumite ng request habang office hours at tumatanggap pa ang staff. Magbabago lang ang balance kapag kinumpirma nilang natanggap ang bayad.',
            'taglish' => 'Buksan ang Make a Payment at piliin ang GCash o cash. Gamitin ang official account/QR details; pagkatapos, i-submit ang amount, payer, date, reference, at optional proof for verification. Para sa cash, mag-request during office hours kapag open ang acceptance. Magbabago lang ang balance kapag confirmed na natanggap ng staff ang funds.',
        ],
        'payment_qr' => [
            'english' => 'On Make a Payment, choose the GCash/QR option and use the official payment QR shown there in GCash. The portal does not transfer money or verify a scan. After paying, submit your payment details and reference for staff verification; the balance changes only after approval.',
            'filipino' => 'Sa Make a Payment, piliin ang GCash/QR at gamitin sa GCash ang opisyal na payment QR na ipinapakita roon. Hindi naglilipat ng pera o nagve-verify ng bayad ang portal dahil lang na-scan ang QR. Pagkatapos magbayad, isumite ang detalye at reference para ma-verify ng staff; saka lang magbabago ang balance kapag naaprubahan.',
            'taglish' => 'Sa Make a Payment, piliin ang GCash/QR at gamitin sa GCash yung official payment QR na ipinapakita. Hindi payment confirmation ang pag-scan. Pagkatapos magbayad, i-submit ang details at reference for staff verification; magbabago lang ang balance kapag approved.',
        ],
        'tenant_qr' => [
            'english' => 'Open QR Code Scanner in the Tenant Portal and scan only your own active tenant QR. It can show your room/bed, current bill, verified payments, balance, and payment history. Tenants cannot use it to look up another tenant, and scanning does not make or verify a payment.',
            'filipino' => 'Buksan ang QR Code Scanner sa Tenant Portal at i-scan ang sarili mong active tenant QR. Ipinapakita nito ang room/bed, kasalukuyang bill, kumpirmadong bayad, balance, at payment history mo. Hindi puwedeng gamitin ng tenant para tingnan ang records ng ibang tenant, at hindi nagbabayad o nagve-verify ng bayad ang pag-scan.',
            'taglish' => 'Buksan ang QR Code Scanner sa Tenant Portal at i-scan lang ang sarili mong active tenant QR. Makikita rito ang sarili mong room/bed, current bill, verified payments, balance, at history. Hindi puwedeng tingnan ang ibang tenant, at hindi payment/verification ang scan.',
        ],
        'utilities' => [
            'english' => $data['utility_answer'],
            'filipino' => $data['utility_answer'],
            'taglish' => $data['utility_answer'],
        ],
        'room_assignment' => [
            'english' => $data['room']
                ? 'You are currently assigned to Room ' . $data['room'] . ', ' . $data['bed'] . '. To request a room or bed change, contact the dormitory office; only Admin can change assignments.'
                : 'You do not currently have an active room assignment. Contact the dormitory office to ask about your assignment.',
            'filipino' => $data['room']
                ? 'Naka-assign ka ngayon sa Room ' . $data['room'] . ', ' . $data['bed'] . '. Makipag-ugnayan sa opisina kung magre-request ng palit; Admin lang ang nagbabago ng assignment.'
                : 'Wala ka pang aktibong room assignment. Makipag-ugnayan sa opisina ng dormitory para magtanong tungkol dito.',
            'taglish' => $data['room']
                ? 'Assigned ka ngayon sa Room ' . $data['room'] . ', ' . $data['bed'] . '. Contact the office kung magre-request ng change; Admin lang ang puwedeng mag-update ng assignment.'
                : 'Wala ka pang active room assignment. Makipag-ugnayan sa dormitory office para magtanong tungkol dito.',
        ],
        'bed_availability' => [
            'english' => $data['beds']
                ? count($data['beds']) . ' bed(s) are currently available: ' . implode(', ', $data['beds']) . '. Availability can change; please confirm with the dormitory office.'
                : 'There are no available beds in active rooms right now. Please confirm with the dormitory office.',
            'filipino' => $data['beds']
                ? 'May ' . count($data['beds']) . ' bakanteng kama ngayon: ' . implode(', ', $data['beds']) . '. Maaaring magbago ang availability; kumpirmahin muna sa opisina.'
                : 'Walang bakanteng kama sa mga aktibong kuwarto sa ngayon. Kumpirmahin sa opisina ng dormitory.',
            'taglish' => $data['beds']
                ? 'May ' . count($data['beds']) . ' available bed(s) ngayon: ' . implode(', ', $data['beds']) . '. Puwedeng magbago ang availability, kaya confirm muna sa office.'
                : 'Walang available na bed sa active rooms ngayon. Confirm muna sa dormitory office.',
        ],
        'room_occupancy' => [
            'english' => $data['room_occupancy_answer'],
            'filipino' => $data['room_occupancy_answer'],
            'taglish' => $data['room_occupancy_answer'],
        ],
        'deposit' => [
            'english' => $data['deposit_status'],
            'filipino' => $data['deposit_status'],
            'taglish' => $data['deposit_status'],
        ],
        'move_out' => [
            'english' => 'To move out, open a billing statement and choose Move-Out Request / Status, or open My Home > Move Out. Submit a requested date and wait for Landlady/Admin approval. You remain assigned until the approved date and Admin confirms the actual move-out. All recorded bills must be fully paid before confirmation; no separate future covered-month bill is required. The full security deposit is refunded separately and cannot pay rent or utilities. Admin records the refund date while confirming move-out, and the bed is released for reassignment. You can check the request and refund history on the Move Out page.',
            'filipino' => 'Para mag-move out, buksan ang billing statement at piliin ang Move-Out Request / Status, o pumunta sa My Home > Move Out. Magsumite ng petsa at hintayin ang approval ng Landlady/Admin. Mananatili kang assigned hanggang sa aprubadong petsa at kumpirmahin ng Admin ang aktuwal na pag-alis. Kailangang bayad ang lahat ng naitalang bill bago kumpirmahin; hindi kailangang maghintay ng hiwalay na future covered-month bill. Buong security deposit ang ibabalik nang hiwalay at hindi ito pambayad sa rent o utilities. Itatala ng Admin ang petsa ng refund sa pagkumpirma ng move-out, at magiging available muli ang bed. Makikita ang request at refund history sa Move Out page.',
            'taglish' => 'Para mag-move out, buksan ang billing statement at piliin ang Move-Out Request / Status, o pumunta sa My Home > Move Out. Mag-submit ng date at hintayin ang approval ng Landlady/Admin. Assigned ka pa rin hanggang sa approved date at Admin confirms the actual move-out. Kailangang fully paid ang lahat ng recorded bills; hindi kailangang hintayin ang hiwalay na future covered-month bill. Full security deposit ang ire-refund separately at hindi ito pambayad sa rent o utilities. Ire-record ng Admin ang refund date habang kino-confirm ang move-out, at magiging available ulit ang bed. Makikita ang request at refund history sa Move Out page.',
        ],
        'move_out_status' => [
            'english' => $data['move_out_status'],
            'filipino' => $data['move_out_status'],
            'taglish' => $data['move_out_status'],
        ],
        'move_in' => [
            'english' => 'To move in, register as a tenant or ask the dormitory office to create your tenant account. The Landlady/Admin must assign an available room and bed; self-registration alone does not reserve one. For eligible new move-ins, the system records a one-month rent advance and a separate security deposit. Ask the office to confirm your assignment and exact amount.',
            'filipino' => 'Para makalipat, mag-register bilang tenant o magtanong sa opisina tungkol sa tenant account. Kailangang italaga ng Landlady/Admin ang available na room at bed; hindi awtomatikong nagre-reserve ng kama ang registration. Para sa eligible na bagong move-in, nagtatala ang system ng one-month rent advance at hiwalay na security deposit. Kumpirmahin sa opisina ang assignment at eksaktong halaga.',
            'taglish' => 'Para mag-move in, mag-register as tenant o magtanong sa office tungkol sa account. Kailangang i-assign ng Landlady/Admin ang available na room at bed; hindi reservation ang self-registration. Para sa eligible new move-ins, nagre-record ang system ng one-month rent advance at separate security deposit. I-confirm sa office ang assignment at exact amount.',
        ],
        'maintenance' => [
            'english' => 'Open Maintenance in the Tenant Portal, enter a short title, choose Normal or Urgent priority, describe the issue, and submit. You need an active room assignment. You can check the request status and the Admin’s response on the same page.',
            'filipino' => 'Buksan ang Maintenance sa Tenant Portal, maglagay ng maikling title, piliin ang Normal o Urgent, ilarawan ang sira, at isumite. Kailangan ng active room assignment. Makikita sa parehong page ang status at tugon ng Admin.',
            'taglish' => 'Buksan ang Maintenance sa Tenant Portal, maglagay ng short title, piliin ang Normal o Urgent priority, ilarawan ang issue, at i-submit. Kailangan ng active room assignment. Makikita rin doon ang status at Admin response.',
        ],
        'maintenance_status' => [
            'english' => $data['maintenance_status_answer'],
            'filipino' => $data['maintenance_status_answer'],
            'taglish' => $data['maintenance_status_answer'],
        ],
        'inquiry_status' => [
            'english' => $data['inquiry_status_answer'],
            'filipino' => $data['inquiry_status_answer'],
            'taglish' => $data['inquiry_status_answer'],
        ],
        'support' => [
            'english' => 'Open Help & Inquiries, choose Billing, Payment, Room assignment, Deposit, or Other, then enter a subject and question and send it. Use Maintenance for room repairs. Replies appear in your inquiry and notifications.',
            'filipino' => 'Buksan ang Help & Inquiries, piliin ang Billing, Payment, Room assignment, Deposit, o Other, ilagay ang subject at tanong, at ipadala. Gamitin ang Maintenance para sa repair sa kuwarto. Lalabas ang sagot sa inquiry at notifications mo.',
            'taglish' => 'Buksan ang Help & Inquiries, piliin ang Billing, Payment, Room assignment, Deposit, o Other, tapos ilagay ang subject at question. Para sa room repair, gamitin ang Maintenance. Makikita ang reply sa inquiry at notifications mo.',
        ],
        'announcements' => [
            'english' => $data['announcement_answer'] ?: 'Open Notice Board from the Tenant Portal to read active dormitory announcements. Notices may expire or be archived.',
            'filipino' => $data['announcement_answer'] ?: 'Buksan ang Notice Board sa Tenant Portal para mabasa ang mga active na anunsyo ng dormitory. Maaaring mag-expire o i-archive ang mga notice.',
            'taglish' => $data['announcement_answer'] ?: 'Buksan ang Notice Board sa Tenant Portal para makita ang active announcements. Puwedeng mag-expire o ma-archive ang notices.',
        ],
        'profile' => [
            'english' => 'Open My Profile to update your own name, email, or contact number, view your room history, or change your password. Changes apply only to your account.',
            'filipino' => 'Buksan ang My Profile para i-update ang sarili mong pangalan, email, o contact number, tingnan ang room history, o palitan ang password. Sarili mong account lang ang mababago.',
            'taglish' => 'Buksan ang My Profile para i-update ang sarili mong name, email, contact number, tingnan ang room history, o palitan ang password. Account mo lang ang maa-update.',
        ],
        'rules' => [
            'english' => 'I cannot verify a complete house-rules or curfew list from the Tenant Portal records. Please check the Notice Board or send an inquiry to the dormitory office rather than relying on an unverified rule.',
            'filipino' => 'Wala akong ma-verify na kumpletong house rules o curfew list sa records ng Tenant Portal. Tingnan ang Notice Board o magpadala ng inquiry sa opisina sa halip na umasa sa hindi beripikadong patakaran.',
            'taglish' => 'Wala akong verified na kumpletong house-rules o curfew list sa Tenant Portal. Check ang Notice Board o mag-send ng inquiry sa office para hindi ako magbigay ng hindi kumpirmadong rule.',
        ],
        'role_help' => [
            'english' => 'Admin/Landlady manages tenant and room records, billing, deposits, settings, and move-out approvals. Staff has limited operational access for billing and payment workflows; Staff cannot change room settings. Tenant accounts can view and update only their own permitted records. I can explain these system permissions, but I cannot disclose private staff or admin account details.',
            'filipino' => 'Ang Admin/Landlady ang namamahala sa tenant at room records, billing, deposits, settings, at pag-apruba ng move-out. Limitado ang operational access ng Staff para sa billing at payments; hindi nito mababago ang room settings. Sariling pinapahintulutang records lang ang nakikita o naa-update ng tenant. Maipapaliwanag ko ang permissions pero hindi ang pribadong detalye ng admin o staff account.',
            'taglish' => 'Ang Admin/Landlady ang nagma-manage ng tenant/room records, billing, deposits, settings, at move-out approvals. Limited operational access ang Staff para sa billing/payments at hindi sila puwedeng mag-edit ng room settings. Sariling permitted records lang ang tenant. Hindi ako maglalabas ng private admin/staff account details.',
        ],
        'portal_overview' => [
            'english' => 'The Tenant Portal includes My Home, bills/statements, payments and receipts, deposits, room and bed information, the tenant QR scanner, maintenance requests, move-out requests, Help & Inquiries, announcements, notifications, and your profile. Personal account answers are limited to your own records.',
            'filipino' => 'Kasama sa Tenant Portal ang My Home, bills/statements, payments at receipts, deposits, room/bed information, tenant QR scanner, maintenance requests, move-out requests, Help & Inquiries, announcements, notifications, at profile mo. Sarili mong records lang ang gagamitin sa personal na sagot.',
            'taglish' => 'Kasama sa Tenant Portal ang My Home, bills/statements, payments/receipts, deposits, room/bed info, tenant QR scanner, maintenance, move-out, Help & Inquiries, announcements, notifications, at profile. Sarili mong records lang ang gagamitin sa personal account answers.',
        ],
        'owner_info' => [
            'english' => 'The project records and tenant-facing documentation do not provide a verified dormitory owner’s name. I will not guess from a demo account or role label. Please contact the dormitory office through Help & Inquiries.',
            'filipino' => 'Walang beripikadong pangalan ng may-ari sa project records o tenant-facing documentation. Hindi ako manghuhula batay sa demo account o role label. Makipag-ugnayan sa opisina sa Help & Inquiries.',
            'taglish' => 'Walang verified owner name sa project records o tenant-facing documentation. Hindi ako manghuhula mula sa demo account o role label. Contact ang dormitory office sa Help & Inquiries.',
        ],
        'unknown' => [
            'english' => 'I could not confidently identify the topic, so I will not guess. Could you clarify or rephrase your question?',
            'filipino' => 'Hindi ko matukoy nang may kumpiyansa ang paksa kaya hindi ako manghuhula. Maaari mo bang linawin o sabihin ulit sa ibang paraan ang tanong mo?',
            'taglish' => 'Hindi ko matukoy nang may kumpiyansa ang topic kaya hindi ako manghuhula. Puwede mo bang linawin o i-rephrase ang tanong mo?',
        ],
    ];
    $links = [
        'billing' => ['?page=billing', ['View my bills', 'Tingnan ang mga bill ko', 'View my bills']],
        'payment_status' => ['?page=payments', ['View payment status', 'Tingnan ang status ng bayad', 'View payment status']],
        'payment' => ['?page=pay', ['Open Make a Payment', 'Buksan ang Make a Payment', 'Open Make a Payment']],
        'payment_qr' => ['?page=pay', ['Open payment options', 'Buksan ang payment options', 'Open payment options']],
        'tenant_qr' => ['?page=qr_scanner', ['Open QR Code Scanner', 'Buksan ang QR Code Scanner', 'Open QR Code Scanner']],
        'room_assignment' => ['?page=profile#room-details', ['View my room', 'Tingnan ang room ko', 'View my room']],
        'bed_availability' => ['?page=support', ['Contact the office', 'Makipag-ugnayan sa opisina', 'Contact the office']],
        'utilities' => ['?page=billing', ['View my utility charges', 'Tingnan ang utility charges ko', 'View utility charges']],
        'deposit' => ['?page=deposits', ['View my deposit', 'Tingnan ang deposit ko', 'View my deposit']],
        'move_out' => ['?page=departure', ['Open Move Out', 'Buksan ang Move Out', 'Open Move Out']],
        'move_out_status' => ['?page=departure', ['View my move-out status', 'Tingnan ang move-out status', 'View move-out status']],
        'move_in' => ['?page=support', ['Contact the office', 'Makipag-ugnayan sa opisina', 'Contact the office']],
        'maintenance' => ['?page=requests', ['Open Maintenance', 'Buksan ang Maintenance', 'Open Maintenance']],
        'support' => ['?page=support', ['Open Help & Inquiries', 'Buksan ang Help & Inquiries', 'Open Help & Inquiries']],
        'announcements' => ['?page=announcements', ['Open Notice Board', 'Buksan ang Notice Board', 'Open Notice Board']],
        'profile' => ['?page=profile', ['Open My Profile', 'Buksan ang My Profile', 'Open My Profile']],
        'rules' => ['?page=support', ['Ask the dormitory office', 'Magtanong sa opisina', 'Ask the office']],
        'portal_overview' => ['?page=dashboard', ['Open My Home', 'Buksan ang My Home', 'Open My Home']],
        'owner_info' => ['?page=support', ['Contact the office', 'Makipag-ugnayan sa opisina', 'Contact the office']],
        'billing_period' => ['?page=billing', ['View my bills', 'Tingnan ang mga bill ko', 'View my bills']],
        'billing_breakdown' => ['?page=billing', ['View my statement', 'Tingnan ang statement ko', 'View my statement']],
        'payment_history' => ['?page=payments', ['View payment history', 'Tingnan ang history ng bayad', 'View payment history']],
        'room_occupancy' => ['?page=profile#room-details', ['View room details', 'Tingnan ang room details', 'View room details']],
        'maintenance_status' => ['?page=requests', ['View my requests', 'Tingnan ang requests ko', 'View my requests']],
        'inquiry_status' => ['?page=support', ['View my inquiries', 'Tingnan ang inquiries ko', 'View my inquiries']],
    ];
    if ($intent === 'unknown' && !empty($data['ambiguous']) && count($data['candidates']) === 2) {
        $labels = [
            'billing' => ['billing or balance', 'bill o balance', 'billing o balance'],
            'payment_status' => ['payment status', 'status ng bayad', 'payment status'],
            'payment' => ['how to pay', 'paraan ng pagbabayad', 'paano magbayad'],
            'payment_qr' => ['the payment QR', 'payment QR', 'payment QR'],
            'tenant_qr' => ['the tenant QR scanner', 'tenant QR scanner', 'tenant QR scanner'],
            'room_assignment' => ['your room assignment', 'room assignment mo', 'room assignment mo'],
            'bed_availability' => ['bed availability', 'bakanteng kama', 'available na kama'],
            'utilities' => ['utility charges', 'utility charges', 'utility charges'],
            'deposit' => ['your deposit', 'deposit mo', 'deposit mo'],
            'move_out' => ['the move-out process', 'proseso ng move-out', 'move-out process'],
            'move_out_status' => ['move-out request status', 'status ng move-out request', 'move-out request status'],
            'move_in' => ['the move-in process', 'proseso ng move-in', 'move-in process'],
            'maintenance' => ['maintenance', 'maintenance', 'maintenance'],
            'support' => ['Help & Inquiries', 'Help & Inquiries', 'Help & Inquiries'],
            'announcements' => ['announcements', 'announcements', 'announcements'],
            'profile' => ['your profile', 'profile mo', 'profile mo'],
            'rules' => ['dormitory rules', 'patakaran ng dorm', 'dorm rules'],
            'role_help' => ['system roles', 'roles ng system', 'system roles'],
            'portal_overview' => ['portal features', 'features ng portal', 'portal features'],
            'owner_info' => ['owner information', 'impormasyon ng may-ari', 'owner information'],
            'billing_period' => ['whether a statement exists', 'kung may statement na', 'kung may statement na'],
            'billing_breakdown' => ['the bill breakdown', 'breakdown ng bill', 'bill breakdown'],
            'payment_history' => ['payment history', 'history ng bayad', 'payment history'],
            'room_occupancy' => ['room occupancy', 'dami ng nakatira sa room', 'room occupancy'],
            'maintenance_status' => ['maintenance request status', 'status ng maintenance request', 'maintenance status'],
            'inquiry_status' => ['inquiry status', 'status ng inquiry', 'inquiry status'],
        ];
        $first = $labels[$data['candidates'][0]][array_search($language, ['english', 'filipino', 'taglish'], true)] ?? 'the first topic';
        $second = $labels[$data['candidates'][1]][array_search($language, ['english', 'filipino', 'taglish'], true)] ?? 'the second topic';
        $answer = match ($language) {
            'filipino' => 'Alin ang ibig mong itanong: ' . $first . ' o ' . $second . '?',
            'taglish' => 'Alin ang ibig mong itanong: ' . $first . ' o ' . $second . '?',
            default => 'Do you mean ' . $first . ' or ' . $second . '?',
        };
        return ['intent' => 'unknown', 'answer' => $answer, 'link' => null];
    }

    $answer = $answers[$intent][$language] ?? $answers['unknown'][$language];
    if (!isset($links[$intent])) {
        return ['intent' => $intent, 'answer' => $answer, 'link' => null];
    }

    return [
        'intent' => $intent,
        'answer' => $answer,
        'link' => [
            'href' => $links[$intent][0],
            'label' => $links[$intent][1][array_search($language, ['english', 'filipino', 'taglish'], true)],
        ],
    ];
}

function tenant_chatbot_bill_rows(array $tenant): array {
    return rows(
        "SELECT b.*,".bill_payment_sum_sql('b')." paid
         FROM billing b WHERE b.tenant_id=? AND b.carried_to IS NULL ORDER BY b.period DESC,b.id DESC",
        [(int)$tenant['tenant_id']]
    );
}

function tenant_chatbot_requested_period(string $question): array {
    if (preg_match('/\b(20\d{2})[-\/](0?[1-9]|1[0-2])\b/', $question, $match)) {
        return ['period' => sprintf('%04d-%02d', (int)$match[1], (int)$match[2])];
    }

    $normalized = tenant_chatbot_normalize($question, false);
    if (preg_match('/\b(?:this month|current month|ngayong buwan)\b/u', $normalized)) {
        return ['period' => date('Y-m')];
    }

    $months = [
        'january' => 1, 'jan' => 1, 'enero' => 1,
        'february' => 2, 'feb' => 2, 'pebrero' => 2,
        'march' => 3, 'marso' => 3,
        'april' => 4, 'apr' => 4, 'abril' => 4,
        'may' => 5, 'mayo' => 5,
        'june' => 6, 'jun' => 6, 'hunyo' => 6,
        'july' => 7, 'jul' => 7, 'hulyo' => 7,
        'august' => 8, 'aug' => 8, 'agosto' => 8,
        'september' => 9, 'sep' => 9, 'sept' => 9, 'setyembre' => 9,
        'october' => 10, 'oct' => 10, 'oktubre' => 10,
        'november' => 11, 'nov' => 11, 'nobyembre' => 11,
        'december' => 12, 'dec' => 12, 'disyembre' => 12,
    ];
    $year = null;
    if (preg_match('/\b(20\d{2})\b/', $normalized, $match)) {
        $year = (int)$match[1];
    }

    $month = null;
    $tokens = explode(' ', $normalized);
    foreach ($tokens as $index => $token) {
        if (!isset($months[$token])) {
            continue;
        }
        if (
            $token === 'may'
            && (!isset($tokens[$index + 1]) || !preg_match('/^20\d{2}$/', $tokens[$index + 1]))
        ) {
            continue;
        }
        $month = $months[$token];
        break;
    }

    if ($month !== null && $year !== null) {
        return ['period' => sprintf('%04d-%02d', $year, $month)];
    }
    if ($month !== null) {
        return ['needs_year' => true];
    }
    if ($year !== null) {
        return ['needs_month' => true, 'year' => $year];
    }
    return ['period' => null];
}

function tenant_chatbot_bill_for_period(array $tenant, string $period): ?array {
    return one(
        "SELECT b.*,c.period carried_period,".bill_payment_sum_sql('b')." paid
         FROM billing b LEFT JOIN billing c ON c.id=b.carried_to
         WHERE b.tenant_id=? AND b.period=? LIMIT 1",
        [(int)$tenant['tenant_id'], $period]
    );
}

function tenant_chatbot_format_bill_breakdown(array $bill, array $adjustments, string $language): string {
    $period = (string)$bill['period'];
    $lines = match ($language) {
        'filipino' => [
            'Rent: ' . money($bill['rent']),
            'Tubig: ' . money($bill['water']),
            'Kuryente: ' . money($bill['electricity']),
        ],
        'taglish' => [
            'Rent: ' . money($bill['rent']),
            'Water: ' . money($bill['water']),
            'Electricity: ' . money($bill['electricity']),
        ],
        default => [
            'Rent: ' . money($bill['rent']),
            'Water: ' . money($bill['water']),
            'Electricity: ' . money($bill['electricity']),
        ],
    };
    foreach ($adjustments as $adjustment) {
        $amount = money($adjustment['amount']);
        if ($adjustment['type'] === 'discount') {
            $lines[] = match ($language) {
                'filipino' => 'Discount: −' . money(abs((int)$adjustment['amount'])),
                default => 'Discount: −' . money(abs((int)$adjustment['amount'])),
            };
        } else {
            $lines[] = match ($language) {
                'filipino' => 'Ibang charge/adjustment: ' . $amount,
                default => 'Other charge/adjustment: ' . $amount,
            };
        }
    }
    if ((int)$bill['previous_balance'] > 0) {
        $lines[] = match ($language) {
            'filipino' => 'Dating balance na isinama: ' . money($bill['previous_balance']),
            default => 'Previous balance carried in: ' . money($bill['previous_balance']),
        };
    }
    $lines[] = match ($language) {
        'filipino' => 'Kabuuang bill sa statement: ' . money($bill['total_due']),
        default => 'Statement total recorded: ' . money($bill['total_due']),
    };
    $lines[] = match ($language) {
        'filipino' => 'Kumpirmadong bayad: ' . money($bill['paid']),
        default => 'Confirmed payments: ' . money($bill['paid']),
    };
    if ((int)($bill['deposit_credit'] ?? 0) > 0) {
        $lines[] = match ($language) {
            'filipino' => 'Deposit credit na nakatala: ' . money($bill['deposit_credit']),
            default => 'Deposit credit recorded: ' . money($bill['deposit_credit']),
        };
    }
    $carriedPeriod = $bill['carried_period'] ?? null;
    $lines[] = match ($language) {
        'filipino' => ($carriedPeriod ? 'Balance noong inilipat sa susunod na statement' : 'Natitirang balance')
            . ': ' . money(balance($bill)),
        default => ($carriedPeriod ? 'Balance when carried forward' : 'Remaining balance')
            . ': ' . money(balance($bill)),
    };
    $details = implode('; ', $lines);

    return match ($language) {
        'filipino' => 'Ito ang mga halagang nakatala sa statement mo para sa ' . $period . ': ' . $details . '. Ipinapakita ko ang naka-record na statement values; hindi binabago o muling kinakalkula ng assistant ang bill.'
            . ($carriedPeriod ? ' Inilipat ang natitirang balance sa statement na ' . $carriedPeriod . ' at hindi ito dapat bilangin nang hiwalay.' : ''),
        'taglish' => 'Ito ang recorded amounts sa statement mo for ' . $period . ': ' . $details . '. Naka-record na statement values ito; hindi binabago o nire-recalculate ng assistant ang bill.'
            . ($carriedPeriod ? ' Na-carry forward ang balance sa statement na ' . $carriedPeriod . '; huwag itong bilangin nang hiwalay.' : ''),
        default => 'Your recorded statement breakdown for ' . $period . ': ' . $details . '. These are the saved statement values; the assistant does not change or recalculate your bill.'
            . ($carriedPeriod ? ' Its remaining balance was carried into the ' . $carriedPeriod . ' statement and should not be counted separately.' : ''),
    };
}

function tenant_chatbot_answer(string $question, array $tenant, ?string $previousIntent = null): array {
    $classification = tenant_chatbot_classify($question, $previousIntent);
    $intent = $classification['intent'];
    $language = $classification['language'];
    $data = [];

    if ($intent === 'billing') {
        $bill = tenant_chatbot_bill_rows($tenant)[0] ?? null;
        $data = [
            'bill' => $bill,
            'period' => $bill['period'] ?? '',
            'balance' => $bill ? money(balance($bill)) : '',
            'total' => $bill ? money($bill['total_due']) : '',
            'paid' => $bill ? money($bill['paid']) : '',
            'due_date' => $bill ? date('F j, Y', strtotime($bill['due_date'])) : '',
        ];
    } elseif ($intent === 'billing_period') {
        $requested = tenant_chatbot_requested_period($question);
        if (!empty($requested['needs_year'])) {
            $data['period_answer'] = match ($language) {
                'filipino' => 'Anong taon ang tinutukoy mo? Pakisabi ang buwan at taon para ma-check ko ang statement mo.',
                'taglish' => 'Anong year ang tinutukoy mo? Pakisabi ang month at year para ma-check ko ang statement mo.',
                default => 'Which year do you mean? Please include the month and year so I can check your statement.',
            };
        } elseif (!empty($requested['needs_month'])) {
            $data['period_answer'] = match ($language) {
                'filipino' => 'Anong buwan ng ' . $requested['year'] . ' ang gusto mong i-check?',
                'taglish' => 'Which month in ' . $requested['year'] . ' do you want me to check?',
                default => 'Which month in ' . $requested['year'] . ' would you like me to check?',
            };
        } else {
            $period = $requested['period'] ?? null;
            $bill = $period
                ? tenant_chatbot_bill_for_period($tenant, $period)
                : (tenant_chatbot_bill_rows($tenant)[0] ?? null);
            $label = $period ?? ($bill['period'] ?? '');
            $data['period_answer'] = !$bill
                ? match ($language) {
                    'filipino' => $period
                        ? 'Wala akong nakikitang statement para sa ' . $period . ' sa account mo.'
                        : 'Wala pang billing statement na nakatala sa account mo.',
                    'taglish' => $period
                        ? 'Wala akong nakikitang statement para sa ' . $period . ' sa account mo.'
                        : 'Wala pang billing statement na naka-record sa account mo.',
                    default => $period
                        ? 'I do not see a billing statement for ' . $period . ' on your account.'
                        : 'There is no billing statement recorded on your account yet.',
                }
                : match ($language) {
                    'filipino' => 'May billing statement ka na para sa ' . $label . '. Tingnan ang Billing para sa detalye at status.',
                    'taglish' => 'May billing statement ka na for ' . $label . '. Tingnan ang Billing para sa details at status.',
                    default => 'A billing statement for ' . $label . ' is recorded on your account. Open Billing to see its details and status.',
                };
        }
    } elseif ($intent === 'billing_breakdown') {
        $requested = tenant_chatbot_requested_period($question);
        $bill = null;
        if (!empty($requested['needs_year'])) {
            $data['breakdown_answer'] = match ($language) {
                'filipino' => 'Anong taon ang tinutukoy mo? Pakisabi ang buwan at taon para maipakita ko ang tamang breakdown.',
                'taglish' => 'Anong year ang tinutukoy mo? Pakisabi ang month at year para maipakita ko ang tamang breakdown.',
                default => 'Which year do you mean? Please include the month and year so I can show the correct breakdown.',
            };
        } elseif (!empty($requested['needs_month'])) {
            $data['breakdown_answer'] = match ($language) {
                'filipino' => 'Anong buwan ng ' . $requested['year'] . ' ang gusto mong i-break down?',
                'taglish' => 'Which month in ' . $requested['year'] . ' do you want me to break down?',
                default => 'Which month in ' . $requested['year'] . ' would you like me to break down?',
            };
        } else {
            $bill = !empty($requested['period'])
                ? tenant_chatbot_bill_for_period($tenant, $requested['period'])
                : (tenant_chatbot_bill_rows($tenant)[0] ?? null);
            if (!$bill) {
                $period = $requested['period'] ?? null;
                $data['breakdown_answer'] = match ($language) {
                    'filipino' => $period
                        ? 'Wala akong statement para sa ' . $period . ' sa account mo.'
                        : 'Wala pang statement na maipapakita sa account mo.',
                    'taglish' => $period
                        ? 'Wala akong statement para sa ' . $period . ' sa account mo.'
                        : 'Wala pang statement na naka-record sa account mo.',
                    default => $period
                        ? 'I do not see a statement for ' . $period . ' on your account.'
                        : 'There is no statement recorded on your account yet.',
                };
            } else {
                $adjustments = rows(
                    'SELECT type,amount,reason FROM billing_adjustments WHERE billing_id=? ORDER BY id',
                    [(int)$bill['id']]
                );
                $data['breakdown_answer'] = tenant_chatbot_format_bill_breakdown($bill, $adjustments, $language);
            }
        }
    } elseif ($intent === 'payment_status') {
        $bills = tenant_chatbot_bill_rows($tenant);
        $outstanding = array_sum(array_map('balance', $bills));
        $confirmed = array_sum(array_map(static fn(array $bill): int => (int)$bill['paid'], $bills));
        $pending = (int)one(
            "SELECT COUNT(*) count FROM payment_submissions WHERE tenant_id=? AND status='pending'",
            [(int)$tenant['tenant_id']]
        )['count'];
        $cashRequestsTable = (int)one(
            "SELECT COUNT(*) count FROM information_schema.tables
             WHERE table_schema=DATABASE() AND table_name='cash_payment_requests'"
        )['count'];
        $pendingCash = $cashRequestsTable > 0
            ? (int)one(
                "SELECT COUNT(*) count FROM cash_payment_requests WHERE tenant_id=? AND status='pending'",
                [(int)$tenant['tenant_id']]
            )['count']
            : 0;
        $data['payment_status'] = match ($language) {
            'filipino' => !$bills
                ? 'Wala pang statement na nakatala sa account mo. Tingnan ang My bills o magtanong sa opisina.'
                : ($outstanding === 0
                    ? 'Ayon sa kasalukuyang records, wala kang outstanding balance sa active statements mo pagkatapos ng kumpirmadong bayad at anumang deposit credit. Kumpirmadong bayad: ' . money($confirmed) . '.'
                    : 'Hindi pa fully settled ang mga active statement mo. Natitirang outstanding balance: ' . money($outstanding) . '. Kumpirmadong bayad: ' . money($confirmed) . '.'),
            'taglish' => !$bills
                ? 'Wala pang statement na naka-record sa account mo. Check My bills o contact the office.'
                : ($outstanding === 0
                    ? 'Ayon sa current records, wala kang outstanding balance sa active statements mo pagkatapos ng confirmed payments at anumang deposit credit. Confirmed payments: ' . money($confirmed) . '.'
                    : 'Hindi pa fully settled ang active statements mo. Outstanding balance: ' . money($outstanding) . '. Confirmed payments: ' . money($confirmed) . '.'),
            default => !$bills
                ? 'There is no statement recorded on your account yet. Check My Bills or contact the office.'
                : ($outstanding === 0
                    ? 'Your current records show no outstanding balance across active statements after confirmed payments and any deposit credit. Confirmed payments: ' . money($confirmed) . '.'
                    : 'Your active statements are not fully settled. Outstanding balance: ' . money($outstanding) . '. Confirmed payments: ' . money($confirmed) . '.'),
        };
        if ($pending > 0) {
            $data['payment_status'] .= match ($language) {
                'filipino' => ' May ' . $pending . ' pending na GCash submission; hindi pa ito kumpirmadong bayad at hindi pa ibinabawas sa balance.',
                'taglish' => ' May ' . $pending . ' pending GCash submission; hindi pa ito confirmed at hindi pa ibinabawas sa balance.',
                default => ' You also have ' . $pending . ' pending GCash submission(s); they are not confirmed and have not reduced the balance.',
            };
        }
        if ($pendingCash > 0) {
            $data['payment_status'] .= match ($language) {
                'filipino' => ' May ' . $pendingCash . ' pending na cash payment request; hindi ito kumpirmadong bayad at hindi pa ibinabawas sa balance.',
                'taglish' => ' May ' . $pendingCash . ' pending cash payment request; hindi pa ito confirmed at hindi pa ibinabawas sa balance.',
                default => ' You also have ' . $pendingCash . ' pending cash payment request(s); they are not confirmed and have not reduced the balance.',
            };
        }
    } elseif ($intent === 'payment_history') {
        $payments = rows(
            'SELECT amount,method,payment_date,voided_at FROM payments WHERE tenant_id=? ORDER BY payment_date DESC,id DESC LIMIT 5',
            [(int)$tenant['tenant_id']]
        );
        $pendingSubmissions = (int)one(
            "SELECT COUNT(*) count FROM payment_submissions WHERE tenant_id=? AND status='pending'",
            [(int)$tenant['tenant_id']]
        )['count'];
        $cashRequestsTable = (int)one(
            "SELECT COUNT(*) count FROM information_schema.tables
             WHERE table_schema=DATABASE() AND table_name='cash_payment_requests'"
        )['count'];
        $pendingCash = $cashRequestsTable > 0
            ? (int)one(
                "SELECT COUNT(*) count FROM cash_payment_requests WHERE tenant_id=? AND status='pending'",
                [(int)$tenant['tenant_id']]
            )['count']
            : 0;
        $entries = array_map(
            static function (array $payment): string {
                $state = $payment['voided_at']
                    ? ' (voided; excluded)'
                    : ($payment['method'] === 'Deposit' ? ' (deposit credit)' : ' (confirmed)');
                return date('M j, Y', strtotime($payment['payment_date']))
                    . ' · ' . $payment['method'] . ' ' . money($payment['amount']) . $state;
            },
            $payments
        );
        $pendingNote = $pendingSubmissions + $pendingCash;
        $data['payment_history_answer'] = match ($language) {
            'filipino' => ($entries
                ? 'Pinakahuling payment records mo: ' . implode('; ', $entries) . '. '
                : 'Wala pang confirmed payment record sa account mo. ')
                . ($pendingNote ? $pendingSubmissions . ' pending GCash submission at ' . $pendingCash . ' pending cash request ang hindi pa kumpirmadong bayad.' : 'Wala kang pending na payment request.'),
            'taglish' => ($entries
                ? 'Latest payment records mo: ' . implode('; ', $entries) . '. '
                : 'Wala pang confirmed payment record sa account mo. ')
                . ($pendingNote ? $pendingSubmissions . ' pending GCash submission at ' . $pendingCash . ' pending cash request ay hindi pa confirmed.' : 'Wala kang pending payment request.'),
            default => ($entries
                ? 'Your latest payment records: ' . implode('; ', $entries) . '. '
                : 'There are no confirmed payment records on your account yet. ')
                . ($pendingNote ? $pendingSubmissions . ' pending GCash submission(s) and ' . $pendingCash . ' pending cash request(s) are not confirmed payments.' : 'You have no pending payment requests.'),
        };
    } elseif ($intent === 'room_occupancy') {
        $room = one(
            "SELECT r.id,r.number,r.status,bs.id bed_id
             FROM tenant_assignments a
             JOIN bed_spaces bs ON bs.id=a.bed_id
             JOIN rooms r ON r.id=bs.room_id
             WHERE a.tenant_id=? AND a.end_date IS NULL LIMIT 1",
            [(int)$tenant['tenant_id']]
        );
        if (!$room) {
            $data['room_occupancy_answer'] = match ($language) {
                'filipino' => 'Wala kang active room assignment kaya wala akong room occupancy na maipapakita. Makipag-ugnayan sa opisina.',
                'taglish' => 'Wala kang active room assignment kaya wala akong room occupancy na maipapakita. Contact ang office.',
                default => 'You do not have an active room assignment, so I cannot show room occupancy. Please contact the office.',
            };
        } else {
            $capacity = (int)one(
                'SELECT COUNT(*) count FROM bed_spaces WHERE room_id=?',
                [(int)$room['id']]
            )['count'];
            $occupied = (int)one(
                'SELECT COUNT(*) count FROM tenant_assignments a JOIN bed_spaces bs ON bs.id=a.bed_id WHERE bs.room_id=? AND a.end_date IS NULL',
                [(int)$room['id']]
            )['count'];
            $others = max(0, $occupied - 1);
            $available = $room['status'] === 'active' ? max(0, $capacity - $occupied) : 0;
            $data['room_occupancy_answer'] = match ($language) {
                'filipino' => 'Ang Room ' . $room['number'] . ' ay may ' . $occupied . ' sa ' . $capacity . ' kama na okupado at ' . $available . ' bakante. May ' . $others . ' pang tenant sa room bukod sa iyo. Bilang lang ang ipinapakita ko, hindi pangalan o personal records.',
                'taglish' => 'Sa Room ' . $room['number'] . ', ' . $occupied . ' sa ' . $capacity . ' beds ang occupied at ' . $available . ' ang available. May ' . $others . ' pang tenant bukod sa iyo. Count lang ito; hindi ako magpapakita ng pangalan o personal records.',
                default => 'Room ' . $room['number'] . ' has ' . $occupied . ' of ' . $capacity . ' beds occupied and ' . $available . ' available. There are ' . $others . ' other tenant(s) in the room. I provide counts only, not names or personal records.',
            };
        }
    } elseif ($intent === 'room_assignment') {
        $room = one(
            "SELECT r.number,bs.label FROM tenant_assignments a
             JOIN bed_spaces bs ON bs.id=a.bed_id JOIN rooms r ON r.id=bs.room_id
             WHERE a.tenant_id=? AND a.end_date IS NULL LIMIT 1",
            [(int)$tenant['tenant_id']]
        );
        $data = ['room' => $room['number'] ?? null, 'bed' => $room['label'] ?? ''];
    } elseif ($intent === 'bed_availability') {
        $data['beds'] = array_map(
            static fn(array $bed): string => 'Room ' . $bed['number'] . ' ' . $bed['label'],
            available_beds()
        );
    } elseif ($intent === 'utilities') {
        $bill = tenant_chatbot_bill_rows($tenant)[0] ?? null;
        $data['utility_answer'] = !$bill
            ? match ($language) {
                'filipino' => 'Wala pang current statement na nakatala kaya wala pang water/electricity charges na maipapakita.',
                'taglish' => 'Wala pang current statement na naka-record kaya wala pang water/electricity charges na maipapakita.',
                default => 'There is no current statement recorded, so no water or electricity charges are available to show.',
            }
            : match ($language) {
                'filipino' => 'Sa latest statement mo (' . $bill['period'] . '), Water: ' . money($bill['water']) . ' at Electricity: ' . money($bill['electricity']) . '. Mga halagang siningil ito, hindi meter-consumption readings; walang m³ o kWh readings na naka-store sa portal.',
                'taglish' => 'Sa latest statement mo (' . $bill['period'] . '), Water: ' . money($bill['water']) . ' at Electricity: ' . money($bill['electricity']) . '. Billed amounts ito, hindi meter-consumption readings; walang m³ o kWh readings na naka-store sa portal.',
                default => 'Your latest statement (' . $bill['period'] . ') lists Water: ' . money($bill['water']) . ' and Electricity: ' . money($bill['electricity']) . '. These are billed amounts, not meter-consumption readings; the portal does not store m³ or kWh readings.',
            };
    } elseif ($intent === 'deposit') {
        $deposit = one(
            'SELECT d.amount,d.applied_amount,d.applied_billing_id,d.refunded_date,d.refund_amount,b.period,b.deposit_credit FROM deposits d LEFT JOIN billing b ON b.id=d.applied_billing_id WHERE d.tenant_id=? ORDER BY d.id DESC LIMIT 1',
            [(int)$tenant['tenant_id']]
        );
        if (!$deposit) {
            $data['deposit_status'] = match ($language) {
                'filipino' => 'Wala pang security deposit na nakatala sa account mo. Makipag-ugnayan sa opisina para kumpirmahin ang records.',
                'taglish' => 'Wala pang security deposit na naka-record sa account mo. Contact the office para i-check ang records.',
                default => 'No security deposit is recorded on your account. Contact the office to confirm your records.',
            };
        } elseif ($deposit['refunded_date']) {
            $data['deposit_status'] = match ($language) {
                'filipino' => 'Ayon sa records, na-refund ang ' . money($deposit['refund_amount'] ?? 0) . ' noong ' . $deposit['refunded_date'] . '.',
                'taglish' => 'According sa records, na-refund ang ' . money($deposit['refund_amount'] ?? 0) . ' noong ' . $deposit['refunded_date'] . '.',
                default => 'Your records show a refund of ' . money($deposit['refund_amount'] ?? 0) . ' on ' . $deposit['refunded_date'] . '.',
            };
        } elseif ($deposit['applied_billing_id']) {
            $credit = money($deposit['deposit_credit'] ?? 0);
            $excess = money(max(0, (int)$deposit['amount'] - (int)($deposit['deposit_credit'] ?? 0)));
            $data['deposit_status'] = match ($language) {
                'filipino' => 'Ayon sa historical records, nailapat ang deposit mo sa cover-month statement na ' . ($deposit['period'] ?? '') . '. Credit sa statement: ' . $credit . '; natira: ' . $excess . '. Para sa bagong move-out, hiwalay na ibinabalik ang buong deposit kapag bayad na ang lahat ng final statement at kinumpirma na ng Admin ang move-out.',
                'taglish' => 'According sa historical records, na-apply ang deposit mo sa cover-month statement (' . ($deposit['period'] ?? '') . '). Statement credit: ' . $credit . '; remaining: ' . $excess . '. For new move-outs, full deposit is refunded separately after all final statements are paid and Admin confirms the move-out.',
                default => 'Historical records show the deposit was applied to the cover-month statement (' . ($deposit['period'] ?? '') . '). Statement credit: ' . $credit . '; remaining: ' . $excess . '. For new move-outs, the full deposit is refunded separately after all final statements are paid and Admin confirms the move-out.',
            };
        } else {
            $data['deposit_status'] = match ($language) {
                'filipino' => 'Nakatala ang security deposit mong ' . money($deposit['amount']) . '. Kapag aprubado at kinumpirma ng Admin ang move-out mo at bayad na ang lahat ng final statement, ibabalik nang buo ang deposit nang hiwalay sa rent at utilities. Itatala rin ang halaga at petsa ng refund.',
                'taglish' => 'Naka-record ang security deposit mong ' . money($deposit['amount']) . '. Kapag approved at confirmed na ng Admin ang move-out at fully paid ang final statements, ibabalik nang buo ang deposit separately sa rent at utilities. Ire-record din ang refund amount at date.',
                default => 'Your security deposit of ' . money($deposit['amount']) . ' is recorded. After Admin approves and confirms the move-out and all final statements are fully paid, the deposit is refunded in full, separately from rent and utilities. The refund amount and date are recorded.',
            };
        }
    } elseif ($intent === 'move_out_status') {
        $request = one(
            'SELECT r.status,r.requested_move_out_date,r.approved_move_out_date,r.actual_move_out_date,r.admin_note,r.created_at,d.refund_amount,d.refunded_date FROM move_out_requests r LEFT JOIN deposits d ON d.id=r.deposit_id WHERE r.tenant_id=? ORDER BY r.id DESC LIMIT 1',
            [(int)$tenant['tenant_id']]
        );
        if (!$request) {
            $data['move_out_status'] = match ($language) {
                'filipino' => 'Wala pang move-out request na nakatala sa account mo. Buksan ang Move Out para tingnan ang requirements at magsumite.',
                'taglish' => 'Wala pang move-out request na naka-record sa account mo. Buksan ang Move Out para makita ang requirements at mag-submit.',
                default => 'There is no move-out request recorded on your account. Open Move Out to review the requirements and submit one.',
            };
        } else {
            $data['move_out_status'] = match ($language) {
                'filipino' => match ($request['status']) {
                    'pending' => 'Pending pa ang request mo para sa petsang ' . $request['requested_move_out_date'] . '; naghihintay ito ng pagsusuri ng Landlady/Admin.',
                    'approved' => 'Aprubado ang request mo para sa ' . $request['approved_move_out_date'] . '. Mananatili kang assigned hanggang sa petsang iyon.',
                    'completed' => 'Ayon sa records, nakumpleto ang move-out mo noong ' . $request['actual_move_out_date'] . '.' . ($request['refunded_date'] ? ' Na-refund ang security deposit na ' . money($request['refund_amount'] ?? 0) . ' noong ' . $request['refunded_date'] . '.' : ''),
                    'rejected' => 'Tinanggihan ang pinakahuling move-out request mo.' . ($request['admin_note'] ? ' Dahilan: ' . $request['admin_note'] : ''),
                    default => 'Kinansela ang pinakahuling move-out request mo. Maaari kang magsumite ulit kapag natugunan ang requirements.',
                },
                'taglish' => match ($request['status']) {
                    'pending' => 'Pending ang request mo para sa ' . $request['requested_move_out_date'] . '; waiting ito ng Landlady/Admin review.',
                    'approved' => 'Approved ang request mo para sa ' . $request['approved_move_out_date'] . '. Assigned ka pa rin hanggang sa date na iyon.',
                    'completed' => 'Ayon sa records, completed ang move-out mo noong ' . $request['actual_move_out_date'] . '.' . ($request['refunded_date'] ? ' Na-refund ang security deposit na ' . money($request['refund_amount'] ?? 0) . ' noong ' . $request['refunded_date'] . '.' : ''),
                    'rejected' => 'Rejected ang latest move-out request mo.' . ($request['admin_note'] ? ' Reason: ' . $request['admin_note'] : ''),
                    default => 'Cancelled ang latest move-out request mo. Puwede kang mag-submit ulit kapag eligible ka.',
                },
                default => match ($request['status']) {
                    'pending' => 'Your request for ' . $request['requested_move_out_date'] . ' is pending Landlady/Admin review.',
                    'approved' => 'Your move-out request is approved for ' . $request['approved_move_out_date'] . '. You remain assigned until that date.',
                    'completed' => 'Your records show that move-out was completed on ' . $request['actual_move_out_date'] . '.' . ($request['refunded_date'] ? ' The full security deposit refund of ' . money($request['refund_amount'] ?? 0) . ' was recorded on ' . $request['refunded_date'] . '.' : ''),
                    'rejected' => 'Your latest move-out request was rejected.' . ($request['admin_note'] ? ' Reason: ' . $request['admin_note'] : ''),
                    default => 'Your latest move-out request was cancelled. You may submit another when eligible.',
                },
            };
        }
    } elseif ($intent === 'maintenance_status') {
        $requests = rows(
            'SELECT title,status,priority,created_at FROM maintenance_requests WHERE tenant_id=? ORDER BY id DESC LIMIT 5',
            [(int)$tenant['tenant_id']]
        );
        if (!$requests) {
            $data['maintenance_status_answer'] = match ($language) {
                'filipino' => 'Wala pang maintenance request na nakatala sa account mo. Puwede kang magsumite sa Maintenance kung may kailangang ipaayos.',
                'taglish' => 'Wala pang maintenance request sa account mo. Puwede kang mag-submit sa Maintenance kung may kailangang ipaayos.',
                default => 'There are no maintenance requests recorded on your account. Submit one from Maintenance if something needs repair.',
            };
        } else {
            $items = array_map(
                static fn(array $request): string => '“' . $request['title'] . '” — '
                    . str_replace('_', ' ', $request['status']) . ', '
                    . ucfirst($request['priority']),
                $requests
            );
            $data['maintenance_status_answer'] = match ($language) {
                'filipino' => 'Pinakahuling maintenance requests mo: ' . implode('; ', $items) . '. Makikita ang buong update sa Maintenance.',
                'taglish' => 'Latest maintenance requests mo: ' . implode('; ', $items) . '. Tingnan ang Maintenance para sa buong update.',
                default => 'Your latest maintenance requests: ' . implode('; ', $items) . '. Open Maintenance for full updates.',
            };
        }
    } elseif ($intent === 'inquiry_status') {
        $inquiries = rows(
            'SELECT category,subject,status,reply FROM tenant_inquiries WHERE tenant_id=? ORDER BY id DESC LIMIT 5',
            [(int)$tenant['tenant_id']]
        );
        if (!$inquiries) {
            $data['inquiry_status_answer'] = match ($language) {
                'filipino' => 'Wala pang inquiry na nakatala sa account mo. Puwede kang magpadala ng tanong sa Help & Inquiries.',
                'taglish' => 'Wala pang inquiry sa account mo. Puwede kang mag-send ng tanong sa Help & Inquiries.',
                default => 'There are no inquiries recorded on your account. You can send a question through Help & Inquiries.',
            };
        } else {
            $items = array_map(
                static fn(array $inquiry): string => '“' . $inquiry['subject'] . '” — ' . $inquiry['status']
                    . ($inquiry['reply'] ? ' (reply received)' : ' (no reply recorded yet)'),
                $inquiries
            );
            $data['inquiry_status_answer'] = match ($language) {
                'filipino' => 'Pinakahuling inquiries mo: ' . implode('; ', $items) . '. Buksan ang Help & Inquiries para makita ang mga reply.',
                'taglish' => 'Latest inquiries mo: ' . implode('; ', $items) . '. Buksan ang Help & Inquiries para makita ang replies.',
                default => 'Your latest inquiries: ' . implode('; ', $items) . '. Open Help & Inquiries to read any replies.',
            };
        }
    } elseif ($intent === 'announcements') {
        $announcements = rows(
            'SELECT title,message FROM announcements WHERE active=1 AND (expires_on IS NULL OR expires_on>=?) ORDER BY id DESC LIMIT 3',
            [date('Y-m-d')]
        );
        if (!$announcements) {
            $data['announcement_answer'] = match ($language) {
                'filipino' => 'Walang active na announcement na nakatala sa Notice Board ngayon.',
                'taglish' => 'Walang active announcement sa Notice Board ngayon.',
                default => 'There are no active announcements recorded on the Notice Board right now.',
            };
        } else {
            $items = array_map(
                static fn(array $announcement): string => $announcement['title'] . ': '
                    . mb_strimwidth(trim(strip_tags($announcement['message'])), 0, 180, '…'),
                $announcements
            );
            $data['announcement_answer'] = match ($language) {
                'filipino' => 'Mga active na announcement: ' . implode(' | ', $items) . '.',
                'taglish' => 'Active announcements: ' . implode(' | ', $items) . '.',
                default => 'Active announcements: ' . implode(' | ', $items) . '.',
            };
        }
    }

    if ($intent === 'unknown') {
        $data['ambiguous'] = $classification['ambiguous'];
        $data['candidates'] = $classification['candidates'];
    }

    $answer = tenant_chatbot_format_answer($intent, $language, $data);
    $answer['confidence'] = $classification['confidence'];
    $answer['language'] = $language;
    $answer['follow_up'] = $classification['follow_up'];
    return $answer;
}

function tenant_chatbot_widget(): void {
    global $page;
    if (($page ?? '') !== 'dashboard') {
        echo '<link rel="stylesheet" href="assets/tenant-chatbot.css?v=' . e((string)filemtime(__DIR__ . '/../assets/tenant-chatbot.css')) . '">';
    }
    ?>
    <div class="tenant-chatbot" data-tenant-chatbot data-csrf="<?=e(token())?>">
        <button class="tenant-chatbot-launcher primary" type="button" data-chat-open aria-expanded="false" aria-controls="tenant-chat-panel">
            <img src="assets/system-logo.png" alt="">
            <span class="tenant-chatbot-launcher-copy"><strong>Chat with us</strong><small>Angelina’s Assistant</small></span>
            <span class="tenant-chatbot-online" aria-hidden="true"></span>
            <span class="tenant-chatbot-visually-hidden">Open Angelina’s Dormitory Assistant</span>
        </button>
        <section class="tenant-chatbot-panel" id="tenant-chat-panel" data-chat-panel role="dialog" aria-labelledby="tenant-chat-title" aria-hidden="true" inert>
            <header class="tenant-chatbot-header">
                <img class="tenant-chatbot-logo" src="assets/system-logo.png" alt="Angelina’s Dormitory logo">
                <div class="tenant-chatbot-heading">
                    <h2 id="tenant-chat-title">Angelina’s Dormitory Assistant</h2>
                    <p><span class="tenant-chatbot-online" aria-hidden="true"></span> Online <span class="tenant-chatbot-heading-separator">·</span> How can I help you?</p>
                </div>
                <div class="tenant-chatbot-controls">
                    <button class="tenant-chatbot-icon-button theme-option" type="button" data-chat-theme-toggle aria-label="Switch to light theme" title="Switch theme">
                        <svg class="tenant-chatbot-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
                        <svg class="tenant-chatbot-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z"></path></svg>
                    </button>
                    <button class="tenant-chatbot-icon-button theme-option" type="button" data-chat-close aria-label="Close chat" title="Close chat">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"></path></svg>
                    </button>
                </div>
            </header>
            <div class="tenant-chatbot-log" data-chat-log role="log" aria-live="polite" aria-relevant="additions text" aria-label="Chat conversation">
                <article class="tenant-chatbot-message-row assistant" data-chat-welcome>
                    <img class="tenant-chatbot-message-logo" src="assets/system-logo.png" alt="">
                    <div class="tenant-chatbot-message-content">
                        <p class="tenant-chatbot-message assistant">Hello! Kumusta? I’m your Angelina’s Dormitory Assistant. Ask me about your bills, payments, room, or dormitory services.</p>
                        <time class="tenant-chatbot-time" data-chat-time></time>
                    </div>
                </article>
                <div class="tenant-chatbot-quick-actions" aria-label="Suggested questions">
                    <button type="button" data-chat-quick-question="Bayad na ba ako?"><span class="tenant-chatbot-quick-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 10h18m-13 5h4"></path></svg></span><span>Check Payment Status</span></button>
                    <button type="button" data-chat-quick-question="May available bed pa ba?"><span class="tenant-chatbot-quick-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 18V7m0 8h18v4M3 11h18v4M7 11V8h5a3 3 0 0 1 3 3"></path></svg></span><span>Room &amp; Bed Availability</span></button>
                    <button type="button" data-chat-quick-question="Magkano pa balance ko?"><span class="tenant-chatbot-quick-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6 3h9l4 4v14H6zM14 3v5h5m-9 4h6m-6 4h6"></path></svg></span><span>View Billing Information</span></button>
                    <button type="button" data-chat-quick-question="How can I contact the dormitory office?"><span class="tenant-chatbot-quick-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"></circle><path d="M9.6 9a2.5 2.5 0 1 1 4.4 1.6c-1.2 1.1-2 1.4-2 3m0 3h.01"></path></svg></span><span>General Inquiries</span></button>
                </div>
            </div>
            <form class="tenant-chatbot-form" data-chat-form>
                <label class="tenant-chatbot-visually-hidden" for="tenant-chat-question">Type a message</label>
                <div class="tenant-chatbot-composer">
                    <input id="tenant-chat-question" name="question" maxlength="500" required autocomplete="off" placeholder="Type a message…" aria-label="Type a message">
                    <button class="tenant-chatbot-send primary" type="submit" aria-label="Send message" title="Send message">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m21 3-7.2 18-3.7-7.1L3 10.2 21 3Z"></path><path d="M10.1 13.9 21 3"></path></svg>
                    </button>
                </div>
                <p class="tenant-chatbot-status" data-chat-status role="status" aria-live="polite"></p>
            </form>
        </section>
    </div>
    <?php
    if (($page ?? '') !== 'dashboard') {
        echo '<script src="assets/tenant-chatbot.js?v=' . e((string)filemtime(__DIR__ . '/../assets/tenant-chatbot.js')) . '"></script>';
    }
}

function tenant_chatbot_endpoint(): never {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Use POST to ask a question.']);
        exit;
    }
    $user = user();
    if (!$user || $user['role'] !== 'tenant') {
        http_response_code(403);
        echo json_encode(['error' => 'Sign in to your tenant account to use this assistant.']);
        exit;
    }
    if (!hash_equals(token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        echo json_encode(['error' => 'Your session expired. Reload the page and try again.']);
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

    $context = $_SESSION['tenant_chatbot_context'] ?? null;
    $previousIntent = is_array($context)
        && (int)($context['tenant_id'] ?? 0) === (int)$user['tenant_id']
        && is_string($context['intent'] ?? null)
        ? $context['intent']
        : null;
    $answer = tenant_chatbot_answer($question, $user, $previousIntent);
    if ($answer['intent'] !== 'unknown') {
        $_SESSION['tenant_chatbot_context'] = [
            'tenant_id' => (int)$user['tenant_id'],
            'intent' => $answer['intent'],
        ];
    } else {
        unset($_SESSION['tenant_chatbot_context']);
    }

    echo json_encode($answer, JSON_THROW_ON_ERROR);
    exit;
}

