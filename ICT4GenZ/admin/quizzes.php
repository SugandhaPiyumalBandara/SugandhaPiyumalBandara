<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Security check failed.');
        header('Location: ' . url('admin/quizzes.php'));
        exit;
    }

    $action = (string)($_POST['action'] ?? 'add');
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM quiz_questions WHERE id = ?')->execute([$id]);
        flash_set('success', 'MCQ question removed.');
    } else {
        $grade    = in_array($_POST['grade'] ?? '10', ['6', '7', '8', '9', '10', '11'], true) ? $_POST['grade'] : '10';
        $lessonId = (int)($_POST['lesson_id'] ?? 0) ?: null;
        $question = trim((string)($_POST['question'] ?? ''));
        $a        = trim((string)($_POST['option_a'] ?? ''));
        $b        = trim((string)($_POST['option_b'] ?? ''));
        $c        = trim((string)($_POST['option_c'] ?? ''));
        $d        = trim((string)($_POST['option_d'] ?? ''));
        $correct  = max(0, min(3, (int)($_POST['correct_option'] ?? 0)));
        $explain  = trim((string)($_POST['explanation'] ?? ''));

        if ($question === '' || $a === '' || $b === '' || $c === '' || $d === '') {
            flash_set('error', 'Question and all 4 options are required.');
        } else {
            $pdo->prepare('INSERT INTO quiz_questions (grade, lesson_id, question, option_a, option_b, option_c, option_d, correct_option, explanation) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$grade, $lessonId, $question, $a, $b, $c, $d, $correct, $explain ?: 'Review this topic in the lesson notes.']);
            flash_set('success', 'MCQ question added.');
        }
    }
    header('Location: ' . url('admin/quizzes.php'));
    exit;
}

$lessons = $pdo->query('SELECT id, grade, unit_no, title FROM lessons ORDER BY CAST(grade AS UNSIGNED) ASC, unit_no ASC')->fetchAll();
$questions = $pdo->query('SELECT q.*, l.title AS lesson_title FROM quiz_questions q LEFT JOIN lessons l ON l.id = q.lesson_id ORDER BY q.id DESC')->fetchAll();
$letters = ['A', 'B', 'C', 'D'];

admin_layout_start('MCQ Question Bank', 'quizzes');
?>

<div class="card card-accent" style="margin-bottom:24px;">
  <h2 style="margin:0 0 14px;font-size:1.1rem;">Add New MCQ Question</h2>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">

    <div class="form-row-2">
      <label class="field">Grade
        <select name="grade">
          <?php foreach (['6', '7', '8', '9', '10', '11'] as $g): ?>
            <option value="<?= $g ?>">Grade <?= str_pad($g, 2, '0', STR_PAD_LEFT) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field">Linked Lesson Unit (Optional)
        <select name="lesson_id">
          <option value="0">— General / Unlinked —</option>
          <?php foreach ($lessons as $l): ?>
            <option value="<?= (int)$l['id'] ?>">Gr <?= e($l['grade']) ?> · U<?= (int)$l['unit_no'] ?>: <?= e($l['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>

    <label class="field">Question
      <textarea name="question" required rows="2" placeholder="e.g. What is the binary equivalent of decimal 15?"></textarea>
    </label>

    <div class="form-row-2">
      <label class="field">Option A <input type="text" name="option_a" required></label>
      <label class="field">Option B <input type="text" name="option_b" required></label>
      <label class="field">Option C <input type="text" name="option_c" required></label>
      <label class="field">Option D <input type="text" name="option_d" required></label>
    </div>

    <div class="form-row-2">
      <label class="field">Correct Answer
        <select name="correct_option">
          <option value="0">Option A</option>
          <option value="1">Option B</option>
          <option value="2">Option C</option>
          <option value="3">Option D</option>
        </select>
      </label>
      <label class="field">Explanation (shown after answering)
        <input type="text" name="explanation" placeholder="Brief reason why this answer is correct...">
      </label>
    </div>

    <div><button type="submit" class="btn btn-sm">+ Add MCQ Question</button></div>
  </form>
</div>

<div class="table-wrap">
  <table class="data-table">
    <thead>
      <tr><th>#</th><th>Question</th><th>Grade / Unit</th><th>Answer</th><th>Action</th></tr>
    </thead>
    <tbody>
      <?php foreach ($questions as $q): ?>
        <tr>
          <td class="mono muted"><?= (int)$q['id'] ?></td>
          <td><strong><?= e($q['question']) ?></strong><br><span class="muted" style="font-size:0.78rem;"><?= e($q['explanation']) ?></span></td>
          <td><span class="badge">Gr <?= e($q['grade']) ?></span><br><span class="muted" style="font-size:0.78rem;"><?= e($q['lesson_title'] ?: 'General') ?></span></td>
          <td><span class="badge badge-ok"><?= $letters[(int)$q['correct_option']] ?></span></td>
          <td>
            <form method="post" onsubmit="return confirm('Delete this question?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$q['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline" style="padding:6px 10px;font-size:0.78rem;color:var(--red);">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php admin_layout_end(); ?>
