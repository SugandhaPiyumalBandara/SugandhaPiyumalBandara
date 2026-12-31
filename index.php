<?php
declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';
require_student_or_admin();

$pdo = db();
$me = student_user();

// Fetch summary stats
$lessonCount = (int)$pdo->query('SELECT COUNT(*) FROM lessons WHERE is_published = 1')->fetchColumn();
$paperCount  = (int)$pdo->query('SELECT COUNT(*) FROM papers')->fetchColumn();
$quizCount   = (int)$pdo->query('SELECT COUNT(*) FROM quiz_questions')->fetchColumn();
$studentCnt  = (int)$pdo->query('SELECT COUNT(*) FROM registrations')->fetchColumn();

// Featured lessons: 1 highlight unit from each grade (6 to 11)
$featuredLessons = $pdo->query(
    'SELECT l.id, l.grade, l.unit_no, l.title, l.summary, l.note_file
     FROM lessons l
     INNER JOIN (
       SELECT grade, MIN(unit_no) AS first_unit
       FROM lessons
       WHERE is_published = 1
       GROUP BY grade
     ) f ON f.grade = l.grade AND f.first_unit = l.unit_no
     WHERE l.is_published = 1
     ORDER BY CAST(l.grade AS UNSIGNED) ASC
     LIMIT 6'
)->fetchAll();

// Classes
$classes = $pdo->query('SELECT * FROM classes ORDER BY sort_order ASC, id ASC')->fetchAll();

// Top 3 Leaderboard entries
$leaders = $pdo->query('SELECT student_name, grade, score, total_questions, percentage FROM quiz_attempts ORDER BY percentage DESC, time_taken_sec ASC LIMIT 3')->fetchAll();

$pageTitle = setting('site_name') . ' | Grade 6 – 11 ICT Tuition & Learning Portal';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
?>

<!-- HERO -->
<section class="hero">
  <div class="wrap hero-grid">
    <div>
      <img class="hero-logo" src="<?= e(url('assets/img/logo.png')) ?>" alt="<?= e(setting('site_name')) ?> — <?= e(setting('teacher_name')) ?>">
      <span class="eyebrow"><span class="pulse-dot"></span> Junior &amp; O/L ICT &middot; Grade 06 – 11</span>
      <h1>Master ICT, <span class="accent">one bit</span> at a time.</h1>
      <p class="lead">Structured lessons, downloadable PDF notes, past papers, interactive labs, and timed MCQ quizzes — built for Sri Lankan <strong>Grade 06 to 11</strong> students to build strong foundations and score an <strong>A pass</strong>.</p>
      <div class="hero-cta">
        <a class="btn" href="<?= e(url('lessons.php')) ?>">Explore Lessons</a>
        <a class="btn btn-dark-outline" href="<?= e(url('tools.php')) ?>">Open ICT Lab</a>
        <a class="btn btn-dark-outline" href="<?= e(url('student-id.php')) ?>">My Student ID Card</a>
      </div>
    </div>

    <div class="hero-lab" id="heroBinaryWidget" data-initial="65">
      <div class="hero-lab-head">
        <span class="hero-lab-title"><span class="pulse-dot"></span> Live 8-Bit Binary Playground</span>
        <span class="badge badge-dark mono">BYTE</span>
      </div>
      <div class="bits-weights" data-weights></div>
      <div class="bits-grid" data-bits></div>
      <div class="bit-readouts">
        <div class="readout"><span>Binary</span><strong data-out-bin>01000001</strong></div>
        <div class="readout"><span>Decimal</span><strong data-out-dec>65</strong></div>
        <div class="readout"><span>Hex</span><strong data-out-hex>0x41</strong></div>
        <div class="readout"><span>ASCII</span><strong data-out-asc>'A'</strong></div>
      </div>
      <div class="lab-mini-actions">
        <span>Tap any bit to toggle 0 / 1</span>
        <div style="display:flex;gap:6px;">
          <button type="button" data-bit-rand>Random</button>
          <button type="button" data-bit-reset>Clear</button>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- STATS STRIP -->
