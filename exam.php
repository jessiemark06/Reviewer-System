<?php

declare(strict_types=1);
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';
if (empty($_SESSION['questions'])) {
    setFlashMessage('error', 'Generate an exam first.');
    redirect('index.php');
}
$questions = $_SESSION['questions'];
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Shawi Study Partner | Exam</title>
    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
    <link rel="stylesheet" href="assets/css/style.css?v=green-1">
</head>

<body>
    <main class="shell exam-shell">
        <header class="exam-head">
            <a href="restart.php">Start over</a>
            <span id="counter"></span>
        </header>
        <section class="card">
            <div class="progress">
                <i id="progress-bar">
                </i>
            </div>
            <form id="exam-form" action="submit.php" method="post">
                <div id="questions-data" data-questions='<?= sanitize(json_encode($questions, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'></div>
                <div id="question-panel"></div>
                <div class="nav"><button type="button" id="previous" class="button secondary">Previous</button><button type="button" id="next" class="button">Next</button><button type="submit" id="submit" class="button" hidden>Submit Exam</button></div>
            </form>
        </section>
    </main>
    <script src="assets/js/app.js"></script>
</body>

</html>