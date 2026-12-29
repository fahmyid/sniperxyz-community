# Komponen pihak ketiga

| Komponen | Asal dan isi yang disertakan | Ketentuan |
| --- | --- | --- |
| Basecoat 1.0.2 | CSS/JS web dan template Jinja berasal dari distribusi npm. 112 CSS/JS dan 9 template dicocokkan byte demi byte. Pembungkus `basecoat.css` memanggil tema Vega secara lokal. [Paket upstream](https://registry.npmjs.org/basecoat-css/-/basecoat-css-1.0.2.tgz) | [MIT](basecoat-MIT.txt) |
| Tailwind CSS 4.3.1 | Tercantum pada banner 22 bundle CSS Basecoat. [Paket upstream](https://registry.npmjs.org/tailwindcss/-/tailwindcss-4.3.1.tgz) | [MIT](tailwindcss-MIT.txt) |
| Material Symbols Outlined | Subset WOFF2 dari sumber yang diwarisi. Identitas font diperiksa dengan `fc-scan`. Daftar glyph dan resep subset ada di `scripts/icons.txt` dan `scripts/subset-icons.sh`. [Panduan Google Fonts](https://developers.google.com/fonts/docs/material_symbols#licensing) | [Apache-2.0](material-symbols-Apache-2.0.txt) |
| Chart.js 4.4.1 | Bundle UMD lokal berasal dari distribusi npm. Referensi source map di akhir bundle dihapus. [Paket upstream](https://registry.npmjs.org/chart.js/-/chart.js-4.4.1.tgz) | [MIT](chart-js-MIT.txt) |
| @kurkle/color 0.3.2 | Terbundel dalam Chart.js 4.4.1 dan teridentifikasi di banner vendor. [Paket upstream](https://registry.npmjs.org/@kurkle/color/-/color-0.3.2.tgz) | [MIT](kurkle-color-MIT.txt) |

Ikon ekstensi, favicon, dan avatar pengganti dibuat untuk kandidat ini. Ilustrasi README berasal dari panel lokal dengan data sintetis. Berkas lisensi di folder ini berlaku untuk masing-masing komponen pihak ketiga.
