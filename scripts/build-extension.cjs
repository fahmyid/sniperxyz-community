const {execFileSync} = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');

const root = path.resolve(__dirname, '..');
const source = path.join(root, 'xyzsniper_extention');
const dist = path.join(root, 'dist');
const files = [
  'manifest.json', 'index.html', 'assets/css/community.css',
  'assets/images/icon.png', 'assets/js/popup.js'
];
const manifest = JSON.parse(fs.readFileSync(path.join(source, 'manifest.json')));
const allowedFields = ['manifest_version', 'name', 'version', 'version_name', 'minimum_chrome_version', 'description', 'action', 'icons', 'permissions', 'host_permissions'];
if (manifest.manifest_version !== 3 || Object.keys(manifest).some(key => !allowedFields.includes(key))
  || JSON.stringify(manifest.permissions) !== '["storage"]'
  || JSON.stringify(manifest.host_permissions) !== '["http://127.0.0.1/*","http://localhost/*"]'
  || manifest.action?.default_popup !== 'index.html' || manifest.action?.default_icon !== 'assets/images/icon.png'
  || JSON.stringify(manifest.icons) !== '{"128":"assets/images/icon.png"}') {
  throw new Error('Manifest is outside the community extension allowlist.');
}
fs.mkdirSync(dist, {recursive: true});
const staging = fs.mkdtempSync(path.join(dist, '.bundle-'));
const zipTimestamp = new Date('2000-01-01T00:00:00Z');
try {
  for (const file of files) {
    if (!fs.lstatSync(path.join(source, file)).isFile()) throw new Error('Invalid package file: ' + file);
    fs.mkdirSync(path.dirname(path.join(staging, file)), {recursive: true});
    const target = path.join(staging, file);
    fs.copyFileSync(path.join(source, file), target);
    fs.utimesSync(target, zipTimestamp, zipTimestamp);
  }
  execFileSync('zip', ['-q', '-X', 'extension.zip', ...files], {cwd: staging, env: {...process.env, TZ: 'UTC'}});
  fs.renameSync(path.join(staging, 'extension.zip'), path.join(dist, 'xyz-sniper-community.zip'));
  console.log('dist/xyz-sniper-community.zip');
} finally {
  fs.rmSync(staging, {recursive: true, force: true});
}
