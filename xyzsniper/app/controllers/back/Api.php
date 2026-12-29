<?php

class Api extends Controller {
  private const MAX_REQUEST_BYTES = 12 * 1024 * 1024;

  private function readJsonInput() {
    $raw = file_get_contents('php://input');
    if (strlen($raw) > self::MAX_REQUEST_BYTES) {
      http_response_code(413);
      echo json_encode(['status' => 'error', 'message' => 'Payload terlalu besar.']);
      exit;
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
      http_response_code(400);
      echo json_encode(['status' => 'error', 'message' => 'JSON tidak valid.']);
      exit;
    }
    return $data;
  }

  public function index() {
    header('Content-Type: application/json');
    echo json_encode([
      'status' => 'success',
      'message' => 'API Endpoint is ready.'
    ]);
    exit;
  }

  public function auth() {
    header('Content-Type: application/json');

    // Handle OPTIONS request for CORS
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        exit;
    }

    $input = $this->readJsonInput();
    
    // 1. Cek Token dari Header atau Input
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
    $token = null;
    
    if (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (isset($headers['Authorization'])) {
            $authHeader = $headers['Authorization'];
        }
    }
    
    if ($authHeader && preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        $token = $matches[1];
    } else {
        $token = $input['token'] ?? $_POST['token'] ?? null;
    }

    $accountId = null;
    $apiToken = null;
    $tokenModel = $this->m('ExtensionTokenModel');

