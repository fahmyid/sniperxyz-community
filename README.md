# XYZ Sniper Community

XYZ Sniper menyimpan sesi audit untuk ditelusuri di panel web dan dibaca melalui MCP. Ekstensi Chrome versi ini merekam contoh sintetis dari server lokal. Coba alurnya dengan satu sesi, lalu buka detail payload dari panel.

![Ilustrasi sesi sintetis di panel lokal XYZ Sniper](docs/sesi-contoh.png)

## Prasyarat

- PHP 8.1 atau lebih baru dengan `pdo_mysql`, `mbstring`, dan `curl`. `gd` dibutuhkan bila fitur gambar akun dipakai.
- MariaDB, CLI `mysql` atau `mariadb`, dan database kosong khusus percobaan.
- Node.js 18 atau lebih baru dan `zip` untuk membuat paket. Chrome 125 atau lebih baru untuk memuat ekstensi.

Periksa prasyarat sebelum setup.

```sh
php -r '$ok = PHP_VERSION_ID >= 80100; if (!$ok) fwrite(STDERR, "Butuh PHP 8.1 atau lebih baru\n"); foreach (["pdo_mysql", "mbstring", "curl"] as $modul) { if (!extension_loaded($modul)) { fwrite(STDERR, "Modul PHP belum aktif: $modul\n"); $ok = false; } } foreach (["mb_substr", "mb_scrub", "mb_strcut"] as $fungsi) { if (!function_exists($fungsi)) { fwrite(STDERR, "Fungsi PHP tidak tersedia: $fungsi\n"); $ok = false; } } exit($ok ? 0 : 1);'
node --version
command -v zip
command -v mariadb || command -v mysql
```

Cek versi Chrome lewat `chrome://settings/help`. Bila pemeriksaan PHP menampilkan modul yang belum aktif, aktifkan modul itu untuk PHP CLI sebelum melanjutkan.

## Siapkan server lokal

1. Buat database kosong `sniper_demo` beserta pengguna database yang berizin pada database itu. Impor skema dengan akun database yang berizin membuat tabel.

   ```sh
   mysql -u admin_db -p sniper_demo < xyzsniper/database/schema.sql
   cp xyzsniper/config/.env.example xyzsniper/config/.env
   ```

2. Buka `xyzsniper/config/.env`. Isi `DB_HOST_LOCAL`, `DB_PORT_LOCAL`, `DB_NAME_LOCAL`, `DB_USER_LOCAL`, dan `DB_PASS_LOCAL` sesuai database percobaan. Cocokkan `APP_URL_LOCAL` dengan alamat server yang akan dijalankan. Untuk demo, gunakan `APP_MODE=local` dan biarkan kedua parameter Google OAuth kosong.
3. Buat akun dan proyek contoh. Perintah berikut memakai Bash dan meminta kata sandi percobaan tanpa menampilkannya di terminal.

   ```bash
   read -r -s -p 'Kata sandi akun demo (12–72 byte): ' SNIPER_SETUP_PASSWORD
   printf '\n'
   SNIPER_SETUP_PASSWORD="$SNIPER_SETUP_PASSWORD" php xyzsniper/bin/setup-local.php
   unset SNIPER_SETUP_PASSWORD
   php -S 127.0.0.1:8000 -t xyzsniper/public xyzsniper/router.php
   ```

   Masuk lewat `http://127.0.0.1:8000/auth` dengan `demo@example.invalid` dan kata sandi yang baru dipilih. `SNIPER_SETUP_EMAIL` dapat diisi saat setup bila ingin memakai alamat contoh lain. Setup ini hanya untuk database kosong. Pakai host dan port yang sama pada alamat server, domain proyek, dan ekstensi.

## Buat paket dan coba satu sesi

```sh
npm test
npm run build:extension
```

- Untuk pengembangan, buka `chrome://extensions`, aktifkan Mode developer, pilih **Load unpacked**, lalu pilih folder `xyzsniper_extention`. Untuk paket lokal, ekstrak `dist/xyz-sniper-community.zip` dan pilih folder hasil ekstraksi.
- Buka **Pengaturan Akun** di panel web dan buat kode pairing. Di popup ekstensi, masukkan URL server dan kode tersebut.
- Pilih **Rekam contoh lokal**. Server membaca fixture bundel `/demo/audit.json`, menyimpannya sebagai satu sesi, lalu ekstensi mengakhiri sesi. Pilih **Buka sesi**, lalu ketuk judul **Sesi contoh lokal** di kolom pertama untuk membuka Timeline. Ilustrasi beranda memperagakan perbandingan dua waktu. Langkah ini membuat satu event contoh.
- Jika mencoba MCP, gunakan endpoint `http://127.0.0.1:8000/mcp` dan `Authorization: Bearer` berisi token perangkat milik Anda. Untuk menyediakan token ke klien MCP, buat kode pairing baru dari panel, lalu kirim POST JSON ke `/api/auth` dengan field `passcode`. Gunakan `data.token` dari respons sebagai kredensial lokal. Alternatif stdio tersedia di `xyzsniper/bin/mcp-stdio.php`. Masukkan token lewat variabel `SNIPER_MCP_TOKEN` atau file dengan `SNIPER_MCP_TOKEN_FILE` di luar repo. `SNIPER_MCP_URL` mengatur endpoint bila port lokal berbeda. Pakai URL server milik Anda karena adapter menyertakan token perangkat pada setiap permintaan.

## Batas dan pemulihan

Server Community menerima capture dari URL HTTP loopback yang terkonfigurasi. `POST /api/capture` menerima bearer perangkat dan penanda `{"fixture":"sniper-community-demo"}`. Server membentuk isi event dan ID dari fixture bundel. Paket Community menyediakan satu event fetch per sesi demo. Endpoint capture Community hanya menyediakan fixture bawaan. Token perangkat berlaku untuk capture contoh dan pembacaan MCP yang dibatasi ke akun yang sama. Token pairing baru berlaku sampai dicabut. Izin `storage` menyimpan pairing selama sesi browser. Kode pairing hanya bisa dipakai sekali. Tombol **Putuskan** menghapus pairing dari popup. Cabut perangkat dari **Pengaturan Akun** bila perlu membatalkan akses di server. Mekanisme login Google bersifat opsional dan membutuhkan OAuth client milik pengelola.

Hentikan server PHP dengan Ctrl+C. Untuk mengulang demo dari awal, arahkan `.env` ke database kosong baru, impor skema, dan jalankan setup lokal lagi. Simpan `.env` serta data instalasi Anda di jalur privat. ZIP dapat dibuat ulang dengan menjalankan build lagi.

Atribusi komponen yang disertakan tersedia di [third_party/README.md](third_party/README.md).
