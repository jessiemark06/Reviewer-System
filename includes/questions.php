<?php
declare(strict_types=1);

function validateQuestions(string $json, int $requested): array {
    $data = json_decode($json, true);
    if (!is_array($data) || !isset($data['questions']) || !is_array($data['questions'])) { throw new RuntimeException('Question generation returned an invalid response.'); }
    $valid = [];
    foreach ($data['questions'] as $item) {
        if (!is_array($item) || !isset($item['question'], $item['type'], $item['correct_answer'])) { continue; }
        $type = $item['type'];
        if (!in_array($type, ['multiple_choice', 'true_false', 'identification'], true)) { continue; }
        $question = trim((string)$item['question']); $answer = trim((string)$item['correct_answer']);
        if ($question === '' || $answer === '') { continue; }
        $entry = ['question' => $question, 'type' => $type, 'correct_answer' => $answer, 'explanation' => trim((string)($item['explanation'] ?? ''))];
        if ($type !== 'identification') {
            if (!isset($item['choices']) || !is_array($item['choices'])) { continue; }
            $choices = array_values(array_filter(array_map(fn($c) => trim((string)$c), $item['choices']), fn($c) => $c !== ''));
            if (($type === 'multiple_choice' && count($choices) !== 4) || ($type === 'true_false' && ($choices !== ['True', 'False'] || $answer !== 'True' && $answer !== 'False')) || !in_array($answer, $choices, true)) { continue; }
            $entry['choices'] = $choices;
        }
        $valid[] = $entry;
        if (count($valid) === $requested) { break; }
    }
    if (!$valid) { throw new RuntimeException('Question generation failed. Please try again.'); }
    return $valid;
}
