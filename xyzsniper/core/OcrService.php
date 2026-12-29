<?php

final class OcrService {
  public const MAX_IMAGE_BYTES = 2 * 1024 * 1024;

  public static function recognize(string $image): array {
    if (!preg_match('#^data:image/(png|jpeg);base64,#', $image, $match)) {
      throw new InvalidArgumentException('Kirim gambar PNG atau JPEG.');
    }
    $encoded = substr($image, strlen($match[0]));
    if (strlen($encoded) > (int) ceil(self::MAX_IMAGE_BYTES * 4 / 3) + 4) {
      throw new InvalidArgumentException('Gambar melebihi 2 MiB.');
    }
    $bytes = base64_decode($encoded, true);
    if ($bytes === false || strlen($bytes) > self::MAX_IMAGE_BYTES) {
      throw new InvalidArgumentException('Data gambar tidak valid atau terlalu besar.');
    }
    $info = @getimagesizefromstring($bytes);
    $expected = $match[1] === 'png' ? 'image/png' : 'image/jpeg';
    if (!$info || ($info['mime'] ?? '') !== $expected || $info[0] < 1 || $info[1] < 1 ||
        $info[0] > 4096 || $info[1] > 4096 || $info[0] * $info[1] > 8000000) {
      throw new InvalidArgumentException('Ukuran atau format gambar tidak didukung.');
    }
    if (!is_executable('/usr/bin/tesseract') || !is_executable('/usr/bin/timeout')) {
      throw new RuntimeException('OCR belum tersedia di server.');
    }
    $pipes = [];
    $process = proc_open(['/usr/bin/timeout','12s','/usr/bin/tesseract','stdin','stdout','-l','eng+ind','--psm','11'],
      [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('OCR gagal dimulai.');
    $offset = 0;
    while ($offset < strlen($bytes)) {
      $written = fwrite($pipes[0], substr($bytes, $offset, 65536));
      if ($written === false || $written === 0) break;
      $offset += $written;
    }
    fclose($pipes[0]);
    $text = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $code = proc_close($process);
    if ($offset !== strlen($bytes) || $code !== 0) {
      throw new RuntimeException($code === 124 ? 'OCR melewati batas 12 detik.' : 'OCR gagal membaca gambar.');
    }
    $truncated = strlen($text) > 60000;
    return ['text'=>trim(substr($text,0,60000)), 'truncated'=>$truncated];
  }
}
