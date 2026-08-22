<?php
declare(strict_types=1);
require_once __DIR__ . '/database.php';

function createDocument(array $file, string $storedName, string $text, string $title, string $subject, string $tags): int {
    $stmt = db()->prepare('INSERT INTO documents (original_name, stored_name, mime_type, file_size, title, subject_name, tags, extracted_text) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$file['name'], $storedName, (string)$file['type'], (int)$file['size'], $title, $subject, $tags, $text]);
    return (int)db()->lastInsertId();
}
function getDocument(int $id): ?array { $stmt = db()->prepare('SELECT * FROM documents WHERE id = ?'); $stmt->execute([$id]); return $stmt->fetch() ?: null; }
function listDocuments(): array { return db()->query('SELECT d.*, (SELECT COUNT(*) FROM exams e WHERE e.document_id = d.id) AS exam_count, (SELECT COUNT(*) FROM flashcards f WHERE f.document_id = d.id) AS flashcard_count FROM documents d ORDER BY d.created_at DESC')->fetchAll(); }
function getLatestExamForDocument(int $documentId): ?array {
    $stmt = db()->prepare('SELECT id, question_count, difficulty, question_type FROM exams WHERE document_id = ? ORDER BY created_at DESC, id DESC LIMIT 1');
    $stmt->execute([$documentId]); $exam = $stmt->fetch();
    if (!$exam) { return null; }
    $questions = db()->prepare('SELECT question_text, question_type, choices_json, correct_answer, explanation FROM exam_questions WHERE exam_id = ? ORDER BY position');
    $questions->execute([$exam['id']]);
    $exam['questions'] = array_map(static function (array $question): array {
        $item = ['question' => $question['question_text'], 'type' => $question['question_type'], 'correct_answer' => $question['correct_answer'], 'explanation' => (string)$question['explanation']];
        if ($question['choices_json'] !== null) { $item['choices'] = json_decode($question['choices_json'], true, 512, JSON_THROW_ON_ERROR); }
        return $item;
    }, $questions->fetchAll());
    return $exam;
}
function getLatestNotesForDocument(int $documentId): ?array {
    $stmt = db()->prepare('SELECT content_json FROM saved_notes WHERE document_id = ? ORDER BY created_at DESC, id DESC LIMIT 1');
    $stmt->execute([$documentId]); $json = $stmt->fetchColumn();
    if (!is_string($json)) { return null; }
    $notes = json_decode($json, true);
    return is_array($notes) ? $notes : null;
}
function getFlashcardsForDocument(int $documentId): array {
    $stmt = db()->prepare('SELECT front_text AS front, back_text AS back FROM flashcards WHERE document_id = ? ORDER BY id');
    $stmt->execute([$documentId]); return $stmt->fetchAll();
}
function saveExam(int $documentId, array $settings, array $questions): int {
    $pdo = db(); $pdo->beginTransaction();
    try { $stmt = $pdo->prepare('INSERT INTO exams (document_id, question_count, difficulty, question_type) VALUES (?, ?, ?, ?)'); $stmt->execute([$documentId, count($questions), $settings['difficulty'], $settings['type']]); $examId = (int)$pdo->lastInsertId();
        $questionStmt = $pdo->prepare('INSERT INTO exam_questions (exam_id, position, question_text, question_type, choices_json, correct_answer, explanation) VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($questions as $position => $question) { $questionStmt->execute([$examId, $position, $question['question'], $question['type'], isset($question['choices']) ? json_encode($question['choices'], JSON_THROW_ON_ERROR) : null, $question['correct_answer'], $question['explanation']]); }
        $pdo->commit(); return $examId;
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
}
function saveAttempt(int $examId, array $questions, array $answers, array $result): int {
    $pdo = db(); $pdo->beginTransaction();
    try { $stmt = $pdo->prepare('INSERT INTO exam_attempts (exam_id, score, total_questions, percentage) VALUES (?, ?, ?, ?)'); $stmt->execute([$examId, $result['score'], $result['total_questions'], $result['percentage']]); $attemptId = (int)$pdo->lastInsertId();
        $questionIds = $pdo->prepare('SELECT id FROM exam_questions WHERE exam_id = ? ORDER BY position'); $questionIds->execute([$examId]); $ids = $questionIds->fetchAll(PDO::FETCH_COLUMN);
        $answerStmt = $pdo->prepare('INSERT INTO attempt_answers (attempt_id, exam_question_id, answer_text, is_correct) VALUES (?, ?, ?, ?)'); foreach ($ids as $i => $questionId) { $answerStmt->execute([$attemptId, $questionId, $answers[$i] ?? '', !empty($result['details'][$i]['correct']) ? 1 : 0]); }
        $pdo->commit(); return $attemptId;
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
}
function saveNotes(int $documentId, array $notes): void { $stmt = db()->prepare('INSERT INTO saved_notes (document_id, content_json) VALUES (?, ?)'); $stmt->execute([$documentId, json_encode($notes, JSON_THROW_ON_ERROR)]); }
function saveFlashcards(int $documentId, array $cards): void { $stmt = db()->prepare('INSERT INTO flashcards (document_id, front_text, back_text) VALUES (?, ?, ?)'); foreach ($cards as $card) { $stmt->execute([$documentId, $card['front'], $card['back']]); } }
