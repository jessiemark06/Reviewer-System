<?php

declare(strict_types=1);
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';
if (empty($_SESSION['result']) || empty($_SESSION['questions'])) {
    redirect('index.php');
}
$result = $_SESSION['result'];
$questions = $_SESSION['questions'];
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Shawi Study Partner | Results</title>
    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
    <link rel="stylesheet" href="assets/css/style.css?v=green-1">
</head>

<body>
    <main class="shell">
        <section class="hero result-hero"><span class="eyebrow">Exam complete</span>
            <h1><?= $result['score'] ?> / <?= $result['total_questions'] ?></h1>
            <p class="percentage"><?= $result['percentage'] ?>%</p>
            <p>Correct answers: <?= $result['score'] ?> · Wrong answers: <?= $result['total_questions'] - $result['score'] ?></p><a class="button" href="restart.php">Generate Another Exam</a>
        </section>
        <section class="review-list"><?php foreach ($questions as $i => $q): $detail = $result['details'][$i]; ?><article class="card review <?= $detail['correct'] ? 'correct' : 'incorrect' ?>"><span class="eyebrow">Question <?= $i + 1 ?> · <?= $detail['correct'] ? '✓ Correct' : '× Incorrect' ?></span>
                    <h2><?= sanitize($q['question']) ?></h2>
                    <dl>
                        <dt>Your answer</dt>
                        <dd><?= $detail['answer'] !== '' ? sanitize($detail['answer']) : 'No answer' ?></dd>
                        <dt>Correct answer</dt>
                        <dd><?= sanitize($q['correct_answer']) ?></dd><?php if ($q['explanation'] !== ''): ?><dt>Explanation</dt>
                            <dd><?= sanitize($q['explanation']) ?></dd><?php endif; ?>
                    </dl>
                </article><?php endforeach; ?></section>
    </main>
</body>

</html>