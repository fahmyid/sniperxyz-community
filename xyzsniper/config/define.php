<?php

// Environment File Loader
$envFile = getenv('SNIPER_ENV_FILE') ?: __DIR__ . '/.env';
$env = is_readable($envFile) ? parse_ini_file($envFile, false, INI_SCANNER_RAW) : false;
if ($env === false) {
  http_response_code(503);
  exit('Buat config/.env dari config/.env.example terlebih dahulu.');
}
$mode = strtolower(trim($env['APP_MODE'] ?? 'local'));

if (!in_array($mode, ['local', 'host'], true)) {
  die('APP_MODE harus bernilai local atau host.');
}

$environment = strtoupper($mode);
$canonicalAppUrl = rtrim($env['APP_URL_' . $environment] ?? '', '/');
if (!filter_var($canonicalAppUrl, FILTER_VALIDATE_URL) || !in_array(parse_url($canonicalAppUrl, PHP_URL_SCHEME), ['http', 'https'], true)) {
  http_response_code(503);
  exit('Isi APP_URL sesuai mode instalasi.');
}
$appUrl = $canonicalAppUrl;

// Core Application Info
define('app_name', $env['APP_NAME']);
define('APP_MODE', $mode);
define('APP_CANONICAL_URL', $canonicalAppUrl);
define('burl', $appUrl);
define('assets', $appUrl . '/assets');
define('images', $appUrl . '/assets/images');
define('web_icons', $appUrl . '/assets/web_icons');
define('js', $appUrl . '/assets/js');
define('GOOGLE_CLIENT_ID', $env['GOOGLE_CLIENT_ID'] ?? '');
define('GOOGLE_CLIENT_SECRET', $env['GOOGLE_CLIENT_SECRET'] ?? '');
define('GOOGLE_REDIRECT_URI', $canonicalAppUrl . '/ProcAuth/googleCallback');

// Kosong berarti semua akun terdaftar boleh masuk
define('ONLY_ACCOUNT_ID', (int) ($env['ONLY_ACCOUNT_ID'] ?? 0));

// Database Constants
define('DB_HOST', $env['DB_HOST_' . $environment]);
define('DB_PORT', $env['DB_PORT_' . $environment]);
define('DB_USER', $env['DB_USER_' . $environment]);
define('DB_PASS', $env['DB_PASS_' . $environment]);
define('DB_NAME', $env['DB_NAME_' . $environment]);
