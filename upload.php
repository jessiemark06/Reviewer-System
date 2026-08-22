<?php

declare(strict_types=1);
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/pdf.php';
require_once __DIR__ . '/includes/repository.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('study.php');
}
$counts = [5, 10, 15, 20, 25, 30, 40, 50];
$difficulties = ['Easy', 'Medium', 'Hard', 'Mixed'];
$types = ['multiple_choice', 'true_false', 'identification', 'mixed'];
$count = filter_input(INPUT_POST, 'count', FILTER_VALIDATE_INT);
$difficulty = (string)($_POST['difficulty'] ?? '');
$type = (string)($_POST['type'] ?? '');
$action = (string)($_POST['action'] ?? 'exam');
if (!in_array($count, $counts, true) || !isValidSetting($difficulty, $difficulties) || !isValidSetting($type, $types)) {
    setFlashMessage('error', 'Please choose valid exam settings.');
    redirect('study.php');
}
if (!isValidSetting($action, ['complete'])) {
    setFlashMessage('error', 'Please choose a valid generation option.');
    redirect('study.php');
}
if (!isset($_FILES['document']) || $_FILES['document']['error'] === UPLOAD_ERR_NO_FILE) {
    setFlashMessage('error', 'Please select a PDF or Word document.');
    redirect('study.php');
}
$file = $_FILES['document'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    setFlashMessage('error', 'The upload could not be completed. Please try again.');
    redirect('study.php');
}
if ($file['size'] > MAX_DOCUMENT_SIZE) {
    setFlashMessage('error', 'The document must not exceed ' . (int)(MAX_DOCUMENT_SIZE / 1024 / 1024) . ' MB.');
    redirect('study.php');
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
$extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if ((!in_array($mime, ALLOWED_DOCUMENT_MIMES, true) && !($extension === 'docx' && $mime === 'application/zip')) || !in_array($extension, ['pdf', 'doc', 'docx'], true)) {
    setFlashMessage('error', 'Only PDF, DOC, and DOCX files are allowed.');
    redirect('study.php');
}
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}
$name = bin2hex(random_bytes(16)) . '.' . $extension;
$path = UPLOAD_DIR . '/' . $name;
if (!move_uploaded_file($file['tmp_name'], $path)) {
    setFlashMessage('error', 'The upload could not be saved.');
    redirect('study.php');
}
try {
    $text = extractDocumentText($path, $extension);
    if (MAX_EXTRACTED_TEXT_SIZE > 0 && strlen($text) > MAX_EXTRACTED_TEXT_SIZE) { throw new RuntimeException('The extracted text exceeds the configured storage limit. Set MAX_EXTRACTED_TEXT_SIZE_MB=0 for no application cap, and ensure MySQL max_allowed_packet is large enough.'); }
} catch (Throwable $e) {
    @unlink($path);
    setFlashMessage('error', $e->getMessage());
    redirect('study.php');
}
try {
    $title = mb_substr(trim((string)($_POST['title'] ?? '')), 0, 255) ?: pathinfo($file['name'], PATHINFO_FILENAME);
    $subject = mb_substr(trim((string)($_POST['subject'] ?? '')), 0, 120) ?: 'General';
    $tags = mb_substr(trim((string)($_POST['tags'] ?? '')), 0, 500);
    $file['type'] = $mime;
    $documentId = createDocument($file, $name, $text, $title, $subject, $tags);
} catch (Throwable $e) {
    @unlink($path); setFlashMessage('error', $e->getMessage()); redirect('study.php');
}
session_regenerate_id(true);
$_SESSION['document_id'] = $documentId;
$_SESSION['pdf_name'] = $name;
$_SESSION['pdf_path'] = $path;
$_SESSION['pdf_text'] = $text;
$_SESSION['exam_settings'] = ['count' => $count, 'difficulty' => $difficulty, 'type' => $type];
unset($_SESSION['questions'], $_SESSION['answers'], $_SESSION['result'], $_SESSION['notes'], $_SESSION['flashcards']);
redirect('generate_complete.php');
