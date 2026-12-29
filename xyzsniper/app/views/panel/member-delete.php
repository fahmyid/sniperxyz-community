<section class="panel-main member-page">
  <header class="panel-page-header"><h1>Hapus anggota</h1></header>
  <form method="post" class="card member-form">
    <input type="hidden" name="csrf_token" value="<?= ProcAuth::csrfToken() ?>">
    <p>Penghapusan <strong><?= htmlspecialchars($data['member']['name']) ?></strong> bersifat permanen. Seluruh proyek, rekaman, dan token ekstensi akun ini ikut terhapus.</p>
    <div class="field">
      <label for="confirm-email">Ketik <?= htmlspecialchars($data['member']['email']) ?> untuk mengonfirmasi</label>
      <input id="confirm-email" type="email" name="confirm_email" autocomplete="off" required <?= $data['error'] ? 'aria-invalid="true" aria-describedby="delete-error"' : '' ?>>
      <?php if ($data['error']): ?><small id="delete-error" role="alert"><?= htmlspecialchars($data['error']) ?></small><?php endif; ?>
    </div>
    <div class="member-actions"><a class="btn" data-variant="outline" href="<?= burl ?>/members">Batal</a><button class="btn" data-variant="destructive">Hapus permanen</button></div>
  </form>
</section>
