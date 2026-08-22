<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
// Minimal .env reader: no framework dependency and values are never exposed to clients.
$envFile = APP_ROOT . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) { continue; }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key); $value = trim($value);
        if ($key !== '' && getenv($key) === false) { putenv($key . '=' . trim($value, "\"'")); }
    }
}
define('MAX_DOCUMENT_SIZE', max(1, (int)(getenv('MAX_DOCUMENT_SIZE_MB') ?: 100)) * 1024 * 1024);
// Zero means no application-level cap; LONGTEXT and MySQL max_allowed_packet remain the practical limits.
define('MAX_EXTRACTED_TEXT_SIZE', max(0, (int)(getenv('MAX_EXTRACTED_TEXT_SIZE_MB') ?: 0)) * 1024 * 1024);
// Character values are transport budgets for AI requests, not document truncation limits.
define('AI_CHUNK_INPUT_CHARS', max(4000, (int)(getenv('AI_CHUNK_INPUT_CHARS') ?: 24000)));
define('AI_FINAL_SOURCE_CHARS', max(4000, (int)(getenv('AI_FINAL_SOURCE_CHARS') ?: 24000)));
define('AI_CHUNK_DIGEST_CHARS', max(1000, (int)(getenv('AI_CHUNK_DIGEST_CHARS') ?: 4500)));
define('UPLOAD_DIR', APP_ROOT . '/uploads');
define('ALLOWED_DOCUMENT_MIMES', ['application/pdf', 'application/x-pdf', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/msword']);
define('ANTIWORD_PATH', getenv('ANTIWORD_PATH') ?: 'antiword');
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'reviewer');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');
define('GEMINI_MODEL', getenv('GEMINI_MODEL') ?: 'gemini-2.5-flash-lite');
define('GROQ_API_KEY', getenv('GROQ_API_KEY') ?: '');
define('GROQ_MODEL', getenv('GROQ_MODEL') ?: 'groq/compound-mini');
