<?php
declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';

$next = safe_next_path($_GET['next'] ?? ($_POST['next'] ?? ''));

// Default tab is 'register' so new students see registration first
$tab = ((string)($_GET['tab'] ?? 'register')) === 'login' ? 'login' : 'register';
$flash = flash_get();

$loginError = '';
$regError = '';
$regStudent = null;
$regCardUrl = '';
$regWhatsapp = '';
$old = [
    'name'     => '',
    'tel'      => '',
    'grade'    => '10',
    'mode'     => 'Online',
    'school'   => '',
    'username' => '',
];

// Handle Student Sign In
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['student_login_submit'])) {
    $tab = 'login';
    $identifier = trim((string)($_POST['identifier'] ?? ''));
    $password   = (string)($_POST['password'] ?? '');

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $loginError = 'Security check failed. Please refresh and try again.';
    } elseif ($identifier === '' || $password === '') {
        $loginError = 'Please enter your username (or Student ID) and password.';
    } elseif (student_login($identifier, $password)) {
        header('Location: ' . $next);
        exit;
    } else {
        $loginError = 'Invalid username or password. Please check your details and try again.';
    }
}

// Handle Student Registration (creates unique Student ID + Index No. + Username/Password)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['student_register_submit'])) {
    $tab = 'register';
    $old['name']     = trim((string)($_POST['name'] ?? ''));
    $old['tel']      = preg_replace('/[\s\-]+/', '', trim((string)($_POST['tel'] ?? '')));
    $old['grade']    = (string)($_POST['grade'] ?? '10');
    $old['mode']     = (string)($_POST['mode'] ?? 'Online');
    $old['school']   = trim((string)($_POST['school'] ?? ''));
    $old['username'] = strtolower(trim((string)($_POST['username'] ?? '')));
    $password        = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $regError = 'Security check failed. Please refresh and try again.';
    } elseif ($old['name'] === '' || mb_strlen($old['name']) > 120) {
        $regError = 'Please enter a valid student full name (up to 120 characters).';
    } elseif (!preg_match('/^0\d{9}$/', $old['tel'])) {
        $regError = 'Please enter a valid 10-digit Sri Lankan phone number (e.g. 0771234567).';
    } elseif (!in_array($old['grade'], ['6', '7', '8', '9', '10', '11'], true)) {
        $regError = 'Please select a grade between Grade 06 and Grade 11.';
    } elseif (!in_array($old['mode'], ['Physical', 'Online', 'Both'], true)) {
        $regError = 'Please select a valid class mode.';
    } elseif (!preg_match('/^[a-z0-9._-]{3,30}$/', $old['username'])) {
        $regError = 'Username must be 3–30 characters using only letters, numbers, dot (.), underscore (_) or hyphen (-).';
    } elseif (strlen($password) < 6) {
        $regError = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirmPassword) {
        $regError = 'Password and Confirm Password do not match.';
    } else {
        try {
            $regStudent = register_student(
                $old['name'],
                $old['tel'],
                $old['grade'],
                $old['mode'],
                $old['school'],
                $old['username'],
                $password
            );
            // Automatically sign in the newly registered student
            set_student_session($regStudent, true);
            $regCardUrl = url('student-id.php');
            $grPad = str_pad($regStudent['grade'], 2, '0', STR_PAD_LEFT);
            $regWhatsapp = whatsapp_link(
                "Hi Sir! I just registered on ICT4GenZ.\n"
                . "Name: {$regStudent['student_name']}\n"
                . "Student ID: {$regStudent['student_id']}\n"
                . "Class Index No: {$regStudent['index_number']}\n"
                . "Username: {$regStudent['username']}\n"
                . "Grade: {$grPad}\n"
                . "Mode: {$regStudent['class_mode']}\n"
                . "Phone: {$regStudent['phone']}"
            );
        } catch (Throwable $e) {
            $regError = $e->getMessage();
        }
    }
}

// If already logged in and not showing fresh registration card, send inside the portal
if (!$regStudent && (student_logged_in() || admin_logged_in()) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Location: ' . $next);
    exit;
}

