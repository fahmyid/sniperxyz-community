
<section class="panel-main" aria-label="Konten endpoint">
  <div class="panel-page-header">
    <div>
      <h1 style="margin: 0;">Kelola Payload</h1>
      <p style="margin-top: 4px;">Pantau dan analisis data payload yang masuk ke endpoint ini.</p>
    </div>
  </div>

  <?php if (!empty($data['active_project'])): ?>
    <article class="card" style="padding: 0; overflow: hidden; gap: 0 !important;">
      <header class="dashboard-card-header" style="padding: 16px 24px; margin-bottom: 0;">
        <div>
          <h2>Daftar Payload</h2>
          <p>Dari endpoint : <code style="font-size: 0.85rem;"><?= htmlspecialchars(rtrim($data['active_project']['domain'] ?? '', '/') . ($data['endpoint']['path'] ?? '')) ?></code></p>
        </div>
      </header>
      <section style="padding-inline: 0;">
        <div class="table-container">
          <style>
            .table-endpoints th:first-child, .table-endpoints td:first-child { padding-left: 24px; }
            .table-endpoints th:last-child, .table-endpoints td:last-child { padding-right: 24px; }
          </style>
          <table class="table w-full table-endpoints">
            <thead>
              <tr style="background-color: var(--color-muted);">
                <th>Status Kode</th>
                <th>Metode</th>
                <th>User Agent</th>
                <th>Referer</th>
                <th>Screenshot</th>
                <th>Ditangkap Pada</th>
                <th style="width: 120px; text-align: right;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php 
              if (empty($data['payloads'])):
              ?>
                <tr><td colspan="8" style="text-align:center; padding: 32px 0; color: var(--color-muted-foreground);">Belum ada payload untuk endpoint ini.</td></tr>
              <?php
              else:
              $method_badges = ['GET' => 'outline', 'POST' => 'primary', 'PUT' => 'secondary', 'DELETE' => 'destructive', 'PATCH' => 'secondary', 'OPTIONS' => 'outline'];
              
              foreach ($data['payloads'] as $p): 
                $status = (int)$p['status_code'];
                
                // Menentukan warna badge status code
                $badge = 'outline';
                $badgeTone = '';
                if ($status >= 200 && $status < 300) {
                  // Berhasil (Hijau)
                  $badge = 'primary';
                  $badgeTone = 'status-badge-success';
                } elseif ($status >= 300 && $status < 400) {
                  // Redirect
                  $badge = 'secondary';
                } elseif ($status >= 400 && $status < 500) {
                  // Client Error (Orange/Red)
                  $badge = 'destructive';
                  $badgeTone = 'status-badge-warning';
                } elseif ($status >= 500) {
                  // Server Error (Merah)
                  $badge = 'destructive';
                }
                
                $method = strtoupper($p['http_method'] ?? 'GET');
                $method_badge = $method_badges[$method] ?? 'outline';
                
                $referer = $p['referer'] ?? '-';
                
                $ua = '-';
                if (!empty($p['request_header'])) {
                    $headers = json_decode($p['request_header'], true);
                    if ($headers) {
                        // Cari kunci user-agent case insensitive
                        foreach ($headers as $k => $v) {
                            if (strtolower($k) === 'user-agent') {
                                $ua = $v;
                                break;
                            }
                        }
                    }
                }
                
                // Screenshot URL
                $screenshot_url = !empty($p['screenshot']) ? burl . '/' . $p['screenshot'] : null;
                
                $ua_short = strlen($ua) > 20 ? substr($ua, 0, 20) . '...' : $ua;
                $ref_short = strlen($referer) > 20 ? substr($referer, 0, 20) . '...' : $referer;
                
                $date = date('d M Y H:i', strtotime($p['created_at']));
              ?>
              <tr>
                <td>
                  <span class="badge <?= $badgeTone ?>" data-variant="<?= $badge ?>" style="font-size: 0.7rem; min-width: 40px; justify-content: center;"><?= $status ?></span>
                </td>
                <td>
                  <span class="badge" data-variant="<?= $method_badge ?>" style="font-size: 0.7rem; min-width: 50px; justify-content: center;"><?= $method ?></span>
                </td>
                <td><span title="<?= htmlspecialchars($ua) ?>"><?= htmlspecialchars($ua_short) ?></span></td>
                <td><span title="<?= htmlspecialchars($referer) ?>"><?= htmlspecialchars($ref_short) ?></span></td>
                <td>
                  <?php if ($screenshot_url): ?>
                    <button type="button" class="btn" data-variant="ghost" aria-label="Buka screenshot rekaman" onclick="document.getElementById('screenshotImageModal').src=<?= htmlspecialchars(json_encode($screenshot_url), ENT_QUOTES, 'UTF-8') ?>; document.getElementById('screenshotModal').showModal();">
                      <img src="<?= htmlspecialchars($screenshot_url, ENT_QUOTES, 'UTF-8') ?>" alt="" style="width: 40px; height: 40px; object-fit: cover; border-radius: 6px;">
                    </button>
                  <?php else: ?>
                    <span style="color: var(--color-muted-foreground); font-size: 0.85rem; font-style: italic;">Tidak Ada</span>
                  <?php endif; ?>
                </td>
                <td><?= $date ?></td>
                <td style="text-align: right;">
                  <button type="button" class="btn" data-variant="primary" data-size="sm" data-id="<?= (int) $p['id'] ?>" data-meta="<?= htmlspecialchars("HTTP Method: $method
