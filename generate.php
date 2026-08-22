<?php

declare(strict_types=1);
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/ai.php';
require_once __DIR__ . '/includes/questions.php';
require_once __DIR__ . '/includes/repository.php';
if (empty($_SESSION['pdf_text']) || empty($_SESSION['exam_settings'])) {
    setFlashMessage('error', 'Please upload a PDF first.');
    redirect('study.php');
}
try {
    $raw = generateQuestions($_SESSION['pdf_text'], $_SESSION['exam_settings']);
    $questions = validateQuestions($raw, $_SESSION['exam_settings']['count']);
    if (count($questions) < $_SESSION['exam_settings']['count']) {
        setFlashMessage('info', 'There was not enough information to generate the requested number of questions. An exam with ' . count($questions) . ' questions was created.');
    }
    $_SESSION['questions'] = $questions;
    $_SESSION['exam_id'] = saveExam((int)$_SESSION['document_id'], $_SESSION['exam_settings'], $questions);
    $_SESSION['answers'] = [];
    redirect('exam.php');
} catch (Throwable $e) {
    error_log('Study Partner question generation: ' . $e->getMessage());
    setFlashMessage('error', $e->getMessage());
    redirect('study.php');
}