    if ($token) {
        // --- LOGIKA LOGIN DENGAN TOKEN ---
        $tokenData = $tokenModel->getByToken($token);
        
        if (!$tokenData) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Token tidak valid.'
            ]);
            exit;
        }

        $accountId = $tokenData['account_id'];
        $apiToken = $token;
    } else {
        // --- LOGIKA LOGIN DENGAN PASSCODE ---
        $passcode = $input['passcode'] ?? $_POST['passcode'] ?? null;

        if (!$passcode) {
          echo json_encode([
            'status' => 'error',
            'message' => 'Token atau Passcode diperlukan.'
          ]);
          exit;
        }

        if (!function_exists('mb_substr') || !function_exists('mb_scrub')) {
          http_response_code(503);
          echo json_encode(['status'=>'error','message'=>'Aktifkan ekstensi PHP mbstring sebelum melakukan pairing.']);
          exit;
        }

        if (!RateLimit::hit('pair|' . RateLimit::clientIp(), 10, 600)) {
          http_response_code(429);
          echo json_encode(['status' => 'error', 'message' => 'Terlalu banyak percobaan. Coba lagi dalam 10 menit.']);
          exit;
        }

        // Verifikasi passcode untuk mendapatkan accountId
        $accountId = Passcode::verify($passcode);

        if (!$accountId) {
          echo json_encode([
            'status' => 'error',
            'message' => 'Kode salah, sudah dipakai, atau kedaluwarsa. Buat kode baru di Pengaturan Akun.'
          ]);
          exit;
        }

        // Buat API Token baru
        $apiToken = bin2hex(random_bytes(32));
        $tokenModel->createToken($accountId, $apiToken, $_SERVER['HTTP_USER_AGENT'] ?? '');
    }

    // Dapatkan data akun
    $accountModel = $this->m('AccountModel');
    $account = $accountModel->getBy('id', $accountId);

    if (!$account) {
      echo json_encode([
        'status' => 'error',
        'message' => 'Akun tidak ditemukan.'
      ]);
      exit;
    }

    // Dapatkan data proyek aktif
    $projectModel = $this->m('ProjectModel');
    $activeProject = $projectModel->getActiveProjectStats($accountId);

    // Siapkan data respons sesuai format
    $responseData = [
      'token' => $apiToken,
      'user' => [
        'name' => $account['name'],
        'email' => $account['email'],
        'avatar' => ProfileAvatar::url($account)
      ],
      'project' => null
    ];

    if ($activeProject) {
      $responseData['project'] = [
        'id' => $activeProject['id'],
        'title' => $activeProject['title'],
        'domain' => $activeProject['domain']
      ];
    }

    echo json_encode([
      'status' => 'success',
      'data' => $responseData
    ]);
    exit;
  }
  public function capture() {
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header('Allow: POST');
      http_response_code(405);
      exit;
    }

    $auth = trim((string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
    if (!preg_match('/^Bearer\s+(\S+)$/i', $auth, $match)) {
      http_response_code(401);
      echo json_encode(['status'=>'error','message'=>'Token diperlukan.']);
      exit;
    }

    if ($this->readJsonInput() !== ['fixture'=>'sniper-community-demo']) {
      http_response_code(422);
      echo json_encode(['status'=>'error','message'=>'Community hanya menerima penanda fixture demo.']);
      exit;
    }

    if (!preg_match('~^http://(?:localhost|127\.0\.0\.1)(?::[0-9]+)?$~D', APP_CANONICAL_URL)) {
      http_response_code(403);
      echo json_encode(['status'=>'error','message'=>'Siapkan alamat HTTP loopback untuk capture demo.']);
      exit;
    }

    $token = $this->m('ExtensionTokenModel')->getByToken($match[1]);
    if (!$token) {
      http_response_code(401);
      echo json_encode(['status'=>'error','message'=>'Token tidak valid.']);
      exit;
    }

    $path = '/demo/audit.json';
    $fixture = json_decode((string) file_get_contents(__DIR__ . '/../../../public' . $path), true);
    if (!is_array($fixture['samples'] ?? null)) {
      http_response_code(503);
      echo json_encode(['status'=>'error','message'=>'Fixture demo tidak tersedia.']);
      exit;
    }

    $sessionId = bin2hex(random_bytes(16));
    $url = APP_CANONICAL_URL . $path;
    require_once __DIR__ . '/../../../core/CaptureInput.php';
    try {
      $projects = $this->m('ProjectModel')->getAllByAccountId($token['account_id']);
      $item = CaptureInput::normalize([
        'session_id'=>$sessionId, 'session_title'=>'Sesi contoh lokal', 'sequence_no'=>1,
        'occurred_at'=>gmdate(DATE_ATOM), 'source_type'=>'fetch', 'method'=>'GET', 'status'=>200,
        'url'=>$url, 'pageUrl'=>$url, 'content_type'=>'application/json',
        'responseBody'=>['samples'=>$fixture['samples']]
      ], $projects);
      $results = $this->m('CaptureModel')->saveBatch((int) $token['account_id'], [$item]);
    } catch (InvalidArgumentException $error) {
      http_response_code(422);
      echo json_encode(['status'=>'error','message'=>'Domain proyek harus cocok dengan alamat server demo.']);
      exit;
    } catch (Throwable $error) {
      error_log('Capture demo: ' . $error->getMessage());
      http_response_code(503);
      echo json_encode(['status'=>'error','message'=>'Penyimpanan gagal. Periksa skema basis data.']);
      exit;
    }
    echo json_encode(['status'=>'success','data'=>['session_id'=>$sessionId,'results'=>$results]]);
    exit;
  }

  public function sessionEnd() {
    header('Content-Type: application/json');
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/^Bearer\s+(\S+)$/i', trim($authHeader), $matches)) {
      http_response_code(401); echo json_encode(['status' => 'error', 'message' => 'Token tidak ditemukan.']); exit;
    }
    $tokenData = $this->m('ExtensionTokenModel')->getByToken($matches[1]);
    if (!$tokenData) { http_response_code(403); echo json_encode(['status' => 'error', 'message' => 'Token tidak valid.']); exit; }
    $input = $this->readJsonInput();
    $sessionId = trim((string) ($input['sessionId'] ?? $input['session_id'] ?? ''));
    if ($sessionId === '') { http_response_code(422); echo json_encode(['status' => 'error', 'message' => 'session_id wajib diisi.']); exit; }
    $db = new Database();
    $db->query('UPDATE capture_sessions SET status="ended", ended_at=NOW(), last_seen_at=NOW() WHERE account_id=:account_id AND session_id=:session_id');
    $db->bind('account_id', (int) $tokenData['account_id']);
    $db->bind('session_id', substr($sessionId, 0, 64));
    $db->exe();
    echo json_encode(['status' => 'success', 'updated' => $db->row()]);
    exit;
  }
}
