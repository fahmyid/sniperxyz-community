<?php $base = htmlspecialchars(burl, ENT_QUOTES, 'UTF-8'); ?>
<header class="auth-bar">
  <div class="auth-wrap auth-bar-inner">
    <a class="auth-brand" href="<?= $base; ?>/" aria-label="XYZ Sniper, beranda">
      <span class="auth-mark" aria-hidden="true"></span>
      XYZ SNIPER
    </a>
    <label class="auth-theme" for="login-theme-select">
      <span>Tema tampilan</span>
      <select id="login-theme-select" data-theme-select>
        <option value="system">Sistem</option>
        <option value="light">Terang</option>
        <option value="dark">Gelap</option>
      </select>
    </label>
  </div>
</header>

<main class="auth-wrap auth-layout">
  <div class="auth-intro">
    <h1>Masuk ke <span>Sniper.</span></h1>
    <p>Buka dashboard dan lihat riwayat proyekmu.</p>
  </div>

  <div class="auth-panel">
    <form action="<?= $base; ?>/ProcAuth/login" method="POST" id="loginForm" class="auth-form">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(ProcAuth::csrfToken(), ENT_QUOTES); ?>">
      <div class="auth-field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" placeholder="pengguna@example.invalid" autocomplete="email" required>
      </div>

      <div class="auth-field">
        <label for="password">Kata sandi</label>
        <div class="auth-password">
          <input type="password" id="password" name="password" autocomplete="current-password" required>
          <button type="button" id="toggle-password" aria-pressed="false" aria-controls="password" aria-label="Tampilkan kata sandi">
            <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
          </button>
        </div>
      </div>

      <button type="submit" class="auth-button auth-primary">Masuk <span aria-hidden="true">↗</span></button>
    </form>
    <?php if (GOOGLE_CLIENT_ID !== '' && GOOGLE_CLIENT_SECRET !== ''): ?>
    <div class="auth-divider" aria-hidden="true">atau</div>
    <a href="<?= $base; ?>/ProcAuth/google" class="auth-button auth-google">
      Masuk dengan Google
    </a>
    <?php endif; ?>
  </div>
  <?php $this->v('shared/capture-flow'); ?>
</main>
<script>
  const passwordToggle = document.getElementById('toggle-password');
  passwordToggle.addEventListener('click', () => {
    const input = document.getElementById('password');
    const visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    passwordToggle.setAttribute('aria-pressed', String(visible));
    passwordToggle.querySelector('span').textContent = visible ? 'visibility_off' : 'visibility';
  });
</script>
