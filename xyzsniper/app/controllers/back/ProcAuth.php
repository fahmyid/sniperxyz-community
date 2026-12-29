<?php

class ProcAuth extends Controller {
  public static function csrfToken() {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
  }
  public static function requireCsrf() {
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($token) || $token === '' || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
      http_response_code(403); exit('CSRF token tidak valid.');
    }
  }
  public static function hasAuthenticatedSession() {
    if (session_status() !== PHP_SESSION_ACTIVE || ($_SESSION['is_authenticated'] ?? false) !== true
        || empty($_SESSION['account']['id'])) return false;
    $db = new Database();
    $db->query('SELECT * FROM accounts WHERE id = :id');
    $db->bind('id', (int) $_SESSION['account']['id']);
    $account = $db->single();
    if (!$account || $account['password'] !== ($_SESSION['account']['password'] ?? null)
        || (ONLY_ACCOUNT_ID !== 0 && (int) $account['id'] !== ONLY_ACCOUNT_ID)) {
      $_SESSION = [];
      return false;
    }
    $_SESSION['account'] = array_merge($_SESSION['account'], $account);
    return true;
  }

  public function index() {
    header('Location: ' . burl . '/auth');
    exit;
  }

  public function login() {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
      header('Location: ' . burl . '/auth');
      exit;
    }
    self::requireCsrf();

    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $email = is_string($email) ? strtolower(trim($email)) : '';

    if ($email === '' || !is_string($password) || $password === '') {
      $this->fail('Email dan password wajib diisi.');
    }

    try {
      $ip = RateLimit::clientIp();
      $loginKey = 'login|' . $ip . '|' . $email;
      // Urutan penting: IP yang sudah diblokir tidak menghabiskan jatah email milik orang lain.
      if (!RateLimit::hit('login-ip|' . $ip, 50, 900) || !RateLimit::hit($loginKey, 10, 900)
          || !RateLimit::hit('login-email|' . $email, 100, 900)) {
        $this->fail('Terlalu banyak percobaan masuk. Coba lagi dalam 15 menit.');
      }
      $account = $this->m('AccountModel')->authenticate($email, $password);
    } catch (Throwable $exception) {
      error_log($exception->getMessage());
      $this->fail('Terjadi kesalahan pada server.');
    }

    if (!$account) {
      $this->fail('Email atau kata sandi salah. Jika akunmu dibuat dengan Google, pakai Masuk dengan Google.');
    }

    RateLimit::clear($loginKey);
    session_regenerate_id(true);
    $_SESSION['account'] = $account;
    $_SESSION['is_authenticated'] = true;

    header('Location: ' . burl . '/panel');
    exit;
  }

  public function logout() {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
      $params = session_get_cookie_params();
      setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
    header('Location: ' . burl . '/auth');
    exit;
  }

  public function google() {
    if (GOOGLE_CLIENT_ID === '' || GOOGLE_CLIENT_SECRET === '') {
      $this->fail('Login Google belum dikonfigurasi.');
    }
    if (self::hasAuthenticatedSession()) {
      header('Location: ' . burl . '/panel/account');
      exit;
    }
    if (burl !== APP_CANONICAL_URL) {
      header('Location: ' . APP_CANONICAL_URL . '/ProcAuth/google');
      exit;
    }
    $this->beginGoogle('login');
  }

  public function linkGoogle() {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
      header('Location: ' . burl . '/panel/account');
      exit;
    }
    if (!self::hasAuthenticatedSession()) {
      header('Location: ' . burl . '/auth');
      exit;
    }
    self::requireCsrf();
    if (GOOGLE_CLIENT_ID === '' || GOOGLE_CLIENT_SECRET === '') {
      $this->failGoogle('Login Google belum dikonfigurasi.', 'link');
    }
    if (!empty($_SESSION['account']['google_id'])) {
      $this->failGoogle('Akun ini sudah ditautkan dengan Google.', 'link');
    }
    if (burl !== APP_CANONICAL_URL) {
      $this->failGoogle('Buka alamat publik Sniper untuk menautkan Google.', 'link');
    }
    $this->beginGoogle('link', (int) $_SESSION['account']['id']);
  }

  private function beginGoogle(string $intent, ?int $accountId = null) {
    $state = bin2hex(random_bytes(32));
    $_SESSION['google_oauth'] = [
      'state' => $state, 'intent' => $intent,
      'account_id' => $accountId, 'started_at' => time()
    ];

    $query = http_build_query([
      'client_id' => GOOGLE_CLIENT_ID,
      'redirect_uri' => GOOGLE_REDIRECT_URI,
      'response_type' => 'code',
      'scope' => 'openid email profile',
      'state' => $state,
      'prompt' => 'select_account'
    ]);

    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    exit;
  }

  public function googleCallback() {
    $flow = $_SESSION['google_oauth'] ?? null;
    $state = $_GET['state'] ?? null;
    $age = time() - (int) ($flow['started_at'] ?? 0);
    if (!is_array($flow) || !is_string($state) || $state === '' ||
        !is_string($flow['state'] ?? null) || !hash_equals($flow['state'], $state) ||
        !in_array($flow['intent'] ?? '', ['login', 'link'], true) ||
        $age < 0 || $age > 600) {
      $this->fail('Sesi login Google tidak valid.');
    }

    unset($_SESSION['google_oauth']);

    if (isset($_GET['error']) || empty($_GET['code'])) {
      $this->failGoogle('Login Google dibatalkan.', $flow['intent']);
    }

    try {
      $token = $this->requestGoogleToken($_GET['code']);
      $profile = $this->requestGoogleProfile($token['access_token']);
      $accountModel = $this->m('AccountModel');

      if ($flow['intent'] === 'link') {
        if (!self::hasAuthenticatedSession() || (int) $_SESSION['account']['id'] !== (int) $flow['account_id']) {
          throw new DomainException('Sesi akun berubah. Ulangi penautan Google.');
        }
        $_SESSION['account'] = $accountModel->linkGoogleAccount((int) $flow['account_id'], $profile);
        $_SESSION['account']['google_email'] = $profile['email'];
        Flasher::setFlash('Berhasil', 'Akun Google berhasil ditautkan.', 'success');
        header('Location: ' . burl . '/panel/account');
        exit;
      }

      if (self::hasAuthenticatedSession()) {
        throw new DomainException('Sesi akun berubah. Ulangi login Google.');
      }
      $account = $accountModel->findGoogleAccount(['google_id' => $profile['sub'], 'email' => $profile['email']]);

      if ($account && !empty($profile['picture'])) {
        try {
          $localAvatarPath = $this->saveGoogleAvatar($profile['picture'], $account['id']);
          if ($localAvatarPath !== null) {
            $account = $accountModel->updateAvatarPath($account['id'], $localAvatarPath);
          }
        } catch (Throwable $avatarException) {
          error_log('Google avatar skipped: ' . get_class($avatarException));
        }
      }
    } catch (DomainException $exception) {
      $this->failGoogle($exception->getMessage(), $flow['intent']);
    } catch (Throwable $exception) {
      error_log('Google login processing failed: ' . get_class($exception));
      $this->failGoogle('Login Google gagal diproses.', $flow['intent']);
    }

    if (!$account) {
      $this->fail('Data akun Google tidak dapat disimpan.');
    }

    session_regenerate_id(true);
    $_SESSION['account'] = $account;
    $_SESSION['is_authenticated'] = true;

    header('Location: ' . burl . '/panel');
    exit;
  }

  private function requestGoogleToken($code) {
    $curl = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($curl, [
      CURLOPT_POST => true,
      CURLOPT_POSTFIELDS => http_build_query([
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code'
      ]),
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_TIMEOUT => 15,
      CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded']
    ]);
    $response = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    if ($response === false || $status !== 200 || $error !== '') {
      throw new RuntimeException('Google token request failed: ' . $error);
    }

    $token = json_decode($response, true);

    if (empty($token['access_token'])) {
      throw new RuntimeException('Google access token missing.');
    }

    return $token;
  }

  private function requestGoogleProfile($accessToken) {
    $curl = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
    curl_setopt_array($curl, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_TIMEOUT => 15,
      CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken]
    ]);
    $response = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    if ($response === false || $status !== 200 || $error !== '') {
      throw new RuntimeException('Google profile request failed: ' . $error);
    }

    $profile = json_decode($response, true);

    if (empty($profile['sub']) || empty($profile['email']) || empty($profile['email_verified'])) {
      throw new RuntimeException('Google profile is incomplete.');
    }

    return $profile;
  }

  private function saveGoogleAvatar($avatarUrl, $accountId) {
    $parsedUrl = parse_url($avatarUrl);
    if (($parsedUrl['scheme'] ?? '') !== 'https' || empty($parsedUrl['host'])) {
      throw new RuntimeException('Google avatar URL is invalid.');
    }

    $curl = curl_init($avatarUrl);
    curl_setopt_array($curl, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_MAXREDIRS => 3,
      CURLOPT_TIMEOUT => 15,
      CURLOPT_CONNECTTIMEOUT => 10,
      CURLOPT_MAXFILESIZE => 5 * 1024 * 1024,
      CURLOPT_USERAGENT => app_name . ' avatar downloader'
    ]);
    $imageData = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $contentType = strtolower((string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE));
    $error = curl_error($curl);
    curl_close($curl);

    if ($imageData === false || $error !== '' || $status !== 200 || $imageData === '') {
      throw new RuntimeException('Google avatar download failed: ' . $error);
    }

    if (strlen($imageData) > 5 * 1024 * 1024) {
      throw new RuntimeException('Google avatar is too large.');
    }

    $extension = $this->getImageExtension($contentType, $imageData);
    if ($extension === null) {
      throw new RuntimeException('Google avatar format is not supported.');
    }

    $avatarDirectory = dirname(__DIR__, 3) . '/public/assets/images/avatars/' . (int) $accountId;
    if (!is_dir($avatarDirectory) && !mkdir($avatarDirectory, 0755, true) && !is_dir($avatarDirectory)) {
      throw new RuntimeException('Avatar directory could not be created.');
    }

    $avatarFile = $avatarDirectory . '/avatar.' . $extension;
    $temporaryFile = tempnam($avatarDirectory, 'avatar_');
    if ($temporaryFile === false || file_put_contents($temporaryFile, $imageData, LOCK_EX) === false) {
      throw new RuntimeException('Google avatar could not be saved.');
    }

    if (!rename($temporaryFile, $avatarFile)) {
      @unlink($temporaryFile);
      throw new RuntimeException('Google avatar could not be replaced.');
    }

    foreach (['jpg', 'jpeg', 'png', 'webp', 'gif'] as $oldExtension) {
      $oldFile = $avatarDirectory . '/avatar.' . $oldExtension;
      if ($oldFile !== $avatarFile && is_file($oldFile)) {
        @unlink($oldFile);
      }
    }

    return images . '/avatars/' . (int) $accountId . '/avatar.' . $extension;
  }

  private function getImageExtension($contentType, $imageData) {
    $extensions = [
      'image/jpeg' => 'jpg',
      'image/png' => 'png',
      'image/webp' => 'webp',
      'image/gif' => 'gif'
    ];

    $contentType = trim(explode(';', $contentType)[0]);
    if (isset($extensions[$contentType])) {
      return $extensions[$contentType];
    }

    $imageInfo = @getimagesizefromstring($imageData);
    $mimeType = $imageInfo['mime'] ?? '';
    return $extensions[$mimeType] ?? null;
  }

  private function fail($message) {
    Flasher::setFlash('Gagal', $message, 'error');
    header('Location: ' . burl . '/auth');
    exit;
  }

  private function failGoogle(string $message, string $intent) {
    Flasher::setFlash('Gagal', $message, 'error');
    header('Location: ' . burl . ($intent === 'link' ? '/panel/account' : '/auth'));
    exit;
  }

  public function unlinkGoogle() {
    if (!self::hasAuthenticatedSession()) {
      header('Location: ' . burl . '/auth');
      exit;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
      header('Location: ' . burl . '/panel/account');
      exit;
    }
    self::requireCsrf();

    // Pastikan pengguna sudah mengatur password manual sebelum memutuskan tautan
    $pwd = $_SESSION['account']['password'] ?? null;
    $has_manual_password = !empty($pwd);

    if (!$has_manual_password) {
      Flasher::setFlash('Gagal', 'Wajib memiliki kata sandi dulu sebelum memutuskan tautan Google.', 'error');
      header('Location: ' . burl . '/panel/account');
      exit;
    }

    $accountModel = $this->m('AccountModel');
    $accountModel->update($_SESSION['account']['id'], ['google_id' => null]);
    $_SESSION['account']['google_id'] = null;
    unset($_SESSION['account']['google_email']);

    header('Location: ' . burl . '/panel/account');
    exit;
  }
}
