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
define('MAX_PDF_SIZE', 25 * 1024 * 1024);
define('MAX_AI_TEXT_LENGTH', 100000);
define('UPLOAD_DIR', APP_ROOT . '/uploads');
define('ALLOWED_PDF_MIMES', ['application/pdf', 'application/x-pdf']);
define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');
define('GEMINI_MODEL', getenv('GEMINI_MODEL') ?: 'gemini-2.5-flash-lite');
define('GROQ_API_KEY', getenv('GROQ_API_KEY') ?: '');
define('GROQ_MODEL', getenv('GROQ_MODEL') ?: 'groq/compound-mini');
