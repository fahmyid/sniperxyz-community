<?php

class Passcode {
  public const TTL_SECONDS = 300;

  // Setiap akun hanya punya satu kode aktif. Kode baru menggantikan kode lama.
  public static function generate($accountId): string {
    $db = new Database();
    for ($attempt = 1; ; $attempt++) {
      $code = str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
      $db->query('DELETE FROM pairing_codes WHERE account_id = :account_id');
      $db->bind('account_id', (int) $accountId);
      $db->exe();
      try {
        $db->query('INSERT INTO pairing_codes (account_id, code_hash, expires_at)
          VALUES (:account_id, :code_hash, DATE_ADD(NOW(), INTERVAL :ttl SECOND))');
        $db->bind('account_id', (int) $accountId);
        $db->bind('code_hash', hash('sha256', $code));
        $db->bind('ttl', self::TTL_SECONDS);
        $db->exe();
        return $code;
      } catch (PDOException $error) {
        if ((int) ($error->errorInfo[1] ?? 0) !== 1062 || $attempt >= 5) throw $error;
      }
    }
  }

  // Mengembalikan accounts.id dan menghanguskan kode, atau false.
  public static function verify($passcode) {
    if (!is_string($passcode) || !preg_match('/^\d{8}$/D', $passcode)) return false;
    $hash = hash('sha256', $passcode);
    $db = new Database();
    $db->query('SELECT account_id FROM pairing_codes WHERE code_hash = :code_hash AND expires_at > NOW()');
    $db->bind('code_hash', $hash);
    $row = $db->single();
    if (!$row) return false;
    $db->query('DELETE FROM pairing_codes WHERE account_id = :account_id AND code_hash = :code_hash');
    $db->bind('account_id', (int) $row['account_id']);
    $db->bind('code_hash', $hash);
    $db->exe();
    // Dua permintaan bersamaan: hanya yang berhasil menghapus kode yang menang.
    return $db->row() === 1 ? (int) $row['account_id'] : false;
  }
}
