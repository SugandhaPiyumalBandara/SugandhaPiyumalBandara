<?php
declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';
require_student_or_admin();

$pdo = db();
$student = null;
$lookupError = '';
$me = student_user();

$sidParam = strtoupper(trim((string)($_GET['sid'] ?? '')));

if ($sidParam !== '' && admin_logged_in()) {
    // Admin can view any student's CR80 ID card
    $st = $pdo->prepare('SELECT * FROM registrations WHERE student_id = ? LIMIT 1');
    $st->execute([$sidParam]);
    $student = $st->fetch() ?: null;
    if (!$student) {
        $lookupError = 'Student record not found.';
    }
} elseif ($me) {
    // Signed-in student views their own CR80 ID card
    $st = $pdo->prepare('SELECT * FROM registrations WHERE id = ? LIMIT 1');
    $st->execute([$me['id']]);
    $student = $st->fetch() ?: null;
}

if (!$student && admin_logged_in() && $lookupError === '') {
    $lookupError = 'Open any student card from the Admin Registrations table.';
}

/**
 * Generates a real scannable Code 39 inline SVG barcode for the Student ID.
 */
function code39_svg(string $value): string {
    static $map = [
        '0'=>'nnnwwnwnn','1'=>'wnnwnnnnw','2'=>'nnwwnnnnw','3'=>'wnwwnnnnn','4'=>'nnnwwnnnw',
        '5'=>'wnnwwnnnn','6'=>'nnwwwnnnn','7'=>'nnnwnnwnw','8'=>'wnnwnnwnn','9'=>'nnwwnnwnn',
        'A'=>'wnnnnwnnw','B'=>'nnwnnwnnw','C'=>'wnwnnwnnn','D'=>'nnnnwwnnw','E'=>'wnnnwwnnn',
        'F'=>'nnwnwwnnn','G'=>'nnnnnwwnw','H'=>'wnnnnwwnn','I'=>'nnwnnwwnn','J'=>'nnnnwwwnn',
        'K'=>'wnnnnnnww','L'=>'nnwnnnnww','M'=>'wnwnnnnwn','N'=>'nnnnwnnww','O'=>'wnnnwnnwn',
        'P'=>'nnwnwnnwn','Q'=>'nnnnnnwww','R'=>'wnnnnnwwn','S'=>'nnwnnnwwn','T'=>'nnnnwnwwn',
        'U'=>'wwnnnnnnw','V'=>'nwwnnnnnw','W'=>'wwwnnnnnn','X'=>'nwnnwnnnw','Y'=>'wwnnwnnnn',
        'Z'=>'nwwnwnnnn','-'=>'nwnnnnwnw','.'=>'wwnnnnwnn',' '=>'nwwnnnwnn','*'=>'nwnnwnwnn',
    ];
    $clean = '*' . preg_replace('/[^0-9A-Z\-\.\ ]/', '', strtoupper($value)) . '*';
    $x = 0;
    $rects = '';
    $len = strlen($clean);
    for ($i = 0; $i < $len; $i++) {
        $pat = $map[$clean[$i]] ?? $map[' '];
        for ($j = 0; $j < 9; $j++) {
            $w = $pat[$j] === 'w' ? 3 : 1;
            if ($j % 2 === 0) {
                $rects .= '<rect x="' . $x . '" y="0" width="' . $w . '" height="26" fill="#0a0a0d"/>';
            }
            $x += $w;
        }
        $x += 1; // inter-character narrow gap
    }
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $x . ' 26" preserveAspectRatio="none" class="cr80-barcode" role="img" aria-label="Barcode ' . e($value) . '">' . $rects . '</svg>';
}

$pageTitle = ($student ? 'Student ID · ' . $student['student_id'] : 'Student ID Card') . ' | ' . setting('site_name');
$activeNav = 'card';
require __DIR__ . '/includes/header.php';
?>

