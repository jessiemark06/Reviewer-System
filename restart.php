<?php

declare(strict_types=1);
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';
foreach (['document_id', 'exam_id', 'attempt_id', 'pdf_name', 'pdf_path', 'pdf_text', 'exam_settings', 'questions', 'answers', 'result', 'notes', 'flashcards'] as $key) {
    unset($_SESSION[$key]);
}
session_regenerate_id(true);
redirect('index.php');
