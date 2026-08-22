<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('pdf_exam_session');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}

// Ensure every standalone PHP page declares the same favicon. Chrome does not
// consistently apply favicon Link response headers, especially for localhost.
if (!defined('STUDY_PARTNER_FAVICON_BUFFER')) {
    define('STUDY_PARTNER_FAVICON_BUFFER', true);
    ob_start(static function (string $html): string {
        if (!str_contains(strtolower($html), '</head>')) { return $html; }
        $favicon = '<link rel="icon" type="image/svg+xml" href="assets/favicon.svg?v=study-partner-1">';
        return str_ireplace('</head>', $favicon . '</head>', $html);
    });
}
