<?php

if (PHP_SAPI !== 'cli') exit(1);

require __DIR__ . '/../config/define.php';
if (APP_MODE !== 'local' || !in_array(parse_url(APP_CANONICAL_URL, PHP_URL_HOST), ['127.0.0.1', 'localhost'], true)
    || !in_array(DB_HOST, ['127.0.0.1', 'localhost'], true)) {
  fwrite(STDERR, "Setup lokal memerlukan app dan basis data loopback.\n");
  exit(1);
}

$email = strtolower(trim((string) (getenv('SNIPER_SETUP_EMAIL') ?: 'demo@example.invalid')));
$password = (string) getenv('SNIPER_SETUP_PASSWORD');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12 || strlen($password) > 72) {
  fwrite(STDERR, "Isi SNIPER_SETUP_EMAIL dan SNIPER_SETUP_PASSWORD (12–72 byte).\n");
  exit(1);
}

try {
  $db = new PDO(
    'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
  );
  $lock = $db->query("SELECT GET_LOCK(SHA2(CONCAT('sniper-setup:', DATABASE()), 256), 10)")->fetchColumn();
  if ((int) $lock !== 1) throw new DomainException('Setup lain sedang berjalan. Coba lagi.');
  $db->beginTransaction();
  if ((int) $db->query('SELECT COUNT(*) FROM accounts')->fetchColumn() !== 0) {
    throw new DomainException('Setup hanya untuk basis data baru. Gunakan akun yang sudah ada.');
  }
  $db->prepare('INSERT INTO accounts (role, email, password, name) VALUES (?, ?, ?, ?)')
    ->execute(['superadmin', $email, password_hash($password, PASSWORD_DEFAULT), 'Pengguna Demo']);
  $id = $db->lastInsertId();
  $origin = parse_url(APP_CANONICAL_URL, PHP_URL_HOST);
  $port = parse_url(APP_CANONICAL_URL, PHP_URL_PORT);
  $db->prepare('INSERT INTO projects (account_id, title, domain, is_active) VALUES (?, ?, ?, 1)')
    ->execute([$id, 'Proyek Demo', $origin . ($port ? ':' . $port : '')]);
  $db->commit();
  echo "Akun dan proyek demo tersimpan.\n";
} catch (DomainException $error) {
  if (isset($db) && $db->inTransaction()) $db->rollBack();
  fwrite(STDERR, $error->getMessage() . "\n");
  exit(1);
} catch (Throwable $error) {
  if (isset($db) && $db->inTransaction()) $db->rollBack();
  fwrite(STDERR, "Setup gagal. Periksa pengaturan koneksi dan impor schema.sql untuk basis data baru.\n");
  exit(1);
}
