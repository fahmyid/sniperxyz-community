<?php

require_once __DIR__ . '/ProcAuth.php';

class ProcAccounts extends Controller {
  public function __construct() {
    if (!ProcAuth::hasAuthenticatedSession()) {
      header('Location: ' . burl . '/auth');
      exit;
    }
  }

  public function index() {
    header('Location: ' . burl . '/panel/account');
    exit;
  }

  public function updatePassword() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header('Location: ' . burl . '/panel/account');
      exit;
    }
    ProcAuth::requireCsrf();

    $this->requireCurrentPassword();
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!is_string($newPassword) || mb_strlen($newPassword) < 8 || strlen($newPassword) > 72 || str_contains($newPassword, "\0")) {
      Flasher::setFlash('Gagal', 'Gunakan minimal 8 karakter dan maksimal 72 byte.', 'error');
      header('Location: ' . burl . '/panel/account');
      exit;
    }

    if ($newPassword !== $confirmPassword) {
      Flasher::setFlash('Gagal', 'Konfirmasi kata sandi tidak cocok.', 'error');
      header('Location: ' . burl . '/panel/account');
      exit;
    }

    $plainPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $accountId = $_SESSION['account']['id'];
    
    $accountModel = $this->m('AccountModel');
    if ($accountModel->update($accountId, ['password' => $plainPassword])) {
      $_SESSION['account']['password'] = $plainPassword;
      Flasher::setFlash('Berhasil', 'Kata sandi berhasil diperbarui.', 'success');
    } else {
      Flasher::setFlash('Gagal', 'Terjadi kesalahan saat memperbarui kata sandi.', 'error');
    }

    header('Location: ' . burl . '/panel/account');
    exit;
  }
  public function updateEmail() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header('Location: ' . burl . '/panel/account'); exit;
    }
    ProcAuth::requireCsrf();
    if (ONLY_ACCOUNT_ID !== 0) {
      Flasher::setFlash('Gagal', 'Email akun dikunci oleh pengaturan server.', 'error');
      header('Location: ' . burl . '/panel/account'); exit;
    }
    $this->requireCurrentPassword();
    $email = is_string($_POST['new_email'] ?? null) ? strtolower(trim($_POST['new_email'])) : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      Flasher::setFlash('Gagal', 'Format email tidak valid.', 'error');
      header('Location: ' . burl . '/panel/account'); exit;
    }
    $accountModel = $this->m('AccountModel');
    $existing = $accountModel->getByEmail($email);
    if ($existing && (int) $existing['id'] !== (int) $_SESSION['account']['id']) {
      Flasher::setFlash('Gagal', 'Email sudah digunakan akun lain.', 'error');
      header('Location: ' . burl . '/panel/account'); exit;
    }
    if ($accountModel->update($_SESSION['account']['id'], ['email' => $email])) {
      $_SESSION['account']['email'] = $email;
      Flasher::setFlash('Berhasil', 'Email berhasil diperbarui.', 'success');
    } else {
      Flasher::setFlash('Gagal', 'Email gagal diperbarui.', 'error');
    }
    header('Location: ' . burl . '/panel/account'); exit;
  }
  public function createPasscode() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
    ProcAuth::requireCsrf();
    header('Content-Type: application/json');
    echo json_encode(['passcode' => Passcode::generate($_SESSION['account']['id']), 'expires_in' => Passcode::TTL_SECONDS]);
    exit;
  }

  public function revokeToken($id = null) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !ctype_digit((string) $id)) {
      header('Location: ' . burl . '/panel/account'); exit;
    }
    ProcAuth::requireCsrf();
    $this->finishRevoke($this->m('ExtensionTokenModel')->revoke($_SESSION['account']['id'], $id));
  }

  public function revokeAllTokens() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header('Location: ' . burl . '/panel/account'); exit;
    }
    ProcAuth::requireCsrf();
    $this->finishRevoke($this->m('ExtensionTokenModel')->revoke($_SESSION['account']['id']));
  }

  // Akun Google tanpa kata sandi belum punya kata sandi lama untuk diperiksa.
  private function requireCurrentPassword(): void {
    $hash = $_SESSION['account']['password'] ?? '';
    if (empty($hash)) return;
    $key = 'reauth|' . $_SESSION['account']['id'];
    $current = $_POST['current_password'] ?? '';
    if (!RateLimit::hit($key, 10, 900)) $message = 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.';
    elseif (!is_string($current) || !password_verify($current, $hash)) $message = 'Kata sandi saat ini salah.';
    else { RateLimit::clear($key); return; }
    Flasher::setFlash('Gagal', $message, 'error');
    header('Location: ' . burl . '/panel/account', true, 303);
    exit;
  }

  private function finishRevoke(int $count) {
    if ($count) Flasher::setFlash('Berhasil', $count . ' akses dicabut.', 'success');
    else Flasher::setFlash('Gagal', 'Akses tidak ditemukan atau sudah dicabut.', 'error');
    header('Location: ' . burl . '/panel/account', true, 303);
    exit;
  }
}
