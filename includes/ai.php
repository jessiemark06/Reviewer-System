<?php
declare(strict_types=1);

function generateQuestions(string $material, array $settings): string {
    $prompt = buildExamPrompt(mb_substr($material, 0, MAX_AI_TEXT_LENGTH), $settings);
    return generateAiContent($prompt);
}

function generateAiContent(string $prompt): string {
    if (!function_exists('curl_init')) { throw new RuntimeException('AI generation is currently unavailable. Please try again later.'); }
    $providers = [
        'Gemini' => GEMINI_API_KEY === '' ? null : fn() => generateWithGemini($prompt),
        'Groq' => GROQ_API_KEY === '' ? null : fn() => generateWithChatCompletionsProvider('https://api.groq.com/openai/v1/chat/completions', GROQ_API_KEY, GROQ_MODEL, $prompt),
    ];
    $configured = false;
    foreach ($providers as $name => $generate) {
        if ($generate === null) { continue; }
        $configured = true;
        try {
            $content = $generate();
            if (is_string($content) && $content !== '') { return $content; }
            throw new RuntimeException('The provider returned no question data.');
        } catch (Throwable $exception) {
            error_log('PDF Exam Generator: ' . $name . ' generation attempt failed: ' . $exception->getMessage());
        }
    }
    if (!$configured) { throw new RuntimeException('AI generation is currently unavailable. No free AI provider is configured.'); }
    throw new RuntimeException('AI generation is currently unavailable. Please try again later.');
}

function buildExamPrompt(string $material, array $settings): string {
    $requestedType = $settings['type'] === 'mixed' ? 'Use a balanced mix of multiple_choice, true_false, and identification.' : 'Use only ' . $settings['type'] . ' questions.';
    return "You are an educational exam question generator. Generate examination questions ONLY from the provided learning material. Do not use outside knowledge. Do not invent facts. Every question must be answerable using the material. Return ONLY valid JSON with this exact shape: {\"questions\":[{\"question\":string,\"type\":\"multiple_choice|true_false|identification\",\"choices\":[string],\"correct_answer\":string,\"explanation\":string}]}. Multiple-choice questions require exactly 4 choices. True/false questions require exactly the choices True and False. Identification questions must omit choices. {$requestedType} Generate exactly the requested number whenever the material supports it. Keep each explanation concise (one sentence) so the complete JSON response fits. If material is insufficient, return fewer questions.\n\nNumber of questions: {$settings['count']}\nDifficulty: {$settings['difficulty']}\n\nLearning material:\n{$material}";
}

function generateWithGemini(string $prompt): string {
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode(GEMINI_MODEL) . ':generateContent';
    $payload = ['contents' => [['parts' => [['text' => $prompt]]]], 'generationConfig' => ['temperature' => 0.2, 'maxOutputTokens' => 16384, 'responseMimeType' => 'application/json']];
    $data = postJson($url, $payload, ['x-goog-api-key: ' . GEMINI_API_KEY]);
    $content = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!is_string($content)) { throw new RuntimeException('Gemini returned an unusable response.'); }
    return $content;
}

function generateWithChatCompletionsProvider(string $url, string $apiKey, string $model, string $prompt): string {
    $payload = ['model' => $model, 'temperature' => 0.2, 'max_tokens' => 16384, 'response_format' => ['type' => 'json_object'], 'messages' => [['role' => 'system', 'content' => 'Return valid json only.'], ['role' => 'user', 'content' => $prompt]]];
    $data = postJson($url, $payload, ['Authorization: Bearer ' . $apiKey]);
    $content = $data['choices'][0]['message']['content'] ?? null;
    if (!is_string($content)) { throw new RuntimeException('The provider returned an unusable response.'); }
    return $content;
}

function postJson(string $url, array $payload, array $headers): array {
    $curl = curl_init($url);
    if ($curl === false) { throw new RuntimeException('Unable to start the provider request.'); }
    curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR), CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 90, CURLOPT_CONNECTTIMEOUT => 10]);
    $response = curl_exec($curl); $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE); $error = curl_error($curl); curl_close($curl);
    if (!is_string($response) || $status < 200 || $status >= 300) { throw new RuntimeException($error !== '' ? 'Network error.' : 'HTTP ' . $status . '.'); }
    $data = json_decode($response, true);
    if (!is_array($data)) { throw new RuntimeException('Invalid JSON response.'); }
    return $data;
}
