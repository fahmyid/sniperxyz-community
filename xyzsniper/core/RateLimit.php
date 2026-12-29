<?php

class RateLimit {
  // Mencatat satu percobaan. False berarti batas pada jendela waktu ini terlewati.
  public static function hit(string $key, int $max, int $seconds): bool {
    $db = new Database();
    $db->query('DELETE FROM auth_attempts WHERE reset_at < NOW() LIMIT 100');
    $db->exe();
    $db->query('INSERT INTO auth_attempts (bucket, attempts, reset_at)
      VALUES (:bucket, 1, DATE_ADD(NOW(), INTERVAL :seconds SECOND))
      ON DUPLICATE KEY UPDATE attempts = IF(reset_at <= NOW(), 1, attempts + 1),
        reset_at = IF(reset_at <= NOW(), VALUES(reset_at), reset_at)');
    $db->bind('bucket', hash('sha256', $key));
    $db->bind('seconds', $seconds);
    $db->exe();
    $db->query('SELECT attempts FROM auth_attempts WHERE bucket = :bucket');
    $db->bind('bucket', hash('sha256', $key));
    return (int) ($db->single()['attempts'] ?? 1) <= $max;
  }

  public static function clear(string $key): void {
    $db = new Database();
    $db->query('DELETE FROM auth_attempts WHERE bucket = :bucket');
    $db->bind('bucket', hash('sha256', $key));
    $db->exe();
  }

  // Origin hanya mendengar di loopback, jadi CF-Connecting-IP berasal dari tunnel Cloudflare.
  public static function clientIp(): string {
    $ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    $binary = @inet_pton($ip);
    if ($binary === false) return 'unknown';
    // Satu pelanggan IPv6 biasanya memegang satu blok /64.
    return strlen($binary) === 16 ? bin2hex(substr($binary, 0, 8)) : $ip;
  }
}
