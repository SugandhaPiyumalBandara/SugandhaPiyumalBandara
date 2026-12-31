<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Security check failed.');
        header('Location: ' . url('admin/settings.php'));
        exit;
    }

    $action = (string)($_POST['action'] ?? 'settings');
    if ($action === 'password') {
        $current = (string)($_POST['current_password'] ?? '');
        $new     = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        $uid     = (int)($_SESSION['admin_id'] ?? 0);

        $st = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $st->execute([$uid]);
        $hash = (string)$st->fetchColumn();

        if (!password_verify($current, $hash)) {
            flash_set('error', 'Current password is incorrect.');
        } elseif (strlen($new) < 8) {
            flash_set('error', 'New password must be at least 8 characters long.');
        } elseif ($new !== $confirm) {
            flash_set('error', 'New passwords do not match.');
        } else {
            $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_BCRYPT), $uid]);
            flash_set('success', 'Admin password updated successfully.');
        }
    } else {
        $keys = ['site_name', 'teacher_name', 'whatsapp_number', 'contact_phone', 'contact_email', 'location_text', 'announcement'];
        $stmt = $pdo->prepare('INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
        foreach ($keys as $k) {
            $val = trim((string)($_POST[$k] ?? ''));
            if ($k === 'whatsapp_number') {
                $val = preg_replace('/\D+/', '', $val);
            }
            $stmt->execute([$k, $val]);
        }
        $stmt->execute(['show_announcement', isset($_POST['show_announcement']) ? '1' : '0']);
        flash_set('success', 'Site settings saved!');
    }

    header('Location: ' . url('admin/settings.php'));
    exit;
}

$s = settings_all();
admin_layout_start('Site Settings & Security', 'settings');
?>

<div class="grid-2" style="align-items:start;">
  <div class="card card-accent">
    <h2 style="margin:0 0 14px;font-size:1.1rem;">General &amp; WhatsApp Settings</h2>
    <form method="post" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="settings">

      <label class="field">Site Name
        <input type="text" name="site_name" required value="<?= e($s['site_name']) ?>">
      </label>
      <label class="field">Teacher / Tutor Name
        <input type="text" name="teacher_name" required value="<?= e($s['teacher_name']) ?>">
      </label>
      <div class="form-row-2">
        <label class="field">WhatsApp Number (94XXXXXXXXX)
          <input type="text" name="whatsapp_number" required value="<?= e($s['whatsapp_number']) ?>">
        </label>
        <label class="field">Display Phone
          <input type="text" name="contact_phone" required value="<?= e($s['contact_phone']) ?>">
        </label>
      </div>
      <label class="field">Contact Email
        <input type="email" name="contact_email" value="<?= e($s['contact_email']) ?>">
      </label>
      <label class="field">Class Location / Mode Summary
        <input type="text" name="location_text" value="<?= e($s['location_text']) ?>">
      </label>
      <label class="field">Top Announcement Banner Text
        <textarea name="announcement" rows="2"><?= e($s['announcement']) ?></textarea>
      </label>
      <label style="display:inline-flex;align-items:center;gap:8px;font-weight:600;font-size:0.88rem;">
        <input type="checkbox" name="show_announcement" value="1" style="width:auto;" <?= ($s['show_announcement'] ?? '0') === '1' ? 'checked' : '' ?>>
        Show announcement banner on public pages
      </label>
      <div><button type="submit" class="btn btn-sm">Save Settings</button></div>
    </form>
  </div>

  <div class="card card-accent">
    <h2 style="margin:0 0 14px;font-size:1.1rem;">Change Admin Password</h2>
    <p class="muted" style="font-size:0.86rem;margin:0 0 16px;">Recommended: change the default password right after your first login.</p>
    <form method="post" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="password">

      <label class="field">Current Password
        <input type="password" name="current_password" required autocomplete="current-password">
      </label>
      <label class="field">New Password (min 8 characters)
        <input type="password" name="new_password" required minlength="8" autocomplete="new-password">
      </label>
      <label class="field">Confirm New Password
        <input type="password" name="confirm_password" required minlength="8" autocomplete="new-password">
      </label>
      <div><button type="submit" class="btn btn-sm">Update Password</button></div>
    </form>
  </div>
</div>

<?php admin_layout_end(); ?>
