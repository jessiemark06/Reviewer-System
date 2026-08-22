<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/ai.php';
require_once __DIR__ . '/includes/questions.php';
require_once __DIR__ . '/includes/study.php';
require_once __DIR__ . '/includes/repository.php';

if (empty($_SESSION['pdf_text']) || empty($_SESSION['document_id']) || empty($_SESSION['exam_settings'])) {
    setFlashMessage('error', 'Please upload a document first.'); redirect('study.php');
}
set_time_limit(900);
try {
    // Prepare the complete document once, then reuse the model-safe source for all three outputs.
    $source = prepareMaterialForAi($_SESSION['pdf_text']);
    $_SESSION['notes'] = validateNotes(generateNotes($source));
    saveNotes((int)$_SESSION['document_id'], $_SESSION['notes']);
    $_SESSION['flashcards'] = validateFlashcards(generateFlashcards($source));
    saveFlashcards((int)$_SESSION['document_id'], $_SESSION['flashcards']);
    $questions = validateQuestions(generateQuestions($source, $_SESSION['exam_settings']), $_SESSION['exam_settings']['count']);
    $_SESSION['questions'] = $questions;
    $_SESSION['exam_id'] = saveExam((int)$_SESSION['document_id'], $_SESSION['exam_settings'], $questions);
    $_SESSION['answers'] = [];
    setFlashMessage('info', 'Study set created. Your notes, flashcards, and exam are ready in My Library.');
    redirect('library.php');
} catch (Throwable $e) {
    error_log('Study Partner complete study set: ' . $e->getMessage());
    setFlashMessage('error', $e->getMessage()); redirect('study.php');
}
