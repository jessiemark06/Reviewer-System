<?php
declare(strict_types=1);

function generateQuestions(string $material, array $settings): string {
    return generateAiContent(buildExamPrompt(prepareMaterialForAi($material), $settings));
}

/**
 * Produces a model-safe source from every part of a document. No raw document
 * content is discarded: each chunk is read and represented before reduction.
 */
function prepareMaterialForAi(string $material): string {
    $material = trim($material);
    if ($material === '') { throw new RuntimeException('The document has no readable text.'); }
    if (mb_strlen($material) <= AI_FINAL_SOURCE_CHARS) { return $material; }

    $units = splitTextForAi($material, AI_CHUNK_INPUT_CHARS);
    $round = 1;
    while (count($units) > 1 || mb_strlen($units[0]) > AI_FINAL_SOURCE_CHARS) {
        $total = count($units);
        $digests = [];
        foreach ($units as $index => $unit) {
            $prompt = "You are preparing source material for a board-exam study tool. Read this document segment completely. Produce a compact factual digest that preserves definitions, rules, procedures, exceptions, values, headings, and relationships from this segment. Do not add outside knowledge and do not say that content was omitted. This is segment " . ($index + 1) . " of {$total}, reduction round {$round}. Return plain text only, within approximately " . AI_CHUNK_DIGEST_CHARS . " characters.\n\nSegment:\n{$unit}";
            $digest = trim(generateAiPlainContent($prompt));
            if ($digest === '') { throw new RuntimeException('AI document processing returned an empty segment digest.'); }
            $digests[] = $digest;
        }
        $units = splitTextForAi(implode("\n\n--- Next processed segment ---\n\n", $digests), AI_CHUNK_INPUT_CHARS);
        $round++;
        if ($round > 20) { throw new RuntimeException('Document processing could not reduce the material safely.'); }
    }
    return $units[0];
}

/** Splits at paragraph/word boundaries; even an oversized paragraph is fully covered across chunks. */
function splitTextForAi(string $text, int $limit): array {
    $text = trim(str_replace(["\r\n", "\r"], "\n", $text));
    $paragraphs = preg_split('/\n{2,}/', $text) ?: [];
    $chunks = []; $current = '';
    foreach ($paragraphs as $paragraph) {
        $paragraph = trim($paragraph);
        if ($paragraph === '') { continue; }
        if (mb_strlen($paragraph) > $limit) {
            if ($current !== '') { $chunks[] = $current; $current = ''; }
            while (mb_strlen($paragraph) > $limit) {
                $cut = mb_strrpos(mb_substr($paragraph, 0, $limit), ' ');
                if ($cut === false || $cut < (int)($limit * 0.6)) { $cut = $limit; }
                $chunks[] = trim(mb_substr($paragraph, 0, $cut));
                $paragraph = trim(mb_substr($paragraph, $cut));
            }
        }
        $candidate = $current === '' ? $paragraph : $current . "\n\n" . $paragraph;
        if (mb_strlen($candidate) > $limit && $current !== '') { $chunks[] = $current; $current = $paragraph; }
        else { $current = $candidate; }
    }
    if ($current !== '') { $chunks[] = $current; }
    return $chunks ?: [$text];
}

function generateAiContent(string $prompt): string { return generateAiResponse($prompt, true); }
function generateAiPlainContent(string $prompt): string { return generateAiResponse($prompt, false); }

function generateAiResponse(string $prompt, bool $json): string {
    if (!function_exists('curl_init')) { throw new RuntimeException('AI generation is currently unavailable. Please try again later.'); }
    $providers = ['Gemini' => GEMINI_API_KEY === '' ? null : fn() => generateWithGemini($prompt, $json), 'Groq' => GROQ_API_KEY === '' ? null : fn() => generateWithChatCompletionsProvider('https://api.groq.com/openai/v1/chat/completions', GROQ_API_KEY, GROQ_MODEL, $prompt, $json)];
    $configured = false;
    foreach ($providers as $name => $generate) {
        if ($generate === null) { continue; }
        $configured = true;
        try { $content = $generate(); if (is_string($content) && $content !== '') { return $content; } throw new RuntimeException('The provider returned no content.'); }
        catch (Throwable $exception) { error_log('Study Partner: ' . $name . ' generation failed: ' . $exception->getMessage()); }
    }
    if (!$configured) { throw new RuntimeException('AI generation is currently unavailable. No free AI provider is configured.'); }
    throw new RuntimeException('AI generation is currently unavailable. Please try again later.');
}

function buildExamPrompt(string $material, array $settings): string {
    $requestedType = $settings['type'] === 'mixed' ? 'Use a balanced mix of multiple_choice, true_false, and identification.' : 'Use only ' . $settings['type'] . ' questions.';
    return "You are an educational exam question generator. Generate examination questions ONLY from the provided learning material. Do not use outside knowledge. Do not invent facts. Every question must be answerable using the material. Return ONLY valid JSON with this exact shape: {\"questions\":[{\"question\":string,\"type\":\"multiple_choice|true_false|identification\",\"choices\":[string],\"correct_answer\":string,\"explanation\":string}]}. Multiple-choice questions require exactly 4 choices. True/false questions require exactly the choices True and False. Identification questions must omit choices. {$requestedType} Generate exactly the requested number whenever the material supports it. Keep each explanation concise.\n\nNumber of questions: {$settings['count']}\nDifficulty: {$settings['difficulty']}\n\nLearning material:\n{$material}";
}

function generateWithGemini(string $prompt, bool $json): string {
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode(GEMINI_MODEL) . ':generateContent';
    $config = ['temperature' => 0.2, 'maxOutputTokens' => 16384]; if ($json) { $config['responseMimeType'] = 'application/json'; }
    $data = postJson($url, ['contents' => [['parts' => [['text' => $prompt]]]], 'generationConfig' => $config], ['x-goog-api-key: ' . GEMINI_API_KEY]);
    $content = $data['candidates'][0]['content']['parts'][0]['text'] ?? null; if (!is_string($content)) { throw new RuntimeException('Gemini returned an unusable response.'); } return $content;
}

function generateWithChatCompletionsProvider(string $url, string $apiKey, string $model, string $prompt, bool $json): string {
    $payload = ['model' => $model, 'temperature' => 0.2, 'max_tokens' => 16384, 'messages' => [['role' => 'system', 'content' => $json ? 'Return valid json only.' : 'Return plain text only.'], ['role' => 'user', 'content' => $prompt]]]; if ($json) { $payload['response_format'] = ['type' => 'json_object']; }
    $data = postJson($url, $payload, ['Authorization: Bearer ' . $apiKey]); $content = $data['choices'][0]['message']['content'] ?? null; if (!is_string($content)) { throw new RuntimeException('The provider returned an unusable response.'); } return $content;
}

function postJson(string $url, array $payload, array $headers): array {
    $curl = curl_init($url); if ($curl === false) { throw new RuntimeException('Unable to start the provider request.'); }
    curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR), CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 180, CURLOPT_CONNECTTIMEOUT => 10]);
    $response = curl_exec($curl); $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE); $error = curl_error($curl); curl_close($curl);
    if (!is_string($response) || $status < 200 || $status >= 300) { throw new RuntimeException($error !== '' ? 'Network error.' : 'HTTP ' . $status . '.'); }
    $data = json_decode($response, true); if (!is_array($data)) { throw new RuntimeException('Invalid JSON response.'); } return $data;
}