<div class="stats-strip">
  <div class="wrap stats-grid">
    <div class="stat-item">
      <span class="stat-num"><?= $lessonCount ?></span>
      <span class="stat-label">Syllabus Units</span>
    </div>
    <div class="stat-item">
      <span class="stat-num"><?= $paperCount ?>+</span>
      <span class="stat-label">Past &amp; Model Papers</span>
    </div>
    <div class="stat-item">
      <span class="stat-num"><?= $quizCount ?>+</span>
      <span class="stat-label">MCQ Questions</span>
    </div>
    <div class="stat-item">
      <span class="stat-num"><?= max(120, $studentCnt) ?>+</span>
      <span class="stat-label">Students Guided</span>
    </div>
  </div>
</div>

<!-- FEATURED LESSONS -->
<section class="section">
  <div class="wrap">
    <div class="section-head">
      <div>
        <div class="section-kicker">// Curriculum</div>
        <h2>Grade 06 – 11 Syllabus Lessons</h2>
        <p class="section-sub">Clean unit breakdowns from foundational computing in Grade 6 to full GCE O/L mastery in Grade 11.</p>
      </div>
      <a class="btn btn-outline" href="<?= e(url('lessons.php')) ?>">View All <?= $lessonCount ?> Units &rarr;</a>
    </div>

    <div class="tab-pills" style="margin-bottom:20px;">
      <?php foreach (['6', '7', '8', '9', '10', '11'] as $g): ?>
        <a class="pill" href="<?= e(url('lessons.php?grade=' . $g)) ?>">Grade <?= str_pad($g, 2, '0', STR_PAD_LEFT) ?></a>
      <?php endforeach; ?>
    </div>


    <div class="grid-3">
      <?php foreach ($featuredLessons as $l): ?>
        <article class="card card-accent" style="display:flex;flex-direction:column;gap:10px;">
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <span class="badge">Grade <?= e($l['grade']) ?></span>
            <span class="mono muted" style="font-size:0.78rem;font-weight:700;">UNIT <?= str_pad((string)$l['unit_no'], 2, '0', STR_PAD_LEFT) ?></span>
          </div>
          <h3 style="margin:0;font-size:1.05rem;line-height:1.35;"><?= e($l['title']) ?></h3>
          <p class="muted" style="margin:0;font-size:0.88rem;"><?= e($l['summary']) ?></p>
          <div style="margin-top:auto;padding-top:10px;display:flex;gap:10px;align-items:center;">
            <a href="<?= e(url('lessons.php?grade=' . $l['grade'] . '#unit-' . $l['id'])) ?>" style="font-size:0.85rem;font-weight:700;">Open unit &rarr;</a>
            <?php if (!empty($l['note_file'])): ?>
              <a class="badge badge-ok" href="<?= e(url('download.php?type=lesson&id=' . $l['id'])) ?>">PDF Notes</a>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- INTERACTIVE LAB + QUIZ SHOWCASE -->
