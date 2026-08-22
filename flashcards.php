<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';
if (empty($_SESSION['flashcards'])) { redirect('index.php'); }
$flashcards = $_SESSION['flashcards'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Shawi Study Partner | Flash Cards</title><link rel="stylesheet" href="assets/css/style.css?v=green-1"><link rel="stylesheet" href="assets/css/study.css"></head><body><main class="shell"><header class="exam-head"><a href="restart.php">Start over</a></header><section class="hero"><span class="eyebrow">Study set</span><h1>Flash Cards</h1><p><?= count($flashcards) ?> cards generated from your material.</p></section><section class="flashcards"><?php foreach ($flashcards as $index => $card): ?><article class="card flashcard"><span class="eyebrow">Card <?= $index + 1 ?></span><h2><?= sanitize($card['front']) ?></h2><p class="answer"><?= sanitize($card['back']) ?></p></article><?php endforeach; ?></section></main></body></html>
