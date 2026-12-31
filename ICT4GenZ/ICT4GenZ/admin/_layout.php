<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/auth.php';
require_admin();

function admin_layout_start(string $title, string $active): void {
    $flash = flash_get();
    $u = admin_user();
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e($title) ?> | ICT4GenZ Admin</title>
  <link rel="icon" type="image/png" href="<?= e(url('assets/img/icon.png')) ?>">
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;700&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
  <script>
    (function(){
      try {
        var t = localStorage.getItem('ict4genz_theme');
        if (t === 'dark') document.documentElement.setAttribute('data-theme', 'dark');
      } catch(e){}
    })();
  </script>
</head>
<body class="admin-body">
<div class="admin-shell">
  <aside class="admin-sidebar">
    <a class="admin-brand" href="<?= e(url('admin/index.php')) ?>">
      <img src="<?= e(url('assets/img/logo-nav.png')) ?>" alt="ICT4GenZ">
      <span>ADMIN</span>
    </a>
    <nav class="admin-nav" aria-label="Admin navigation">
      <a href="<?= e(url('admin/index.php')) ?>" class="<?= $active === 'dashboard' ? 'active' : '' ?>">&#9632; Dashboard</a>
      <a href="<?= e(url('admin/registrations.php')) ?>" class="<?= $active === 'registrations' ? 'active' : '' ?>">&#128101; Registrations</a>
      <a href="<?= e(url('admin/lessons.php')) ?>" class="<?= $active === 'lessons' ? 'active' : '' ?>">&#128218; Lessons &amp; Notes</a>
      <a href="<?= e(url('admin/papers.php')) ?>" class="<?= $active === 'papers' ? 'active' : '' ?>">&#128196; Past Papers</a>
      <a href="<?= e(url('admin/quizzes.php')) ?>" class="<?= $active === 'quizzes' ? 'active' : '' ?>">&#10067; MCQ Questions</a>
      <a href="<?= e(url('admin/classes.php')) ?>" class="<?= $active === 'classes' ? 'active' : '' ?>">&#128197; Class Schedule</a>
      <a href="<?= e(url('admin/settings.php')) ?>" class="<?= $active === 'settings' ? 'active' : '' ?>">&#9881; Site Settings</a>
    </nav>
    <div class="admin-sidebar-foot">
      <a href="<?= e(url('index.php')) ?>" target="_blank" style="color:#b7b7c6;font-size:0.84rem;padding:8px 12px;">&#8599; View Public Site</a>
      <a href="<?= e(url('admin/logout.php')) ?>" style="color:#ff6b78;font-size:0.84rem;padding:8px 12px;font-weight:700;">&#10140; Sign Out</a>
    </div>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar">
      <h1><?= e($title) ?></h1>
      <div style="display:flex;align-items:center;gap:10px;">
        <span class="muted" style="font-size:0.84rem;">Signed in as <strong><?= e($u['display_name']) ?></strong></span>
        <button type="button" class="icon-btn" id="themeToggle" title="Toggle theme" aria-label="Toggle theme">&#9790;</button>
      </div>
    </header>
    <div class="admin-content">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type'] === 'success' ? 'success' : ($flash['type'] === 'error' ? 'error' : 'info')) ?>" role="status">
          <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>
    <?php
}

function admin_layout_end(): void {
    ?>
    </div>
  </div>
</div>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
    <?php
}