<section class="section section-alt">
  <div class="wrap">
    <div class="section-head">
      <div>
        <div class="section-kicker">// Hands-On Practice</div>
        <h2>Interactive ICT Lab &amp; MCQ Center</h2>
        <p class="section-sub">Stop memorizing — experiment directly with converters, logic circuits, storage calculators, and timed exam quizzes.</p>
      </div>
    </div>

    <div class="grid-3">
      <div class="card">
        <span class="badge mono">TOOL 01</span>
        <h3 style="margin:12px 0 8px;">Number System Converter</h3>
        <p class="muted" style="font-size:0.9rem;margin:0 0 16px;">Convert instantly between Binary, Octal, Decimal, and Hexadecimal with step-by-step division working shown.</p>
        <a class="btn btn-sm btn-outline" href="<?= e(url('tools.php#converter')) ?>">Launch Converter &rarr;</a>
      </div>

      <div class="card">
        <span class="badge mono">TOOL 02</span>
        <h3 style="margin:12px 0 8px;">Logic Gate Simulator</h3>
        <p class="muted" style="font-size:0.9rem;margin:0 0 16px;">Toggle inputs A and B across AND, OR, NOT, NAND, NOR, and XOR gates with live SVG diagrams and truth tables.</p>
        <a class="btn btn-sm btn-outline" href="<?= e(url('tools.php#gates')) ?>">Simulate Gates &rarr;</a>
      </div>

      <div class="card">
        <span class="badge badge-ok mono">LIVE QUIZ</span>
        <h3 style="margin:12px 0 8px;">Timed MCQ Quiz &amp; Ranks</h3>
        <p class="muted" style="font-size:0.9rem;margin:0 0 16px;">Practice by Grade or Unit, get instant explanations for every answer, and save your score to the class leaderboard.</p>
        <a class="btn btn-sm" href="<?= e(url('quiz.php')) ?>">Start Quiz Now &rarr;</a>
      </div>
    </div>

    <?php if (!empty($leaders)): ?>
      <div class="card" style="margin-top:22px;">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;margin-bottom:14px;">
          <h3 style="margin:0;font-size:1.05rem;">Top Quiz Performers</h3>
          <a href="<?= e(url('quiz.php')) ?>" style="font-size:0.85rem;font-weight:700;">Take a quiz to join the board &rarr;</a>
        </div>
    
    <div class="grid-3">
          <?php foreach ($leaders as $idx => $ld): ?>
            <div class="lb-row">
              <span class="lb-rank">#<?= $idx + 1 ?></span>
              <div class="lb-info">
                <span class="lb-name"><?= e($ld['student_name']) ?></span>
                <span class="lb-sub">Grade <?= e($ld['grade']) ?> &middot; <?= (int)$ld['score'] ?>/<?= (int)$ld['total_questions'] ?></span>
              </div>
              <span class="lb-score"><?= number_format((float)$ld['percentage'], 0) ?>%</span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- CLASS SCHEDULE & FEES -->
<section class="section" id="classes">
  <div class="wrap">
    <div class="section-head">
      <div>
        <div class="section-kicker">// Timetable &amp; Fees</div>
        <h2>Class Schedule</h2>
        <p class="section-sub">Join physically or via live interactive Zoom classes with full session recordings and WhatsApp doubt support.</p>
      </div>
      <a class="btn btn-outline" href="<?= e(url('papers.php')) ?>">Browse Past Papers &rarr;</a>
    </div>


    <div class="grid-3">
      <?php foreach ($classes as $c): ?>
        <?php
          $statusClass = match ($c['status']) {
              'Open' => 'badge-ok',
              'Limited Seats' => 'badge-warn',
              default => 'badge-muted',
          };
        ?>
        <article class="card class-card card-accent">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
            <span class="badge"><?= $c['grade'] === 'Revision' ? 'O/L Revision' : 'Grade ' . e($c['grade']) ?></span>
            <span class="badge <?= $statusClass ?>"><?= e($c['status']) ?></span>
          </div>
          <h3 style="margin:4px 0 0;font-size:1.12rem;"><?= e($c['title']) ?></h3>
          <div class="class-meta">
            <span>&#128197; <strong><?= e($c['day_time']) ?></strong></span>
            <span>&#128187; <?= e($c['mode']) ?></span>
            <span>&#128205; <?= e($c['location']) ?></span>
          </div>
          <div class="class-fee"><?= e($c['monthly_fee']) ?></div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CONTACT & STUDENT PASS -->
