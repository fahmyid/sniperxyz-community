<?php

// Timezone Configuration
date_default_timezone_set('Asia/Jakarta');

// Session Setup
require_once '../config/define.php';
// API dan MCP memakai bearer token, jadi tidak perlu membuat berkas sesi.
$route = strtolower(explode('/', (string) ($_GET['url'] ?? ''))[0]);
if (!in_array($route, ['api', 'mcp'], true) && !session_id()) {
  // The public URL remains HTTPS when the tunnel connects to PHP over HTTP.
  session_set_cookie_params(['httponly' => true, 'secure' => parse_url(burl, PHP_URL_SCHEME) === 'https', 'samesite' => 'Lax', 'path' => '/']);
  session_start();
}

// Bootstrapping
require_once '../app/init.php';

// App Initialization
$app = new App();
