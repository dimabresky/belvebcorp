// DOM exercise for site-header-avatar.js (no jsdom).
// Run: node tools/site-header-avatar-check.js

const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

class Elem {
  constructor(tag) {
    this.tagName = tag.toUpperCase();
    this.className = '';
    this.classList = {
      contains: (c) => this.className.split(/\s+/).filter(Boolean).includes(c),
      remove: (c) => {
        this.className = this.className
          .split(/\s+/)
          .filter((x) => x && x !== c)
          .join(' ');
      },
    };
    this.attributes = {};
    this.children = [];
    this.textContent = '';
    this.src = '';
    this.alt = '';
    this.parentNode = null;
    this.onerror = null;
  }

  setAttribute(k, v) {
    this.attributes[k] = String(v);
  }

  getAttribute(k) {
    return Object.prototype.hasOwnProperty.call(this.attributes, k) ? this.attributes[k] : null;
  }

  removeAttribute(k) {
    delete this.attributes[k];
  }

  appendChild(child) {
    child.parentNode = this;
    this.children.push(child);
    return child;
  }

  insertBefore(child) {
    child.parentNode = this;
    this.children.unshift(child);
    return child;
  }

  remove() {
    if (!this.parentNode) {
      return;
    }
    this.parentNode.children = this.parentNode.children.filter((c) => c !== this);
    this.parentNode = null;
  }

  querySelector(sel) {
    if (sel === 'span[aria-hidden="true"]') {
      return this.children.find((c) => c.tagName === 'SPAN' && c.getAttribute('aria-hidden') === 'true') || null;
    }
    if (sel === 'img.belveb-avatar__mark') {
      return (
        this.children.find(
          (c) => c.tagName === 'IMG' && c.classList.contains('belveb-avatar__mark'),
        ) || null
      );
    }
    return null;
  }

  querySelectorAll(sel) {
    if (sel !== 'img') {
      return [];
    }
    return this.children.filter((c) => c.tagName === 'IMG');
  }
}

function buildFixture() {
  const link = new Elem('a');
  link.className = 'header-profile';
  link.setAttribute('data-avatar-default-icon', '/local/templates/belvebcorp/images/icon-user.svg');
  const avatar = new Elem('span');
  avatar.setAttribute('data-avatar', '');
  avatar.setAttribute('data-avatar-photo', '1');
  avatar.setAttribute('style', '--avatar-size:40px');
  const photo = new Elem('img');
  photo.src = 'https://example.test/photo.jpg';
  photo.alt = 'User Name';
  avatar.appendChild(photo);
  link.appendChild(avatar);
  return {link, avatar, photo};
}

const scriptPath = path.join(__dirname, '../templates/belvebcorp/js/site-header-avatar.js');
const source = fs.readFileSync(scriptPath, 'utf8');
const patchedSource = source.replace(
  /}\(typeof window !== 'undefined' \? window : globalThis\);/,
  '}(globalThis);',
);

function makeDocument(link, avatar) {
  return {
    querySelector(sel) {
      if (sel === '.header-profile [data-avatar]') {
        return avatar;
      }
      if (sel === '.header-profile[data-avatar-default-icon]') {
        return link;
      }
      return null;
    },
    createElement(tag) {
      return new Elem(tag);
    },
  };
}

