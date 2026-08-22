<?php
declare(strict_types=1);

function generateNotes(string $material): string {
    $prompt = 'Create clear revision notes ONLY from the supplied learning material. Do not add outside facts. Return ONLY valid JSON in exactly this form: {"title":string,"summary":string,"sections":[{"heading":string,"content":string,"key_points":[string]}]}. Include 3 to 8 useful sections. Keep all text concise.\n\nLearning material:\n' . mb_substr($material, 0, MAX_AI_TEXT_LENGTH);
    return generateAiContent($prompt);
}

function validateNotes(string $json): array {
    $json = trim($json);
    if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $json, $matches)) {
        $json = $matches[1];
    }
    $data = json_decode($json, true);
    if (!is_array($data) || !is_string($data['title'] ?? null) || !is_string($data['summary'] ?? null) || !is_array($data['sections'] ?? null)) { throw new RuntimeException('Notes generation returned an invalid response.'); }
    $sections = [];
    foreach ($data['sections'] as $section) {
        if (!is_array($section) || !is_string($section['heading'] ?? null) || !is_string($section['content'] ?? null) || trim($section['heading']) === '' || trim($section['content']) === '') { continue; }
        $points = is_array($section['key_points'] ?? null) ? array_values(array_filter(array_map(fn($point) => trim((string)$point), $section['key_points']), fn($point) => $point !== '')) : [];
        $sections[] = ['heading' => trim($section['heading']), 'content' => trim($section['content']), 'key_points' => array_slice($points, 0, 8)];
        if (count($sections) === 8) { break; }
    }
    if (!$sections) { throw new RuntimeException('Notes generation failed. Please try again.'); }
    return ['title' => trim($data['title']), 'summary' => trim($data['summary']), 'sections' => $sections];
}

function generateFlashcards(string $material, int $count): string {
    $prompt = 'Create exactly ' . $count . ' concise study flashcards ONLY from the supplied learning material. Do not add outside facts. Return ONLY valid JSON in exactly this form: {"flashcards":[{"front":string,"back":string}]}. The front must be a question or term; the back must be its direct answer or explanation.\n\nLearning material:\n' . mb_substr($material, 0, MAX_AI_TEXT_LENGTH);
    return generateAiContent($prompt);
}

function validateFlashcards(string $json, int $requested): array {
    $data = json_decode($json, true);
    if (!is_array($data) || !is_array($data['flashcards'] ?? null)) { throw new RuntimeException('Flashcard generation returned an invalid response.'); }
    $cards = [];
    foreach ($data['flashcards'] as $card) {
        if (!is_array($card) || !is_string($card['front'] ?? null) || !is_string($card['back'] ?? null) || trim($card['front']) === '' || trim($card['back']) === '') { continue; }
        $cards[] = ['front' => trim($card['front']), 'back' => trim($card['back'])];
        if (count($cards) === $requested) { break; }
    }
    if (!$cards) { throw new RuntimeException('Flashcard generation failed. Please try again.'); }
    return $cards;
}
