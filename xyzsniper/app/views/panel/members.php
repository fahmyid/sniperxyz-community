<section class="panel-main member-page">
  <header class="panel-page-header">
    <h1>Anggota</h1>
    <?php if (ONLY_ACCOUNT_ID === 0): ?><a href="<?= burl ?>/members/create" class="btn" data-variant="primary">Tambah anggota</a><?php endif; ?>
  </header>
  <ul class="card member-list" aria-label="Daftar akun">
    <?php foreach ($data['members'] as $member): ?>
      <li>
        <div><strong><?= htmlspecialchars($member['name']) ?></strong><br><?= htmlspecialchars($member['email']) ?></div>
        <?php if ($member['role'] === 'superadmin'): ?>
          <span>Superadmin</span>
        <?php else: ?>
          <div class="member-actions">
            <a class="btn" data-variant="outline" href="<?= burl ?>/members/edit/<?= (int) $member['id'] ?>" aria-label="Edit <?= htmlspecialchars($member['email']) ?>">Edit</a>
            <a class="btn" data-variant="ghost" href="<?= burl ?>/members/delete/<?= (int) $member['id'] ?>" aria-label="Hapus <?= htmlspecialchars($member['email']) ?>">Hapus</a>
          </div>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
    <?php if (!$data['members']): ?><li>Tidak ada anggota di halaman ini.</li><?php endif; ?>
  </ul>
  <?php if ($data['page'] > 1 || $data['more']): ?>
    <nav class="member-actions" aria-label="Halaman anggota">
      <?php if ($data['page'] > 1): ?><a href="?page=<?= $data['page']-1 ?>">Sebelumnya</a><?php endif; ?>
      <span>Halaman <?= $data['page'] ?></span>
      <?php if ($data['more']): ?><a href="?page=<?= $data['page']+1 ?>">Berikutnya</a><?php endif; ?>
    </nav>
  <?php endif; ?>
</section>