function mountApi(document) {
  const sandbox = {
    document,
    belvebAvatarFallback: null,
    BX: {
      namespace(name) {
        const parts = name.split('.');
        let cur = sandbox.BX;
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
      message() {
        return '';
      },
    },
  };
  sandbox.globalThis = sandbox;
  vm.createContext(sandbox);
  vm.runInContext(patchedSource, sandbox, {filename: 'site-header-avatar.js'});
  return sandbox.BelvebSiteHeaderAvatar;
}

// --- photo -> initials ---
{
  const fixture = buildFixture();
  const api = mountApi(makeDocument(fixture.link, fixture.avatar));
  api.apply({
    photo: '',
    initials: 'РП',
    alt: 'Name',
    bg: '#fef3c7',
    text: '#b45309',
    color: 'amber',
  });
  assert.strictEqual(fixture.avatar.getAttribute('data-avatar-photo'), '0');
  assert.strictEqual(fixture.avatar.getAttribute('data-avatar-initials'), 'РП');
  assert.ok(!fixture.avatar.children.some((c) => c.tagName === 'IMG' && !c.classList.contains('belveb-avatar__mark')));
  const span = fixture.avatar.querySelector('span[aria-hidden="true"]');
  assert.ok(span);
  assert.strictEqual(span.textContent, 'РП');
  const style = fixture.avatar.getAttribute('style') || '';
  assert.ok(style.includes('background:#fef3c7'));
  assert.ok(style.includes('color:#b45309'));
  assert.ok(!style.includes('evil'));
}

// --- initials -> photo ---
{
  const fixture = buildFixture();
  fixture.avatar.children = [];
  fixture.avatar.setAttribute('data-avatar-photo', '0');
  const span = new Elem('span');
  span.setAttribute('aria-hidden', 'true');
  span.textContent = 'AB';
  fixture.avatar.appendChild(span);
  const api = mountApi(makeDocument(fixture.link, fixture.avatar));
  api.apply({
    photo: '/upload/main/1/photo.jpg',
    initials: 'AB',
    alt: 'Alt',
    bg: '#d1fae5',
    text: '#047857',
    color: 'emerald',
  });
  assert.strictEqual(fixture.avatar.getAttribute('data-avatar-photo'), '1');
  const imgs = fixture.avatar.children.filter((c) => c.tagName === 'IMG');
  assert.strictEqual(imgs.length, 1);
  assert.strictEqual(imgs[0].src, '/upload/main/1/photo.jpg');
  assert.ok(!fixture.avatar.querySelector('span[aria-hidden="true"]'));
}

// --- no photo, no initials -> default mark ---
{
  const fixture = buildFixture();
  fixture.avatar.children = [];
  fixture.avatar.setAttribute('data-avatar-photo', '0');
  const api = mountApi(makeDocument(fixture.link, fixture.avatar));
  api.apply({
    photo: '',
    initials: '',
    alt: 'X',
    bg: '#ffe4e6',
    text: '#be123c',
    color: 'rose',
  });
  const mark = fixture.avatar.querySelector('img.belveb-avatar__mark');
  assert.ok(mark);
  assert.strictEqual(mark.src, '/local/templates/belvebcorp/images/icon-user.svg');
}

// --- invalid bg/text ignored ---
{
  const fixture = buildFixture();
  fixture.avatar.children = [];
  const api = mountApi(makeDocument(fixture.link, fixture.avatar));
  api.apply({
    photo: '',
    initials: 'Z',
    alt: 'X',
    bg: 'red',
    text: 'url(javascript:alert(1))',
    color: 'amber',
  });
  const style = fixture.avatar.getAttribute('style') || '';
  assert.strictEqual(style, '--avatar-size:40px');
}

// --- blob URLs rejected for photo ---
{
  const fixture = buildFixture();
  const api = mountApi(makeDocument(fixture.link, fixture.avatar));
  api.apply({
    photo: 'blob:https://example.test/abc',
    initials: 'B',
    alt: 'X',
    bg: '#d1fae5',
    text: '#047857',
    color: 'emerald',
  });
  assert.strictEqual(fixture.avatar.getAttribute('data-avatar-photo'), '0');
  const photoImg = fixture.avatar.children.find(
    (c) => c.tagName === 'IMG' && !c.classList.contains('belveb-avatar__mark'),
  );
  assert.ok(!photoImg);
}

assert.ok(source.endsWith('\n'), 'site-header-avatar.js must end with a newline');

console.log('site-header-avatar-check: ok');