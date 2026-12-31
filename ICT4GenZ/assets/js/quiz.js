/* ICT4GenZ MCQ Quiz Engine */
(function () {
  const app = document.getElementById('quizApp');
  const dataEl = document.getElementById('quizData');
  if (!app || !dataEl) return;

  const questions = JSON.parse(dataEl.textContent || '[]');
  if (!questions.length) return;

  const statusEl = document.getElementById('quizStatus');
  const scoreEl = document.getElementById('quizScore');
  const timerEl = document.getElementById('quizTimer');
  const fillEl = document.getElementById('quizFill');
  const stage = document.getElementById('quizStage');
  const summary = document.getElementById('quizSummary');
  const sumHeading = document.getElementById('sumHeading');
  const sumText = document.getElementById('sumText');
  const saveForm = document.getElementById('saveScoreForm');
  const saveMsg = document.getElementById('saveScoreMsg');

  let idx = 0;
  let score = 0;
  let seconds = 0;
  let answered = false;

  const timer = setInterval(() => {
    seconds++;
    const m = String(Math.floor(seconds / 60)).padStart(2, '0');
    const s = String(seconds % 60).padStart(2, '0');
    timerEl.textContent = m + ':' + s;
  }, 1000);

  const letters = ['A', 'B', 'C', 'D'];

  function esc(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
  }

  function render() {
    if (idx >= questions.length) {
      finish();
      return;
    }
    answered = false;
    const q = questions[idx];
    statusEl.textContent = `Question ${idx + 1} of ${questions.length}`;
    fillEl.style.width = `${(idx / questions.length) * 100}%`;

    const card = document.createElement('div');
    card.className = 'quiz-question-card';
    card.innerHTML = `
      <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:10px;">
        <span class="badge">Grade ${esc(q.grade)}</span>
        <span class="badge badge-muted">${esc(q.lesson)}</span>
      </div>
      <h3 style="margin:0;font-size:1.12rem;line-height:1.45;">${esc(q.question)}</h3>
      <div class="quiz-options">
        ${q.options.map((opt, i) => `
          <button type="button" class="quiz-opt" data-idx="${i}">
            <span class="opt-letter">${letters[i]}</span>
            <span>${esc(opt)}</span>
          </button>
        `).join('')}
      </div>
      <div class="quiz-explain" id="explainBox" style="display:none;"></div>
      <div style="margin-top:16px;display:flex;justify-content:flex-end;">
        <button type="button" class="btn btn-sm" id="nextBtn" style="display:none;">
          ${idx === questions.length - 1 ? 'See Results →' : 'Next Question →'}
        </button>
      </div>
    `;
    stage.innerHTML = '';
    stage.appendChild(card);

    const optBtns = card.querySelectorAll('.quiz-opt');
    const explainBox = card.querySelector('#explainBox');
    const nextBtn = card.querySelector('#nextBtn');

    optBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        if (answered) return;
        answered = true;
        const chosen = parseInt(btn.getAttribute('data-idx'), 10);
        const isCorrect = chosen === q.correct;
        if (isCorrect) {
          score++;
          scoreEl.textContent = String(score);
          btn.classList.add('correct');
        } else {
          btn.classList.add('wrong');
          optBtns[q.correct].classList.add('correct');
        }
        optBtns.forEach(b => b.disabled = true);
        explainBox.style.display = 'block';
        explainBox.innerHTML = `<strong>${isCorrect ? '&#9989; Correct!' : '&#10060; Not quite!'}</strong> ${esc(q.explanation)}`;
        nextBtn.style.display = 'inline-flex';
      });
    });

    nextBtn.addEventListener('click', () => {
      idx++;
      render();
    });
  }

  function finish() {
    clearInterval(timer);
    fillEl.style.width = '100%';
    stage.innerHTML = '';
    summary.style.display = 'block';
    const pct = Math.round((score / questions.length) * 100);
    sumHeading.textContent = pct >= 80 ? `Awesome! ${pct}%` : (pct >= 50 ? `Good effort! ${pct}%` : `Keep practicing! ${pct}%`);
    sumText.textContent = `You scored ${score} out of ${questions.length} in ${seconds} seconds (${app.getAttribute('data-scope')}).`;
  }

  if (saveForm) {
    saveForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const name = document.getElementById('lbName').value.trim();
      const grade = document.getElementById('lbGrade').value;
      if (!name) return;
      saveMsg.textContent = 'Saving...';
      try {
        const res = await fetch(app.getAttribute('data-api'), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            csrf_token: app.getAttribute('data-csrf'),
            student_name: name,
            grade: grade,
            scope_label: app.getAttribute('data-scope'),
            score: score,
            total_questions: questions.length,
            time_taken_sec: seconds
          })
        });
        const data = await res.json();
        if (data.ok) {
          saveMsg.style.color = 'var(--ok)';
          saveMsg.textContent = '✅ ' + data.message + ' Refreshing leaderboard...';
          setTimeout(() => location.reload(), 900);
        } else {
          saveMsg.style.color = 'var(--red)';
          saveMsg.textContent = data.error || 'Could not save score.';
        }
      } catch (err) {
        saveMsg.style.color = 'var(--red)';
        saveMsg.textContent = 'Network error while saving score.';
      }
    });
  }

  render();
})();
