<header class="panel-topbar">
  <div class="panel-topbar-inner">
    <button
      type="button"
      class="btn panel-menu-toggle"
      data-variant="ghost"
      data-size="icon-sm"
      data-sidebar-toggle
      aria-controls="sidebar"
      aria-expanded="false"
      data-tooltip="Buka atau tutup sidebar"
      data-side="bottom"
      data-align="start"
      aria-label="Buka atau tutup sidebar"
    >
      <span class="material-symbols-outlined" aria-hidden="true">menu</span>
    </button>

    <nav class="panel-breadcrumb" aria-label="Breadcrumb">
      <span>Workspace</span>
      <?php
      $current_url = isset($_GET['url']) ? rtrim($_GET['url'], '/') : '';
      $url_parts = explode('/', $current_url);
      $curr_meth = strtolower($url_parts[1] ?? 'index');
      
      if (strtolower($url_parts[0] ?? '') === 'members'): ?>
        <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
        <a href="<?= burl; ?>/members">Anggota</a>
      <?php elseif ($curr_meth == 'index'): ?>
        <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
        <strong>Dashboard</strong>
      <?php elseif ($curr_meth == 'endpoints'): ?>
        <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
        <strong>Kelola Endpoint</strong>
      <?php elseif ($curr_meth == 'payloads'): ?>
        <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
        <a href="<?= burl; ?>/panel/endpoints" style="text-decoration: none; color: inherit;">Kelola Endpoint</a>
        <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
        <strong>Payload</strong>
      <?php elseif ($curr_meth == 'extension'): ?>
        <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
        <strong>Ekstensi Chrome</strong>
      <?php elseif ($curr_meth == 'account'): ?>
        <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
        <strong>Pengaturan Akun</strong>
      <?php else: ?>
        <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
        <strong><?= htmlspecialchars(ucfirst($curr_meth)) ?></strong>
      <?php endif; ?>
    </nav>

    <div class="panel-topbar-actions">
      <label class="panel-theme-control" for="panel-theme-select">
        <span class="material-symbols-outlined" aria-hidden="true">contrast</span>
        <span>Tema</span>
        <select id="panel-theme-select" data-theme-select aria-label="Tema tampilan">
          <option value="system">Sistem</option>
          <option value="light">Terang</option>
          <option value="dark">Gelap</option>
        </select>
      </label>
    </div>
  </div>
</header>

<script>
  (() => {
    const sidebar = document.getElementById('sidebar');
    const toggle = document.querySelector('[data-sidebar-toggle]');
    const desktop = window.matchMedia('(min-width: 48rem)');
    const sync = () => toggle.setAttribute('aria-expanded', String(sidebar.getAttribute('aria-hidden') === 'false'));
    new MutationObserver(sync).observe(sidebar, { attributes: true, attributeFilter: ['aria-hidden'] });
    sync();
    toggle.addEventListener('click', () => sidebar.toggle?.());
    desktop.addEventListener('change', () => {
      if (desktop.matches) sidebar.open?.();
      else sidebar.close?.();
    });
    document.addEventListener('keydown', (event) => {
      if (event.key !== 'Escape' || desktop.matches || sidebar.getAttribute('aria-hidden') !== 'false') return;
      if (document.querySelector('dialog[open]')) return;
      sidebar.close();
      toggle.focus();
    });
  })();
</script>
