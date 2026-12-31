<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

const DB_HOST = '127.0.0.1';
const DB_NAME = 'ict4genz';
const DB_USER = 'root';
const DB_PASS = '';

const APP_BASE = '/ICT4GenZ';

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            $opts
        );
    } catch (PDOException $e) {
        // Attempt auto-import if database does not exist yet
        if ($e->getCode() === 1049 || str_contains($e->getMessage(), 'Unknown database')) {
            $boot = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, $opts);
            $schemaFile = dirname(__DIR__) . '/database/schema.sql';
            if (is_file($schemaFile)) {
                $sql = file_get_contents($schemaFile);
                if ($sql !== false) {
                    $boot->exec($sql);
                }
            }
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                $opts
            );
        } else {
            http_response_code(500);
            exit('Database connection error. Please ensure MySQL is running in XAMPP.');
        }
    }

    return $pdo;
}

function e(?string $value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string {
    $path = ltrim($path, '/');
    return $path === '' ? APP_BASE . '/' : APP_BASE . '/' . $path;
}

function settings_all(): array {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $defaults = [
        'site_name'         => 'ICT4GenZ',
        'teacher_name'      => 'Sugandha Piyumal Bandara',
        'tagline'           => 'Understand O/L ICT, one bit at a time.',
        'whatsapp_number'   => '94725455338',
        'contact_phone'     => '072 545 5338',
        'contact_email'     => 'ict4genz@gmail.com',
        'location_text'     => 'Colombo & Island-wide Online via Zoom',
        'announcement'      => '',
        'show_announcement' => '0',
    ];
    try {
        $rows = db()->query('SELECT `key`, `value` FROM `settings`')->fetchAll();
        foreach ($rows as $row) {
            $defaults[$row['key']] = $row['value'];
        }
    } catch (Throwable $ignored) {}
    $cache = $defaults;
    return $cache;
}

function setting(string $key, string $fallback = ''): string {
    $all = settings_all();
    return $all[$key] ?? $fallback;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool {
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function flash_set(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array {
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

function upload_document(array $file, string $subdir, array $allowedExts = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip'], int $maxBytes = 15728640): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload failed (error code ' . (int)$file['error'] . ').');
    }
    if (($file['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException('File is too large. Maximum allowed size is 15 MB.');
    }

    $orig = (string)($file['name'] ?? '');
    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        throw new RuntimeException('Invalid file type. Allowed: ' . implode(', ', $allowedExts));
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $blockedMimes = ['text/x-php', 'application/x-httpd-php', 'application/x-php', 'text/html', 'application/javascript'];
    if ($mime !== false && in_array($mime, $blockedMimes, true)) {
        throw new RuntimeException('Disallowed file content detected.');
    }

    $dir = dirname(__DIR__) . '/uploads/' . trim($subdir, '/');
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Could not create upload directory.');
    }

    $safeName = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $dest = $dir . '/' . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Failed to save uploaded file.');
    }

    return $safeName;
}

function delete_upload(string $subdir, ?string $filename): void {
    if (!$filename) {
        return;
    }
    $clean = basename($filename);
    $path = dirname(__DIR__) . '/uploads/' . trim($subdir, '/') . '/' . $clean;
    if (is_file($path)) {
        @unlink($path);
    }
}

function whatsapp_link(string $text = ''): string {
    $digits = preg_replace('/\D+/', '', setting('whatsapp_number', '94725455338'));
    $base = 'https://wa.me/' . $digits;
    return $text !== '' ? $base . '?text=' . rawurlencode($text) : $base;
}

function next_id_sequence(PDO $pdo, string $scope): int {
    $st = $pdo->prepare(
        'INSERT INTO id_counters (scope, last_num) VALUES (?, LAST_INSERT_ID(1))
         ON DUPLICATE KEY UPDATE last_num = LAST_INSERT_ID(last_num + 1)'
    );
    $st->execute([$scope]);
    return (int)$pdo->query('SELECT LAST_INSERT_ID()')->fetchColumn();
}

function register_student(string $name, string $phone, string $grade, string $mode, string $school, string $username, string $password): array {
    $pdo = db();
    $year = date('Y');
    $grPad = str_pad($grade, 2, '0', STR_PAD_LEFT);
    $token = bin2hex(random_bytes(12));
    $cleanUsername = strtolower(trim($username));

    if (!preg_match('/^[a-z0-9._-]{3,30}$/', $cleanUsername)) {
        throw new RuntimeException('Username must be 3–30 characters (letters, numbers, dot, underscore or hyphen only).');
    }
    if (strlen($password) < 6) {
        throw new RuntimeException('Password must be at least 6 characters long.');
    }

    $chk = $pdo->prepare('SELECT 1 FROM registrations WHERE LOWER(username) = ? LIMIT 1');
    $chk->execute([$cleanUsername]);
    if ($chk->fetchColumn()) {
        throw new RuntimeException('That username is already taken. Please choose a different username.');
    }

    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    $pdo->beginTransaction();
    try {
        $studentSeq = next_id_sequence($pdo, 'student_' . $year);
        $indexSeq   = next_id_sequence($pdo, 'index_G' . $grPad . '_' . $year);

        $studentId   = sprintf('I4G-%s-%04d', $year, $studentSeq);
        $indexNumber = sprintf('G%s-%s-%03d', $grPad, $year, $indexSeq);

        $stmt = $pdo->prepare(
            'INSERT INTO registrations (student_id, index_number, card_token, username, password_hash, student_name, phone, grade, class_mode, school)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $studentId,
            $indexNumber,
            $token,
            $cleanUsername,
            $passwordHash,
            $name,
            $phone,
            $grade,
            $mode,
            mb_substr($school, 0, 140),
        ]);
        $id = (int)$pdo->lastInsertId();
        $pdo->commit();

        return [
            'id'           => $id,
            'student_id'   => $studentId,
            'index_number' => $indexNumber,
            'card_token'   => $token,
            'username'     => $cleanUsername,
            'student_name' => $name,
            'phone'        => $phone,
            'grade'        => $grade,
            'class_mode'   => $mode,
            'school'       => $school,
            'status'       => 'Pending',
            'created_at'   => date('Y-m-d H:i:s'),
        ];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ((int)($e->errorInfo[1] ?? 0) === 1062) {
            throw new RuntimeException('That username is already taken. Please choose a different username.');
        }
        throw $e;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
