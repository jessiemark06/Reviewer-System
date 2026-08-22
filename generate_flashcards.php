<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/ai.php';
require_once __DIR__ . '/includes/study.php';
require_once __DIR__ . '/includes/repository.php';
if (empty($_SESSION['pdf_text']) || empty($_SESSION['exam_settings']['count'])) { setFlashMessage('error', 'Please upload a PDF first.'); redirect('index.php'); }
try { $_SESSION['flashcards'] = validateFlashcards(generateFlashcards($_SESSION['pdf_text'])); saveFlashcards((int)$_SESSION['document_id'], $_SESSION['flashcards']); redirect('flashcards.php'); }
catch (Throwable $e) { setFlashMessage('error', str_starts_with($e->getMessage(), 'AI generation is currently unavailable.') ? $e->getMessage() : 'Flashcard generation failed. Please try again.'); redirect('index.php'); }
