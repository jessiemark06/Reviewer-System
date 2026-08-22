<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/ai.php';
require_once __DIR__ . '/includes/study.php';
require_once __DIR__ . '/includes/repository.php';
if (empty($_SESSION['pdf_text'])) { setFlashMessage('error', 'Please upload a PDF first.'); redirect('index.php'); }
try { $_SESSION['notes'] = validateNotes(generateNotes($_SESSION['pdf_text'])); saveNotes((int)$_SESSION['document_id'], $_SESSION['notes']); redirect('notes.php'); }
catch (Throwable $e) { setFlashMessage('error', str_starts_with($e->getMessage(), 'AI generation is currently unavailable.') ? $e->getMessage() : 'Notes generation failed. Please try again.'); redirect('index.php'); }
