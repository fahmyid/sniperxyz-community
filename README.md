# XYZ Sniper Community

Simpan satu sesi audit sintetis, periksa responsnya di Timeline, lalu baca hasil yang sama lewat Model Context Protocol (MCP). Demo lokal ini cocok untuk pengembang dan penguji yang ingin memahami alur dari ekstensi Chrome sampai data tersimpan.

[Mulai cepat](#mulai-cepat) · [Lihat hasil](#hasil-pertama) · [Hubungkan MCP](docs/mcp.md) · [Atasi kendala](#atasi-kendala)

![Tangkapan layar Timeline Audit XYZ Sniper dengan satu baris GET /demo/audit.json berstatus 200](docs/timeline-demo.webp)

*Timeline dari sesi sintetis menampilkan satu event `GET /demo/audit.json` dengan status `200`.*

[Buka tangkapan layar ukuran penuh](docs/timeline-demo.webp)

## Cara kerja

![Ekstensi Chrome memicu demo, server PHP menyimpan sesi ke MariaDB, lalu panel dan MCP membacanya](docs/alur-demo.webp)

Ekstensi memicu demo di `127.0.0.1`. Server PHP membaca fixture bawaan dan menyimpan satu sesi ke MariaDB. Panel dan MCP membaca sesi yang sama.

| Bagian | Yang bisa dicoba |
| --- | --- |
| Ekstensi Chrome | Hubungkan perangkat dengan kode pairing, lalu jalankan satu capture sintetis. |
| Panel web | Buka Timeline, periksa isi respons, dan ekspor sesi sebagai JSON. |
| MCP | Baca sesi, event, dan isi respons lewat HTTP atau adapter stdio. |

## Prasyarat

- **Server** · PHP 8.1+ dengan `pdo_mysql`, `mbstring`, dan `curl`. Siapkan MariaDB lokal, CLI `mariadb` atau `mysql`, serta database kosong khusus demo.
- **Ekstensi** · Chrome 125+ untuk **Load unpacked**. Node.js 18+ dan `zip` diperlukan untuk membuat ZIP dari sumber.
- Jalankan perintah dari folder repo dengan Bash. [Periksa modul PHP](docs/setup-lokal.md#cek-php) sebelum impor database.

## Mulai cepat

1. **Ambil sumber.** Unduh ZIP sumber dari menu **Code → Download ZIP**, lalu ekstrak dan buka foldernya di terminal. Jika memakai Git, jalankan perintah berikut.

   ```sh
   git clone https://github.com/fahmyid/sniperxyz-community.git
   cd sniperxyz-community
   ```

2. **Siapkan database lokal.** Buat database kosong `sniper_demo` dan pengguna MariaDB yang berizin pada database itu. Ganti `admin_db` dengan nama pengguna yang berizin mengimpor skema. Gunakan `mysql` bila nama CLI Anda demikian. Jika MariaDB memakai port lain, ganti `3306` setelah `-P` dengan port tersebut dan isi angka yang sama pada `DB_PORT_LOCAL` di langkah berikutnya.

   ```sh
   mariadb -h 127.0.0.1 -P 3306 -u admin_db -p sniper_demo \
     < xyzsniper/database/schema.sql
   ```

   Setelah impor berhasil, salin template konfigurasi.

   ```sh
   cp xyzsniper/config/.env.example \
     xyzsniper/config/.env
   ```

   Isi pengaturan database lokal di `xyzsniper/config/.env` sesuai [tabel konfigurasi](docs/setup-lokal.md#konfigurasi). Pertahankan `APP_MODE=local` dan alamat web demo `http://127.0.0.1:8000`.

3. **Buat akun demo dan jalankan web.** Saat diminta, pilih kata sandi lokal 12–72 byte.

   ```bash
   read -r -s -p 'Kata sandi demo: ' kata_sandi_demo
   printf '\n'
   SNIPER_SETUP_PASSWORD="$kata_sandi_demo" php xyzsniper/bin/setup-local.php
   unset kata_sandi_demo
   ```

   Setelah setup menyatakan akun dan proyek demo tersimpan, jalankan server.

   ```sh
   php -S 127.0.0.1:8000 \
     -t xyzsniper/public xyzsniper/router.php
   ```

   Buka [halaman masuk lokal](http://127.0.0.1:8000/auth). Masuk dengan `demo@example.invalid` dan kata sandi yang baru dipilih.

4. **Pasang ekstensi.** Di `chrome://extensions`, aktifkan **Mode developer → Load unpacked** dan pilih folder `xyzsniper_extention`. Jika ingin membuat paket ZIP dari sumber, jalankan perintah ini di terminal lain, lalu ekstrak ZIP sebelum memakai **Load unpacked**.

   ```sh
   npm run build:extension
   ```

   Hasilnya ada di `dist/xyz-sniper-community.zip`.

5. **Hubungkan dan rekam.** Pilih **Pengaturan** di sidebar panel, lalu pilih **Buat Kode**. Di popup ekstensi, masukkan `http://127.0.0.1:8000` dan kode sekali pakai, lalu pilih **Hubungkan → Rekam contoh lokal → Buka sesi**.

## Hasil pertama

Pilih judul **Sesi contoh lokal** di kolom pertama. Di Timeline, buka `/demo/audit.json` lalu bagian **Isi response / snapshot**. Fixture bawaan berisi **Contoh A = 3** dan **Contoh B = 8**. Pilih **Export JSON** di Timeline untuk menyimpan salinan sesi.

Untuk membaca hasil dari klien AI, ikuti [panduan MCP HTTP dan stdio](docs/mcp.md). Alur baca MCP memakai `get_sessions`, `get_session_events`, lalu `read_body`.

## Atasi kendala

- **Setup gagal** · Cek nama database, hak pengguna dan port MariaDB. Installer mengharapkan database baru tanpa akun Sniper.
- **Pairing gagal atau HTTP 503** · Jalankan [cek PHP](docs/setup-lokal.md#cek-php), aktifkan `mbstring` untuk PHP CLI dan mulai ulang server. Buat kode baru jika kode sudah dipakai atau kedaluwarsa.
- **Capture gagal** · Pastikan URL di ekstensi sama dengan `APP_URL_LOCAL` dan host serta port proyek demo. Buka [panduan pemulihan](docs/setup-lokal.md#pemulihan) bila ingin mulai dari database kosong lagi.

Community memakai HTTP loopback dan fixture bundel. Pemeriksaan rilis mencakup setup, pairing, Timeline, ekspor dan MCP dengan data sintetis. Pengujian produksi, OAuth aktif dan perangkat HP fisik belum tercakup. [Atribusi komponen](third_party/README.md).
