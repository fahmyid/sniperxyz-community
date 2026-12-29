# Setup lokal

[← Kembali ke README](../README.md)

## Cek PHP

Jalankan pemeriksaan berikut dengan PHP CLI yang akan dipakai untuk menjalankan web.

```sh
php -r '
$missing = [];
foreach (["pdo_mysql", "mbstring", "curl"] as $module) {
  if (!extension_loaded($module)) $missing[] = $module;
}
foreach (["mb_substr", "mb_scrub", "mb_strcut"] as $function) {
  if (!function_exists($function)) $missing[] = $function;
}
if (PHP_VERSION_ID < 80100 || $missing) {
  fwrite(STDERR, "Butuh PHP 8.1+. Modul atau fungsi yang belum aktif: " . implode(", ", $missing) . PHP_EOL);
  exit(1);
}
echo "PHP siap untuk demo." . PHP_EOL;
'
```

Aktifkan modul atau fungsi yang disebut dalam pesan gagal sebelum melanjutkan. Modul PHP `gd` opsional untuk pemrosesan gambar akun.

Periksa CLI yang akan dipakai untuk impor.

```sh
command -v mariadb || command -v mysql
```

Cek versi Chrome melalui `chrome://settings/help`. Untuk **Load unpacked**, pilih folder `xyzsniper_extention`. Jika ingin membuat ZIP, periksa juga Node.js 18+ dan `zip`.

```sh
node --version && command -v zip
```

## Konfigurasi

Buat database baru di MariaDB dengan pengguna yang berizin mengimpor skema. Contoh perintah SQL untuk administrator database.

```sql
CREATE DATABASE sniper_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Gunakan `-P 3306` saat impor jika MariaDB memakai port default. Jika MariaDB Anda berjalan di port `3307`, gunakan contoh ini. Ganti `admin_db` dengan pengguna yang berizin mengimpor skema.

```sh
mariadb -h 127.0.0.1 -P 3307 -u admin_db -p sniper_demo \
  < xyzsniper/database/schema.sql
```

Salin template sesuai README, lalu isi `DB_PORT_LOCAL` dengan port yang sama seperti `-P` dan periksa nilai berikut dalam `xyzsniper/config/.env`. Simpan berkas tersebut secara lokal.

| Parameter | Isi untuk demo |
| --- | --- |
| `APP_MODE` | `local` |
| `APP_URL_LOCAL` | `http://127.0.0.1:8000` |
| `DB_HOST_LOCAL` dan `DB_PORT_LOCAL` | Host MariaDB loopback `127.0.0.1` dan port yang dipakai saat impor, misalnya `3306` atau `3307`. |
| `DB_NAME_LOCAL` | `sniper_demo` atau nama database kosong yang Anda buat. |
| `DB_USER_LOCAL` dan `DB_PASS_LOCAL` | Kredensial database milik instalasi lokal Anda. |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `ONLY_ACCOUNT_ID` | Kosongkan untuk setup demo dengan kata sandi. |

Bila port web `8000` sudah terpakai, pilih port lain **sebelum setup**. Samakan alamat di `APP_URL_LOCAL`, perintah `php -S`, popup, serta klien MCP. Setup membuat proyek demo dari host dan port `APP_URL_LOCAL`. Jika port berubah sesudah setup, sesuaikan juga domain proyek yang dipakai demo.

## Pemulihan

- Jika database salah atau skema belum diimpor, periksa konfigurasi dan impor skema ke database kosong. Periksa keluaran `setup-local.php` sebelum menjalankan server.
- Jika ingin mengulang dari awal, hentikan PHP dengan Ctrl+C. Gunakan database kosong baru, impor skema, ubah `DB_NAME_LOCAL`, lalu ulangi setup.
- Tombol **Putuskan** menghapus koneksi popup untuk sesi browser. Untuk membatalkan token server, buka **Pengaturan** di sidebar panel lalu cabut perangkat. Pasangkan ulang dengan kode baru.
- Jika popup gagal sesudah menulis capture, cek daftar sesi sebelum mencoba lagi. Capture dan penutupan sesi berjalan sebagai dua permintaan.
