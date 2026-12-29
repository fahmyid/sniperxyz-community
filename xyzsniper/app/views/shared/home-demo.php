<figure class="home-demo" id="demo" aria-labelledby="demo-caption">
  <figcaption class="home-demo-header">
    <span id="demo-caption">Contoh sintetis</span>
    <button class="home-demo-replay" type="button" hidden>Putar ulang</button>
  </figcaption>
  <svg class="home-demo-map" viewBox="0 0 420 96" aria-hidden="true">
    <path class="home-demo-track" d="M60 48H360"/>
    <path class="home-demo-signal" d="M60 48H360" pathLength="100"/>
    <g class="home-demo-map-node">
      <rect x="31" y="22" width="58" height="52"/>
      <path d="M43 35h34v25H43z M43 42h34 M48 38.5h1 M53 38.5h1 M56 49l4 3-4 3 M64 55h5"/>
    </g>
    <g class="home-demo-map-node">
      <rect x="181" y="22" width="58" height="52"/>
      <path d="M201 60h20V39h-20z M199 55h-4V34h20v3 M206 46h10 M206 52h10"/>
    </g>
    <g class="home-demo-map-node">
      <rect x="331" y="22" width="58" height="52"/>
      <path d="M346 37h28v18h-16l-6 6v-6h-6z M353 45h14 M353 49h9"/>
    </g>
  </svg>
  <ol class="home-demo-steps">
    <li class="home-demo-step">
      <strong>Rekam contoh lokal</strong>
      <p>Hubungkan ekstensi ke server lokal, lalu rekam satu sesi contoh.</p>
      <dl class="home-demo-request">
        <div><dt>Endpoint · alamat tujuan</dt><dd><code>GET /demo/audit.json</code></dd></div>
        <div><dt>Payload · isi respons</dt><dd><code>{ "label": "Contoh B", "value": 8 }</code></dd></div>
      </dl>
    </li>
    <li class="home-demo-step">
      <strong>Buka riwayat rekaman</strong>
      <p>Lihat kapan data berubah dan buka detail tiap rekaman.</p>
      <dl class="home-demo-history">
        <div><dt>09.00</dt><dd>Contoh A · 3</dd></div>
        <div><dt>14.00</dt><dd>Contoh B · 8</dd></div>
      </dl>
    </li>
    <li class="home-demo-step">
      <strong>Tanyakan ke AI lewat MCP</strong>
      <p>Hubungkan aplikasi AI yang mendukung MCP untuk membaca riwayat ini.</p>
      <div class="home-demo-answer">
        <span>“Apa selisih nilai kedua contoh?”</span>
        <b>Selisih 5</b>
      </div>
    </li>
  </ol>
</figure>
<script>
  (() => {
    const demo = document.getElementById('demo');
    const replay = demo.querySelector('button');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const play = () => {
      if (reducedMotion.matches) return;
      demo.classList.remove('home-demo-playing');
      requestAnimationFrame(() => requestAnimationFrame(() => demo.classList.add('home-demo-playing')));
    };

    const syncMotion = () => { replay.hidden = reducedMotion.matches; };
    syncMotion();
    reducedMotion.addEventListener('change', syncMotion);
    replay.addEventListener('click', play);

    const observer = new IntersectionObserver(([entry]) => {
      if (!entry.isIntersecting) return;
      observer.disconnect();
      play();
    }, { threshold: .25 });
    observer.observe(demo);
  })();
</script>
