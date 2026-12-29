<?php
$current_url = isset($_GET['url']) ? rtrim($_GET['url'], '/') : '';
$url_parts = explode('/', $current_url);
$curr_ctrl = strtolower($url_parts[0] ?? '');
$curr_meth = strtolower($url_parts[1] ?? 'index');
?>
<aside id="sidebar" class="sidebar" data-side="left" data-initial-open="true">
  <nav aria-label="Navigasi utama">
    <header class="panel-sidebar-header">
      <a href="<?= burl; ?>/panel" class="btn panel-brand" data-variant="ghost" data-size="lg">
        <span class="panel-brand-mark" aria-hidden="true"></span>
        <span class="panel-brand-copy"><span>XYZ Sniper</span></span>
      </a>
    </header>

    <section class="scrollbar">
      <div role="group">
        <ul>
          <li>
            <a href="<?= burl; ?>/panel" <?= ($curr_ctrl == 'panel' && $curr_meth == 'index') ? 'aria-current="page"' : '' ?>>
              <span class="material-symbols-outlined" aria-hidden="true">dashboard</span>
              <span>Dashboard</span>
            </a>
          </li>
          <li>
            <a href="<?= burl; ?>/panel/endpoints" <?= ($curr_ctrl == 'panel' && in_array($curr_meth, ['endpoints', 'payloads'])) ? 'aria-current="page"' : '' ?>>
              <span class="material-symbols-outlined" aria-hidden="true">api</span>
              <span>Kelola Endpoint</span>
            </a>
          </li>
          <li>
            <a href="<?= burl; ?>/panel/sessions" <?= ($curr_ctrl == 'panel' && in_array($curr_meth, ['sessions', 'session', 'event'])) ? 'aria-current="page"' : '' ?>>
              <span class="material-symbols-outlined" aria-hidden="true">timeline</span>
              <span>Sesi Audit</span>
            </a>
          </li>
          <li>
            <a href="<?= burl; ?>/panel/extension" <?= ($curr_ctrl == 'panel' && $curr_meth == 'extension') ? 'aria-current="page"' : '' ?>>
              <span class="material-symbols-outlined" aria-hidden="true">extension</span>
              <span>Ekstensi Chrome</span>
            </a>
          </li>
          <?php if (($_SESSION['account']['role'] ?? '') === 'superadmin'): ?>
          <li>
            <a href="<?= burl; ?>/members" <?= $curr_ctrl === 'members' ? 'aria-current="page"' : '' ?>>
              <span class="material-symbols-outlined" aria-hidden="true">group</span>
              <span>Anggota</span>
            </a>
          </li>
          <?php endif; ?>
          <li>
            <a href="<?= burl; ?>/panel/account" <?= ($curr_ctrl === 'panel' && $curr_meth === 'account') ? 'aria-current="page"' : '' ?>>
              <span class="material-symbols-outlined" aria-hidden="true">settings</span>
              <span>Pengaturan</span>
            </a>
          </li>
          <li>
            <a href="<?= burl; ?>/ProcAuth/logout">
              <span class="material-symbols-outlined" aria-hidden="true">logout</span>
              <span>Keluar</span>
            </a>
          </li>
        </ul>
      </div>

    </section>

    <footer class="panel-sidebar-footer">
      <?php
      $account = $_SESSION['account'] ?? [];
      $accountName = $account['name'] ?? 'Pengguna';
      $accountEmail = $account['email'] ?? '';
      $accountAvatar = ProfileAvatar::url($account);
      ?>
      <div class="panel-profile">
        <span class="avatar" data-size="sm" aria-hidden="true">
          <img src="<?= htmlspecialchars($accountAvatar, ENT_QUOTES); ?>" width="32" height="32" alt=""
            data-avatar-fallback="<?= htmlspecialchars(ProfileAvatar::fallbackUrl($account), ENT_QUOTES); ?>"
            onerror="this.onerror = null; this.src = this.dataset.avatarFallback;" />
        </span>
        <span class="panel-profile-copy">
          <strong><?= htmlspecialchars($accountName); ?></strong>
          <span><?= htmlspecialchars($accountEmail); ?></span>
        </span>
      </div>
    </footer>
  </nav>
</aside>
