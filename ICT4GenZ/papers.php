<?php
declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';
require_student_or_admin();

$grade = (string)($_GET['grade'] ?? '');
$type  = (string)($_GET['type'] ?? '');
$q     = trim((string)($_GET['q'] ?? ''));

$sql = 'SELECT * FROM papers WHERE 1=1';
$params = [];
if (in_array($grade, ['6', '7', '8', '9', '10', '11', 'O/L'], true)) {
    $sql .= ' AND grade = ?';
    $params[] = $grade;
}
if (in_array($type, ['Past Paper', 'Model Paper', 'Term Test', 'Revision Sheet'], true)) {
    $sql .= ' AND paper_type = ?';
    $params[] = $type;
}
if ($q !== '') {
    $sql .= ' AND (title LIKE ? OR CAST(year AS CHAR) LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like);
}
$sql .= ' ORDER BY year DESC, id DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$papers = $stmt->fetchAll();

$pageTitle = 'Past & Model Papers | ' . setting('site_name');
$activeNav = 'papers';
require __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="wrap">
    <div class="section-kicker" style="color:#ff6b78;">// Exam Vault</div>
    <h1>Past Papers &amp; Model Papers</h1>
    <p>Download GCE O/L past papers, ICT4GenZ model papers, term tests, and revision sheets with marking schemes.</p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <form method="get" class="filter-bar">
      <input type="search" name="q" placeholder="Search by title or year (e.g. 2024)..." value="<?= e($q) ?>">
      <select name="grade">
        <option value="">All Levels</option>
        <option value="O/L" <?= $grade === 'O/L' ? 'selected' : '' ?>>GCE O/L</option>
        <?php foreach (['6', '7', '8', '9', '10', '11'] as $g): ?>
          <option value="<?= $g ?>" <?= $grade === $g ? 'selected' : '' ?>>Grade <?= str_pad($g, 2, '0', STR_PAD_LEFT) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="type">
        <option value="">All Types</option>
        <option value="Past Paper" <?= $type === 'Past Paper' ? 'selected' : '' ?>>Past Paper</option>
        <option value="Model Paper" <?= $type === 'Model Paper' ? 'selected' : '' ?>>Model Paper</option>
        <option value="Term Test" <?= $type === 'Term Test' ? 'selected' : '' ?>>Term Test</option>
        <option value="Revision Sheet" <?= $type === 'Revision Sheet' ? 'selected' : '' ?>>Revision Sheet</option>
      </select>
      <button type="submit" class="btn btn-sm">Filter</button>
      <?php if ($grade !== '' || $type !== '' || $q !== ''): ?>
        <a class="btn btn-sm btn-outline" href="<?= e(url('papers.php')) ?>">Reset</a>
      <?php endif; ?>
    </form>

    <?php if (empty($papers)): ?>
      <div class="empty-state">
        <h3 style="margin:0 0 6px;">No papers match your filters</h3>
        <p style="margin:0;">Try removing one of the filters to view all available papers.</p>
      </div>
    <?php else: ?>
      <div class="grid-3">
        <?php foreach ($papers as $p): ?>
          <?php $pid = (int)$p['id']; ?>
          <article class="card paper-card card-accent">
            <div class="paper-meta">
              <span class="badge"><?= e($p['grade']) ?></span>
              <span class="badge badge-muted"><?= e($p['paper_type']) ?></span>
              <span class="mono muted" style="font-size:0.78rem;margin-left:auto;font-weight:700;"><?= (int)$p['year'] ?></span>
            </div>
            <h3 style="margin:0;font-size:1.03rem;line-height:1.35;"><?= e($p['title']) ?></h3>
            <div class="muted" style="font-size:0.8rem;"><?= (int)$p['downloads'] ?> downloads</div>

            <div class="paper-actions">
              <?php if (!empty($p['paper_file'])): ?>
                <a class="btn btn-sm" href="<?= e(url('download.php?type=paper&id=' . $pid)) ?>">&#11015; Paper PDF</a>
              <?php endif; ?>
              <?php if (!empty($p['marking_file'])): ?>
                <a class="btn btn-sm btn-outline" href="<?= e(url('download.php?type=marking&id=' . $pid)) ?>">&#10003; Marking Scheme</a>
              <?php endif; ?>
              <?php if (empty($p['paper_file']) && !empty($p['external_url'])): ?>
                <a class="btn btn-sm" href="<?= e($p['external_url']) ?>" target="_blank" rel="noopener">Open Link &rarr;</a>
              <?php endif; ?>
              <?php if (empty($p['paper_file']) && empty($p['marking_file']) && empty($p['external_url'])): ?>
                <span class="badge badge-muted">PDF Upload Pending (Admin)</span>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
