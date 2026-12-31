<?php
declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';
require_student_or_admin();

$type = (string)($_GET['type'] ?? '');
$id   = (int)($_GET['id'] ?? 0);

if ($id <= 0 || !in_array($type, ['lesson', 'paper', 'marking'], true)) {
    http_response_code(400);
    exit('Invalid download request.');
}

$pdo = db();
$subdir = '';
$filename = '';
$downloadName = '';

if ($type === 'lesson') {
    $stmt = $pdo->prepare('SELECT title, note_file FROM lessons WHERE id = ? AND is_published = 1 LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row || empty($row['note_file'])) {
        http_response_code(404);
        exit('Notes file not found.');
    }
    $subdir = 'notes';
    $filename = basename($row['note_file']);
    $ext = pathinfo($filename, PATHINFO_EXTENSION);
    $downloadName = preg_replace('/[^a-zA-Z0-9_\-]+/', '_', $row['title']) . '.' . $ext;
    $pdo->prepare('UPDATE lessons SET downloads = downloads + 1 WHERE id = ?')->execute([$id]);
} else {
    $stmt = $pdo->prepare('SELECT title, paper_file, marking_file FROM papers WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    $col = $type === 'marking' ? 'marking_file' : 'paper_file';
    if (!$row || empty($row[$col])) {
        http_response_code(404);
        exit('File not found.');
    }
    $subdir = 'papers';
    $filename = basename($row[$col]);
    $ext = pathinfo($filename, PATHINFO_EXTENSION);
    $suffix = $type === 'marking' ? '_Marking_Scheme' : '';
    $downloadName = preg_replace('/[^a-zA-Z0-9_\-]+/', '_', $row['title']) . $suffix . '.' . $ext;
    $pdo->prepare('UPDATE papers SET downloads = downloads + 1 WHERE id = ?')->execute([$id]);
}

$fullPath = __DIR__ . '/uploads/' . $subdir . '/' . $filename;
if (!is_file($fullPath)) {
    http_response_code(404);
    exit('File is missing on server.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($fullPath) ?: 'application/octet-stream';

header('Content-Description: File Transfer');
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($fullPath));
header('X-Content-Type-Options: nosniff');
readfile($fullPath);
exit;
