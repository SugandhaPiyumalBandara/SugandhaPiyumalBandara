<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Security check failed.');
        header('Location: ' . url('admin/classes.php'));
        exit;
    }

    $action = (string)($_POST['action'] ?? 'save');
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM classes WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        flash_set('success', 'Class removed.');
    } else {
        $id       = (int)($_POST['id'] ?? 0);
        $grade    = in_array($_POST['grade'] ?? '10', ['6', '7', '8', '9', '10', '11', 'Revision'], true) ? $_POST['grade'] : '10';
        $title    = trim((string)($_POST['title'] ?? ''));
        $dayTime  = trim((string)($_POST['day_time'] ?? ''));
        $mode     = trim((string)($_POST['mode'] ?? 'Physical / Online'));
        $location = trim((string)($_POST['location'] ?? ''));
        $fee      = trim((string)($_POST['monthly_fee'] ?? ''));
        $status   = in_array($_POST['status'] ?? 'Open', ['Open', 'Limited Seats', 'Full'], true) ? $_POST['status'] : 'Open';
        $sort     = max(1, (int)($_POST['sort_order'] ?? 1));

        if ($title === '' || $dayTime === '') {
            flash_set('error', 'Title and schedule time are required.');
        } elseif ($id > 0) {
            $pdo->prepare('UPDATE classes SET grade=?, title=?, day_time=?, mode=?, location=?, monthly_fee=?, status=?, sort_order=? WHERE id=?')
                ->execute([$grade, $title, $dayTime, $mode, $location, $fee, $status, $sort, $id]);
            flash_set('success', 'Class updated.');
        } else {
            $pdo->prepare('INSERT INTO classes (grade, title, day_time, mode, location, monthly_fee, status, sort_order) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([$grade, $title, $dayTime, $mode, $location, $fee, $status, $sort]);
            flash_set('success', 'Class added.');
        }
    }
    header('Location: ' . url('admin/classes.php'));
    exit;
}

$editing = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM classes WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $editing = $st->fetch() ?: null;
}

$classes = $pdo->query('SELECT * FROM classes ORDER BY sort_order ASC, id ASC')->fetchAll();

admin_layout_start('Class Schedule & Fees', 'classes');
?>

<div class="card card-accent" style="margin-bottom:24px;">
  <h2 style="margin:0 0 14px;font-size:1.1rem;"><?= $editing ? 'Edit Class Batch' : 'Add Class Batch' ?></h2>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">

    <div class="form-row-2">
      <label class="field">Batch Title
        <input type="text" name="title" required value="<?= e($editing['title'] ?? '') ?>" placeholder="e.g. Grade 10 Theory & Practical">
      </label>
      <div class="form-row-2">
        <label class="field">Grade / Stream
          <select name="grade">
            <?php foreach (['6', '7', '8', '9', '10', '11'] as $g): ?>
              <option value="<?= $g ?>" <?= ($editing['grade'] ?? '10') === $g ? 'selected' : '' ?>>Grade <?= str_pad($g, 2, '0', STR_PAD_LEFT) ?></option>
            <?php endforeach; ?>
            <option value="Revision" <?= ($editing['grade'] ?? '') === 'Revision' ? 'selected' : '' ?>>O/L Revision</option>
          </select>
        </label>
        <label class="field">Status
          <select name="status">
            <option value="Open" <?= ($editing['status'] ?? 'Open') === 'Open' ? 'selected' : '' ?>>Open</option>
            <option value="Limited Seats" <?= ($editing['status'] ?? '') === 'Limited Seats' ? 'selected' : '' ?>>Limited Seats</option>
            <option value="Full" <?= ($editing['status'] ?? '') === 'Full' ? 'selected' : '' ?>>Full</option>
          </select>
        </label>
      </div>
    </div>

    <div class="form-row-2">
      <label class="field">Day &amp; Time
        <input type="text" name="day_time" required value="<?= e($editing['day_time'] ?? '') ?>" placeholder="e.g. Saturday · 8:30 AM – 10:30 AM">
      </label>
      <label class="field">Monthly Fee
        <input type="text" name="monthly_fee" value="<?= e($editing['monthly_fee'] ?? 'Rs. 2,000 / month') ?>">
      </label>
    </div>

    <div class="form-row-2">
      <label class="field">Mode
        <input type="text" name="mode" value="<?= e($editing['mode'] ?? 'Physical & Live Online') ?>">
      </label>
      <div class="form-row-2">
        <label class="field">Location / Platform
          <input type="text" name="location" value="<?= e($editing['location'] ?? 'Main Center + Zoom') ?>">
        </label>
        <label class="field">Order
          <input type="number" name="sort_order" min="1" value="<?= (int)($editing['sort_order'] ?? 1) ?>">
        </label>
      </div>
    </div>

    <div style="display:flex;gap:8px;">
      <button type="submit" class="btn btn-sm"><?= $editing ? 'Update Class' : 'Add Class' ?></button>
      <?php if ($editing): ?><a class="btn btn-sm btn-outline" href="<?= e(url('admin/classes.php')) ?>">Cancel</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="table-wrap">
  <table class="data-table">
    <thead>
      <tr><th>Title</th><th>Schedule</th><th>Mode / Location</th><th>Fee</th><th>Status</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php foreach ($classes as $c): ?>
        <tr>
          <td><span class="badge"><?= e($c['grade']) ?></span><br><strong><?= e($c['title']) ?></strong></td>
          <td><?= e($c['day_time']) ?></td>
          <td><?= e($c['mode']) ?><br><span class="muted" style="font-size:0.78rem;"><?= e($c['location']) ?></span></td>
          <td class="mono"><?= e($c['monthly_fee']) ?></td>
          <td><span class="badge <?= $c['status'] === 'Open' ? 'badge-ok' : ($c['status'] === 'Limited Seats' ? 'badge-warn' : 'badge-muted') ?>"><?= e($c['status']) ?></span></td>
          <td style="white-space:nowrap;">
            <a class="btn btn-sm btn-outline" style="padding:6px 10px;font-size:0.78rem;" href="<?= e(url('admin/classes.php?edit=' . $c['id'])) ?>">Edit</a>
            <form method="post" style="display:inline;" onsubmit="return confirm('Delete this class?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline" style="padding:6px 10px;font-size:0.78rem;color:var(--red);">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php admin_layout_end(); ?>
