<?php
declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';
require_student_or_admin();

$pageTitle = 'Interactive ICT Lab | ' . setting('site_name');
$activeNav = 'tools';
$extraJs = [url('assets/js/tools.js')];
require __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="wrap">
    <div class="section-kicker" style="color:#ff6b78;">// Hands-On Tools</div>
    <h1>Interactive ICT Lab</h1>
    <p>Experiment with number systems, logic gates, binary ASCII encoding, and data storage units right inside your browser.</p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="tool-tabs" role="tablist" aria-label="ICT Lab tools">
      <button type="button" class="pill active" data-tool-tab="converter" role="tab">Number System Converter</button>
      <button type="button" class="pill" data-tool-tab="gates" role="tab">Logic Gate Simulator</button>
      <button type="button" class="pill" data-tool-tab="ascii" role="tab">8-Bit Binary &amp; ASCII</button>
      <button type="button" class="pill" data-tool-tab="units" role="tab">Storage Unit Converter</button>
    </div>

    <!-- TOOL 1: NUMBER SYSTEM CONVERTER -->
    <div class="tool-panel active card card-accent" id="panel-converter">
      <h2 style="margin:0 0 6px;font-size:1.35rem;">Number System Converter</h2>
      <p class="muted" style="margin:0 0 18px;">Type a number in <strong>any</strong> base to convert across Binary, Octal, Decimal, and Hexadecimal instantly with exam working steps.</p>

      <div class="converter-grid">
        <div class="conv-box">
          <label for="convDec"><span>Decimal (Base 10)</span><span>0–9</span></label>
          <input id="convDec" type="text" value="42" autocomplete="off" inputmode="numeric">
        </div>
        <div class="conv-box">
          <label for="convBin"><span>Binary (Base 2)</span><span>0–1</span></label>
          <input id="convBin" type="text" value="101010" autocomplete="off">
        </div>
        <div class="conv-box">
          <label for="convOct"><span>Octal (Base 8)</span><span>0–7</span></label>
          <input id="convOct" type="text" value="52" autocomplete="off">
        </div>
        <div class="conv-box">
          <label for="convHex"><span>Hexadecimal (Base 16)</span><span>0–9, A–F</span></label>
          <input id="convHex" type="text" value="2A" autocomplete="off">
        </div>
      </div>

      <div id="convError" class="alert alert-error" style="display:none;margin-top:14px;"></div>
      <div id="convSteps" class="steps-box" aria-live="polite"></div>
    </div>

    <!-- TOOL 2: LOGIC GATE SIMULATOR -->
    <div class="tool-panel card card-accent" id="panel-gates">
      <h2 style="margin:0 0 6px;font-size:1.35rem;">Logic Gate Simulator &amp; Truth Table</h2>
      <p class="muted" style="margin:0 0 18px;">Select a gate and toggle inputs <strong>A</strong> and <strong>B</strong> to trace the live output and active truth-table row.</p>

      <div class="gate-layout">
        <div class="gate-stage">
          <div class="gate-controls">
            <select id="gateSelect" aria-label="Select logic gate" style="width:auto;min-width:140px;background:#17171f;color:#fff;border-color:#2f2f3c;">
              <option value="AND">AND Gate</option>
              <option value="OR">OR Gate</option>
              <option value="NOT">NOT Gate</option>
              <option value="NAND">NAND Gate</option>
              <option value="NOR">NOR Gate</option>
              <option value="XOR">XOR Gate</option>
            </select>
            <button type="button" class="toggle-switch" id="toggleA">A = <span>0</span></button>
            <button type="button" class="toggle-switch" id="toggleB">B = <span>0</span></button>
          </div>

          <svg id="gateSvg" class="gate-svg" viewBox="0 0 420 190" role="img" aria-label="Logic gate circuit diagram"></svg>

          <div style="margin-top:18px;display:flex;flex-wrap:wrap;justify-content:space-between;gap:12px;align-items:center;border-top:1px solid #242430;padding-top:14px;">
            <div>
              <span class="mono" style="font-size:0.75rem;color:#8e8ea2;display:block;">BOOLEAN EXPRESSION</span>
              <strong class="mono" id="gateExpr" style="font-size:1.1rem;color:#fff;">Q = A · B</strong>
            </div>
            <div style="text-align:right;">
              <span class="mono" style="font-size:0.75rem;color:#8e8ea2;display:block;">OUTPUT (Q)</span>
              <strong class="mono" id="gateOut" style="font-size:1.45rem;color:#ff4d5e;">0</strong>
            </div>
          </div>
        </div>

        <div class="card" style="padding:18px;">
          <h3 style="margin:0 0 10px;font-size:1rem;">Truth Table</h3>
          <p class="muted" id="gateDesc" style="font-size:0.84rem;margin:0 0 12px;"></p>
          <table class="truth-table" id="truthTable"></table>
        </div>
      </div>
    </div>

    <!-- TOOL 3: 8-BIT BINARY & ASCII -->
    <div class="tool-panel card card-accent" id="panel-ascii">
      <h2 style="margin:0 0 6px;font-size:1.35rem;">8-Bit Binary Playground &amp; Text-to-ASCII</h2>
      <p class="muted" style="margin:0 0 18px;">Explore how a single byte represents numbers and characters, or encode any word into 8-bit binary.</p>

      <div class="hero-lab" id="labBinaryWidget" data-initial="73" style="margin-bottom:22px;">
        <div class="bits-weights" data-weights></div>
        <div class="bits-grid" data-bits></div>
        <div class="bit-readouts">
          <div class="readout"><span>Binary</span><strong data-out-bin>01001001</strong></div>
          <div class="readout"><span>Decimal</span><strong data-out-dec>73</strong></div>
          <div class="readout"><span>Hex</span><strong data-out-hex>0x49</strong></div>
          <div class="readout"><span>ASCII</span><strong data-out-asc>'I'</strong></div>
        </div>
        <div class="lab-mini-actions">
          <span>Click any bit to toggle value</span>
          <div style="display:flex;gap:6px;">
            <button type="button" data-bit-rand>Random Byte</button>
            <button type="button" data-bit-reset>Clear (0)</button>
          </div>
        </div>
      </div>

      <label class="field">
        Encode Text to ASCII Binary
        <input type="text" id="asciiInput" maxlength="40" value="ICT4GenZ" placeholder="Type text here...">
      </label>
      <div id="asciiOutput" class="steps-box" aria-live="polite"></div>
    </div>

    <!-- TOOL 4: STORAGE UNIT CONVERTER -->
    <div class="tool-panel card card-accent" id="panel-units">
      <h2 style="margin:0 0 6px;font-size:1.35rem;">Data Storage Unit Converter</h2>
      <p class="muted" style="margin:0 0 18px;">Convert between Bits, Bytes, KB, MB, GB, and TB using either the O/L exam <strong>1024 (Binary)</strong> base or <strong>1000 (Decimal/SI)</strong> base.</p>

      <div class="form-row-2" style="margin-bottom:18px;max-width:680px;">
        <label class="field">
          Value
          <input type="number" id="unitValue" value="4" min="0" step="any">
        </label>
        <div class="form-row-2">
          <label class="field">
            Unit
            <select id="unitFrom">
              <option value="bit">Bits (b)</option>
              <option value="B">Bytes (B)</option>
              <option value="KB">Kilobytes (KB)</option>
              <option value="MB">Megabytes (MB)</option>
              <option value="GB" selected>Gigabytes (GB)</option>
              <option value="TB">Terabytes (TB)</option>
            </select>
          </label>
          <label class="field">
            Base
            <select id="unitBase">
              <option value="1024" selected>1024 (Exam / Binary)</option>
              <option value="1000">1000 (SI / Disk)</option>
            </select>
          </label>
        </div>
      </div>

      <div class="grid-3" id="unitResults"></div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
