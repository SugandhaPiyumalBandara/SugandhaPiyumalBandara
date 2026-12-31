<?php
declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';
require_student_or_admin();

$grade = (string)($_GET['grade'] ?? '');
$q = trim((string)($_GET['q'] ?? ''));

$sql = 'SELECT * FROM lessons WHERE is_published = 1';
$params = [];
if (in_array($grade, ['6', '7', '8', '9', '10', '11'], true)) {
    $sql .= ' AND grade = ?';
    $params[] = $grade;
}
if ($q !== '') {
    $sql .= ' AND (title LIKE ? OR summary LIKE ? OR content LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
$sql .= ' ORDER BY CAST(grade AS UNSIGNED) ASC, unit_no ASC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$lessons = $stmt->fetchAll();

// Map quiz counts per lesson
$qcRows = db()->query('SELECT lesson_id, COUNT(*) AS cnt FROM quiz_questions WHERE lesson_id IS NOT NULL GROUP BY lesson_id')->fetchAll();
$quizCounts = [];
foreach ($qcRows as $row) {
    $quizCounts[(int)$row['lesson_id']] = (int)$row['cnt'];
}

$pageTitle = 'Lessons & PDF Notes | ' . setting('site_name');
$activeNav = 'lessons';
require __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="wrap">
    <div class="section-kicker" style="color:#ff6b78;">// Grade 06 – 11 ICT Syllabus</div>
    <h1>Grade 06 – 11 Lessons</h1>
    <p>Browse every syllabus unit across Junior &amp; O/L ICT with clear explanations, downloadable PDF notes, and practice MCQs.</p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <form method="get" class="filter-bar">
      <div class="tab-pills">
        <a class="pill <?= $grade === '' ? 'active' : '' ?>" href="<?= e(url('lessons.php' . ($q !== '' ? '?q=' . urlencode($q) : ''))) ?>">All</a>
        <?php foreach (['6', '7', '8', '9', '10', '11'] as $g): ?>
          <a class="pill <?= $grade === $g ? 'active' : '' ?>" href="<?= e(url('lessons.php?grade=' . $g . ($q !== '' ? '&q=' . urlencode($q) : ''))) ?>">Gr <?= $g ?></a>
        <?php endforeach; ?>
      </div>
      <?php if (in_array($grade, ['6', '7', '8', '9', '10', '11'], true)): ?>
        <input type="hidden" name="grade" value="<?= e($grade) ?>">
      <?php endif; ?>
      <input type="search" name="q" placeholder="Search units (e.g. binary, HTML, logic gates)..." value="<?= e($q) ?>">
      <button type="submit" class="btn btn-sm">Search</button>
    </form>

    <?php if (empty($lessons)): ?>
      <div class="empty-state">
        <h3 style="margin:0 0 6px;">No matching lessons found</h3>
        <p style="margin:0 0 14px;">Try clearing your search term or switching grade filters.</p>
        <a class="btn btn-sm btn-outline" href="<?= e(url('lessons.php')) ?>">Reset Filters</a>
      </div>
    <?php else: ?>
      <div class="grid-2" style="align-items:start;">
        <?php foreach ($lessons as $idx => $l): ?>
          <?php $lid = (int)$l['id']; $qCount = $quizCounts[$lid] ?? 0; ?>
          <details class="lesson-card" id="unit-<?= $lid ?>" <?= $idx < 2 ? 'open' : '' ?>>
            <summary>
              <div>
                <div class="lesson-meta">
                  <span class="badge">Grade <?= e($l['grade']) ?></span>
                  <span class="mono muted" style="font-size:0.75rem;font-weight:700;">UNIT <?= str_pad((string)$l['unit_no'], 2, '0', STR_PAD_LEFT) ?></span>
                  <?php if (!empty($l['note_file'])): ?>
                    <span class="badge badge-ok">PDF Ready</span>
                  <?php endif; ?>
                </div>
                <span class="lesson-title"><?= e($l['title']) ?></span>
                <span class="lesson-summary"><?= e($l['summary']) ?></span>
              </div>
              <span class="lesson-chevron" aria-hidden="true">&#9662;</span>
            </summary>
            <div class="lesson-body">
              <p><?= nl2br(e($l['content'])) ?></p>
              <div class="lesson-actions">
                <?php if (!empty($l['note_file'])): ?>
                  <a class="btn btn-sm" href="<?= e(url('download.php?type=lesson&id=' . $lid)) ?>">
                    &#11015; <?= e($l['note_label'] ?: 'Download PDF Notes') ?>
                  </a>
                  <span class="muted" style="font-size:0.78rem;"><?= (int)$l['downloads'] ?> downloads</span>
                <?php else: ?>
                  <span class="badge badge-muted">Notes upload coming soon</span>
                <?php endif; ?>

                <?php if ($qCount > 0): ?>
                  <a class="btn btn-sm btn-outline" href="<?= e(url('quiz.php?lesson=' . $lid)) ?>">
                    Practice Quiz (<?= $qCount ?> MCQs) &rarr;
                  </a>
                <?php endif; ?>
              </div>
            </div>
          </details>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
