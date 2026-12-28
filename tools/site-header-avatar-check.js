// Smoke test for site-header-avatar.js (no DOM).
// Run: node tools/site-header-avatar-check.js

const fs = require('fs');
const path = require('path');
const vm = require('vm');

const scriptPath = path.join(__dirname, '../templates/belvebcorp/js/site-header-avatar.js');
const source = fs.readFileSync(scriptPath, 'utf8');

const root = {
  BX: {
    namespace(name) {
      const parts = name.split('.');
      let cur = root.BX;
      parts.forEach((part, index) => {
        if (index === 0 && part === 'BX') {
          return;
        }
        if (!cur[part]) {
          cur[part] = {};
        }
        cur = cur[part];
      });
    },
  },
};
vm.createContext(root);
vm.runInContext(source, root, {filename: 'site-header-avatar.js'});

const api = root.BelvebSiteHeaderAvatar;
if (!api || typeof api.apply !== 'function') {
    console.error('site-header-avatar-check: API missing');
    process.exit(1);
}

console.log('site-header-avatar-check: ok');