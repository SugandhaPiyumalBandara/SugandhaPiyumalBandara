/* ICT4GenZ Interactive ICT Lab Scripts */
(function () {
  // Tabs
  const tabs = document.querySelectorAll('[data-tool-tab]');
  const panels = document.querySelectorAll('.tool-panel');
  function activateTab(name) {
    tabs.forEach(t => t.classList.toggle('active', t.getAttribute('data-tool-tab') === name));
    panels.forEach(p => p.classList.toggle('active', p.id === 'panel-' + name));
  }
  tabs.forEach(t => {
    t.addEventListener('click', () => {
      const name = t.getAttribute('data-tool-tab');
      activateTab(name);
      history.replaceState(null, '', '#' + name);
    });
  });
  const hash = (location.hash || '').replace('#', '');
  if (['converter', 'gates', 'ascii', 'units'].includes(hash)) {
    activateTab(hash);
  }

  // Initialize second 8-bit widget
  if (window.initBinaryWidget) {
    window.initBinaryWidget('labBinaryWidget');
  }

  // ============================================================
  // 1. Number System Converter
  // ============================================================
  const convDec = document.getElementById('convDec');
  const convBin = document.getElementById('convBin');
  const convOct = document.getElementById('convOct');
  const convHex = document.getElementById('convHex');
  const convErr = document.getElementById('convError');
  const convSteps = document.getElementById('convSteps');

  function formatSteps(num) {
    if (num === 0) return '0 in every base is 0.';
    if (num > 1048575) return 'Decimal: ' + num + '\nBinary:  ' + num.toString(2) + '\nOctal:   ' + num.toString(8) + '\nHex:     ' + num.toString(16).toUpperCase();
    let lines = ['Decimal ' + num + ' → Binary (Repeated Division by 2):'];
    let n = num;
    const rems = [];
    while (n > 0) {
      const r = n % 2;
      const q = Math.floor(n / 2);
      lines.push('  ' + String(n).padStart(6, ' ') + ' ÷ 2 = ' + String(q).padStart(6, ' ') + '   remainder ' + r);
      rems.unshift(r);
      n = q;
    }
    lines.push('Read remainders bottom → top: ' + rems.join(''));
    lines.push('');
    lines.push('Quick Check:  BIN=' + num.toString(2) + '  |  OCT=' + num.toString(8) + '  |  HEX=' + num.toString(16).toUpperCase());
    return lines.join('\n');
  }

  function updateFrom(source, base, regex, label) {
    const raw = source.value.trim().replace(/\s+/g, '');
    if (raw === '') {
      convErr.style.display = 'none';
      convSteps.textContent = 'Enter a positive integer in any field to see step-by-step conversion.';
      return;
    }
    if (!regex.test(raw)) {
      convErr.style.display = 'block';
      convErr.textContent = 'Invalid ' + label + ' number. Please check the allowed digits.';
      return;
    }
    const val = parseInt(raw, base);
    if (!Number.isSafeInteger(val) || val < 0) {
      convErr.style.display = 'block';
      convErr.textContent = 'Number is too large to convert accurately.';
      return;
    }
    convErr.style.display = 'none';
    if (source !== convDec) convDec.value = String(val);
    if (source !== convBin) convBin.value = val.toString(2);
    if (source !== convOct) convOct.value = val.toString(8);
    if (source !== convHex) convHex.value = val.toString(16).toUpperCase();
    convSteps.textContent = formatSteps(val);
  }

  if (convDec) {
    convDec.addEventListener('input', () => updateFrom(convDec, 10, /^\d+$/, 'Decimal'));
    convBin.addEventListener('input', () => updateFrom(convBin, 2, /^[01]+$/, 'Binary'));
    convOct.addEventListener('input', () => updateFrom(convOct, 8, /^[0-7]+$/, 'Octal'));
    convHex.addEventListener('input', () => updateFrom(convHex, 16, /^[0-9a-fA-F]+$/, 'Hexadecimal'));
    convSteps.textContent = formatSteps(42);
  }

  // ============================================================
  // 2. Logic Gate Simulator
  // ============================================================
  const GATES = {
    AND:  { expr: 'Q = A · B',      desc: 'Outputs 1 ONLY when both A and B are 1.', fn: (a, b) => a & b, unary: false },
    OR:   { expr: 'Q = A + B',      desc: 'Outputs 1 when at least one input (A or B) is 1.', fn: (a, b) => a | b, unary: false },
    NOT:  { expr: 'Q = Ā',          desc: 'Inverts input A (1 becomes 0, 0 becomes 1).', fn: (a) => a ^ 1, unary: true },
    NAND: { expr: 'Q = NOT(A · B)', desc: 'Inverted AND — outputs 0 ONLY when both A and B are 1.', fn: (a, b) => (a & b) ^ 1, unary: false },
    NOR:  { expr: 'Q = NOT(A + B)', desc: 'Inverted OR — outputs 1 ONLY when both A and B are 0.', fn: (a, b) => (a | b) ^ 1, unary: false },
    XOR:  { expr: 'Q = A ⊕ B',      desc: 'Exclusive OR — outputs 1 when A and B are different.', fn: (a, b) => a ^ b, unary: false }
  };

  const gateSel = document.getElementById('gateSelect');
  const toggleA = document.getElementById('toggleA');
  const toggleB = document.getElementById('toggleB');
  const gateSvg = document.getElementById('gateSvg');
  const gateExpr = document.getElementById('gateExpr');
  const gateOut = document.getElementById('gateOut');
  const gateDesc = document.getElementById('gateDesc');
  const truthTable = document.getElementById('truthTable');

  let inA = 0, inB = 0;

  function wireColor(v) { return v ? '#ff3b4e' : '#525264'; }

  function renderGate() {
    if (!gateSel) return;
    const type = gateSel.value;
    const g = GATES[type];
    const q = g.fn(inA, inB);

    toggleA.classList.toggle('on', inA === 1);
    toggleA.querySelector('span').textContent = String(inA);
    toggleB.style.display = g.unary ? 'none' : 'inline-flex';
    toggleB.classList.toggle('on', inB === 1);
    toggleB.querySelector('span').textContent = String(inB);

    gateExpr.textContent = g.expr;
    gateDesc.textContent = g.desc;
    gateOut.textContent = String(q);
    gateOut.style.color = q ? '#2ecc71' : '#ff4d5e';

    // Crisp SVG gate diagram
    const cA = wireColor(inA);
    const cB = wireColor(inB);
    const cQ = q ? '#2ecc71' : '#525264';
    const hasBubble = type === 'NOT' || type === 'NAND' || type === 'NOR';
    let bodyShape = '';

    if (type === 'AND' || type === 'NAND') {
      bodyShape = '<path d="M150 45 H215 A50 50 0 0 1 215 145 H150 Z" fill="#181822" stroke="#fff" stroke-width="3"/>';
    } else if (type === 'OR' || type === 'NOR') {
      bodyShape = '<path d="M142 45 Q172 95 142 145 H205 Q250 140 270 95 Q250 50 205 45 Z" fill="#181822" stroke="#fff" stroke-width="3"/>';
    } else if (type === 'XOR') {
      bodyShape = '<path d="M130 45 Q160 95 130 145" fill="none" stroke="#fff" stroke-width="3"/>' +
                  '<path d="M146 45 Q176 95 146 145 H205 Q250 140 270 95 Q250 50 205 45 Z" fill="#181822" stroke="#fff" stroke-width="3"/>';
    } else {
      bodyShape = '<polygon points="155,48 155,142 252,95" fill="#181822" stroke="#fff" stroke-width="3"/>';
    }

    const bubbleX = type === 'NOT' ? 261 : 276;
    const bubble = hasBubble ? `<circle cx="${bubbleX}" cy="95" r="9" fill="#0a0a0e" stroke="#fff" stroke-width="3"/>` : '';
    const outStartX = hasBubble ? bubbleX + 9 : (type === 'AND' ? 265 : 270);

    let wires = '';
    if (g.unary) {
      wires = `
        <line x1="46" y1="95" x2="155" y2="95" stroke="${cA}" stroke-width="5" stroke-linecap="round"/>
        <circle cx="46" cy="95" r="16" fill="${cA}"/>
        <text x="46" y="100" text-anchor="middle" fill="#fff" font-family="JetBrains Mono" font-size="14" font-weight="700">${inA}</text>
        <text x="16" y="99" fill="#9c9cb0" font-family="JetBrains Mono" font-size="13" font-weight="700">A</text>
      `;
    } else {
      wires = `
        <line x1="46" y1="70" x2="154" y2="70" stroke="${cA}" stroke-width="5" stroke-linecap="round"/>
        <line x1="46" y1="120" x2="154" y2="120" stroke="${cB}" stroke-width="5" stroke-linecap="round"/>
        <circle cx="46" cy="70" r="16" fill="${cA}"/>
        <text x="46" y="75" text-anchor="middle" fill="#fff" font-family="JetBrains Mono" font-size="14" font-weight="700">${inA}</text>
        <text x="16" y="75" fill="#9c9cb0" font-family="JetBrains Mono" font-size="13" font-weight="700">A</text>
        <circle cx="46" cy="120" r="16" fill="${cB}"/>
        <text x="46" y="125" text-anchor="middle" fill="#fff" font-family="JetBrains Mono" font-size="14" font-weight="700">${inB}</text>
        <text x="16" y="125" fill="#9c9cb0" font-family="JetBrains Mono" font-size="13" font-weight="700">B</text>
      `;
    }

    gateSvg.innerHTML = `
      ${wires}
      ${bodyShape}
      ${bubble}
      <line x1="${outStartX}" y1="95" x2="364" y2="95" stroke="${cQ}" stroke-width="5" stroke-linecap="round"/>
      <circle cx="364" cy="95" r="20" fill="${cQ}"/>
      <text x="364" y="101" text-anchor="middle" fill="#fff" font-family="JetBrains Mono" font-size="16" font-weight="700">${q}</text>
      <text x="398" y="100" fill="#9c9cb0" font-family="JetBrains Mono" font-size="13" font-weight="700">Q</text>
      <text x="208" y="176" text-anchor="middle" fill="#9c9cb0" font-family="JetBrains Mono" font-size="12" font-weight="700">${type} GATE</text>
    `;

    // Truth table
    if (g.unary) {
      truthTable.innerHTML = '<thead><tr><th>A</th><th>Q</th></tr></thead><tbody>' +
        [0, 1].map(a => {
          const active = a === inA ? ' class="active-row"' : '';
          return `<tr${active}><td>${a}</td><td>${g.fn(a)}</td></tr>`;
        }).join('') + '</tbody>';
    } else {
      truthTable.innerHTML = '<thead><tr><th>A</th><th>B</th><th>Q</th></tr></thead><tbody>' +
        [[0,0],[0,1],[1,0],[1,1]].map(([a, b]) => {
          const active = (a === inA && b === inB) ? ' class="active-row"' : '';
          return `<tr${active}><td>${a}</td><td>${b}</td><td>${g.fn(a, b)}</td></tr>`;
        }).join('') + '</tbody>';
    }
  }

  if (gateSel) {
    gateSel.addEventListener('change', renderGate);
    toggleA.addEventListener('click', () => { inA ^= 1; renderGate(); });
    toggleB.addEventListener('click', () => { inB ^= 1; renderGate(); });
    renderGate();
  }

  // ============================================================
  // 3. Text to ASCII Binary
  // ============================================================
  const asciiIn = document.getElementById('asciiInput');
  const asciiOut = document.getElementById('asciiOutput');
  function renderAscii() {
    if (!asciiIn || !asciiOut) return;
    const text = asciiIn.value;
    if (!text) {
      asciiOut.textContent = 'Type any characters above to see their ASCII decimal, hex, and 8-bit binary codes.';
      return;
    }
    const rows = Array.from(text).map(ch => {
      const code = ch.charCodeAt(0);
      const bin = code.toString(2).padStart(8, '0');
      const hex = code.toString(16).toUpperCase().padStart(2, '0');
      const disp = ch === ' ' ? 'SPACE' : ch;
      return `${disp.padEnd(6)} DEC ${String(code).padStart(3)}   HEX 0x${hex}   BIN ${bin}`;
    });
    asciiOut.textContent = rows.join('\n');
  }
  if (asciiIn) {
    asciiIn.addEventListener('input', renderAscii);
    renderAscii();
  }

  // ============================================================
  // 4. Storage Unit Converter
  // ============================================================
  const uVal = document.getElementById('unitValue');
  const uFrom = document.getElementById('unitFrom');
  const uBase = document.getElementById('unitBase');
  const uRes = document.getElementById('unitResults');

  function fmt(n) {
    if (n === 0) return '0';
    if (n >= 0.01 && n < 1e9) return Number(n.toPrecision(7)).toLocaleString('en-US', { maximumFractionDigits: 6 });
    return n.toExponential(4);
  }

  function renderUnits() {
    if (!uVal || !uRes) return;
    const val = parseFloat(uVal.value);
    if (isNaN(val) || val < 0) {
      uRes.innerHTML = '<div class="muted">Enter a valid non-negative number.</div>';
      return;
    }
    const base = parseInt(uBase.value, 10);
    const factors = {
      bit: 1 / 8,
      B: 1,
      KB: base,
      MB: base ** 2,
      GB: base ** 3,
      TB: base ** 4,
    };
    const labels = {
      bit: 'Bits (b)',
      B: 'Bytes (B)',
      KB: 'Kilobytes (KB)',
      MB: 'Megabytes (MB)',
      GB: 'Gigabytes (GB)',
      TB: 'Terabytes (TB)',
    };
    const bytes = val * factors[uFrom.value];
    uRes.innerHTML = Object.keys(factors).map(k => {
      const converted = bytes / factors[k];
      const highlight = k === uFrom.value ? ' style="border-color:var(--red);"' : '';
      return `<div class="card"${highlight}>
        <div class="mono muted" style="font-size:0.75rem;font-weight:700;">${labels[k]}</div>
        <div class="mono" style="font-size:1.25rem;font-weight:700;margin-top:6px;word-break:break-all;">${fmt(converted)}</div>
      </div>`;
    }).join('');
  }

  if (uVal) {
    uVal.addEventListener('input', renderUnits);
    uFrom.addEventListener('change', renderUnits);
    uBase.addEventListener('change', renderUnits);
    renderUnits();
  }
})();