Referer: $referer
User-Agent: $ua") ?>" onclick="showResponseModal(this)">Lihat Response</button>
                </td>
              </tr>
              <?php 
              endforeach; 
              endif;
              ?>
            </tbody>
          </table>
        </div>
      </section>
      <?php
        $page = $data['page'] ?? 1;
        $limit = $data['limit'] ?? 25;
        $total = $data['total'] ?? 0;
        $totalPages = max(1, ceil($total / $limit));
        $start = ($page - 1) * $limit + 1;
        $end = min($page * $limit, $total);
        if ($total == 0) { $start = 0; $end = 0; }
      ?>
      <footer class="table-footer">
        <div style="display: flex; align-items: center; gap: 12px; font-size: 0.875rem; color: var(--color-muted-foreground);">
          <div style="display: flex; align-items: center; gap: 8px;">
            <span>Baris per halaman:</span>
            <select class="input" style="padding: 4px 24px 4px 8px; font-size: 0.875rem; width: auto; height: 32px; min-height: 32px;" onchange="window.location.href='?page=1&limit='+this.value">
              <option value="5" <?= $limit == 5 ? 'selected' : '' ?>>5</option>
              <option value="10" <?= $limit == 10 ? 'selected' : '' ?>>10</option>
              <option value="25" <?= $limit == 25 ? 'selected' : '' ?>>25</option>
              <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50</option>
            </select>
          </div>
          <span>Menampilkan <?= $start ?>-<?= $end ?> dari <?= $total ?></span>
        </div>
        <div style="display: flex; gap: 8px;">
          <a href="<?= $page > 1 ? '?page='.($page-1).'&limit='.$limit : '#' ?>" class="btn" data-variant="outline" data-size="sm" <?= $page <= 1 ? 'style="pointer-events:none;opacity:0.5;" tabindex="-1"' : '' ?>>Sebelumnya</a>
          <a href="<?= $page < $totalPages ? '?page='.($page+1).'&limit='.$limit : '#' ?>" class="btn" data-variant="outline" data-size="sm" <?= $page >= $totalPages ? 'style="pointer-events:none;opacity:0.5;" tabindex="-1"' : '' ?>>Selanjutnya</a>
        </div>
      </footer>
    </article>
  <?php else: ?>
  <section class="empty" style="margin-top: 40px; padding: 60px 20px; text-align: center;">
    <div class="empty-icon" style="margin: 0 auto 16px; width: 64px; height: 64px; background: color-mix(in srgb, var(--color-foreground) 8%, transparent); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
      <span class="material-symbols-outlined" style="font-size: 32px; opacity: 0.5;">folder_off</span>
    </div>
    <h2 style="margin-bottom: 8px;">Tidak ada proyek aktif</h2>
    <p style="opacity: 0.7; max-width: 400px; margin: 0 auto 24px;">Silakan pilih proyek yang ada melalui menu di sudut kanan atas untuk memulai.</p>
  </section>
  <?php endif; ?>

  <dialog id="screenshotModal" class="dialog" aria-label="Screenshot rekaman" onclick="if (event.target === this) this.close()">
    <div style="max-width: 800px; width: 100%; padding: 0; overflow: hidden; background: transparent; box-shadow: none;">
      <div style="position: relative;">
        <button type="button" class="btn" data-variant="ghost" data-size="icon-sm" style="position: absolute; top: 16px; right: 16px; background: rgba(0,0,0,0.5); color: white; border-radius: 50%;" aria-label="Tutup" onclick="this.closest('dialog').close()">
          <span class="material-symbols-outlined">close</span>
        </button>
        <img id="screenshotImageModal" src="" alt="Screenshot" style="width: 100%; height: auto; display: block; border-radius: 8px; box-shadow: var(--shadow-lg);">
      </div>
    </div>
  </dialog>

  <dialog id="responseModal" class="dialog" aria-labelledby="responseModalTitle" aria-describedby="responseModalDesc" onclick="if (event.target === this) this.close()">
    <div style="max-width: 768px; width: 100%;">
      <header>
        <h2 id="responseModalTitle">Detail Response Payload</h2>
        <p id="responseModalDesc">Dari endpoint : <code style="font-size: 0.85rem;"><?= htmlspecialchars(rtrim($data['active_project']['domain'] ?? '', '/') . ($data['endpoint']['path'] ?? '')) ?></code></p>
      </header>
      <section style="height: 60vh; min-height: 400px; padding-top: 0; display: flex; flex-direction: column; overflow: hidden;">
        <div style="display: flex; gap: 24px; border-bottom: 1px solid var(--color-border); margin-bottom: 16px; padding-top: 16px; flex-shrink: 0; overflow-x: auto;">
          <button type="button" class="tab-btn active" style="white-space: nowrap; background: none; border: none; padding: 0 0 8px 0; border-bottom: 2px solid var(--color-primary); color: var(--color-foreground); font-weight: 500; cursor: pointer; font-size: 0.875rem;" onclick="switchTab(this, 'tabReqBody')">Request Body</button>
          <button type="button" class="tab-btn" style="white-space: nowrap; background: none; border: none; padding: 0 0 8px 0; border-bottom: 2px solid transparent; color: var(--color-muted-foreground); font-weight: 500; cursor: pointer; font-size: 0.875rem;" onclick="switchTab(this, 'tabQueryParam')">Query Parameter</button>
          <button type="button" class="tab-btn" style="white-space: nowrap; background: none; border: none; padding: 0 0 8px 0; border-bottom: 2px solid transparent; color: var(--color-muted-foreground); font-weight: 500; cursor: pointer; font-size: 0.875rem;" onclick="switchTab(this, 'tabResBody')">Response Body</button>
          <button type="button" class="tab-btn" style="white-space: nowrap; background: none; border: none; padding: 0 0 8px 0; border-bottom: 2px solid transparent; color: var(--color-muted-foreground); font-weight: 500; cursor: pointer; font-size: 0.875rem;" onclick="switchTab(this, 'tabResHeader')">Response Header</button>
          <button type="button" class="tab-btn" style="white-space: nowrap; background: none; border: none; padding: 0 0 8px 0; border-bottom: 2px solid transparent; color: var(--color-muted-foreground); font-weight: 500; cursor: pointer; font-size: 0.875rem;" onclick="switchTab(this, 'tabMeta')">Metadata</button>
        </div>
        
        <div id="tabReqBody" class="tab-pane" style="display: flex; flex-direction: column; flex-grow: 1; overflow: hidden; padding-bottom: 16px;">
          <div style="background-color: var(--color-background); border: 1px solid var(--color-border); border-radius: 8px; padding: 16px; flex-grow: 1; overflow: auto;">
            <pre style="margin: 0; font-family: monospace; font-size: 0.85rem; color: var(--color-foreground); white-space: pre-wrap; word-wrap: break-word;"><code id="modalReqBody"></code></pre>
          </div>
        </div>
        
        <div id="tabQueryParam" class="tab-pane" style="display: none; flex-direction: column; flex-grow: 1; overflow: hidden; padding-bottom: 16px;">
          <div style="background-color: var(--color-background); border: 1px solid var(--color-border); border-radius: 8px; padding: 16px; flex-grow: 1; overflow: auto;">
            <pre style="margin: 0; font-family: monospace; font-size: 0.85rem; color: var(--color-foreground); white-space: pre-wrap; word-wrap: break-word;"><code id="modalQueryParam"></code></pre>
          </div>
        </div>

        <div id="tabResBody" class="tab-pane" style="display: none; flex-direction: column; flex-grow: 1; overflow: hidden; padding-bottom: 16px;">
          <div style="background-color: var(--color-background); border: 1px solid var(--color-border); border-radius: 8px; padding: 16px; flex-grow: 1; overflow: auto;">
            <pre style="margin: 0; font-family: monospace; font-size: 0.85rem; color: var(--color-foreground); white-space: pre-wrap; word-wrap: break-word;"><code id="modalResBody"></code></pre>
          </div>
        </div>

        <div id="tabResHeader" class="tab-pane" style="display: none; flex-direction: column; flex-grow: 1; overflow: hidden; padding-bottom: 16px;">
          <div style="background-color: var(--color-background); border: 1px solid var(--color-border); border-radius: 8px; padding: 16px; flex-grow: 1; overflow: auto;">
            <pre style="margin: 0; font-family: monospace; font-size: 0.85rem; color: var(--color-foreground); white-space: pre-wrap; word-wrap: break-word;"><code id="modalResHeader"></code></pre>
          </div>
        </div>

        <div id="tabMeta" class="tab-pane" style="display: none; flex-direction: column; flex-grow: 1; overflow: hidden; padding-bottom: 16px;">
          <div style="background-color: var(--color-background); border: 1px solid var(--color-border); border-radius: 8px; padding: 16px; flex-grow: 1; overflow: auto;">
            <pre style="margin: 0; font-family: monospace; font-size: 0.85rem; color: var(--color-foreground); white-space: pre-wrap; word-wrap: break-word;"><code id="modalMeta"></code></pre>
          </div>
        </div>
      </section>
      <button type="button" class="btn" data-variant="ghost" data-size="icon-sm" aria-label="Tutup" onclick="this.closest('dialog').close()">
        <span class="material-symbols-outlined">close</span>
      </button>
    </div>
  </dialog>
