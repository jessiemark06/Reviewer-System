<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/session.php'; require_once __DIR__ . '/config/config.php'; require_once __DIR__ . '/includes/helpers.php'; require_once __DIR__ . '/includes/repository.php';
$documentId = filter_input(INPUT_GET, 'document_id', FILTER_VALIDATE_INT);
if (!$documentId) { redirect('library.php'); }
try {
    $exam = getLatestExamForDocument($documentId);
    if (!$exam || !$exam['questions']) { setFlashMessage('error', 'No saved exam is available for this document yet.'); redirect('library.php'); }
    $_SESSION['document_id'] = $documentId; $_SESSION['exam_id'] = (int)$exam['id']; $_SESSION['questions'] = $exam['questions']; $_SESSION['answers'] = [];
    unset($_SESSION['result'], $_SESSION['attempt_id']);
    redirect('exam.php');
} catch (Throwable $e) { setFlashMessage('error', 'Unable to open the saved exam.'); redirect('library.php'); }
