function localOrigin(value) {
  const url = new URL(value);
  if (url.protocol !== 'http:' || !['localhost', '127.0.0.1'].includes(url.hostname)
      || url.pathname !== '/' || url.search || url.hash || url.username || url.password) {
    throw new Error('Masukkan alamat HTTP localhost atau 127.0.0.1 beserta port server.');
  }
  return url.origin;
}

async function request(origin, path, body, credential) {
  const options = {
    method: 'POST', body: JSON.stringify(body), headers: {'Content-Type': 'application/json'},
    credentials: 'omit', redirect: 'error', signal: AbortSignal.timeout(8000)
  };
  if (credential) options.headers.Authorization = 'Bearer ' + credential;
  const res = await fetch(origin + path, options);
  if (!res.ok) throw new Error('Server mengembalikan HTTP ' + res.status + '.');
  const data = await res.json();
  if (data.status === 'error') throw new Error(data.message || 'Permintaan ditolak.');
  return data;
}

async function startPopup() {
  const pair = document.querySelector('#pair');
  const connected = document.querySelector('#connected');
  const status = document.querySelector('#status');
  const capture = document.querySelector('#capture');
  const disconnect = document.querySelector('#disconnect');
  const stored = await chrome.storage.session.get('connection');
  let connection = stored.connection;
  const render = () => {
    pair.hidden = Boolean(connection);
    connected.hidden = !connection;
    if (!connection) return;
    const origin = localOrigin(connection.origin);
    document.querySelector('#server-label').textContent = origin;
    document.querySelector('#sessions').href = origin + '/panel/sessions';
  };
  const run = async (button, work) => {
    button.disabled = true;
    status.textContent = 'Memproses…';
    try { status.textContent = await work(); }
    catch (error) { status.textContent = error.message + ' Periksa server dan kode pairing jika diperlukan.'; }
    finally { button.disabled = false; }
  };
  pair.addEventListener('submit', event => {
    event.preventDefault();
    void run(event.submitter, async () => {
      const origin = localOrigin(document.querySelector('#server').value);
      const field = document.querySelector('#passcode');
      const {data} = await request(origin, '/api/auth', {passcode: field.value.trim()});
      if (!data?.token) throw new Error('Server tidak mengembalikan akses pairing.');
      connection = {origin, credential: data.token};
      await chrome.storage.session.set({connection});
      field.value = '';
      render();
      return 'Ekstensi terhubung.';
    });
  });
  capture.addEventListener('click', () => void run(capture, async () => {
    const {origin: savedOrigin, credential} = connection;
    const origin = localOrigin(savedOrigin);
    const {data} = await request(origin, '/api/capture', {fixture: 'sniper-community-demo'}, credential);
    if (!data?.session_id || data.results?.[0]?.status !== 'stored') {
      throw new Error('Contoh tidak tersimpan. Pastikan domain proyek sama dengan alamat server lokal.');
    }
    await request(origin, '/api/sessionEnd', {session_id: data.session_id}, credential);
    return 'Sesi disimpan. Buka daftar sesi untuk melihat hasil.';
  }));
  disconnect.addEventListener('click', () => void run(disconnect, async () => {
    await chrome.storage.session.remove('connection');
    connection = undefined;
    render();
    document.querySelector('#server').focus();
    return 'Ekstensi diputus dari server lokal.';
  }));
  render();
}

if (typeof module !== 'undefined') module.exports = {localOrigin};
else startPopup().catch(() => { document.querySelector('#status').textContent = 'Penyimpanan ekstensi tidak dapat dibuka.'; });
