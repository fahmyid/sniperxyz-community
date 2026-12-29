# Baca sesi melalui MCP

[← Kembali ke README](../README.md)

MCP bersifat opsional. Selesaikan satu capture demo terlebih dahulu dan biarkan server PHP lokal berjalan.

## Ambil token perangkat

1. Pilih **Pengaturan** di sidebar panel, lalu pilih **Buat Kode**. Kode hanya bisa dipakai sekali dan berlaku lima menit.
2. Di Bash, jalankan perintah berikut dari terminal lokal. Kode dimasukkan saat diminta.

   ```bash
   read -r -p 'Kode pairing: ' kode_pairing
   printf '{"passcode":"%s"}' "$kode_pairing" |
     curl -fsS -H 'Content-Type: application/json' \
       --data-binary @- http://127.0.0.1:8000/api/auth
   unset kode_pairing
   ```

3. Ambil `data.token` dari respons sukses dan simpan sebagai rahasia di klien. Gunakan kode berbeda jika popup sudah memakai kode pertama. Token baru berlaku sampai dicabut di panel dan memberi akses capture demo serta baca MCP milik akun yang sama.

## HTTP

Atur transport **Streamable HTTP** pada klien yang mendukungnya.

| Setelan | Isi |
| --- | --- |
| URL | `http://127.0.0.1:8000/mcp` |
| Header | `Authorization: Bearer <token-perangkat>` |

Ganti `<token-perangkat>` dengan nilai dari `data.token`. Untuk cek dari terminal, muat token perangkat lewat prompt Bash, lalu kirim inisialisasi MCP.

```bash
read -r -s -p 'Token perangkat: ' SNIPER_MCP_TOKEN
printf '\n'
export SNIPER_MCP_TOKEN
curl -fsS http://127.0.0.1:8000/mcp \
  -H "Authorization: Bearer $SNIPER_MCP_TOKEN" \
  -H 'Content-Type: application/json' \
  -H 'Accept: application/json, text/event-stream' \
  --data-binary '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-11-25","capabilities":{},"clientInfo":{"name":"sniper-demo","version":"1"}}}'
```

Respons berisi `result.serverInfo`. HTTP 401 berarti header bearer belum dikirim. HTTP 403 dapat berarti token keliru, dicabut, atau origin ditolak. Untuk origin yang dikirim oleh klien browser, gunakan server dengan origin yang sama atau gunakan adapter stdio.

## Stdio

Atur executable klien menjadi PHP CLI dan argumen ke `xyzsniper/bin/mcp-stdio.php`. Jika klien tidak berjalan dari folder repo, pilih skrip melalui path absolut di komputer Anda. Berikan token lewat variabel `SNIPER_MCP_TOKEN` atau path file privat di luar repo lewat `SNIPER_MCP_TOKEN_FILE`. `SNIPER_MCP_URL` dapat mengubah URL loopback saat port berbeda. Adapter mengirim token ke URL yang dipilih.

Tes langsung dari root repo dengan variabel token yang sudah diisi di langkah HTTP.

```bash
printf '%s\n' '{"jsonrpc":"2.0","id":1,"method":"tools/list","params":{}}' |
  php xyzsniper/bin/mcp-stdio.php
unset SNIPER_MCP_TOKEN
```

Hasilnya memuat `get_sessions`. Di klien MCP, pilih sesi demo melalui `get_sessions`, buka `get_session_events` dengan `session_id`, lalu panggil `read_body` dengan `event_id` dan `part: response`. Data yang terbaca berisi Contoh A bernilai 3 dan Contoh B bernilai 8.
