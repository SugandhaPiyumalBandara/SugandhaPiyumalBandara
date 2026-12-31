<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Security check failed.');
        header('Location: ' . url('admin/papers.php'));
        exit;
    }

    $action = (string)($_POST['action'] ?? 'save');
    try {
        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $st = $pdo->prepare('SELECT paper_file, marking_file FROM papers WHERE id = ?');
            $st->execute([$id]);
            if ($row = $st->fetch()) {
                delete_upload('papers', $row['paper_file']);
                delete_upload('papers', $row['marking_file']);
            }
            $pdo->prepare('DELETE FROM papers WHERE id = ?')->execute([$id]);
            flash_set('success', 'Paper deleted.');
        } else {
            $title   = trim((string)($_POST['title'] ?? ''));
            $grade   = in_array($_POST['grade'] ?? 'O/L', ['6', '7', '8', '9', '10', '11', 'O/L'], true) ? $_POST['grade'] : 'O/L';
            $type    = in_array($_POST['paper_type'] ?? 'Past Paper', ['Past Paper', 'Model Paper', 'Term Test', 'Revision Sheet'], true) ? $_POST['paper_type'] : 'Past Paper';
            $year    = max(2005, min(2035, (int)($_POST['year'] ?? date('Y'))));
            $extUrl  = trim((string)($_POST['external_url'] ?? ''));
            if ($title === '') throw new RuntimeException('Paper title is required.');
            if ($extUrl !== '' && !filter_var($extUrl, FILTER_VALIDATE_URL)) {
                throw new RuntimeException('Please enter a valid external URL (starting with https://).');
            }

            $paperFile   = upload_document($_FILES['paper_file'] ?? [], 'papers');
            $markingFile = upload_document($_FILES['marking_file'] ?? [], 'papers');

            $pdo->prepare('INSERT INTO papers (title, grade, paper_type, year, paper_file, marking_file, external_url) VALUES (?,?,?,?,?,?,?)')
                ->execute([$title, $grade, $type, $year, $paperFile, $markingFile, $extUrl]);
            flash_set('success', 'Paper added to vault.');
        }
    } catch (Throwable $ex) {
        flash_set('error', $ex->getMessage());
    }
    header('Location: ' . url('admin/papers.php'));
    exit;
}

$papers = $pdo->query('SELECT * FROM papers ORDER BY year DESC, id DESC')->fetchAll();

admin_layout_start('Past & Model Papers', 'papers');
?>

<div class="card card-accent" style="margin-bottom:24px;">
  <h2 style="margin:0 0 14px;font-size:1.1rem;">Add Paper / Revision Sheet</h2>
  <form method="post" enctype="multipart/form-data" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">

    <div class="form-row-2">
      <label class="field">Paper Title
        <input type="text" name="title" required maxlength="180" placeholder="e.g. GCE O/L ICT Past Paper - 2025">
      </label>
      <div class="form-row-2">
        <label class="field">Level
          <select name="grade">
            <option value="O/L">GCE O/L</option>
            <?php foreach (['6', '7', '8', '9', '10', '11'] as $g): ?>
              <option value="<?= $g ?>">Grade <?= str_pad($g, 2, '0', STR_PAD_LEFT) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field">Year
          <input type="number" name="year" min="2005" max="2035" value="<?= date('Y') ?>">
        </label>
      </div>
    </div>

    <div class="form-row-2">
      <label class="field">Paper Type
        <select name="paper_type">
          <option value="Past Paper">Past Paper</option>
          <option value="Model Paper">Model Paper</option>
          <option value="Term Test">Term Test</option>
          <option value="Revision Sheet">Revision Sheet</option>
        </select>
      </label>
      <label class="field">External Link (Optional — Google Drive etc.)
        <input type="url" name="external_url" placeholder="https://...">
      </label>
    </div>

    <div class="form-row-2">
      <label class="field">Paper PDF File (max 15 MB)
        <input type="file" name="paper_file" accept=".pdf,.doc,.docx,.zip">
      </label>
      <label class="field">Marking Scheme PDF (Optional)
        <input type="file" name="marking_file" accept=".pdf,.doc,.docx,.zip">
      </label>
    </div>

    <div><button type="submit" class="btn btn-sm">Add to Paper Vault</button></div>
  </form>
</div>

<div class="table-wrap">
  <table class="data-table">
    <thead>
      <tr><th>Title</th><th>Level / Type</th><th>Year</th><th>Files</th><th>Downloads</th><th>Action</th></tr>
    </thead>
    <tbody>
      <?php foreach ($papers as $p): ?>
        <tr>
          <td><strong><?= e($p['title']) ?></strong></td>
          <td><span class="badge"><?= e($p['grade']) ?></span> <span class="muted" style="font-size:0.8rem;"><?= e($p['paper_type']) ?></span></td>
          <td class="mono"><?= (int)$p['year'] ?></td>
          <td>
            <?php if (!empty($p['paper_file'])): ?>
              <a class="badge badge-ok" href="<?= e(url('download.php?type=paper&id=' . $p['id'])) ?>">Paper PDF</a>
            <?php endif; ?>
            <?php if (!empty($p['marking_file'])): ?>
              <a class="badge badge-ok" href="<?= e(url('download.php?type=marking&id=' . $p['id'])) ?>">Marking</a>
            <?php endif; ?>
            <?php if (empty($p['paper_file']) && !empty($p['external_url'])): ?>
              <a class="badge" href="<?= e($p['external_url']) ?>" target="_blank" rel="noopener">Link</a>
            <?php endif; ?>
            <?php if (empty($p['paper_file']) && empty($p['marking_file']) && empty($p['external_url'])): ?>
              <span class="badge badge-muted">No file</span>
            <?php endif; ?>
          </td>
          <td class="mono"><?= (int)$p['downloads'] ?></td>
          <td>
            <form method="post" onsubmit="return confirm('Delete this paper?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline" style="padding:6px 10px;font-size:0.78rem;color:var(--red);">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php admin_layout_end(); ?>
