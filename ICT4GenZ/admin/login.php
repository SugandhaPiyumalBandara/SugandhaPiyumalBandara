<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/auth.php';

if (admin_logged_in()) {
    header('Location: ' . url('admin/index.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Security check failed. Please refresh and try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } elseif (admin_login($username, $password)) {
        header('Location: ' . url('admin/index.php'));
        exit;
    } else {
        $error = 'Invalid username or password.';
    }
}
$flash = flash_get();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Login | <?= e(setting('site_name')) ?></title>
  <link rel="icon" type="image/png" href="<?= e(url('assets/img/icon.png')) ?>">
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;700&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body style="background:#050507;color:#fff;min-height:100vh;display:grid;place-items:center;padding:20px;background-image:radial-gradient(circle at 50% 0%,rgba(214,0,7,0.22),transparent 52%);">
  <div style="width:100%;max-width:410px;background:#111116;border:1px solid #262632;border-top:4px solid #d60007;border-radius:14px;padding:30px;">
    <img src="<?= e(url('assets/img/logo.png')) ?>" alt="ICT4GenZ" style="height:46px;width:auto;display:block;margin:0 auto 18px;">
    <h1 style="text-align:center;font-size:1.35rem;margin:0 0 6px;">Teacher Admin Portal</h1>
    <p style="text-align:center;color:#9b9bae;font-size:0.86rem;margin:0 0 22px;">Sign in to manage students, lessons, papers &amp; quizzes.</p>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php elseif ($flash): ?>
      <div class="alert alert-info"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <form method="post" class="form-grid">
      <?= csrf_field() ?>
      <label class="field" style="color:#e4e4ec;">
        Username
        <input type="text" name="username" required autofocus autocomplete="username" style="background:#181820;border-color:#323240;color:#fff;">
      </label>
      <label class="field" style="color:#e4e4ec;">
        Password
        <input type="password" name="password" required autocomplete="current-password" style="background:#181820;border-color:#323240;color:#fff;">
      </label>
      <button type="submit" class="btn" style="width:100%;margin-top:6px;">Sign In</button>
    </form>

    <div style="text-align:center;margin-top:18px;font-size:0.84rem;">
      <a href="<?= e(url('index.php')) ?>" style="color:#9e9eb0;">&larr; Back to Public Site</a>
    </div>
  </div>
</body>
</html>
