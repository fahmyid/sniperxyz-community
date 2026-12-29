<?php

require_once __DIR__ . '/../back/ProcAuth.php';

class Members extends Controller {
  public function __construct() {
    if (!ProcAuth::hasAuthenticatedSession()) {
      header('Location: ' . burl . '/auth');
      exit;
    }
    if ($_SESSION['account']['role'] !== 'superadmin') {
      http_response_code(403);
      exit('Hanya superadmin yang dapat mengelola anggota.');
    }
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
      header('Allow: GET, POST');
      http_response_code(405);
      exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') ProcAuth::requireCsrf();
  }

  public function index() {
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $db = new Database();
    $db->query('SELECT id, name, email, role FROM accounts ORDER BY id DESC LIMIT 26 OFFSET :offset');
    $db->bind('offset', (min($page, 200000000) - 1) * 25);
    $rows = $db->getAll();
    $this->render('members', ['members'=>array_slice($rows, 0, 25), 'page'=>$page, 'more'=>count($rows) > 25]);
  }

  public function create() {
    if (ONLY_ACCOUNT_ID !== 0) {
      Flasher::setFlash('Gagal', 'Pendaftaran akun baru ditutup.', 'error');
      header('Location: ' . burl . '/members', true, 303);
      exit;
    }
    $this->form(null);
  }

  public function edit($id = null) {
    $this->form($this->member($id));
  }

  public function delete($id = null) {
    $member = $this->member($id);
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $email = $_POST['confirm_email'] ?? '';
      if (is_string($email) && trim($email) === $member['email']) {
        $db = new Database();
        $db->query("DELETE FROM accounts WHERE id = :id AND role = 'member' AND BINARY email = :email");
        $db->bind('id', $member['id']);
        $db->bind('email', $member['email']);
        $db->exe();
        if ($db->row()) $this->done('Anggota dan data proyeknya telah dihapus.');
        $error = 'Data anggota berubah. Buka kembali daftar anggota.';
      } else {
        $error = 'Email konfirmasi harus sama dengan email anggota.';
      }
    }
    $this->render('member-delete', ['member'=>$member, 'error'=>$error]);
  }

  private function member($id) {
    $db = new Database();
    $db->query("SELECT id, name, email, google_id IS NOT NULL AS linked FROM accounts WHERE id = :id AND role = 'member'");
    $db->bind('id', ctype_digit((string) $id) ? (int) $id : 0);
    $member = $db->single();
    if (!$member) {
      http_response_code(404);
      exit('Anggota tidak ditemukan.');
    }
    return $member;
  }

  private function form($member) {
    $name = $member['name'] ?? '';
    $email = $member['email'] ?? '';
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
      $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
      $password = $_POST['password'] ?? '';
      if ($name === '' || mb_strlen($name) > 255) $errors['name'] = 'Isi nama sepanjang 1 sampai 255 karakter.';
      if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) $errors['email'] = 'Masukkan alamat email yang valid.';
      if (!$member || $password !== '') {
        if (!is_string($password) || mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
          $errors['password'] = 'Gunakan minimal 8 karakter dan maksimal 72 byte.';
        }
      }
      if (!$errors) {
        try {
          $this->save($member, $name, $email, $password);
          $this->done($member ? 'Perubahan anggota tersimpan.' : 'Anggota berhasil ditambahkan.');
        } catch (PDOException $e) {
          if ((int) ($e->errorInfo[1] ?? 0) !== 1062) throw $e;
          $errors['email'] = 'Email ini sudah digunakan akun lain.';
        }
      }
    }
    $this->render('member-form', compact('member', 'name', 'email', 'errors'));
  }

  private function save($member, $name, $email, $password) {
    $db = new Database();
    $hash = $password === '' ? null : password_hash($password, PASSWORD_DEFAULT);
    if ($member) {
      $db->query("UPDATE accounts SET name = :name, email = :email, password = COALESCE(:password, password)
        WHERE id = :id AND role = 'member'");
      $db->bind('id', $member['id']);
    } else {
      $db->query("INSERT INTO accounts (name,email,password,role) VALUES (:name,:email,:password,'member')");
    }
    $db->bind('name', $name);
    $db->bind('email', $email);
    $db->bind('password', $hash);
    $db->exe();
    if ($member && !$db->row()) $this->member($member['id']);
  }

  private function render($view, $data) {
    $data['judul'] = 'Anggota - ' . app_name;
    $this->v('panel/templates/header', $data);
    $this->v('panel/'.$view, $data);
    $this->v('panel/templates/footer');
  }

  private function done($message) {
    Flasher::setFlash('Berhasil', $message, 'success');
    header('Location: ' . burl . '/members', true, 303);
    exit;
  }
}
