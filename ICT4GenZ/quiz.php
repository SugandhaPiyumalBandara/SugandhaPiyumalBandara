<?php
declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';
require_student_or_admin();
$me = student_user();

$gradeFilter  = (string)($_GET['grade'] ?? '');
$lessonFilter = (int)($_GET['lesson'] ?? 0);

$sql = 'SELECT q.id, q.grade, q.lesson_id, q.question, q.option_a, q.option_b, q.option_c, q.option_d,
               q.correct_option, q.explanation, l.title AS lesson_title
        FROM quiz_questions q
        LEFT JOIN lessons l ON l.id = q.lesson_id
        WHERE 1=1';
$params = [];

$scopeLabel = 'All Topics';
if ($lessonFilter > 0) {
    $sql .= ' AND q.lesson_id = ?';
    $params[] = $lessonFilter;
    $lt = db()->prepare('SELECT title FROM lessons WHERE id = ?');
    $lt->execute([$lessonFilter]);
    $scopeLabel = (string)($lt->fetchColumn() ?: 'Selected Lesson');
} elseif (in_array($gradeFilter, ['6', '7', '8', '9', '10', '11'], true)) {
    $sql .= ' AND q.grade = ?';
    $params[] = $gradeFilter;
    $scopeLabel = 'Grade ' . $gradeFilter . ' Mix';
}
$sql .= ' ORDER BY RAND() LIMIT 20';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$questions = $stmt->fetchAll();

// Lesson dropdown options that have MCQs
$availableLessons = db()->query(
    'SELECT l.id, l.grade, l.unit_no, l.title, COUNT(q.id) AS cnt
     FROM lessons l
     INNER JOIN quiz_questions q ON q.lesson_id = l.id
     GROUP BY l.id
     ORDER BY l.grade ASC, l.unit_no ASC'
)->fetchAll();

// Leaderboard
$leaders = db()->query(
    'SELECT student_name, grade, scope_label, score, total_questions, percentage, time_taken_sec
     FROM quiz_attempts
     ORDER BY percentage DESC, total_questions DESC, time_taken_sec ASC
     LIMIT 8'
)->fetchAll();

$payload = array_map(static fn($r) => [
    'id'          => (int)$r['id'],
    'grade'       => $r['grade'],
    'lesson'      => $r['lesson_title'] ?: 'General ICT',
    'question'    => $r['question'],
    'options'     => [$r['option_a'], $r['option_b'], $r['option_c'], $r['option_d']],
    'correct'     => (int)$r['correct_option'],
    'explanation' => $r['explanation'],
], $questions);

