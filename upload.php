<?php

declare(strict_types=1);
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/pdf.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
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
    redirect('index.php');
}
if (!isValidSetting($action, ['exam', 'notes', 'flashcards'])) {
    setFlashMessage('error', 'Please choose a valid generation option.');
    redirect('index.php');
}
if (!isset($_FILES['pdf']) || $_FILES['pdf']['error'] === UPLOAD_ERR_NO_FILE) {
    setFlashMessage('error', 'Please select a PDF file.');
    redirect('index.php');
}
$file = $_FILES['pdf'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    setFlashMessage('error', 'The upload could not be completed. Please try again.');
    redirect('index.php');
}
if ($file['size'] > MAX_PDF_SIZE) {
    setFlashMessage('error', 'The PDF must not exceed 25 MB.');
    redirect('index.php');
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
if (!in_array($mime, ALLOWED_PDF_MIMES, true) || strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'pdf') {
    setFlashMessage('error', 'Only PDF files are allowed.');
    redirect('index.php');
}
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}
cleanOldUploads();
$name = bin2hex(random_bytes(16)) . '.pdf';
$path = UPLOAD_DIR . '/' . $name;
if (!move_uploaded_file($file['tmp_name'], $path)) {
    setFlashMessage('error', 'The upload could not be saved.');
    redirect('index.php');
}
try {
    $text = extractPdfText($path);
} catch (Throwable $e) {
    @unlink($path);
    setFlashMessage('error', $e->getMessage());
    redirect('index.php');
}
session_regenerate_id(true);
$_SESSION['pdf_name'] = $name;
$_SESSION['pdf_path'] = $path;
$_SESSION['pdf_text'] = $text;
$_SESSION['exam_settings'] = ['count' => $count, 'difficulty' => $difficulty, 'type' => $type];
unset($_SESSION['questions'], $_SESSION['answers'], $_SESSION['result'], $_SESSION['notes'], $_SESSION['flashcards']);
redirect(match ($action) {
    'notes' => 'generate_notes.php',
    'flashcards' => 'generate_flashcards.php',
    default => 'generate.php',
});