<section class="section section-alt" id="contact">
  <div class="wrap register-grid">
    <div>
      <div class="section-kicker">// Support &amp; Help</div>
      <h2>Contact &amp; Class Support</h2>
      <p class="section-sub">Need timetable updates, Zoom links, or help with a Grade 06 – 11 lesson? Reach out directly on WhatsApp or email.</p>

      <div class="contact-list">
        <a class="contact-item" href="<?= e(whatsapp_link('Hi Sir! I would like to ask about ICT4GenZ ICT classes.')) ?>" target="_blank" rel="noopener" style="color:inherit;text-decoration:none;">
          <span class="contact-icon">&#128222;</span>
          <div>
            <div style="font-size:0.78rem;color:var(--muted);font-weight:600;">CALL / WHATSAPP</div>
            <strong class="mono"><?= e(setting('contact_phone')) ?></strong>
          </div>
        </a>
        <a class="contact-item" href="mailto:<?= e(setting('contact_email')) ?>" style="color:inherit;text-decoration:none;">
          <span class="contact-icon">&#9993;</span>
          <div>
            <div style="font-size:0.78rem;color:var(--muted);font-weight:600;">EMAIL</div>
            <strong><?= e(setting('contact_email')) ?></strong>
          </div>
        </a>
        <div class="contact-item">
          <span class="contact-icon">&#128205;</span>
          <div>
            <div style="font-size:0.78rem;color:var(--muted);font-weight:600;">DELIVERY MODE</div>
            <strong><?= e(setting('location_text')) ?></strong>
          </div>
        </div>
      </div>

      <div style="margin-top:20px;">
        <a class="btn btn-whatsapp" href="<?= e(whatsapp_link('Hi Sir! I would like to register for ICT4GenZ O/L ICT class.')) ?>" target="_blank" rel="noopener">
          Message Directly on WhatsApp &rarr;
        </a>
      </div>
    </div>

    <div class="card card-accent">
      <?php if ($me): ?>
        <span class="badge badge-ok" style="margin-bottom:10px;">SIGNED IN AS @<?= e($me['username']) ?></span>
        <h3 style="margin:0 0 6px;">Your ICT4GenZ Student Pass</h3>
        <p class="muted" style="margin:0 0 18px;font-size:0.88rem;">Quick access to your unique Student ID, Class Index Number, and printable CR80 ID card.</p>

        <div style="background:#0c0c12;color:#fff;border:1px solid rgba(255,77,94,0.45);border-left:4px solid #d60007;border-radius:12px;padding:18px;display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:18px;">
          <div>
            <span class="mono" style="display:block;font-size:0.68rem;letter-spacing:0.08em;color:#9e9eb2;text-transform:uppercase;">Student ID</span>
            <strong class="mono" style="font-size:1.12rem;color:#fff;"><?= e($me['student_id']) ?></strong>
          </div>
          <div>
            <span class="mono" style="display:block;font-size:0.68rem;letter-spacing:0.08em;color:#9e9eb2;text-transform:uppercase;">Class Index No.</span>
            <strong class="mono" style="font-size:1.12rem;color:#ff8e99;"><?= e($me['index_number']) ?></strong>
          </div>
          <div style="grid-column:1 / -1;font-size:0.86rem;color:#d0d0dc;border-top:1px dashed rgba(255,255,255,0.16);padding-top:10px;">
            <strong style="color:#fff;"><?= e($me['student_name']) ?></strong> &middot; Grade <?= str_pad($me['grade'], 2, '0', STR_PAD_LEFT) ?> &middot; <?= e($me['class_mode']) ?>
          </div>
        </div>

        <div style="display:grid;gap:10px;">
          <a class="btn" href="<?= e(url('student-id.php')) ?>" style="width:100%;">&#128424; View &amp; Print CR80 Student ID Card</a>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
            <a class="btn btn-sm btn-outline" href="<?= e(url('quiz.php')) ?>">Take MCQ Quiz</a>
            <a class="btn btn-sm btn-outline" href="<?= e(url('logout.php')) ?>">Sign Out</a>
          </div>
        </div>
      <?php else: ?>
        <span class="badge" style="margin-bottom:10px;">ADMIN PREVIEW</span>
        <h3 style="margin:0 0 6px;">Signed in as Administrator</h3>
        <p class="muted" style="margin:0 0 18px;font-size:0.88rem;">Manage students, Student IDs, passwords, lessons, papers, and MCQ quizzes from the Admin Dashboard.</p>
        <div style="display:flex;flex-wrap:wrap;gap:10px;">
          <a class="btn btn-sm" href="<?= e(url('admin/index.php')) ?>">Open Admin Dashboard &rarr;</a>
          <a class="btn btn-sm btn-outline" href="<?= e(url('admin/registrations.php')) ?>">View Registrations</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
