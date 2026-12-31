<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/auth.php';

$pageTitle = $pageTitle ?? (setting('site_name') . ' | Grade 6 – 11 ICT Tuition');
$pageDesc  = $pageDesc ?? 'ICT lessons, downloadable PDF notes, past papers, interactive labs, and MCQ quizzes for Grade 6 to 11 students.';
$activeNav = $activeNav ?? '';
$extraJs   = $extraJs ?? [];
$showAnnounce = setting('show_announcement', '0') === '1' && trim(setting('announcement')) !== '';
$curStudent = student_user();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($pageDesc) ?>">
  <link rel="icon" type="image/png" href="<?= e(url('assets/img/icon.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;700&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
  <script>
    (function(){
      try {
        var t = localStorage.getItem('ict4genz_theme');
        if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
          document.documentElement.setAttribute('data-theme', 'dark');
        }
      } catch(e){}
    })();
  </script>
</head>
<body>
<?php if ($showAnnounce): ?>
  <div class="announce">
    <?= e(setting('announcement')) ?>
    <a href="<?= e(url($curStudent ? 'student-id.php' : 'index.php#classes')) ?>"><?= $curStudent ? 'View My ID Card' : 'Class Schedule' ?> &rarr;</a>
  </div>
<?php endif; ?>

<header class="site-nav">
  <div class="wrap nav-inner">
    <a class="nav-brand" href="<?= e(url('index.php')) ?>">
      <img src="<?= e(url('assets/img/logo-nav.png')) ?>" alt="ICT4GenZ Logo">
      <span>-Sugandha Piyumal Bandara</span>
    </a>

    <nav class="nav-links" id="navLinks" aria-label="Primary navigation">
      <a href="<?= e(url('index.php')) ?>" class="<?= $activeNav === 'home' ? 'active' : '' ?>">Home</a>
      <a href="<?= e(url('lessons.php')) ?>" class="<?= $activeNav === 'lessons' ? 'active' : '' ?>">Lessons</a>
      <a href="<?= e(url('papers.php')) ?>" class="<?= $activeNav === 'papers' ? 'active' : '' ?>">Papers</a>
      <a href="<?= e(url('tools.php')) ?>" class="<?= $activeNav === 'tools' ? 'active' : '' ?>">ICT Lab</a>
      <a href="<?= e(url('quiz.php')) ?>" class="<?= $activeNav === 'quiz' ? 'active' : '' ?>">Quiz</a>
      <a href="<?= e(url('index.php#classes')) ?>" class="<?= $activeNav === 'classes' ? 'active' : '' ?>">Classes</a>
      <?php if ($curStudent): ?>
        <a href="<?= e(url('student-id.php')) ?>" class="<?= $activeNav === 'card' ? 'active' : '' ?>">My ID</a>
        <a href="<?= e(url('logout.php')) ?>" class="btn btn-sm btn-dark-outline" style="color:#fff;" title="Signed in as @<?= e($curStudent['username']) ?>">Sign Out</a>
      <?php elseif (admin_logged_in()): ?>
        <a href="<?= e(url('admin/index.php')) ?>" class="btn btn-sm" style="color:#fff;">Admin Panel</a>
      <?php else: ?>
        <a href="<?= e(url('login.php?tab=register')) ?>" class="btn btn-sm" style="color:#fff;">Register</a>
      <?php endif; ?>
    </nav>

    <div class="nav-actions">
      <button type="button" class="icon-btn" id="themeToggle" aria-label="Toggle dark or light theme" title="Toggle theme">&#9790;</button>
      <a href="<?= e(url('admin/login.php')) ?>" class="icon-btn" aria-label="Admin Portal" title="Admin Portal">&#9881;</a>
      <button type="button" class="icon-btn nav-toggle" id="navToggle" aria-expanded="false" aria-controls="navLinks" aria-label="Open menu">&#9776;</button>
    </div>
  </div>
</header>
<main>
