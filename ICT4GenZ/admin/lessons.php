<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Security check failed.');
        header('Location: ' . url('admin/lessons.php'));
        exit;
    }

    $action = (string)($_POST['action'] ?? 'save');
    try {
        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT note_file FROM lessons WHERE id = ?');
            $stmt->execute([$id]);
            $oldFile = $stmt->fetchColumn();
            if ($oldFile) delete_upload('notes', (string)$oldFile);
            $pdo->prepare('DELETE FROM lessons WHERE id = ?')->execute([$id]);
            flash_set('success', 'Lesson deleted.');
        } else {
            $id        = (int)($_POST['id'] ?? 0);
            $grade     = in_array($_POST['grade'] ?? '10', ['6', '7', '8', '9', '10', '11'], true) ? $_POST['grade'] : '10';
            $unitNo    = max(1, (int)($_POST['unit_no'] ?? 1));
            $title     = trim((string)($_POST['title'] ?? ''));
            $summary   = trim((string)($_POST['summary'] ?? ''));
            $content   = trim((string)($_POST['content'] ?? ''));
            $noteLabel = trim((string)($_POST['note_label'] ?? 'Download PDF Notes'));
            $published = isset($_POST['is_published']) ? 1 : 0;

            if ($title === '' || $summary === '') {
                throw new RuntimeException('Title and short summary are required.');
            }

            $uploaded = upload_document($_FILES['note_file'] ?? [], 'notes');

            if ($id > 0) {
                $stmt = $pdo->prepare('SELECT note_file FROM lessons WHERE id = ?');
                $stmt->execute([$id]);
                $noteFile = $stmt->fetchColumn() ?: null;

                if ($uploaded !== null) {
                    if ($noteFile) delete_upload('notes', (string)$noteFile);
                    $noteFile = $uploaded;
                } elseif (isset($_POST['remove_file']) && $noteFile) {
                    delete_upload('notes', (string)$noteFile);
                    $noteFile = null;
                }

                $pdo->prepare('UPDATE lessons SET grade=?, unit_no=?, title=?, summary=?, content=?, note_file=?, note_label=?, is_published=? WHERE id=?')
                    ->execute([$grade, $unitNo, $title, $summary, $content, $noteFile, $noteLabel, $published, $id]);
                flash_set('success', 'Lesson updated successfully.');
            } else {
                $pdo->prepare('INSERT INTO lessons (grade, unit_no, title, summary, content, note_file, note_label, is_published) VALUES (?,?,?,?,?,?,?,?)')
                    ->execute([$grade, $unitNo, $title, $summary, $content, $uploaded, $noteLabel, $published]);
                flash_set('success', 'New lesson added.');
            }
        }
    } catch (Throwable $ex) {
        flash_set('error', $ex->getMessage());
    }
    header('Location: ' . url('admin/lessons.php'));
    exit;
}

$editing = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM lessons WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $editing = $st->fetch() ?: null;
}

$lessons = $pdo->query('SELECT * FROM lessons ORDER BY CAST(grade AS UNSIGNED) ASC, unit_no ASC')->fetchAll();

admin_layout_start('Lessons & PDF Notes', 'lessons');
?>

<div class="card card-accent" style="margin-bottom:24px;">
  <h2 style="margin:0 0 14px;font-size:1.1rem;"><?= $editing ? 'Edit Lesson Unit' : 'Add New Lesson Unit' ?></h2>
  <form method="post" enctype="multipart/form-data" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">

    <div class="form-row-2">
      <div class="form-row-2">
        <label class="field">Grade
          <select name="grade">
            <?php foreach (['6', '7', '8', '9', '10', '11'] as $g): ?>
              <option value="<?= $g ?>" <?= ($editing['grade'] ?? '10') === $g ? 'selected' : '' ?>>Grade <?= str_pad($g, 2, '0', STR_PAD_LEFT) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field">Unit No.
          <input type="number" name="unit_no" min="1" max="50" required value="<?= (int)($editing['unit_no'] ?? 1) ?>">
        </label>
      </div>
      <label class="field">Lesson Title
        <input type="text" name="title" required maxlength="150" value="<?= e($editing['title'] ?? '') ?>">
      </label>
    </div>

    <label class="field">Short Summary (1 line)
      <input type="text" name="summary" required maxlength="255" value="<?= e($editing['summary'] ?? '') ?>">
    </label>

    <label class="field">Full Description / Syllabus Overview
      <textarea name="content" rows="3"><?= e($editing['content'] ?? '') ?></textarea>
    </label>

    <div class="form-row-2">
      <label class="field">Upload Note File (PDF, PPTX, DOCX, ZIP — max 15 MB)
        <input type="file" name="note_file" accept=".pdf,.doc,.docx,.ppt,.pptx,.zip">
        <?php if (!empty($editing['note_file'])): ?>
          <span class="muted" style="font-size:0.78rem;font-weight:400;">
            Current file attached. <label style="display:inline;font-weight:600;"><input type="checkbox" name="remove_file" value="1" style="width:auto;"> Remove</label>
          </span>
        <?php endif; ?>
      </label>
      <label class="field">Download Button Label
        <input type="text" name="note_label" maxlength="150" value="<?= e($editing['note_label'] ?? 'Download PDF Notes') ?>">
      </label>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:14px;align-items:center;">
      <label style="display:inline-flex;align-items:center;gap:8px;font-weight:600;font-size:0.88rem;">
        <input type="checkbox" name="is_published" value="1" style="width:auto;" <?= ($editing['is_published'] ?? 1) ? 'checked' : '' ?>>
        Published (visible on public site)
      </label>
      <div style="margin-left:auto;display:flex;gap:8px;">
        <?php if ($editing): ?>
          <a class="btn btn-sm btn-outline" href="<?= e(url('admin/lessons.php')) ?>">Cancel</a>
        <?php endif; ?>
        <button type="submit" class="btn btn-sm"><?= $editing ? 'Update Lesson' : 'Add Lesson' ?></button>
      </div>
    </div>
  </form>
</div>

<div class="table-wrap">
  <table class="data-table">
    <thead>
      <tr><th>Unit</th><th>Title</th><th>Notes File</th><th>Status</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php foreach ($lessons as $l): ?>
        <tr>
          <td class="mono" style="white-space:nowrap;"><span class="badge">Gr <?= e($l['grade']) ?></span> U<?= (int)$l['unit_no'] ?></td>
          <td><strong><?= e($l['title']) ?></strong><br><span class="muted" style="font-size:0.8rem;"><?= e($l['summary']) ?></span></td>
          <td>
            <?php if (!empty($l['note_file'])): ?>
              <a class="badge badge-ok" href="<?= e(url('download.php?type=lesson&id=' . $l['id'])) ?>">PDF Ready (<?= (int)$l['downloads'] ?>)</a>
            <?php else: ?>
              <span class="badge badge-muted">No file</span>
            <?php endif; ?>
          </td>
          <td><span class="badge <?= $l['is_published'] ? 'badge-ok' : 'badge-muted' ?>"><?= $l['is_published'] ? 'Live' : 'Draft' ?></span></td>
          <td style="white-space:nowrap;">
            <a class="btn btn-sm btn-outline" style="padding:6px 10px;font-size:0.78rem;" href="<?= e(url('admin/lessons.php?edit=' . $l['id'])) ?>">Edit</a>
            <form method="post" style="display:inline;" onsubmit="return confirm('Delete this lesson?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline" style="padding:6px 10px;font-size:0.78rem;color:var(--red);">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php admin_layout_end(); ?>