$pageTitle = 'MCQ Quiz Center | ' . setting('site_name');
$activeNav = 'quiz';
$extraJs = [url('assets/js/quiz.js')];
require __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="wrap">
    <div class="section-kicker" style="color:#ff6b78;">// Practice &amp; Compete</div>
    <h1>MCQ Quiz Center</h1>
    <p>Test your knowledge with instant feedback, step-by-step exam explanations, live timer, and the class leaderboard.</p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <form method="get" class="filter-bar">
      <div class="tab-pills">
        <a class="pill <?= ($gradeFilter === '' && $lessonFilter === 0) ? 'active' : '' ?>" href="<?= e(url('quiz.php')) ?>">All</a>
        <?php foreach (['6', '7', '8', '9', '10', '11'] as $g): ?>
          <a class="pill <?= ($gradeFilter === $g && $lessonFilter === 0) ? 'active' : '' ?>" href="<?= e(url('quiz.php?grade=' . $g)) ?>">Gr <?= $g ?></a>
        <?php endforeach; ?>
      </div>
      <select name="lesson" onchange="this.form.submit()" aria-label="Filter by lesson unit">
        <option value="0">Filter by Specific Unit...</option>
        <?php foreach ($availableLessons as $al): ?>
          <option value="<?= (int)$al['id'] ?>" <?= $lessonFilter === (int)$al['id'] ? 'selected' : '' ?>>
            Gr <?= e($al['grade']) ?> · U<?= (int)$al['unit_no'] ?>: <?= e($al['title']) ?> (<?= (int)$al['cnt'] ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </form>

    <div class="quiz-shell">
      <div>
        <?php if (empty($payload)): ?>
          <div class="empty-state">
            <h3 style="margin:0 0 6px;">No questions available for this filter yet</h3>
            <p style="margin:0 0 14px;">Teachers can add more MCQs from the Admin Dashboard.</p>
            <a class="btn btn-sm" href="<?= e(url('quiz.php')) ?>">Try All Topics</a>
          </div>
        <?php else: ?>
          <div id="quizApp"
               data-api="<?= e(url('api/submit_quiz.php')) ?>"
               data-csrf="<?= e(csrf_token()) ?>"
               data-scope="<?= e($scopeLabel) ?>"
               data-default-grade="<?= e($gradeFilter === '11' ? '11' : '10') ?>">
            <div class="quiz-progress">
              <span id="quizStatus">Question 1 of <?= count($payload) ?></span>
              <span class="mono">Score: <strong id="quizScore">0</strong> &middot; Time: <strong id="quizTimer">00:00</strong></span>
            </div>
            <div class="progress-track"><div class="progress-fill" id="quizFill"></div></div>

            <div id="quizStage"></div>

            <div id="quizSummary" class="card card-accent" style="display:none;">
              <span class="badge badge-ok">QUIZ COMPLETE</span>
              <h2 id="sumHeading" style="margin:12px 0 6px;">Great work!</h2>
              <p id="sumText" class="muted" style="margin:0 0 18px;"></p>

              <form id="saveScoreForm" class="form-grid" style="max-width:440px;margin-bottom:18px;">
                <div class="form-row-2">
                  <label class="field">
                    Your Name (for Leaderboard)
                    <input type="text" id="lbName" required maxlength="90" placeholder="e.g. Amaya Fernando" value="<?= e($me['student_name'] ?? '') ?>">
                  </label>
                  <label class="field">
                    Grade
                    <select id="lbGrade">
                      <?php $prefGrade = $me['grade'] ?? ($gradeFilter !== '' ? $gradeFilter : '10'); ?>
                      <?php foreach (['6', '7', '8', '9', '10', '11'] as $g): ?>
                        <option value="<?= $g ?>" <?= $prefGrade === $g ? 'selected' : '' ?>>Grade <?= str_pad($g, 2, '0', STR_PAD_LEFT) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </label>
                </div>
                <button type="submit" class="btn btn-sm">Save Score to Leaderboard</button>
                <div id="saveScoreMsg" style="font-size:0.86rem;font-weight:600;"></div>
              </form>

              <button type="button" class="btn btn-outline btn-sm" onclick="location.reload()">&#8635; Try Another Round</button>
            </div>
          </div>
          <script id="quizData" type="application/json"><?= json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
        <?php endif; ?>
      </div>

      <aside class="card card-accent">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
          <h3 style="margin:0;font-size:1.05rem;">Leaderboard</h3>
          <span class="badge mono">TOP 8</span>
        </div>
        <?php if (empty($leaders)): ?>
          <p class="muted" style="font-size:0.88rem;">Be the first student to post a score!</p>
        <?php else: ?>
          <div class="leaderboard-list">
            <?php foreach ($leaders as $idx => $ld): ?>
              <div class="lb-row">
                <span class="lb-rank">#<?= $idx + 1 ?></span>
                <div class="lb-info">
                  <span class="lb-name"><?= e($ld['student_name']) ?></span>
                  <span class="lb-sub">Gr <?= e($ld['grade']) ?> &middot; <?= (int)$ld['score'] ?>/<?= (int)$ld['total_questions'] ?> &middot; <?= (int)$ld['time_taken_sec'] ?>s</span>
                </div>
                <span class="lb-score"><?= number_format((float)$ld['percentage'], 0) ?>%</span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </aside>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
