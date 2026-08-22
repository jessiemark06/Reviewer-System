<?php
declare(strict_types=1);

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) { return $pdo; }
    try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        ensureDatabaseSchema($pdo);
        return $pdo;
    } catch (PDOException $e) {
        throw new RuntimeException('Database connection failed. Create the database and set DB_HOST, DB_NAME, DB_USER, and DB_PASS in .env.');
    }
}

function ensureDatabaseSchema(PDO $pdo): void {
    static $ready = false;
    if ($ready) { return; }
    $queries = [
        'CREATE TABLE IF NOT EXISTS documents (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, original_name VARCHAR(255) NOT NULL, stored_name VARCHAR(100) NOT NULL UNIQUE, mime_type VARCHAR(150) NOT NULL, file_size BIGINT UNSIGNED NOT NULL, title VARCHAR(255) NOT NULL, subject_name VARCHAR(120) NOT NULL DEFAULT \'General\', tags VARCHAR(500) NOT NULL DEFAULT \'\', extracted_text LONGTEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS exams (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, document_id BIGINT UNSIGNED NOT NULL, question_count INT UNSIGNED NOT NULL, difficulty VARCHAR(20) NOT NULL, question_type VARCHAR(30) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, CONSTRAINT fk_exams_document FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS exam_questions (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, exam_id BIGINT UNSIGNED NOT NULL, position INT UNSIGNED NOT NULL, question_text TEXT NOT NULL, question_type VARCHAR(30) NOT NULL, choices_json TEXT NULL, correct_answer TEXT NOT NULL, explanation TEXT NULL, CONSTRAINT fk_questions_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS exam_attempts (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, exam_id BIGINT UNSIGNED NOT NULL, score INT UNSIGNED NOT NULL, total_questions INT UNSIGNED NOT NULL, percentage DECIMAL(5,2) NOT NULL, completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, CONSTRAINT fk_attempts_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS attempt_answers (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, attempt_id BIGINT UNSIGNED NOT NULL, exam_question_id BIGINT UNSIGNED NOT NULL, answer_text TEXT NULL, is_correct TINYINT(1) NOT NULL, CONSTRAINT fk_answers_attempt FOREIGN KEY (attempt_id) REFERENCES exam_attempts(id) ON DELETE CASCADE, CONSTRAINT fk_answers_question FOREIGN KEY (exam_question_id) REFERENCES exam_questions(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS saved_notes (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, document_id BIGINT UNSIGNED NOT NULL, content_json LONGTEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, CONSTRAINT fk_notes_document FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS flashcards (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, document_id BIGINT UNSIGNED NOT NULL, front_text TEXT NOT NULL, back_text TEXT NOT NULL, next_review_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, review_count INT UNSIGNED NOT NULL DEFAULT 0, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, CONSTRAINT fk_cards_document FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
    ];
    foreach ($queries as $query) { $pdo->exec($query); }
    // Upgrades installations created before large extracted documents were supported.
    $pdo->exec('ALTER TABLE documents MODIFY extracted_text LONGTEXT NOT NULL');
    $ready = true;
}
