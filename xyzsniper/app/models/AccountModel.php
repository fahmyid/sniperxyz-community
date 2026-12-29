<?php

class AccountModel extends BaseModel {
  protected $table = 'accounts';

  public static function allowed($id): bool {
    return ONLY_ACCOUNT_ID === 0 || (int) $id === ONLY_ACCOUNT_ID;
  }

  public function authenticate($email, $password) {
    $this->db->query('SELECT * FROM accounts WHERE email = :email LIMIT 1');
    $this->db->bind('email', $email);
    $account = $this->db->single();

    if (!$account || empty($account['password']) || !self::allowed($account['id'])) {
      // Samakan waktu respons agar email terdaftar tidak bisa ditebak dari durasinya.
      password_hash((string) $password, PASSWORD_DEFAULT);
      return false;
    }

    if (password_verify($password, $account['password'])) return $account;
    if (password_get_info($account['password'])['algoName'] === 'unknown' && hash_equals((string) $account['password'], (string) $password)) {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $this->update($account['id'], ['password' => $hash]);
      $account['password'] = $hash;
      return $account;
    }
    return false;
  }

  public function getByGoogleId($googleId) {
    $this->db->query('SELECT * FROM accounts WHERE google_id = :google_id LIMIT 1');
    $this->db->bind('google_id', $googleId);
    return $this->db->single();
  }

  public function getByEmail($email) {
    $this->db->query('SELECT * FROM accounts WHERE email = :email LIMIT 1');
    $this->db->bind('email', $email);
    return $this->db->single();
  }

  // Pendaftaran ditutup: Google hanya membuka akun yang sudah ditautkan.
  public function findGoogleAccount($profile) {
    $account = $this->getByGoogleId($profile['google_id']);
    if ($account && self::allowed($account['id'])) return $account;
    $sameEmail = $account ? false : $this->getByEmail($profile['email']);

    if ($sameEmail && self::allowed($sameEmail['id'])) {
      throw new DomainException('Email sudah terdaftar. Masuk dengan kata sandi, lalu tautkan Google di Pengaturan Akun.');
    }

    throw new DomainException('Pendaftaran akun baru ditutup.');
  }

  public function linkGoogleAccount(int $accountId, array $profile): array {
    $account = $this->getBy('id', $accountId);
    if (!$account) throw new DomainException('Akun Sniper tidak ditemukan.');
    $linked = $this->getByGoogleId($profile['sub']);
    $sameEmail = $this->getByEmail($profile['email']);
    if (($linked && (int) $linked['id'] !== $accountId) ||
        ($sameEmail && (int) $sameEmail['id'] !== $accountId)) {
      throw new DomainException('Akun Google ini sudah digunakan akun Sniper lain.');
    }
    if (!empty($account['google_id']) && $account['google_id'] !== $profile['sub']) {
      throw new DomainException('Akun ini sudah ditautkan dengan Google lain.');
    }
    $this->update($accountId, ['google_id' => $profile['sub']]);
    return $this->getBy('id', $accountId);
  }

  public function updateAvatarPath($accountId, $avatarPath) {
    $this->update($accountId, [
      'avatar' => $avatarPath
    ]);

    $this->db->query('SELECT * FROM accounts WHERE id = :id LIMIT 1');
    $this->db->bind('id', $accountId);
    return $this->db->single();
  }
}
