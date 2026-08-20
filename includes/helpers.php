<?php
declare(strict_types=1);

function redirect(string $path): never { header('Location: ' . $path); exit; }
function sanitize(string $value): string { return htmlspecialchars(trim($value), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function setFlashMessage(string $type, string $message): void { $_SESSION['flash'] = ['type' => $type, 'message' => $message]; }
function getFlashMessage(): ?array { $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $flash; }
function isValidSetting(string $value, array $allowed): bool { return in_array($value, $allowed, true); }
function normalizeAnswer(string $answer): string { return preg_replace('/\s+/', ' ', strtolower(trim($answer))) ?? ''; }
function calculateScore(array $questions, array $answers): array {
    $correct = 0; $details = [];
    foreach ($questions as $index => $question) {
        $answer = isset($answers[$index]) ? (string)$answers[$index] : '';
        $expected = (string)$question['correct_answer'];
        $isCorrect = match ($question['type']) {
            'true_false' => strtolower(trim($answer)) === strtolower(trim($expected)),
            'identification' => normalizeAnswer($answer) === normalizeAnswer($expected),
            default => trim($answer) === trim($expected),
        };
        if ($isCorrect) { $correct++; }
        $details[] = ['answer' => $answer, 'correct' => $isCorrect];
    }
    $total = count($questions);
    return ['score' => $correct, 'total_questions' => $total, 'percentage' => $total ? round(($correct / $total) * 100) : 0, 'details' => $details];
}
function cleanOldUploads(): void {
    if (!is_dir(UPLOAD_DIR)) { return; }
    foreach (glob(UPLOAD_DIR . '/*.pdf') ?: [] as $file) { if (is_file($file) && filemtime($file) < time() - 86400) { @unlink($file); } }
}

