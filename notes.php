<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';
if (empty($_SESSION['notes'])) { redirect('index.php'); }
$notes = $_SESSION['notes'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Shawi Study Partner | Notes</title><link rel="stylesheet" href="assets/css/style.css?v=green-1"><link rel="stylesheet" href="assets/css/study.css"></head><body><main class="shell"><header class="exam-head"><a href="restart.php">Start over</a></header><section class="hero"><span class="eyebrow">Revision notes</span><h1><?= sanitize($notes['title']) ?></h1><p><?= sanitize($notes['summary']) ?></p></section><section class="notes"><?php foreach ($notes['sections'] as $section): ?><article class="card"><h2><?= sanitize($section['heading']) ?></h2><p><?= sanitize($section['content']) ?></p><?php if ($section['key_points']): ?><ul class="key-points"><?php foreach ($section['key_points'] as $point): ?><li><?= sanitize($point) ?></li><?php endforeach; ?></ul><?php endif; ?></article><?php endforeach; ?></section></main></body></html>
