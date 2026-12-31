/* ICT4GenZ Core UI & Hero Binary Playground */
(function () {
  // Mobile nav toggle
  const navToggle = document.getElementById('navToggle');
  const navLinks = document.getElementById('navLinks');
  if (navToggle && navLinks) {
    navToggle.addEventListener('click', () => {
      const open = navLinks.classList.toggle('open');
      navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    navLinks.querySelectorAll('a').forEach(a => {
      a.addEventListener('click', () => {
        navLinks.classList.remove('open');
        navToggle.setAttribute('aria-expanded', 'false');
      });
    });
  }

  // Dark / Light theme toggle
  const themeBtn = document.getElementById('themeToggle');
  const syncThemeIcon = () => {
    if (!themeBtn) return;
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    themeBtn.innerHTML = isDark ? '&#9728;' : '&#9790;';
    themeBtn.title = isDark ? 'Switch to light mode' : 'Switch to dark mode';
  };
  syncThemeIcon();
  if (themeBtn) {
    themeBtn.addEventListener('click', () => {
      const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
      if (isDark) {
        document.documentElement.removeAttribute('data-theme');
        try { localStorage.setItem('ict4genz_theme', 'light'); } catch (e) {}
      } else {
        document.documentElement.setAttribute('data-theme', 'dark');
        try { localStorage.setItem('ict4genz_theme', 'dark'); } catch (e) {}
      }
      syncThemeIcon();
    });
  }

  // Shared 8-Bit Binary Playground initializer (works on Hero & Tools page)
  window.initBinaryWidget = function (rootId) {
    const root = document.getElementById(rootId);
    if (!root) return;
    const bitsEl = root.querySelector('[data-bits]');
    const weightsEl = root.querySelector('[data-weights]');
    const outBin = root.querySelector('[data-out-bin]');
    const outDec = root.querySelector('[data-out-dec]');
    const outHex = root.querySelector('[data-out-hex]');
    const outAsc = root.querySelector('[data-out-asc]');
    const resetBtn = root.querySelector('[data-bit-reset]');
    const randBtn = root.querySelector('[data-bit-rand]');

    let value = parseInt(root.getAttribute('data-initial') || '65', 10) & 0xFF;
    const buttons = [];

    for (let i = 7; i >= 0; i--) {
      if (weightsEl) {
        const w = document.createElement('span');
        w.textContent = String(1 << i);
        weightsEl.appendChild(w);
      }
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'bit-btn';
      btn.setAttribute('aria-label', 'Bit worth ' + (1 << i));
      btn.addEventListener('click', () => {
        value ^= (1 << i);
        render();
      });
      bitsEl.appendChild(btn);
      buttons.push({ i, btn });
    }

    function render() {
      buttons.forEach(({ i, btn }) => {
        const on = !!(value & (1 << i));
        btn.textContent = on ? '1' : '0';
        btn.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
      if (outBin) outBin.textContent = value.toString(2).padStart(8, '0');
      if (outDec) outDec.textContent = String(value);
      if (outHex) outHex.textContent = '0x' + value.toString(16).toUpperCase().padStart(2, '0');
      if (outAsc) {
        if (value >= 33 && value <= 126) {
          outAsc.textContent = "'" + String.fromCharCode(value) + "'";
        } else if (value === 32) {
          outAsc.textContent = 'SPACE';
        } else {
          outAsc.textContent = 'CTRL';
        }
      }
    }

    if (resetBtn) resetBtn.addEventListener('click', () => { value = 0; render(); });
    if (randBtn) randBtn.addEventListener('click', () => { value = Math.floor(Math.random() * 256); render(); });
    render();
  };

  window.initBinaryWidget('heroBinaryWidget');
})();
