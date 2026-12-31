<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function admin_logged_in(): bool {
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void {
    if (!admin_logged_in()) {
        flash_set('error', 'Please sign in to access the admin dashboard.');
        header('Location: ' . url('admin/login.php'));
        exit;
    }
}

function admin_user(): array {
    return [
        'id'           => $_SESSION['admin_id'] ?? 0,
        'username'     => $_SESSION['admin_username'] ?? '',
        'display_name' => $_SESSION['admin_name'] ?? 'Admin',
    ];
}

function admin_login(string $username, string $password): bool {
    $stmt = db()->prepare('SELECT id, username, display_name, password_hash FROM admins WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($password, $row['password_hash'])) {
        return false;
    }
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$row['id'];
    $_SESSION['admin_username'] = $row['username'];
    $_SESSION['admin_name'] = $row['display_name'];
    return true;
}

function admin_logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ============================================================
   Student Authentication & Site Gate
   ============================================================ */

function student_logged_in(): bool {
    return !empty($_SESSION['student_reg_id']);
}

function student_user(): ?array {
    if (!student_logged_in()) {
        return null;
    }
    return [
        'id'           => (int)$_SESSION['student_reg_id'],
        'student_id'   => (string)($_SESSION['student_code'] ?? ''),
        'index_number' => (string)($_SESSION['student_index'] ?? ''),
        'card_token'   => (string)($_SESSION['student_token'] ?? ''),
        'username'     => (string)($_SESSION['student_username'] ?? ''),
        'student_name' => (string)($_SESSION['student_name'] ?? ''),
        'grade'        => (string)($_SESSION['student_grade'] ?? '10'),
        'class_mode'   => (string)($_SESSION['student_mode'] ?? 'Online'),
    ];
}

function set_student_session(array $row, bool $regenerate = true): void {
    if ($regenerate) {
        session_regenerate_id(true);
    }
    $_SESSION['student_reg_id']   = (int)$row['id'];
    $_SESSION['student_code']     = (string)$row['student_id'];
    $_SESSION['student_index']    = (string)$row['index_number'];
    $_SESSION['student_token']    = (string)$row['card_token'];
    $_SESSION['student_username'] = (string)$row['username'];
    $_SESSION['student_name']     = (string)$row['student_name'];
    $_SESSION['student_grade']    = (string)$row['grade'];
    $_SESSION['student_mode']     = (string)($row['class_mode'] ?? 'Online');
}

function student_login(string $identifier, string $password): bool {
    $id = trim($identifier);
    if ($id === '' || $password === '') {
        return false;
    }
    $st = db()->prepare(
        'SELECT * FROM registrations
         WHERE LOWER(username) = LOWER(?)
            OR UPPER(student_id) = UPPER(?)
            OR UPPER(index_number) = UPPER(?)
         LIMIT 1'
    );
    $st->execute([$id, $id, $id]);
    $row = $st->fetch();
    if (!$row || empty($row['password_hash']) || !password_verify($password, (string)$row['password_hash'])) {
        return false;
    }
    set_student_session($row, true);
    return true;
}

function student_logout(): void {
    unset(
        $_SESSION['student_reg_id'],
        $_SESSION['student_code'],
        $_SESSION['student_index'],
        $_SESSION['student_token'],
        $_SESSION['student_username'],
        $_SESSION['student_name'],
        $_SESSION['student_grade'],
        $_SESSION['student_mode']
    );
    session_regenerate_id(true);
}

function safe_next_path(?string $next): string {
    $next = trim((string)$next);
    if ($next === '' || !str_starts_with($next, APP_BASE . '/') || str_contains($next, '//') || str_contains($next, "\n")) {
        return url('index.php');
    }
    return $next;
}

function require_student_or_admin(): void {
    if (student_logged_in() || admin_logged_in()) {
        return;
    }
    $reqUri = (string)($_SERVER['REQUEST_URI'] ?? '');
    $next = '';
    if ($reqUri !== '' && str_starts_with($reqUri, APP_BASE . '/') && !str_contains($reqUri, 'login.php') && !str_contains($reqUri, 'logout.php')) {
        $next = '&next=' . rawurlencode($reqUri);
    }
    header('Location: ' . url('login.php?tab=register' . $next));
    exit;
}

function require_student_or_admin_api(): void {
    if (student_logged_in() || admin_logged_in()) {
        return;
    }
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Please sign in first.']);
    exit;
}
