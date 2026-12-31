<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/auth.php';
require_student_or_admin_api();
$me = student_user();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload']);
    exit;
}

if (!verify_csrf($data['csrf_token'] ?? null)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Security token expired. Please refresh the page.']);
    exit;
}

$name  = trim((string)($data['student_name'] ?? ''));
$grade = (string)($data['grade'] ?? '10');
$scope = trim((string)($data['scope_label'] ?? 'Mixed Quiz'));
$score = (int)($data['score'] ?? 0);
$total = (int)($data['total_questions'] ?? 0);
$time  = max(0, (int)($data['time_taken_sec'] ?? 0));

if ($name === '' || mb_strlen($name) > 90) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Please enter your name (1–90 characters).']);
    exit;
}
if (!in_array($grade, ['6', '7', '8', '9', '10', '11'], true)) {
    $grade = '10';
}
if ($total <= 0 || $total > 200 || $score < 0 || $score > $total) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Invalid score values.']);
    exit;
}

$pct = round(($score / $total) * 100, 2);

$stmt = db()->prepare(
    'INSERT INTO quiz_attempts (registration_id, student_name, grade, scope_label, score, total_questions, percentage, time_taken_sec)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([$me['id'] ?? null, $name, $grade, mb_substr($scope, 0, 120), $score, $total, $pct, $time]);

echo json_encode([
    'ok' => true,
    'percentage' => $pct,
    'message' => 'Score saved to the ICT4GenZ leaderboard!'
]);
