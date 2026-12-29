<?php
$base = htmlspecialchars(burl, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="id" class="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Coba alur audit lokal XYZ Sniper dengan data contoh, lihat sesi di panel, atau baca melalui MCP.">
  <title><?= htmlspecialchars($data['judul'], ENT_QUOTES, 'UTF-8'); ?></title>
  <link rel="icon" href="<?= $base; ?>/assets/images/app_sources/favicon.png">
  <link rel="stylesheet" href="<?= $base; ?>/assets/css/sniper-public.css?v=<?= filemtime(__DIR__ . '/../../../public/assets/css/sniper-public.css'); ?>">
</head>
<body class="sniper-site">
  <a class="site-skip" href="#main">Lewati ke konten</a>
  <header class="site-header">
    <div class="site-wrap site-header-inner">
      <a class="site-brand" href="<?= $base; ?>/"><span class="site-mark" aria-hidden="true"></span> XYZ SNIPER</a>
      <nav aria-label="Navigasi utama">
        <a class="site-button site-button-quiet" href="<?= $base; ?>/auth">Masuk <span aria-hidden="true">↗</span></a>
      </nav>
    </div>
  </header>
  <main id="main" class="site-wrap">
      <section class="site-hero">
        <div>
          <h1>Rekam data contoh, <span>pelajari riwayatnya.</span></h1>
          <div class="site-actions">
            <a class="site-button" href="<?= $base; ?>/auth">Masuk ke Sniper <span aria-hidden="true">↗</span></a>
            <a class="site-button site-button-quiet" href="#demo">Lihat contoh <span aria-hidden="true">↓</span></a>
          </div>
        </div>
        <?php $this->v('shared/home-demo'); ?>
      </section>
      <section class="site-workflow" id="cara-kerja">
        <h2>Cara kerja <span>Sniper.</span></h2>
        <div class="site-steps">
          <article>
            <svg class="site-step-art" viewBox="0 0 280 144" aria-hidden="true">
              <rect class="step-screen" x="12" y="14" width="202" height="111"/>
              <path class="step-rule" d="M12 37h202 M24 26h3m6 0h3m6 0h3 M25 54h112 M25 69h74 M25 84h86"/>
              <rect class="step-screen" x="116" y="48" width="152" height="78"/>
              <text x="128" y="69">Ekstensi Sniper</text>
              <rect class="step-accent step-record" x="128" y="82" width="128" height="29"/>
              <text class="step-on-accent" x="192" y="101" text-anchor="middle">Rekam contoh</text>
              <path class="step-pointer" d="M202 110l19 10-9 2-3 9z"/>
            </svg>
            <h3>Hubungkan ekstensi ke server lokal</h3>
            <p>Gunakan kode pairing dari Pengaturan Akun, lalu pilih Rekam contoh lokal.</p>
          </article>
          <article>
            <svg class="site-step-art" viewBox="0 0 280 144" aria-hidden="true">
              <rect class="step-screen" x="12" y="14" width="256" height="116"/>
              <path class="step-rule" d="M12 42h256 M37 59v50"/>
              <text x="25" y="32">Riwayat rekaman</text>
              <circle class="step-accent" cx="37" cy="66" r="4"/>
              <circle class="step-accent" cx="37" cy="100" r="4"/>
              <text x="52" y="70">09.00</text>
              <text x="52" y="104">14.00</text>
              <rect class="step-bar" x="103" y="59" width="79" height="13"/>
              <rect class="step-accent step-bar step-bar-new" x="103" y="93" width="111" height="13"/>
              <text x="231" y="70">20</text>
              <text x="231" y="104">28</text>
            </svg>
            <h3>Lihat kembali hasilnya</h3>
            <p>Buka sesi rekaman di dashboard untuk melihat urutan aktivitas dan mengecek angka atau teks yang tersimpan.</p>
          </article>
          <article>
            <svg class="site-step-art" viewBox="0 0 280 144" aria-hidden="true">
              <rect class="step-screen" x="12" y="14" width="256" height="116"/>
              <text x="25" y="34">Riwayat</text>
              <path class="step-link" d="M86 30h68" pathLength="100"/>
              <text x="169" y="34">MCP ↗ AI</text>
              <rect class="step-screen" x="25" y="48" width="230" height="28"/>
              <text x="36" y="66">Apa yang berubah?</text>
              <g class="step-reply">
                <rect class="step-answer" x="77" y="86" width="178" height="30"/>
                <text x="91" y="106">Selisih 5</text>
              </g>
            </svg>
            <h3>Bahas hasilnya dengan AI</h3>
            <p>Hubungkan aplikasi AI yang mendukung MCP agar bisa membaca riwayat proyekmu. Misalnya, minta AI membandingkan dua rekaman.</p>
          </article>
        </div>
      </section>
      <script>
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && 'IntersectionObserver' in window) {
          const workflowObserver = new IntersectionObserver(entries => {
            for (const entry of entries) {
              if (!entry.isIntersecting) continue;
              entry.target.classList.add('site-step-visible');
              workflowObserver.unobserve(entry.target);
            }
          }, { threshold: .35 });

          document.querySelectorAll('.site-step-art').forEach(art => workflowObserver.observe(art));
        }
      </script>
      <div class="site-end">
        <p>Coba satu sesi dengan data sintetis di server lokal.</p>
        <a class="site-button" href="<?= $base; ?>/auth">Masuk ke Sniper <span aria-hidden="true">↗</span></a>
      </div>
  </main>
  <footer class="site-footer">
    <div class="site-wrap"><a href="<?= $base; ?>/">XYZ Sniper</a></div>
  </footer>
</body>
</html>
