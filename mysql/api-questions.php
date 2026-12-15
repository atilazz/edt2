<?php
declare(strict_types=1);
require_once __DIR__ . '/../azmoon-editor.php';
header('Content-Type: application/json; charset=utf-8');

$dbHost = getenv('AZMOON_DB_HOST') ?: '127.0.0.1';
$dbName = getenv('AZMOON_DB_NAME') ?: 'azmoon_db';
$dbUser = getenv('AZMOON_DB_USER') ?: 'root';
$dbPass = getenv('AZMOON_DB_PASS') ?: '';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    $pdo->exec("CREATE TABLE IF NOT EXISTS azmoon_questions (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL DEFAULT '',
        score VARCHAR(32) NOT NULL DEFAULT '1',
        body_html LONGTEXT NOT NULL,
        answer_html LONGTEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

    if ($method === 'GET') {
        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT * FROM azmoon_questions WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $id]);
            echo json_encode(['ok' => true, 'data' => $stmt->fetch() ?: null], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $rows = $pdo->query('SELECT * FROM azmoon_questions ORDER BY id DESC LIMIT 200')->fetchAll();
        echo json_encode(['ok' => true, 'data' => $rows], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' || $method === 'PUT') {
        $payload = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($payload)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Invalid JSON'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $title      = trim((string) ($payload['title'] ?? ''));
        $score      = trim((string) ($payload['score'] ?? '1'));
        $bodyHtml   = AzmoonEditor::sanitizeHtml((string) ($payload['body_html'] ?? ''));
        $answerHtml = AzmoonEditor::sanitizeHtml((string) ($payload['answer_html'] ?? ''));

        if ($method === 'PUT' || $id > 0) {
            $targetId = $id > 0 ? $id : (int) ($payload['id'] ?? 0);
            $stmt = $pdo->prepare('UPDATE azmoon_questions SET title = :title, score = :score, body_html = :b, answer_html = :a WHERE id = :id');
            $stmt->execute([':title' => $title, ':score' => $score, ':b' => $bodyHtml, ':a' => $answerHtml, ':id' => $targetId]);
            echo json_encode(['ok' => true, 'id' => $targetId], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo->prepare('INSERT INTO azmoon_questions (title, score, body_html, answer_html) VALUES (:title, :score, :b, :a)');
        $stmt->execute([':title' => $title, ':score' => $score, ':b' => $bodyHtml, ':a' => $answerHtml]);
        http_response_code(201);
        echo json_encode(['ok' => true, 'id' => (int) $pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'DELETE' && $id > 0) {
        $stmt = $pdo->prepare('DELETE FROM azmoon_questions WHERE id = :id');
        $stmt->execute([':id' => $id]);
        echo json_encode(['ok' => true, 'deleted' => $stmt->rowCount()], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database error'], JSON_UNESCAPED_UNICODE);
}
