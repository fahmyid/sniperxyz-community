<?php $editing = $data['member'] !== null; $errors = $data['errors']; ?>
<section class="panel-main member-page">
  <header class="panel-page-header"><h1><?= $editing ? 'Edit anggota' : 'Tambah anggota' ?></h1></header>
  <form method="post" class="card member-form">
    <input type="hidden" name="csrf_token" value="<?= ProcAuth::csrfToken() ?>">
    <?php foreach (['name'=>'Nama', 'email'=>'Email', 'password'=>$editing ? 'Kata sandi baru (opsional)' : 'Kata sandi'] as $key=>$label): ?>
      <div class="field">
        <label for="member-<?= $key ?>"><?= $label ?></label>
        <input id="member-<?= $key ?>" name="<?= $key ?>" type="<?= $key === 'name' ? 'text' : $key ?>"
          <?php if ($key === 'password'): ?>autocomplete="new-password" minlength="8"
          <?php else: ?>value="<?= htmlspecialchars($data[$key]) ?>" maxlength="255"<?php endif; ?>
          <?= $key !== 'password' || !$editing ? 'required' : '' ?>
          <?= isset($errors[$key]) ? 'aria-invalid="true" aria-describedby="error-'.$key.'"' : '' ?>>
        <?php if (isset($errors[$key])): ?><small id="error-<?= $key ?>" role="alert"><?= htmlspecialchars($errors[$key]) ?></small><?php endif; ?>
        <?php if ($key === 'email' && !empty($data['member']['linked'])): ?><small>Akun ini terhubung ke Google. Saat login Google, email mengikuti alamat pada akun Google.</small><?php endif; ?>
      </div>
    <?php endforeach; ?>
    <div class="member-actions"><button class="btn" data-variant="primary"><?= $editing ? 'Simpan perubahan' : 'Tambah anggota' ?></button><a class="btn" data-variant="outline" href="<?= burl ?>/members">Batal</a></div>
  </form>
</section>
