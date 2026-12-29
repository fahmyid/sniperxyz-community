<?php

class ExtensionTokenModel extends BaseModel {
  protected $table = 'extension_tokens';

  // Token asli hanya dikirim ke perangkat. Database menyimpan hash.
  public function createToken($accountId, $token, $userAgent = '') {
    return $this->insert([
      'account_id' => $accountId,
      'token_hash' => hash('sha256', $token),
      'user_agent' => mb_substr(mb_scrub((string) $userAgent, 'UTF-8'), 0, 255, 'UTF-8')
    ]);
  }

  // Mengambil data token dan mencatat pemakaian paling sering tiap 5 menit
  public function getByToken($token) {
    if (!is_string($token)) return false;
    $this->db->query('SELECT *, (last_used_at IS NULL OR last_used_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE)) AS stale
      FROM extension_tokens
      WHERE token_hash = :token_hash AND (expires_at IS NULL OR expires_at > CURRENT_TIMESTAMP)
        AND (:only_id = 0 OR account_id = :only_id) LIMIT 1');
    $this->db->bind('only_id', ONLY_ACCOUNT_ID);
    $this->db->bind('token_hash', hash('sha256', $token));
    $row = $this->db->single();
    if ($row && $row['stale']) {
      $this->db->query('UPDATE extension_tokens SET last_used_at = CURRENT_TIMESTAMP WHERE id = :id');
      $this->db->bind('id', $row['id']);
      $this->db->exe();
    }
    return $row;
  }

  public function getAllByAccountId($accountId) {
    $this->db->query('SELECT id, user_agent, UNIX_TIMESTAMP(created_at) AS created_ts, UNIX_TIMESTAMP(last_used_at) AS used_ts
      FROM extension_tokens WHERE account_id = :account_id ORDER BY COALESCE(last_used_at, created_at) DESC, id DESC');
    $this->db->bind('account_id', (int) $accountId);
    return $this->db->getAll();
  }

  // Tanpa $id, semua perangkat pada akun dicabut
  public function revoke($accountId, $id = null) {
    $this->db->query('DELETE FROM extension_tokens WHERE account_id = :account_id' . ($id === null ? '' : ' AND id = :id'));
    $this->db->bind('account_id', (int) $accountId);
    if ($id !== null) $this->db->bind('id', (int) $id);
    $this->db->exe();
    return $this->db->row();
  }
}
