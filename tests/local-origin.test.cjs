const test = require('node:test');
const assert = require('node:assert/strict');
const { localOrigin } = require('../xyzsniper_extention/assets/js/popup.js');

test('only HTTP loopback origins are accepted', () => {
  assert.equal(localOrigin('http://127.0.0.1:8123/'), 'http://127.0.0.1:8123');
  assert.equal(localOrigin('http://localhost'), 'http://localhost');
  for (const value of [
    'https://example.invalid', 'http://localhost.example.invalid',
    'http://user@localhost', 'http://localhost/path', 'http://localhost/?token=demo'
  ]) assert.throws(() => localOrigin(value));
});
