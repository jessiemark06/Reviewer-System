<?php

declare(strict_types=1);
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/repository.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['questions'])) {
    redirect('index.php');
}
$posted = $_POST['answers'] ?? [];
if (!is_array($posted)) {
    $posted = [];
}
$answers = [];
foreach ($_SESSION['questions'] as $i => $_) {
    $answers[$i] = isset($posted[$i]) && is_string($posted[$i]) ? mb_substr(trim($posted[$i]), 0, 500) : '';
}
$_SESSION['answers'] = $answers;
$_SESSION['result'] = calculateScore($_SESSION['questions'], $answers);
if (!empty($_SESSION['exam_id'])) { $_SESSION['attempt_id'] = saveAttempt((int)$_SESSION['exam_id'], $_SESSION['questions'], $answers, $_SESSION['result']); }
redirect('result.php');