$showAnnounce = setting('show_announcement', '0') === '1' && trim(setting('announcement')) !== '';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Student Access | <?= e(setting('site_name')) ?></title>
  <meta name="description" content="Register or sign in to access ICT4GenZ Grade 06–11 ICT lessons, past papers, interactive labs, MCQ quizzes, and your CR80 Student ID Card.">
  <link rel="icon" type="image/png" href="<?= e(url('assets/img/icon.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;700&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
  <style>
    body.auth-gate {
      background: #050508;
      color: #f4f4f6;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      background-image:
        radial-gradient(circle at 18% 20%, rgba(214, 0, 7, 0.24), transparent 46%),
        radial-gradient(circle at 86% 85%, rgba(214, 0, 7, 0.14), transparent 42%),
        linear-gradient(rgba(255,255,255,0.025) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,255,255,0.025) 1px, transparent 1px);
      background-size: 100% 100%, 100% 100%, 44px 44px, 44px 44px;
    }
    .auth-shell {
      flex: 1;
      width: 100%;
      max-width: 1080px;
      margin: 0 auto;
      padding: 36px 20px 44px;
      display: grid;
      grid-template-columns: 0.92fr 1.08fr;
      gap: 40px;
      align-items: center;
    }
    .auth-brand img {
      display: block;
      width: 100%;
      max-width: 390px;
      margin-bottom: 20px;
    }
    .auth-brand h1 {
      font-size: clamp(1.85rem, 3.6vw, 2.75rem);
      line-height: 1.15;
      letter-spacing: -0.03em;
      margin: 0 0 14px;
      color: #fff;
    }
    .auth-brand h1 .accent { color: #ff3b4e; }
    .auth-brand p { color: #b4b4c4; max-width: 44ch; margin: 0 0 22px; }
    .auth-perks {
      list-style: none;
      padding: 0;
      margin: 0 0 26px;
      display: grid;
      gap: 10px;
      font-size: 0.92rem;
      color: #d6d6e2;
    }
    .auth-perks li { display: flex; align-items: center; gap: 10px; }
    .auth-perks li::before {
      content: '✓';
      width: 22px; height: 22px;
      border-radius: 6px;
      background: rgba(214, 0, 7, 0.22);
      border: 1px solid rgba(255, 77, 94, 0.45);
      color: #ff6b78;
      font-weight: 800;
      font-size: 0.78rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }
    .auth-card {
      background: #101016;
      border: 1px solid #282834;
      border-top: 4px solid #d60007;
      border-radius: 16px;
      padding: 26px;
      box-shadow: 0 28px 70px rgba(0, 0, 0, 0.58);
    }
    .auth-tabs {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
      background: #08080c;
      border: 1px solid #23232f;
      padding: 6px;
      border-radius: 10px;
      margin-bottom: 20px;
    }
    .auth-tab {
      text-align: center;
      padding: 10px 12px;
      border-radius: 7px;
      font: 700 0.88rem/1 var(--font-sans);
      color: #a4a4b8;
      background: transparent;
      border: 0;
      cursor: pointer;
      transition: all 0.16s;
      text-decoration: none;
    }
    .auth-tab:hover { color: #fff; }
    .auth-tab.active {
      background: #d60007;
      color: #fff;
      box-shadow: 0 6px 18px rgba(214, 0, 7, 0.3);
    }
    .auth-panel { display: none; }
    .auth-panel.active { display: block; }
    .auth-card label.field { color: #e2e2ec; }
    .auth-card input,
    .auth-card select {
      background: #171720;
      border-color: #2f2f3d;
      color: #fff;
    }
    .auth-card input::placeholder { color: #747488; }
    .auth-card input:focus,
    .auth-card select:focus {
      border-color: #ff3b4e;
      box-shadow: 0 0 0 3px rgba(255, 59, 78, 0.18);
    }
    .auth-divider {
      border-top: 1px dashed #2a2a37;
      padding-top: 12px;
      margin-top: 2px;
      font: 700 0.72rem/1 var(--font-mono);
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: #ff8e99;
    }
    .auth-foot-links {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
      margin-top: 18px;
      padding-top: 14px;
      border-top: 1px solid #22222d;
      font-size: 0.82rem;
      color: #8f8fa4;
    }
    .auth-foot-links a { color: #c8c8d8; }
    .auth-foot-links a:hover { color: #ff6b78; }
    .pw-hint { font-size: 0.74rem; color: #8c8ca0; font-weight: 400; margin-top: -2px; }
    @media (max-width: 900px) {
      .auth-shell { grid-template-columns: 1fr; padding: 24px 16px 36px; gap: 24px; }
      .auth-brand img { max-width: 300px; }
    }
  </style>
</head>
<body class="auth-gate">
<?php if ($showAnnounce): ?>
  <div class="announce"><?= e(setting('announcement')) ?></div>
<?php endif; ?>

<main class="auth-shell">
  <section class="auth-brand">
    <img src="<?= e(url('assets/img/logo.png')) ?>" alt="<?= e(setting('site_name')) ?> — <?= e(setting('teacher_name')) ?>">
    <span class="eyebrow"><span class="pulse-dot"></span> Grade 06 – 11 ICT Portal</span>
    <h1>Register first, learn <span class="accent">smartly</span>.</h1>
    <p>Create your free student account to get your unique <strong>Student ID</strong>, <strong>Class Index Number</strong>, and printable CR80 ID Card — then sign in anytime with your username &amp; password.</p>

    <ul class="auth-perks">
      <li>Instant Student ID &amp; Grade-specific Class Index Number</li>
      <li>Full access to Grade 06–11 Syllabus Lessons &amp; PDF Notes</li>
      <li>Past Papers, Model Papers &amp; Marking Schemes Vault</li>
      <li>Interactive ICT Lab (Number Systems, Logic Gates, ASCII)</li>
      <li>Timed MCQ Quizzes with Explanations &amp; Class Leaderboard</li>
    </ul>

    <div style="display:flex;flex-wrap:wrap;gap:10px;">
      <a class="btn btn-sm btn-whatsapp" href="<?= e(whatsapp_link('Hi Sir! I need help registering on ICT4GenZ.')) ?>" target="_blank" rel="noopener">WhatsApp: <?= e(setting('contact_phone')) ?></a>
      <a class="btn btn-sm btn-dark-outline" href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a>
    </div>
  </section>

  <section class="auth-card">
    <?php if ($regStudent): ?>
      <?php $grPad = str_pad($regStudent['grade'], 2, '0', STR_PAD_LEFT); ?>
      <span class="badge badge-ok" style="margin-bottom:10px;">ACCOUNT CREATED &amp; SIGNED IN</span>
      <h2 style="margin:0 0 6px;color:#fff;font-size:1.35rem;">Welcome, <?= e($regStudent['student_name']) ?>!</h2>
      <p style="color:#a8a8bc;font-size:0.88rem;margin:0 0 18px;">Save your login credentials, Student ID, and Class Index Number safely.</p>

      <div style="background:#08080c;border:1px solid rgba(255,77,94,0.45);border-left:4px solid #d60007;border-radius:12px;padding:16px;display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:18px;">
        <div>
          <span class="mono" style="display:block;font-size:0.68rem;letter-spacing:0.08em;color:#8e8ea4;text-transform:uppercase;">Student ID</span>
          <strong class="mono" style="font-size:1.08rem;color:#fff;"><?= e($regStudent['student_id']) ?></strong>
        </div>
        <div>
          <span class="mono" style="display:block;font-size:0.68rem;letter-spacing:0.08em;color:#8e8ea4;text-transform:uppercase;">Class Index No.</span>
          <strong class="mono" style="font-size:1.08rem;color:#ff8e99;"><?= e($regStudent['index_number']) ?></strong>
        </div>
        <div>
          <span class="mono" style="display:block;font-size:0.68rem;letter-spacing:0.08em;color:#8e8ea4;text-transform:uppercase;">Login Username</span>
          <strong class="mono" style="font-size:0.98rem;color:#2ecc71;">@<?= e($regStudent['username']) ?></strong>
        </div>
        <div>
          <span class="mono" style="display:block;font-size:0.68rem;letter-spacing:0.08em;color:#8e8ea4;text-transform:uppercase;">Class / Mode</span>
          <strong style="font-size:0.92rem;color:#fff;">Gr <?= e($grPad) ?> &middot; <?= e($regStudent['class_mode']) ?></strong>
        </div>
      </div>

      <div style="display:grid;gap:10px;">
        <a class="btn" href="<?= e($next) ?>" style="width:100%;">Enter ICT4GenZ Portal &rarr;</a>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <a class="btn btn-sm btn-dark-outline" href="<?= e($regCardUrl) ?>">&#128424; Print CR80 ID Card</a>
          <a class="btn btn-sm btn-whatsapp" href="<?= e($regWhatsapp) ?>" target="_blank" rel="noopener">Confirm on WhatsApp &rarr;</a>
        </div>
      </div>
    <?php else: ?>
      <div class="auth-tabs" role="tablist">
        <button type="button" class="auth-tab <?= $tab === 'register' ? 'active' : '' ?>" data-auth-tab="register" role="tab">New Student Register</button>
        <button type="button" class="auth-tab <?= $tab === 'login' ? 'active' : '' ?>" data-auth-tab="login" role="tab">Student Sign In</button>
      </div>

      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type'] === 'success' ? 'success' : ($flash['type'] === 'error' ? 'error' : 'info')) ?>"><?= e($flash['message']) ?></div>
      <?php endif; ?>

      <!-- REGISTER PANEL (Default First View) -->
      <div class="auth-panel <?= $tab === 'register' ? 'active' : '' ?>" id="panel-register">
        <h2 style="margin:0 0 4px;font-size:1.22rem;color:#fff;">Create Student Account</h2>
        <p style="margin:0 0 16px;font-size:0.84rem;color:#9b9bb0;">Register to get your Student ID, Class Index No. &amp; instant access.</p>

        <?php if ($regError): ?>
          <div class="alert alert-error" role="alert"><?= e($regError) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('login.php?tab=register' . ($next !== url('index.php') ? '&next=' . urlencode($next) : ''))) ?>" class="form-grid">
          <?= csrf_field() ?>
          <input type="hidden" name="next" value="<?= e($next) ?>">

          <label class="field">
            Student Full Name
            <input type="text" name="name" required maxlength="120" placeholder="e.g. Kasun Perera" value="<?= e($old['name']) ?>">
          </label>

          <div class="form-row-2">
            <label class="field">
              WhatsApp / Phone Number
              <input type="tel" name="tel" required pattern="0[0-9]{9}" placeholder="07XXXXXXXX" value="<?= e($old['tel']) ?>">
            </label>
            <label class="field">
              Grade
              <select name="grade">
                <?php foreach (['6', '7', '8', '9', '10', '11'] as $g): ?>
                  <option value="<?= $g ?>" <?= $old['grade'] === $g ? 'selected' : '' ?>>Grade <?= str_pad($g, 2, '0', STR_PAD_LEFT) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>

          <div class="form-row-2">
            <label class="field">
              Preferred Mode
              <select name="mode">
                <option value="Online" <?= $old['mode'] === 'Online' ? 'selected' : '' ?>>Online (Zoom)</option>
                <option value="Physical" <?= $old['mode'] === 'Physical' ? 'selected' : '' ?>>Physical Class</option>
                <option value="Both" <?= $old['mode'] === 'Both' ? 'selected' : '' ?>>Both (Hybrid)</option>
              </select>
            </label>
            <label class="field">
              School (Optional)
              <input type="text" name="school" maxlength="140" placeholder="e.g. Royal College" value="<?= e($old['school']) ?>">
            </label>
          </div>

          <div class="auth-divider">Create Your Login Credentials</div>

          <label class="field">
            Username
            <input type="text" name="username" required minlength="3" maxlength="30" pattern="[a-zA-Z0-9._\-]{3,30}" autocomplete="username" placeholder="e.g. kasun_g10" value="<?= e($old['username']) ?>">
            <span class="pw-hint">3–30 chars: letters, numbers, dot (.), underscore (_) or hyphen (-)</span>
          </label>

          <div class="form-row-2">
            <label class="field">
              Password
              <input type="password" name="password" required minlength="6" autocomplete="new-password" placeholder="Min. 6 characters">
            </label>
            <label class="field">
              Confirm Password
              <input type="password" name="confirm_password" required minlength="6" autocomplete="new-password" placeholder="Re-enter password">
            </label>
          </div>

          <button type="submit" name="student_register_submit" value="1" class="btn" style="width:100%;margin-top:4px;">Register &amp; Enter Portal &rarr;</button>
        </form>

        <div class="auth-foot-links">
          <span>Already registered? <a href="#" data-switch-tab="login" style="color:#ff6b78;font-weight:700;">Sign In here</a></span>
          <a href="<?= e(url('admin/login.php')) ?>">Teacher / Admin Login &rarr;</a>
        </div>
      </div>

      <!-- LOGIN PANEL -->
      <div class="auth-panel <?= $tab === 'login' ? 'active' : '' ?>" id="panel-login">
        <h2 style="margin:0 0 4px;font-size:1.22rem;color:#fff;">Welcome Back!</h2>
        <p style="margin:0 0 16px;font-size:0.84rem;color:#9b9bb0;">Sign in using your <strong>username</strong> (or Student ID / Class Index No.) and password.</p>

        <?php if ($loginError): ?>
          <div class="alert alert-error" role="alert"><?= e($loginError) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('login.php?tab=login' . ($next !== url('index.php') ? '&next=' . urlencode($next) : ''))) ?>" class="form-grid">
          <?= csrf_field() ?>
          <input type="hidden" name="next" value="<?= e($next) ?>">

          <label class="field">
            Username / Student ID / Index No.
            <input type="text" name="identifier" required autocomplete="username" placeholder="e.g. kasun_g10 or I4G-2026-0001">
          </label>

          <label class="field">
            Password
            <input type="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
          </label>

          <button type="submit" name="student_login_submit" value="1" class="btn" style="width:100%;margin-top:4px;">Sign In to ICT4GenZ &rarr;</button>
        </form>

        <div class="auth-foot-links">
          <span>New student? <a href="#" data-switch-tab="register" style="color:#ff6b78;font-weight:700;">Create account</a></span>
          <a href="<?= e(url('admin/login.php')) ?>">Teacher / Admin Login &rarr;</a>
        </div>
      </div>
    <?php endif; ?>
  </section>
</main>

<footer style="text-align:center;padding:16px 20px 24px;color:#78788e;font-size:0.8rem;">
  &copy; <?= date('Y') ?> <?= e(setting('site_name')) ?> &middot; <?= e(setting('teacher_name')) ?>
</footer>

<script>
(function () {
  const tabs = document.querySelectorAll('[data-auth-tab]');
  const panels = {
    register: document.getElementById('panel-register'),
    login: document.getElementById('panel-login'),
  };
  function showTab(name) {
    tabs.forEach(t => t.classList.toggle('active', t.getAttribute('data-auth-tab') === name));
    Object.keys(panels).forEach(k => {
      if (panels[k]) panels[k].classList.toggle('active', k === name);
    });
    const url = new URL(location.href);
    url.searchParams.set('tab', name);
    history.replaceState(null, '', url.toString());
  }
  tabs.forEach(t => t.addEventListener('click', () => showTab(t.getAttribute('data-auth-tab'))));
  document.querySelectorAll('[data-switch-tab]').forEach(a => {
    a.addEventListener('click', (e) => {
      e.preventDefault();
      showTab(a.getAttribute('data-switch-tab'));
    });
  });
})();
</script>
</body>
</html>
