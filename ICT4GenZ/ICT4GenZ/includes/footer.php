</main>
<footer class="site-footer">
  <div class="wrap">
    <div class="footer-grid">
      <div class="footer-brand">
        <img src="<?= e(url('assets/img/logo.png')) ?>" alt="<?= e(setting('site_name')) ?>">
        <p style="margin:0;max-width:40ch;font-size:0.88rem;">
          Modern ICT tuition for Grade 06 to 11 students by <strong style="color:#fff;"><?= e(setting('teacher_name')) ?></strong>. Theory, practicals, interactive labs, and exam mastery.
        </p>
      </div>
      <div>
        <h4>Quick Links</h4>
        <ul>
          <li><a href="<?= e(url('lessons.php')) ?>">Grade 6 – 11 Lessons</a></li>
          <li><a href="<?= e(url('papers.php')) ?>">Past &amp; Model Papers</a></li>
          <li><a href="<?= e(url('tools.php')) ?>">Interactive ICT Lab</a></li>
          <li><a href="<?= e(url('quiz.php')) ?>">MCQ Quiz Center</a></li>
          <li><a href="<?= e(url('admin/login.php')) ?>">Teacher / Admin Login</a></li>
        </ul>
      </div>
      <div>
        <h4>Contact</h4>
        <ul>
          <li>Phone: <a href="tel:<?= e(preg_replace('/\s+/', '', setting('contact_phone'))) ?>"><?= e(setting('contact_phone')) ?></a></li>
          <li>Email: <a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a></li>
          <li>Mode: <?= e(setting('location_text')) ?></li>
          <li><a href="<?= e(whatsapp_link('Hi! I would like to know more about ICT4GenZ O/L ICT classes.')) ?>" target="_blank" rel="noopener">Chat on WhatsApp &rarr;</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= e(setting('site_name')) ?> &middot; <?= e(setting('teacher_name')) ?></span>
      <span>Built for Sri Lankan O/L ICT Students</span>
    </div>
  </div>
</footer>

<a class="wa-float" href="<?= e(whatsapp_link('Hello Sir, I would like to ask about ICT4GenZ O/L ICT classes.')) ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp">
  <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.7-.8-2-.9-.3-.1-.5-.1-.7.1-.2.3-.8.9-.9 1.1-.2.2-.3.2-.6.1-.3-.1-1.2-.5-2.3-1.4-.9-.8-1.4-1.7-1.6-2-.2-.3 0-.5.1-.6.1-.1.3-.3.4-.5.1-.2.2-.3.3-.5.1-.2 0-.4 0-.5-.1-.1-.7-1.6-.9-2.2-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.4s1 2.8 1.2 3c.1.2 2 3.1 4.9 4.3.7.3 1.2.5 1.6.6.7.2 1.3.2 1.8.1.6-.1 1.7-.7 1.9-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.3zM12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2z"/></svg>
  <span>WhatsApp</span>
</a>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<?php foreach ($extraJs as $script): ?>
  <script src="<?= e($script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
