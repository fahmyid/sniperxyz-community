<section class="panel-main extension-page" aria-labelledby="extension-title">
  <div class="panel-page-header">
    <div>
      <h1 id="extension-title">Ekstensi Chrome</h1>
      <p>Hubungkan ekstensi ke server lokal untuk menyimpan satu sesi contoh.</p>
    </div>
  </div>
  <div class="extension-release-card">
    <h2>Pasang dari sumber</h2>
    <ol>
      <li>Jalankan <code>npm run build:extension</code> dari folder proyek bila memerlukan ZIP.</li>
      <li>Buka <code>chrome://extensions</code>, aktifkan Mode developer, lalu pilih <strong>Load unpacked</strong> dan buka folder <code>xyzsniper_extention</code>.</li>
      <li>Ambil kode pairing di <a href="<?= htmlspecialchars(burl . '/panel/account', ENT_QUOTES); ?>">Pengaturan Akun</a>.</li>
      <li>Masukkan alamat server dan kode di ekstensi. Pilih <strong>Rekam contoh lokal</strong>, lalu <strong>Buka sesi</strong>.</li>
    </ol>
  </div>
</section>
