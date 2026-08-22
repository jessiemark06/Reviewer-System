<?php

declare(strict_types=1);
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';
$flash = getFlashMessage();
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title> Study Partner</title>
    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
    <link rel="stylesheet" href="assets/css/style.css?v=green-1">
    <link rel="stylesheet" href="assets/css/study.css">
</head>

<body>
    <main class="shell">
        <section class="hero"><span class="eyebrow">Study smarter</span>
            <h1>Shawi Study Partner</h1>
            <p>Upload learning material and build an exam from its contents.</p>
        </section>
        <section class="card"><?php if ($flash): ?><div class="alert <?= sanitize($flash['type']) ?>"><?= sanitize($flash['message']) ?></div><?php endif; ?>
            <form id="upload-form" action="upload.php" method="post" enctype="multipart/form-data"><label class="dropzone" for="pdf"><input id="pdf" name="pdf" type="file" accept="application/pdf,.pdf" required><span class="file-icon">↑</span><strong>Choose a PDF</strong><small id="file-name">Text-based PDFs only · maximum 25 MB</small></label>
                <div class="grid"><label>Number of questions<select name="count">
                            <option>5</option>
                            <option selected>10</option>
                            <option>15</option>
                            <option>20</option>
                            <option>25</option>
                            <option>30</option>
                            <option>40</option>
                            <option>50</option>
                        </select></label><label>Difficulty<select name="difficulty">
                            <option>Easy</option>
                            <option selected>Medium</option>
                            <option>Hard</option>
                            <option>Mixed</option>
                        </select></label><label>Question type<select name="type">
                            <option value="multiple_choice" selected>Multiple Choice</option>
                            <option value="true_false">True or False</option>
                            <option value="identification">Identification</option>
                            <option value="mixed">Mixed</option>
                        </select></label></div>
                <div class="actions"><button class="button" type="submit" name="action" value="exam">Generate Exam</button><button class="button secondary" type="submit" name="action" value="notes">Generate Notes</button><button class="button secondary" type="submit" name="action" value="flashcards">Generate Flash Cards</button></div>
                <p class="helper">Only the first 100,000 extracted characters are sent to an AI provider.</p>
                <p id="loading" class="loading" hidden>Generating your exam… This may take a few moments.</p>
            </form>
        </section>
    </main>
    <script src="assets/js/app.js?v=button-state-2"></script>
</body>

</html>
