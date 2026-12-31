<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

$pdo = db();

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ict4genz_registrations_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['DB ID', 'Student ID', 'Index Number', 'Username', 'Student Name', 'Phone', 'Grade', 'Mode', 'School', 'Status', 'Registered At']);
    foreach ($pdo->query('SELECT id, student_id, index_number, username, student_name, phone, grade, class_mode, school, status, created_at FROM registrations ORDER BY id DESC') as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

// Handle status update or delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Security check failed.');
    } else {
        $action = (string)($_POST['action'] ?? '');
        $id = (int)($_POST['id'] ?? 0);
        if ($action === 'status' && $id > 0) {
            $status = (string)($_POST['status'] ?? 'Pending');
            if (in_array($status, ['Pending', 'Contacted', 'Enrolled'], true)) {
                $pdo->prepare('UPDATE registrations SET status = ? WHERE id = ?')->execute([$status, $id]);
                flash_set('success', 'Registration status updated.');
            }
        } elseif ($action === 'reset_pw' && $id > 0) {
            $newPw = (string)($_POST['new_password'] ?? '');
            if (strlen($newPw) < 6) {
                flash_set('error', 'New password must be at least 6 characters.');
            } else {
                $pdo->prepare('UPDATE registrations SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash($newPw, PASSWORD_BCRYPT), $id]);
                flash_set('success', 'Student password reset successfully.');
            }
        } elseif ($action === 'delete' && $id > 0) {
            $pdo->prepare('DELETE FROM registrations WHERE id = ?')->execute([$id]);
            flash_set('success', 'Registration deleted.');
        }
    }
    header('Location: ' . url('admin/registrations.php'));
    exit;
}

$grade  = (string)($_GET['grade'] ?? '');
$status = (string)($_GET['status'] ?? '');
$q      = trim((string)($_GET['q'] ?? ''));

$sql = 'SELECT * FROM registrations WHERE 1=1';
$params = [];
if (in_array($grade, ['6', '7', '8', '9', '10', '11'], true)) { $sql .= ' AND grade = ?'; $params[] = $grade; }
if (in_array($status, ['Pending', 'Contacted', 'Enrolled'], true)) { $sql .= ' AND status = ?'; $params[] = $status; }
if ($q !== '') {
    $sql .= ' AND (student_name LIKE ? OR username LIKE ? OR phone LIKE ? OR school LIKE ? OR student_id LIKE ? OR index_number LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like, $like);
}
$sql .= ' ORDER BY id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

admin_layout_start('Student Registrations', 'registrations');
?>

<form method="get" class="filter-bar">
  <input type="search" name="q" placeholder="Search name, Student ID, Index No., phone or school..." value="<?= e($q) ?>">
  <select name="grade">
    <option value="">All Grades</option>
    <?php foreach (['6', '7', '8', '9', '10', '11'] as $g): ?>
      <option value="<?= $g ?>" <?= $grade === $g ? 'selected' : '' ?>>Grade <?= str_pad($g, 2, '0', STR_PAD_LEFT) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="status">
    <option value="">All Statuses</option>
    <option value="Pending" <?= $status === 'Pending' ? 'selected' : '' ?>>Pending</option>
    <option value="Contacted" <?= $status === 'Contacted' ? 'selected' : '' ?>>Contacted</option>
    <option value="Enrolled" <?= $status === 'Enrolled' ? 'selected' : '' ?>>Enrolled</option>
  </select>
  <button type="submit" class="btn btn-sm">Filter</button>
  <a class="btn btn-sm btn-outline" href="<?= e(url('admin/registrations.php?export=csv')) ?>">&#11015; Export CSV</a>
</form>

<div class="table-wrap">
  <table class="data-table">
    <thead>
      <tr>
        <th>Student ID / Index No.</th>
        <th>Student</th>
        <th>Phone</th>
        <th>Grade / Mode</th>
        <th>School</th>
        <th>Date</th>
        <th>Status</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="8" class="muted">No matching registrations found.</td></tr>
      <?php else: foreach ($rows as $r): ?>
        <?php
          $waPhone = '94' . ltrim(preg_replace('/\D+/', '', $r['phone']), '0');
          $waUrl = 'https://wa.me/' . $waPhone . '?text=' . rawurlencode("Hi {$r['student_name']}, thank you for registering for ICT4GenZ Grade {$r['grade']} ICT class!\nStudent ID: {$r['student_id']}\nClass Index No: {$r['index_number']}");
          $cardUrl = url('student-id.php?sid=' . urlencode((string)$r['student_id']));
        ?>
        <tr>
          <td class="mono" style="white-space:nowrap;font-size:0.8rem;">
            <strong style="color:var(--red);display:block;"><?= e($r['student_id']) ?></strong>
            <span class="muted"><?= e($r['index_number']) ?></span>
          </td>
          <td>
            <strong><?= e($r['student_name']) ?></strong><br>
            <span class="mono muted" style="font-size:0.75rem;">@<?= e($r['username'] ?: '—') ?></span>
          </td>
          <td class="mono"><?= e($r['phone']) ?></td>
          <td><span class="badge">Gr <?= str_pad((string)$r['grade'], 2, '0', STR_PAD_LEFT) ?></span> <span class="muted" style="font-size:0.8rem;"><?= e($r['class_mode']) ?></span></td>
          <td><?= e($r['school'] ?: '—') ?></td>
          <td class="muted" style="font-size:0.8rem;white-space:nowrap;"><?= e(date('M d, Y', strtotime($r['created_at']))) ?></td>
          <td>
            <form method="post" style="display:flex;gap:6px;align-items:center;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="status">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <select name="status" onchange="this.form.submit()" style="padding:6px 8px;font-size:0.82rem;width:auto;">
                <option value="Pending" <?= $r['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                <option value="Contacted" <?= $r['status'] === 'Contacted' ? 'selected' : '' ?>>Contacted</option>
                <option value="Enrolled" <?= $r['status'] === 'Enrolled' ? 'selected' : '' ?>>Enrolled</option>
              </select>
            </form>
          </td>
          <td style="white-space:nowrap;">
            <a class="btn btn-sm btn-outline" style="padding:6px 10px;font-size:0.78rem;" href="<?= e($cardUrl) ?>" target="_blank">Card</a>
            <button type="button" class="btn btn-sm btn-outline" style="padding:6px 10px;font-size:0.78rem;" onclick="resetStudentPw(<?= (int)$r['id'] ?>, '<?= e($r['username'] ?? '') ?>')">Reset PW</button>
            <a class="btn btn-sm btn-whatsapp" style="padding:6px 10px;font-size:0.78rem;" href="<?= e($waUrl) ?>" target="_blank" rel="noopener">WhatsApp</a>
            <form method="post" style="display:inline;" onsubmit="return confirm('Delete this registration?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline" style="padding:6px 10px;font-size:0.78rem;color:var(--red);">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<form id="resetPwForm" method="post" style="display:none;">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="reset_pw">
  <input type="hidden" name="id" id="resetPwId" value="">
  <input type="hidden" name="new_password" id="resetPwVal" value="">
</form>
<script>
function resetStudentPw(id, uname) {
  const pw = prompt('Enter new password (min 6 characters) for @' + uname + ':');
  if (!pw) return;
  if (pw.length < 6) { alert('Password must be at least 6 characters.'); return; }
  document.getElementById('resetPwId').value = id;
  document.getElementById('resetPwVal').value = pw;
  document.getElementById('resetPwForm').submit();
}
</script>

<?php admin_layout_end(); ?>