</section>

<script>
  function switchTab(btnElement, targetId) {
    // Reset all buttons
    const buttons = btnElement.parentElement.querySelectorAll('.tab-btn');
    buttons.forEach(btn => {
      btn.classList.remove('active');
      btn.style.borderColor = 'transparent';
      btn.style.color = 'var(--color-muted-foreground)';
    });
    
    // Set active button
    btnElement.classList.add('active');
    btnElement.style.borderColor = 'var(--color-primary)';
    btnElement.style.color = 'var(--color-foreground)';
    
    // Hide all panes
    const panes = document.querySelectorAll('.tab-pane');
    panes.forEach(pane => pane.style.display = 'none');
    
    // Show target pane
    document.getElementById(targetId).style.display = 'flex';
  }

  let openPayload = 0;
  async function showResponseModal(button) {
    const formatJSON = (str) => {
        try {
            if (!str) return 'Kosong / Tidak Ada';
            return JSON.stringify(JSON.parse(str), null, 2);
        } catch(e) {
            return str;
        }
    };
    const fields = { modalReqBody: 'request_body', modalQueryParam: 'query_params', modalResBody: 'response_body', modalResHeader: 'response_header' };
    const fill = value => { for (const [id, key] of Object.entries(fields)) document.getElementById(id).textContent = value(key); };
    const current = ++openPayload;

    fill(() => 'Memuat…');
    document.getElementById('modalMeta').textContent = button.dataset.meta;
    document.getElementById('responseModal').showModal();
    try {
      const response = await fetch('<?= burl; ?>/panel/payload_body/' + button.dataset.id);
      if (!response.ok) throw new Error('HTTP ' + response.status);
      const data = await response.json();
      if (current === openPayload) fill(key => formatJSON(data[key]));
    } catch (_) {
      if (current === openPayload) fill(() => 'Gagal memuat isi. Tutup lalu buka lagi.');
    }
  }
</script>
