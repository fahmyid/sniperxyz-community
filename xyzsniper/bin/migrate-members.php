<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../config/define.php';
$options = getopt('', ['superadmin:']);
$email = $options['superadmin'] ?? null;
if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  throw new InvalidArgumentException('Alamat email superadmin tidak valid.');
}
$db = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS,
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if (!$db->query("SHOW COLUMNS FROM accounts LIKE 'role'")->fetchColumn()) {
  $db->exec("ALTER TABLE accounts ADD COLUMN role ENUM('member','superadmin') NOT NULL DEFAULT 'member'");
}
if ($email !== null) {
  $db->beginTransaction();
  $select = $db->prepare('SELECT id, email FROM accounts WHERE email = ? FOR UPDATE');
  $select->execute([$email]);
  $account = $select->fetch(PDO::FETCH_ASSOC);
  if (!$account || strcasecmp($account['email'], $email) !== 0) {
    $db->rollBack();
    throw new RuntimeException('Akun yang diminta belum terdaftar.');
  }
  $db->prepare("UPDATE accounts SET role = 'superadmin' WHERE id = ?")->execute([$account['id']]);
  $db->commit();
  echo "Peran superadmin tersimpan untuk ", $account['email'], PHP_EOL;
}
