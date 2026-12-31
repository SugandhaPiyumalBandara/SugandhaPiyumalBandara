<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

$pdo = db();
$totalReg     = (int)$pdo->query('SELECT COUNT(*) FROM registrations')->fetchColumn();
$pendingReg   = (int)$pdo->query("SELECT COUNT(*) FROM registrations WHERE status = 'Pending'")->fetchColumn();
$totalLessons = (int)$pdo->query('SELECT COUNT(*) FROM lessons')->fetchColumn();
$totalPapers  = (int)$pdo->query('SELECT COUNT(*) FROM papers')->fetchColumn();
$totalMcqs    = (int)$pdo->query('SELECT COUNT(*) FROM quiz_questions')->fetchColumn();
$totalAtt     = (int)$pdo->query('SELECT COUNT(*) FROM quiz_attempts')->fetchColumn();

$recentRegs = $pdo->query('SELECT * FROM registrations ORDER BY id DESC LIMIT 6')->fetchAll();
$recentQuiz = $pdo->query('SELECT * FROM quiz_attempts ORDER BY id DESC LIMIT 6')->fetchAll();

admin_layout_start('Dashboard Overview', 'dashboard');
?>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-label">Registrations</div>
    <div class="kpi-value"><?= $totalReg ?></div>
    <div class="kpi-note"><?= $pendingReg ?> pending review</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Syllabus Lessons</div>
    <div class="kpi-value"><?= $totalLessons ?></div>
    <div class="kpi-note">Grade 06 – 11 units</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Past &amp; Model Papers</div>
    <div class="kpi-value"><?= $totalPapers ?></div>
    <div class="kpi-note">PDF vault items</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">MCQ Question Bank</div>
    <div class="kpi-value"><?= $totalMcqs ?></div>
    <div class="kpi-note"><?= $totalAtt ?> quiz attempts logged</div>
  </div>
</div>

<div class="card" style="margin-bottom:22px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
  <strong style="margin-right:auto;">Quick Actions</strong>
  <a class="btn btn-sm" href="<?= e(url('admin/lessons.php')) ?>">+ Add / Upload Lesson Note</a>
  <a class="btn btn-sm btn-outline" href="<?= e(url('admin/papers.php')) ?>">+ Upload Paper PDF</a>
  <a class="btn btn-sm btn-outline" href="<?= e(url('admin/quizzes.php')) ?>">+ Add MCQ Question</a>
  <a class="btn btn-sm btn-outline" href="<?= e(url('admin/settings.php')) ?>">Update WhatsApp / Banner</a>
</div>

<div class="grid-2" style="align-items:start;">
  <div>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
      <h2 style="margin:0;font-size:1.1rem;">Recent Student Registrations</h2>
      <a href="<?= e(url('admin/registrations.php')) ?>" style="font-size:0.84rem;font-weight:700;">View all &rarr;</a>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>Student</th><th>Grade</th><th>Mode</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php if (empty($recentRegs)): ?>
            <tr><td colspan="4" class="muted">No registrations yet.</td></tr>
          <?php else: foreach ($recentRegs as $r): ?>
            <tr>
              <td>
                <strong><?= e($r['student_name']) ?></strong><br>
                <span class="mono" style="font-size:0.75rem;color:var(--red);font-weight:700;"><?= e($r['student_id']) ?></span>
                <span class="mono muted" style="font-size:0.75rem;">&middot; <?= e($r['index_number']) ?></span>
              </td>
              <td>Gr <?= str_pad((string)$r['grade'], 2, '0', STR_PAD_LEFT) ?></td>
              <td><?= e($r['class_mode']) ?></td>
              <td>
                <span class="badge <?= $r['status'] === 'Enrolled' ? 'badge-ok' : ($r['status'] === 'Contacted' ? 'badge-warn' : 'badge-muted') ?>">
                  <?= e($r['status']) ?>
                </span>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
      <h2 style="margin:0;font-size:1.1rem;">Recent Quiz Attempts</h2>
      <a href="<?= e(url('admin/quizzes.php')) ?>" style="font-size:0.84rem;font-weight:700;">Manage MCQs &rarr;</a>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>Student</th><th>Scope</th><th>Score</th><th>Time</th></tr>
        </thead>
        <tbody>
          <?php if (empty($recentQuiz)): ?>
            <tr><td colspan="4" class="muted">No quiz attempts yet.</td></tr>
          <?php else: foreach ($recentQuiz as $qa): ?>
            <tr>
              <td><strong><?= e($qa['student_name']) ?></strong><br><span class="muted" style="font-size:0.76rem;">Grade <?= e($qa['grade']) ?></span></td>
              <td><?= e($qa['scope_label']) ?></td>
              <td class="mono"><strong><?= (int)$qa['score'] ?>/<?= (int)$qa['total_questions'] ?></strong> (<?= number_format((float)$qa['percentage'], 0) ?>%)</td>
              <td class="mono"><?= (int)$qa['time_taken_sec'] ?>s</td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php admin_layout_end(); ?>
