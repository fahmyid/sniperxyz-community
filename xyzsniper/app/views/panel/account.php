<?php $account = $_SESSION['account'] ?? []; ?>
<section class="panel-main account-page" aria-label="Konten pengaturan akun">
  <div class="panel-page-header">
    <div class="account-profile-heading">
      <img class="account-profile-avatar" src="<?= htmlspecialchars(ProfileAvatar::url($account), ENT_QUOTES); ?>" width="64" height="64" alt=""
        data-avatar-fallback="<?= htmlspecialchars(ProfileAvatar::fallbackUrl($account), ENT_QUOTES); ?>"
        onerror="this.onerror = null; this.src = this.dataset.avatarFallback;" />
      <div>
        <h1 style="margin: 0;">Pengaturan Akun</h1>
        <p><?= htmlspecialchars($account['email'] ?? ''); ?></p>
      </div>
    </div>
  </div>

  <div class="account-settings">
    <section class="account-settings-group" aria-labelledby="account-security">
      <h2 id="account-security">Keamanan akun</h2>
    <?php if (ONLY_ACCOUNT_ID === 0): ?>
    <article class="card account-setting-card">
      <header class="dashboard-card-header">
        <div>
          <h3>Ubah email</h3>
        </div>
      </header>
      <section>
        <form id="formUpdateEmail" action="<?= burl; ?>/ProcAccounts/updateEmail" method="POST">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(ProcAuth::csrfToken(), ENT_QUOTES); ?>" />
          <div role="group" class="fieldset">
            <div role="group" class="field">
              <label for="currentEmail">Email Saat Ini</label>
              <input type="email" id="currentEmail" value="<?= htmlspecialchars($_SESSION['account']['email'] ?? ''); ?>" disabled style="background-color: color-mix(in srgb, var(--color-foreground) 8%, transparent); color: var(--color-muted-foreground);" />
            </div>
            <div role="group" class="field">
              <label for="newEmail">Email Baru</label>
              <input type="email" id="newEmail" name="new_email" placeholder="Masukkan email baru..." required />
            </div>
            <?php if (!empty($_SESSION['account']['password'])): ?>
            <div role="group" class="field">
              <label for="emailCurrentPassword">Kata Sandi Saat Ini</label>
              <input type="password" id="emailCurrentPassword" name="current_password" autocomplete="current-password" required />
            </div>
            <?php endif; ?>
          </div>
        </form>
      </section>
      <footer class="account-setting-actions">
        <button type="submit" form="formUpdateEmail" id="btnSubmitEmail" class="btn" data-variant="primary" disabled>Simpan Email</button>
      </footer>
    </article>
    <?php endif; ?>

    <article class="card account-setting-card">
      <header class="dashboard-card-header">
        <div>
          <h3>Kata sandi</h3>
          <?php if (empty($_SESSION['account']['password'])): ?>
            <p style="color: var(--color-destructive); font-weight: 500;">Akun Anda belum memiliki kata sandi</p>
          <?php endif; ?>
        </div>
      </header>
      <section>
        <form id="formUpdatePassword" action="<?= burl; ?>/ProcAccounts/updatePassword" method="POST">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(ProcAuth::csrfToken(), ENT_QUOTES); ?>" />
          <div role="group" class="fieldset">
            <?php if (!empty($_SESSION['account']['password'])): ?>
            <div role="group" class="field">
              <label for="currentPassword">Kata Sandi Saat Ini</label>
              <input type="password" id="currentPassword" name="current_password" autocomplete="current-password" required />
            </div>
            <?php endif; ?>
            <div role="group" class="field">
              <label for="newPassword">Kata Sandi Baru</label>
              <div class="input-group">
                <input type="password" id="newPassword" name="new_password" placeholder="Minimal 8 karakter" minlength="8" autocomplete="new-password" required />
                <button type="button" class="btn" data-variant="ghost" data-size="icon-sm" onclick="togglePassword('newPassword', 'toggleIconNewPassword')" aria-label="Tampilkan password">
                  <span id="toggleIconNewPassword" class="material-symbols-outlined" style="font-size: 16px;">visibility</span>
                </button>
              </div>
            </div>
            <div role="group" class="field" id="confirmPasswordField" style="position: relative;">
              <label for="confirmPassword">Konfirmasi Kata Sandi Baru</label>
              <div class="input-group">
                <input type="password" id="confirmPassword" name="confirm_password" placeholder="Ulangi kata sandi baru..." autocomplete="new-password" required />
                <button type="button" class="btn" data-variant="ghost" data-size="icon-sm" onclick="togglePassword('confirmPassword', 'toggleIconConfirmPassword')" aria-label="Tampilkan password">
                  <span id="toggleIconConfirmPassword" class="material-symbols-outlined" style="font-size: 16px;">visibility</span>
                </button>
              </div>
              <span id="passwordValidationMsg" class="account-password-status" aria-live="polite" style="display: none;"></span>
            </div>
          </div>
        </form>
      </section>
      <footer class="account-setting-actions">
        <button type="submit" form="formUpdatePassword" id="btnSubmitPassword" class="btn" data-variant="primary" disabled>Perbarui Kata Sandi</button>
      </footer>
    </article>

  <?php $is_google_linked = !empty($_SESSION['account']['google_id']); ?>
  <article class="card account-setting-card">
    <section class="account-google">
      <div>
        <h3>Akun Google</h3>
        <?php if ($is_google_linked): ?>
          <p style="margin: 4px 0 0 0; color: var(--color-muted-foreground); font-size: 0.875rem;">
            <?php if (!empty($_SESSION['account']['google_email'])): ?>
              Akun Anda sudah ditautkan dengan <strong><?= htmlspecialchars($_SESSION['account']['google_email']); ?></strong>.
            <?php else: ?>
              Akun Anda sudah ditautkan.
            <?php endif; ?>
          </p>
        <?php else: ?>
          <p style="margin: 4px 0 0 0; color: var(--color-muted-foreground); font-size: 0.875rem;">Tautkan akun untuk masuk dengan Google jika OAuth sudah dikonfigurasi.</p>
        <?php endif; ?>
      </div>
      <?php if ($is_google_linked): ?>
        <button type="button" class="btn" data-variant="destructive" onclick="confirmAction('Putuskan Tautan Google', 'Apakah Anda yakin ingin memutuskan tautan akun Google ini?', '<?= burl; ?>/ProcAuth/unlinkGoogle', 'POST', 'Putuskan', 'destructive', 'link_off');">
          Putuskan
        </button>
      <?php elseif (GOOGLE_CLIENT_ID !== '' && GOOGLE_CLIENT_SECRET !== ''): ?>
        <form action="<?= htmlspecialchars(burl, ENT_QUOTES); ?>/ProcAuth/linkGoogle" method="POST">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(ProcAuth::csrfToken(), ENT_QUOTES); ?>">
          <button type="submit" class="btn" data-variant="outline" style="display: flex; align-items: center; gap: 8px;">
          Tautkan Google
          </button>
        </form>
      <?php endif; ?>
    </section>
  </article>

    </section>
    <section class="account-settings-group" aria-labelledby="account-extension">
      <h2 id="account-extension">Ekstensi Chrome</h2>
    <article class="card account-setting-card">
      <header class="dashboard-card-header">
        <div>
          <h3>Kode pairing</h3>
          <p>Buat kode, lalu masukkan di popup ekstensi. Kode berlaku 5 menit dan hanya bisa dipakai sekali.</p>
        </div>
      </header>
      <section class="account-pair-code" id="pairCodeResult" hidden>
        <div id="passcodeDisplay"></div>
        <span id="passcodeTimer"></span>
      </section>
      <p id="pairCodeStatus" class="account-pair-status" role="status"></p>
      <footer class="account-setting-actions">
        <button type="button" id="btnCopyPasscode" class="btn" data-variant="secondary" hidden>
          <span class="material-symbols-outlined" aria-hidden="true">content_copy</span>
          Salin Kode
        </button>
        <button type="button" id="btnCreatePasscode" class="btn" data-variant="primary">Buat Kode</button>
      </footer>
    </article>

    <article class="card account-setting-card">
      <header class="dashboard-card-header">
        <div>
          <h3>Perangkat terhubung</h3>
          <p>Token perangkat dipakai ekstensi dan MCP. Setelah dicabut, keduanya harus dihubungkan ulang.</p>
        </div>
      </header>
      <section>
        <?php if (empty($data['tokens'])): ?>
          <p>Belum ada perangkat terhubung.</p>
        <?php else: ?>
          <ul class="account-devices">
            <?php foreach ($data['tokens'] as $token):
              $agent = (string) ($token['user_agent'] ?? '');
              $system = 'Perangkat tanpa nama';
              foreach (['Windows' => 'Windows', 'CrOS' => 'ChromeOS', 'Macintosh' => 'macOS', 'Android' => 'Android', 'Linux' => 'Linux'] as $needle => $name) {
                if (str_contains($agent, $needle)) { $system = 'Browser di ' . $name; break; }
              }
            ?>
              <li>
                <div>
                  <strong><?= $system; ?></strong>
                  <p>Dihubungkan <?= date('d M Y H:i', (int) $token['created_ts']); ?> WIB</p>
                  <p><?= $token['used_ts'] ? 'Terakhir dipakai ' . date('d M Y H:i', (int) $token['used_ts']) . ' WIB' : 'Belum tercatat dipakai'; ?></p>
                </div>
                <button type="button" class="btn" data-variant="outline" data-size="sm" aria-label="Cabut <?= $system; ?>, dihubungkan <?= date('d M Y H:i', (int) $token['created_ts']); ?>"
                  onclick="confirmAction('Cabut akses', 'Ekstensi dan MCP yang memakai token ini akan berhenti terhubung.', '<?= burl; ?>/ProcAccounts/revokeToken/<?= (int) $token['id']; ?>', 'POST', 'Cabut', 'destructive', 'link_off')">Cabut</button>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
      <?php if (count($data['tokens']) > 1): ?>
        <footer class="account-setting-actions">
          <button type="button" class="btn" data-variant="destructive" onclick="confirmAction('Cabut semua akses', 'Semua ekstensi dan MCP pada akun ini harus dihubungkan ulang.', '<?= burl; ?>/ProcAccounts/revokeAllTokens', 'POST', 'Cabut Semua', 'destructive', 'link_off')">Cabut Semua</button>
        </footer>
      <?php endif; ?>
    </article>
    </section>
  </div>

  <script>
    function copyToClipboard(text, btn) {
      const showSuccess = () => {
        if (!btn) return;
        const originalHtml = btn.innerHTML;
        const originalStyle = btn.getAttribute('style') || '';
        
        btn.disabled = true;
        btn.dataset.state = 'success';
        btn.innerHTML = '<span class="material-symbols-outlined" style="font-size: 18px; margin-right: 4px;">check</span>Tersalin!';
        
        setTimeout(() => {
          btn.disabled = false;
          btn.setAttribute('style', originalStyle);
          delete btn.dataset.state;
          btn.innerHTML = originalHtml;
        }, 2000);
      };

      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(() => {
          showSuccess();
        }).catch(err => {
          console.error("Gagal menyalin teks: ", err);
        });
      } else {
        const textArea = document.createElement("textarea");
        textArea.value = text;
        
        textArea.style.position = "absolute";
        textArea.style.left = "-999999px";
        
        document.body.prepend(textArea);
        textArea.select();

        try {
          document.execCommand('copy');
          showSuccess();
        } catch (error) {
          console.error("Gagal menyalin teks: ", error);
        } finally {
          textArea.remove();
        }
      }
    }

    document.addEventListener('DOMContentLoaded', () => {
      const result = document.getElementById('pairCodeResult');
      const display = document.getElementById('passcodeDisplay');
      const timer = document.getElementById('passcodeTimer');
      const status = document.getElementById('pairCodeStatus');
      const copy = document.getElementById('btnCopyPasscode');
      const create = document.getElementById('btnCreatePasscode');
      let interval;

      const hideCode = message => {
        clearInterval(interval);
        display.textContent = '';
        result.hidden = copy.hidden = true;
        status.textContent = message;
      };

      copy.addEventListener('click', () => copyToClipboard(display.textContent, copy));
      create.addEventListener('click', async () => {
        create.disabled = true;
        hideCode('Membuat kode…');
        try {
          const response = await fetch('<?= burl; ?>/ProcAccounts/createPasscode', {
            method: 'POST',
            headers: { 'X-CSRF-Token': '<?= htmlspecialchars(ProcAuth::csrfToken(), ENT_QUOTES); ?>' }
          });
          if (!response.ok) throw new Error('HTTP ' + response.status);
          const data = await response.json();
          const expiresAt = Date.now() + data.expires_in * 1000;
          const tick = () => {
            const left = Math.ceil((expiresAt - Date.now()) / 1000);
            if (left <= 0) return hideCode('Kode kedaluwarsa. Buat kode baru.');
            timer.textContent = `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;
          };
          display.textContent = data.passcode;
          result.hidden = copy.hidden = false;
          status.textContent = 'Kode siap dipakai.';
          create.textContent = 'Buat Kode Baru';
          tick();
          interval = setInterval(tick, 1000);
        } catch (_) {
          hideCode('Kode gagal dibuat. Muat ulang halaman, lalu coba lagi.');
        } finally {
          create.disabled = false;
        }
      });
    });

    function togglePassword(inputId, iconId) {
      const input = document.getElementById(inputId);
      const icon = document.getElementById(iconId);
      if (input.type === 'password') {
        input.type = 'text';
        icon.textContent = 'visibility_off';
      } else {
        input.type = 'password';
        icon.textContent = 'visibility';
      }
    }

    document.addEventListener('DOMContentLoaded', () => {
      const emailInput = document.getElementById('newEmail');
      const btnSubmitEmail = document.getElementById('btnSubmitEmail');

      const newPassword = document.getElementById('newPassword');
      const confirmPassword = document.getElementById('confirmPassword');
      const btnSubmitPassword = document.getElementById('btnSubmitPassword');
      const passwordValidationMsg = document.getElementById('passwordValidationMsg');
      const confirmPasswordField = document.getElementById('confirmPasswordField');

      function validateEmailForm() {
        const email = emailInput.value.trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        btnSubmitEmail.disabled = !emailRegex.test(email);
      }

      function validatePasswordForm() {
        const isFilled = newPassword.value.length >= 8 && confirmPassword.value.length > 0;
        const isMatch = newPassword.value === confirmPassword.value;
        btnSubmitPassword.disabled = !(isFilled && isMatch);
        
        if (confirmPassword.value.length > 0) {
          passwordValidationMsg.style.display = 'block';
          if (!isMatch) {
            passwordValidationMsg.textContent = 'Kata sandi tidak cocok.';
            passwordValidationMsg.style.color = 'var(--color-destructive)';
            confirmPasswordField.setAttribute('data-invalid', 'true');
          } else {
            passwordValidationMsg.textContent = 'Kata sandi cocok.';
            passwordValidationMsg.style.color = 'var(--color-success)';
            confirmPasswordField.removeAttribute('data-invalid');
          }
        } else {
          passwordValidationMsg.style.display = 'none';
          confirmPasswordField.removeAttribute('data-invalid');
        }
      }

      emailInput?.addEventListener('input', validateEmailForm);
      newPassword.addEventListener('input', validatePasswordForm);
      confirmPassword.addEventListener('input', validatePasswordForm);

    });
  </script>
</section>