<style>
  /* ============================================================
     ISO/IEC 7810 ID-1 (CR80 / Visa / MasterCard Standard)
     Exact Physical Size: 85.60mm × 53.98mm | Radius: 3.18mm
     ============================================================ */
  .cr80-stage {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 28px;
    align-items: flex-start;
    margin: 0 auto;
  }
  .cr80-slot {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
  }
  .cr80-side-label {
    font: 700 0.72rem/1 var(--font-mono);
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--muted);
  }
  .cr80-cut {
    padding: 0;
    border-radius: 3.18mm;
  }
  .cr80-card {
    width: 85.60mm;
    height: 53.98mm;
    border-radius: 3.18mm;
    overflow: hidden;
    position: relative;
    box-sizing: border-box;
    box-shadow: 0 18px 42px rgba(0, 0, 0, 0.32);
    font-family: var(--font-sans);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  /* Preview scale on desktop screens for easy readability */
  @media screen and (min-width: 900px) {
    .cr80-slot {
      /* Reserve visual space for 1.32× scale */
      width: calc(85.60mm * 1.32);
    }
    .cr80-cut {
      transform: scale(1.32);
      transform-origin: top center;
      margin-bottom: calc(53.98mm * 0.32 + 6px);
    }
  }

  /* ---------- FRONT FACE ---------- */
  .cr80-front {
    background:
      radial-gradient(circle at 92% 10%, rgba(214, 0, 7, 0.32), transparent 46%),
      linear-gradient(145deg, #07070a 0%, #12121a 58%, #1e090c 100%);
    color: #fff;
    border: 0.3mm solid rgba(255, 77, 94, 0.55);
  }
  .cr80-front::before {
    content: '';
    position: absolute;
    inset: 0;
    background-image:
      linear-gradient(rgba(255,255,255,0.03) 0.25mm, transparent 0.25mm),
      linear-gradient(90deg, rgba(255,255,255,0.03) 0.25mm, transparent 0.25mm);
    background-size: 5.5mm 5.5mm;
    pointer-events: none;
  }
  .cr80-accent-top {
    height: 1.4mm;
    background: linear-gradient(90deg, #d60007 0%, #ff3b4e 65%, #7a0004 100%);
    position: relative;
    z-index: 1;
    flex-shrink: 0;
  }
  .cr80-f-head {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 2.6mm 3.8mm 1.8mm;
    border-bottom: 0.2mm solid rgba(255, 255, 255, 0.12);
  }
  .cr80-f-head img {
    height: 4.9mm;
    width: auto;
    display: block;
  }
  .cr80-pill {
    font: 700 1.9mm/1 var(--font-mono);
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #ff9ba5;
    background: rgba(214, 0, 7, 0.26);
    border: 0.2mm solid rgba(255, 77, 94, 0.55);
    padding: 0.9mm 1.8mm;
    border-radius: 99px;
  }
  .cr80-f-body {
    position: relative;
    z-index: 1;
    padding: 2.4mm 3.8mm 1.6mm;
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
  }
  .cr80-micro {
    font: 600 1.55mm/1 var(--font-mono);
    letter-spacing: 0.09em;
    text-transform: uppercase;
    color: #9e9eb5;
    display: block;
    margin-bottom: 0.6mm;
  }
  .cr80-student-name {
    font-size: 3.7mm;
    font-weight: 800;
    line-height: 1.15;
    letter-spacing: -0.02em;
    color: #fff;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .cr80-id-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2.2mm;
    margin-top: 1.8mm;
  }
  .cr80-id-box {
    background: rgba(0, 0, 0, 0.56);
    border: 0.2mm solid rgba(255, 255, 255, 0.16);
    border-left: 0.8mm solid #ff3b4e;
    border-radius: 1.4mm;
    padding: 1.3mm 2mm;
  }
  .cr80-id-box strong {
    display: block;
    font: 700 2.55mm/1.15 var(--font-mono);
    color: #fff;
    letter-spacing: 0.02em;
  }
  .cr80-id-box.index strong { color: #ff9ba5; }
  .cr80-f-meta {
    display: grid;
    grid-template-columns: 1.1fr 0.85fr 1fr;
    gap: 1.6mm;
    padding-top: 1.6mm;
    margin-top: 1.6mm;
    border-top: 0.2mm dashed rgba(255, 255, 255, 0.2);
  }
  .cr80-f-meta strong {
    display: block;
    font-size: 2.25mm;
    font-weight: 700;
    color: #fff;
    line-height: 1.15;
  }
  .cr80-f-foot {
    position: relative;
    z-index: 1;
    background: #050508;
    border-top: 0.2mm solid rgba(255, 255, 255, 0.09);
    padding: 1.6mm 3.8mm;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 1.75mm;
    color: #c2c2d4;
    flex-shrink: 0;
  }
  .cr80-f-foot strong { color: #fff; font-weight: 700; }

  /* ---------- BACK FACE ---------- */
  .cr80-back {
    background: #0c0c12;
    color: #f4f4f6;
    border: 0.3mm solid #2c2c38;
  }
  .cr80-magstripe {
    height: 7.4mm;
    background: linear-gradient(180deg, #000 0%, #1a1a22 50%, #000 100%);
    margin-top: 3.1mm;
    border-top: 0.35mm solid #d60007;
    border-bottom: 0.35mm solid #d60007;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 3.8mm;
    flex-shrink: 0;
  }
  .cr80-magstripe img {
    height: 4.3mm;
    width: auto;
    display: block;
  }
  .cr80-magstripe span {
    font: 700 1.6mm/1 var(--font-mono);
    letter-spacing: 0.06em;
    color: #d4d4df;
  }
  .cr80-b-body {
    padding: 2.2mm 3.8mm 1.5mm;
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
  }
  .cr80-b-brand {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 2.5mm;
    padding-bottom: 1.6mm;
    border-bottom: 0.2mm dashed rgba(255, 255, 255, 0.16);
  }
  .cr80-b-brand img {
    height: 6.8mm;
    width: auto;
    display: block;
  }
  .cr80-b-contact {
    text-align: right;
    font-size: 1.78mm;
    line-height: 1.38;
    color: #d0d0dd;
  }
  .cr80-b-contact strong { color: #fff; font-weight: 700; display: block; font-size: 1.9mm; }
  .cr80-b-rules {
    font-size: 1.62mm;
    line-height: 1.36;
    color: #b5b5c6;
    margin: 1.2mm 0;
  }
  .cr80-b-rules li { margin-left: 2.6mm; }
  .cr80-b-rules { list-style: disc; padding: 0; }
  .cr80-sig-row {
    display: grid;
    grid-template-columns: 1.05fr 0.95fr;
    gap: 2.8mm;
    align-items: end;
    margin-top: 0.8mm;
  }
  .cr80-sig-box {
    background: #fff;
    border-radius: 1mm;
    padding: 1mm 1.6mm 0.8mm;
    text-align: center;
  }
  .cr80-barcode {
    width: 100%;
    height: 5.8mm;
    display: block;
  }
  .cr80-barcode-txt {
    font: 700 1.45mm/1 var(--font-mono);
    color: #111;
    letter-spacing: 0.08em;
    margin-top: 0.4mm;
    display: block;
  }
  .cr80-sign-line {
    border-top: 0.25mm solid rgba(255, 255, 255, 0.55);
    padding-top: 0.8mm;
    text-align: center;
    font-size: 1.55mm;
    color: #c8c8d8;
    line-height: 1.25;
  }
  .cr80-sign-line strong {
    display: block;
    color: #fff;
    font-size: 1.68mm;
    font-weight: 700;
  }
  .cr80-b-foot {
    background: #d60007;
    color: #fff;
    font: 700 1.62mm/1 var(--font-mono);
    letter-spacing: 0.05em;
    padding: 1.3mm 3.8mm;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-shrink: 0;
  }

  /* Controls Panel */
  .cr80-controls {
    max-width: 720px;
    margin: 26px auto 0;
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: var(--radius);
    padding: 18px 20px;
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
  }
  .cr80-print-btns {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
  }
  .cr80-spec-note {
    text-align: center;
    font-size: 0.82rem;
    color: var(--muted);
    max-width: 680px;
    margin: 14px auto 0;
  }

  /* ============================================================
     PRINT STYLES — Exact 85.60mm × 53.98mm CR80 Output
     ============================================================ */
  @media print {
    @page {
      margin: 10mm;
    }
    .announce, .site-nav, .page-banner, .site-footer, .wa-float,
    .cr80-controls, .cr80-spec-note, .cr80-side-label { display: none !important; }

    html, body, main, .section, .wrap {
      background: #fff !important;
      margin: 0 !important;
      padding: 0 !important;
      max-width: none !important;
      width: auto !important;
      min-height: 0 !important;
    }

    .cr80-stage {
      display: flex !important;
      flex-direction: row !important;
      flex-wrap: wrap !important;
      justify-content: center !important;
      align-items: flex-start !important;
      gap: 6mm !important;
      margin: 0 !important;
      padding: 0 !important;
    }
    .cr80-slot {
      width: auto !important;
      display: block !important;
      margin: 0 !important;
      break-inside: avoid;
      page-break-inside: avoid;
    }
    .cr80-cut {
      transform: none !important;
      margin: 0 !important;
      padding: 0.8mm !important;
      border: 0.25mm dashed #888 !important;
      border-radius: 3.18mm !important;
      display: inline-block !important;
    }
    .cr80-card {
      width: 85.60mm !important;
      height: 53.98mm !important;
      box-shadow: none !important;
    }

    /* Duplex 2-page mode: Front on Page 1, Back on Page 2 */
    body.print-duplex .cr80-stage {
      display: block !important;
    }
    body.print-duplex .cr80-slot-front {
      page-break-after: always !important;
      break-after: page !important;
      text-align: center !important;
    }
    body.print-duplex .cr80-slot-back {
      text-align: center !important;
    }
  }
</style>

<section class="page-banner">
  <div class="wrap">
    <div class="section-kicker" style="color:#ff6b78;">// ISO/IEC 7810 ID-1 (CR80) · Visa / MasterCard Size</div>
    <h1><?= $student ? 'Student ID Card (Front &amp; Back)' : 'Retrieve Your Student ID Card' ?></h1>
    <p><?= $student ? 'Standard 85.60 mm × 53.98 mm double-sided card ready to print at 100% scale, laminate, or save as PDF.' : 'Enter your Student ID (or Index Number) and registered phone number to view or print your double-sided card.' ?></p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <?php if ($student): ?>
      <?php
        $grPad = str_pad((string)$student['grade'], 2, '0', STR_PAD_LEFT);
        $teacherName = setting('teacher_name');
        $contactPhone = setting('contact_phone');
        $contactEmail = setting('contact_email');
        $waText = "Hi Sir! My ICT4GenZ Registration Details:\n"
                . "Name: {$student['student_name']}\n"
                . "Student ID: {$student['student_id']}\n"
                . "Class Index No: {$student['index_number']}\n"
                . "Grade: {$grPad}\n"
                . "Mode: {$student['class_mode']}";
      ?>

      <div class="cr80-stage">
        <!-- FRONT SIDE -->
        <div class="cr80-slot cr80-slot-front">
          <span class="cr80-side-label">Front Side &middot; 85.60 &times; 53.98 mm</span>
          <div class="cr80-cut">
            <div class="cr80-card cr80-front">
              <div class="cr80-accent-top"></div>

              <div class="cr80-f-head">
                <img src="<?= e(url('assets/img/logo-nav.png')) ?>" alt="ICT4GenZ">
                <span class="cr80-pill">Student ID</span>
              </div>

              <div class="cr80-f-body">
                <div>
                  <span class="cr80-micro">Student Name</span>
                  <div class="cr80-student-name"><?= e($student['student_name']) ?></div>
                </div>

                <div class="cr80-id-row">
                  <div class="cr80-id-box">
                    <span class="cr80-micro">Student ID</span>
                    <strong><?= e($student['student_id']) ?></strong>
                  </div>
                  <div class="cr80-id-box index">
                    <span class="cr80-micro">Class Index No.</span>
                    <strong><?= e($student['index_number']) ?></strong>
                  </div>
                </div>

                <div class="cr80-f-meta">
                  <div>
                    <span class="cr80-micro">Class</span>
                    <strong>Grade <?= e($grPad) ?> ICT</strong>
                  </div>
                  <div>
                    <span class="cr80-micro">Mode</span>
                    <strong><?= e($student['class_mode']) ?></strong>
                  </div>
                  <div>
                    <span class="cr80-micro">Issued</span>
                    <strong class="mono"><?= e(date('Y-m-d', strtotime($student['created_at']))) ?></strong>
                  </div>
                </div>
              </div>

              <div class="cr80-f-foot">
                <span>Tutor: <strong><?= e($teacherName) ?></strong></span>
                <span class="mono"><?= e($contactPhone) ?></span>
              </div>
            </div>
          </div>
        </div>

        <!-- BACK SIDE -->
        <div class="cr80-slot cr80-slot-back">
          <span class="cr80-side-label">Back Side &middot; 85.60 &times; 53.98 mm</span>
          <div class="cr80-cut">
            <div class="cr80-card cr80-back">
              <div class="cr80-magstripe">
                <img src="<?= e(url('assets/img/logo-nav.png')) ?>" alt="ICT4GenZ">
                <span>OFFICIAL STUDENT PASS</span>
              </div>

              <div class="cr80-b-body">
                <div class="cr80-b-brand">
                  <img src="<?= e(url('assets/img/logo.png')) ?>" alt="ICT4GenZ — <?= e($teacherName) ?>">
                  <div class="cr80-b-contact">
                    <strong><?= e($teacherName) ?></strong>
                    <span>WhatsApp: <?= e($contactPhone) ?></span><br>
                    <span><?= e($contactEmail) ?></span>
                  </div>
                </div>

                <ul class="cr80-b-rules">
                  <li>Always carry this card when attending physical classes &amp; exams.</li>
                  <li>Quote your <strong>Class Index No.</strong> for online lessons &amp; WhatsApp support.</li>
                  <li>This card is non-transferable and remains the property of ICT4GenZ.</li>
                </ul>

                <div class="cr80-sig-row">
                  <div class="cr80-sig-box">
                    <?= code39_svg((string)$student['student_id']) ?>
                    <span class="cr80-barcode-txt"><?= e($student['student_id']) ?></span>
                  </div>
                  <div class="cr80-sign-line">
                    <strong><?= e($teacherName) ?></strong>
                    Authorized Signature
                  </div>
                </div>
              </div>

              <div class="cr80-b-foot">
                <span><?= e(setting('site_name')) ?> &middot; GRADE 06 – 11</span>
                <span>IDX: <?= e($student['index_number']) ?></span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="cr80-controls">
        <div>
          <strong style="display:block;font-size:0.94rem;">CR80 Print Options</strong>
          <span class="muted" style="font-size:0.8rem;">Visa / MasterCard size: <span class="mono">85.60mm &times; 53.98mm</span></span>
        </div>
        <div class="cr80-print-btns">
          <button type="button" class="btn btn-sm" onclick="printCard('sidebyside')">&#128424; Print Both (Side by Side)</button>
          <button type="button" class="btn btn-sm btn-outline" onclick="printCard('duplex')">&#128196; Print 2 Pages (Duplex)</button>
          <a class="btn btn-sm btn-whatsapp" href="<?= e(whatsapp_link($waText)) ?>" target="_blank" rel="noopener">WhatsApp &rarr;</a>
          <a class="btn btn-sm btn-outline" href="<?= e(url('index.php')) ?>">&larr; Home</a>
        </div>
      </div>

      <p class="cr80-spec-note">
        <strong>Print tip:</strong> Print dialog eke <strong>Scale: 100% / Actual Size</strong> saha <strong>Background graphics: ON</strong> select karanna.
        Dashed border eka dige cut karama exact Visa / MasterCard size (<code>85.60 × 53.98 mm</code>) double-sided card ekak labeyi!
      </p>

      <script>
        function printCard(mode) {
          document.body.classList.toggle('print-duplex', mode === 'duplex');
          window.print();
        }
      </script>
    <?php else: ?>
      <div class="card card-accent" style="max-width:460px;margin:0 auto;text-align:center;">
        <h2 style="margin:0 0 8px;font-size:1.25rem;">Student ID Card Not Selected</h2>
        <?php if ($lookupError): ?>
          <div class="alert alert-error" role="alert"><?= e($lookupError) ?></div>
        <?php endif; ?>
        <p class="muted" style="margin:0 0 18px;font-size:0.88rem;">
          <?php if (admin_logged_in()): ?>
            Select any student from the Admin Registrations page to view and print their CR80 ID card.
          <?php else: ?>
            Please sign in with your student account to view your CR80 Student ID Card.
          <?php endif; ?>
        </p>
        <a class="btn btn-sm" href="<?= e(url(admin_logged_in() ? 'admin/registrations.php' : 'login.php?tab=login')) ?>">
          <?= admin_logged_in() ? 'Open Student Registrations →' : 'Go to Student Sign In →' ?>
        </a>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
