<?php
function chatbot_naive_bayes_model(array $examples, callable $tokenizer, callable $featureBuilder): array {
    $documents = [];
    $featureCounts = [];
    $featureTotals = [];
    $wordIntents = [];
    $vocabulary = [];

    foreach ($examples as [$intent, $sentence]) {
        $tokens = $tokenizer($sentence);
        $features = $featureBuilder($tokens);
        $documents[$intent] = ($documents[$intent] ?? 0) + 1;
        foreach (array_unique($tokens) as $token) {
            $wordIntents[$token][$intent] = true;
        }
        foreach ($features as $feature) {
            $featureCounts[$intent][$feature] = ($featureCounts[$intent][$feature] ?? 0) + 1;
            $featureTotals[$intent] = ($featureTotals[$intent] ?? 0) + 1;
            $vocabulary[$feature] = true;
        }
    }

    return [
        'documents' => $documents,
        'feature_counts' => $featureCounts,
        'feature_totals' => $featureTotals,
        'vocabulary' => $vocabulary,
        'word_intents' => $wordIntents,
        'document_total' => array_sum($documents),
    ];
}

function chatbot_naive_bayes_predict(array $model, array $features): array {
    $scores = [];
    $vocabularySize = count($model['vocabulary']);
    foreach ($model['documents'] as $intent => $documentCount) {
        $score = log($documentCount / $model['document_total']);
        $denominator = $model['feature_totals'][$intent] + $vocabularySize;
        foreach ($features as $feature) {
            $count = $model['feature_counts'][$intent][$feature] ?? 0;
            $score += log(($count + 1) / $denominator);
        }
        $scores[$intent] = $score;
    }

    arsort($scores, SORT_NUMERIC);
    $rankedIntents = array_keys($scores);
    $maximum = reset($scores);
    $sum = 0.0;
    foreach ($scores as $score) {
        $sum += exp($score - $maximum);
    }
    $confidence = $sum > 0 ? 1 / $sum : 0.0;
    $secondScore = $scores[$rankedIntents[1] ?? $rankedIntents[0] ?? ''] ?? $maximum;
    $secondProbability = $sum > 0 ? exp($secondScore - $maximum) / $sum : 0.0;

    return [
        'scores' => $scores,
        'ranked_intents' => $rankedIntents,
        'confidence' => $confidence,
        'margin' => $confidence - $secondProbability,
    ];
}
