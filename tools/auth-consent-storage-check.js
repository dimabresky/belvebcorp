// Assert-based self-check of /auth/ consent localStorage helpers.
// Run: node tools/auth-consent-storage-check.js
const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const storage = {};
const cookieJar = {};

const localStorage = {
    getItem(key) {
        return Object.prototype.hasOwnProperty.call(storage, key) ? storage[key] : null;
    },
    setItem(key, value) {
        storage[key] = String(value);
    },
    removeItem(key) {
        delete storage[key];
    },
};

const document = {
    get cookie() {
        return Object.keys(cookieJar)
            .map((name) => `${name}=${encodeURIComponent(cookieJar[name])}`)
            .join('; ');
    },
    set cookie(value) {
        const chunk = String(value).split(';')[0];
        const eq = chunk.indexOf('=');
        if (eq < 1) {
            return;
        }
        const name = chunk.slice(0, eq).trim();
        const raw = chunk.slice(eq + 1);
        cookieJar[name] = decodeURIComponent(raw);
    },
};

const BX = {
    namespace(name) {
        return name.split('.').reduce((node, part) => (node[part] = node[part] || {}), BX);
    },
};

const context = vm.createContext({
    window: {},
    globalThis: {},
    BX,
    document,
    localStorage,
    JSON,
    Object,
    Array,
    String,
    Number,
    Boolean,
    parseInt,
});
context.window = context;
context.globalThis = context;

vm.runInContext(
    fs.readFileSync(path.join(__dirname, '../templates/belvebcorp/js/auth-consent-storage.js'), 'utf8'),
    context,
    {filename: 'auth-consent-storage.js'},
);

const S = context.BelvebAuthConsentStorage;
const agreements = [{id: 3}, {id: 7}, {id: 9}];

assert.strictEqual(S.STORAGE_KEY, 'belveb_auth_consents');
assert.strictEqual(S.parseSaved('not-json'), null);
assert.strictEqual(S.parseSaved('[]'), null);

const payload = S.buildPayload(true, {3: true, 7: true, 9: true}, [3, 7, 9]);
assert.strictEqual(payload.v, 1);
assert.deepStrictEqual(payload.active, [3, 7, 9]);
assert.strictEqual(payload.master, true);
assert.strictEqual(payload['7'], true);

const checked = S.checkedMapFromSaved(payload, [3, 7, 9]);
assert.strictEqual(checked[3] && checked[7] && checked[9], true);
assert.strictEqual(S.masterFromSaved(payload, checked, [3, 7, 9]), true);

const partial = S.buildPayload(false, {3: true, 7: false, 9: false}, [3, 7, 9]);
assert.strictEqual(partial.master, false);
assert.strictEqual(partial['3'], true);
assert.strictEqual(partial['7'], undefined);
const partialChecked = S.checkedMapFromSaved(partial, [3, 7, 9]);
assert.strictEqual(S.masterFromSaved(partial, partialChecked, [3, 7, 9]), true);

const stale = Object.assign({}, partial, {active: [3, 7]});
storage[S.STORAGE_KEY] = JSON.stringify(stale);
const uiMixed = S.initialUiState(agreements);
assert.strictEqual(uiMixed.checked[3], true);
assert.strictEqual(uiMixed.checked[7], false);
assert.strictEqual(uiMixed.checked[9], false);

storage[S.LEGACY_STORAGE_KEY] = JSON.stringify(S.buildPayload(true, {3: true, 7: true, 9: true}, [3, 7, 9]));
delete storage[S.STORAGE_KEY];
const uiLegacy = S.initialUiState(agreements);
assert.strictEqual(uiLegacy.master, true);
assert.strictEqual(storage[S.LEGACY_STORAGE_KEY] == null, true);

delete storage[S.STORAGE_KEY];
storage[S.LEGACY_STORAGE_KEY] = JSON.stringify(
    S.buildPayload(true, {3: true, 7: true, 9: true}, [3, 7, 9]),
);
cookieJar[S.COOKIE_NAME] = JSON.stringify(
    S.buildPayload(false, {3: true, 7: false, 9: false}, [3, 7, 9]),
);
const uiCookieWins = S.initialUiState(agreements);
assert.strictEqual(uiCookieWins.checked[3], true);
assert.strictEqual(uiCookieWins.checked[7], false);
assert.strictEqual(uiCookieWins.checked[9], false);
assert.strictEqual(uiCookieWins.master, true);
assert.strictEqual(storage[S.LEGACY_STORAGE_KEY] == null, true);
const backfill = S.parseSaved(storage[S.STORAGE_KEY]);
assert.strictEqual(backfill['3'], true);
assert.strictEqual(backfill['7'], undefined);

delete storage[S.STORAGE_KEY];
delete cookieJar[S.COOKIE_NAME];
cookieJar[S.COOKIE_NAME] = JSON.stringify(S.buildPayload(true, {3: true}, [3, 7, 9]));
const uiCookie = S.initialUiState(agreements);
assert.strictEqual(uiCookie.checked[3], true);
assert.strictEqual(storage[S.STORAGE_KEY] !== null, true);

S.storeUiState(false, {3: false, 7: false, 9: false}, agreements);
const reread = S.parseSaved(storage[S.STORAGE_KEY]);
assert.strictEqual(reread.master, false);
assert.strictEqual(reread['3'], undefined);

S.syncFromConsents({
    items: [{id: 9}, {id: 3}],
    checked: [3, 9],
});
const synced = S.parseSaved(storage[S.STORAGE_KEY]);
assert.deepStrictEqual(synced.active, [3, 9]);
assert.strictEqual(synced['3'], true);
assert.strictEqual(synced['9'], true);
assert.strictEqual(synced['7'], undefined);
assert.strictEqual(synced.master, true);

delete storage[S.STORAGE_KEY];
storage[S.LEGACY_STORAGE_KEY] = JSON.stringify(
    S.buildPayload(true, {3: true, 7: true, 9: true}, [3, 7, 9]),
);
cookieJar[S.COOKIE_NAME] = '{"v":1,"active":[3,';
const uiLegacyBeatsBadCookie = S.initialUiState(agreements);
assert.strictEqual(uiLegacyBeatsBadCookie.master, true);
assert.strictEqual(uiLegacyBeatsBadCookie.checked[7], true);
assert.strictEqual(storage[S.LEGACY_STORAGE_KEY] == null, true);
assert.strictEqual(S.parseSaved(storage[S.STORAGE_KEY]) !== null, true);

delete storage[S.STORAGE_KEY];
delete storage[S.LEGACY_STORAGE_KEY];
cookieJar[S.COOKIE_NAME] = '{"truncated":';
assert.strictEqual(S.readRaw(), null);
assert.strictEqual(storage[S.STORAGE_KEY] == null, true);

storage[S.STORAGE_KEY] = '{not-valid-json';
cookieJar[S.COOKIE_NAME] = JSON.stringify(
    S.buildPayload(false, {3: true, 7: false, 9: false}, [3, 7, 9]),
);
const uiCookieRepairsStorage = S.initialUiState(agreements);
assert.strictEqual(uiCookieRepairsStorage.checked[3], true);
assert.strictEqual(uiCookieRepairsStorage.checked[7], false);
assert.strictEqual(S.parseSaved(storage[S.STORAGE_KEY]) !== null, true);
assert.strictEqual(S.parseSaved(storage[S.STORAGE_KEY])['3'], true);

const agreementsShort = [{id: 3}, {id: 7}];
assert.strictEqual(S.shouldLoadServerConsentUi(false, false), true);
assert.strictEqual(S.shouldLoadServerConsentUi(true, false), false);
assert.strictEqual(S.shouldLoadServerConsentUi(false, true), false);

const fromServer = S.checkedFromServerIds(agreementsShort, [7]);
assert.strictEqual(fromServer[3], false);
assert.strictEqual(fromServer[7], true);
assert.deepStrictEqual(S.serverConsentIds({ids: [7]}), [7]);
assert.deepStrictEqual(S.serverConsentIds({ids: []}), []);

storage[S.STORAGE_KEY] = JSON.stringify(S.buildPayload(true, {3: true, 7: true}, [3, 7]));
const uiStored = S.initialUiState(agreementsShort);
assert.strictEqual(uiStored.hasStoredState, true);
assert.strictEqual(uiStored.checked[3] && uiStored.checked[7], true);
assert.strictEqual(S.shouldLoadServerConsentUi(uiStored.hasStoredState, false), false);

delete storage[S.STORAGE_KEY];
delete cookieJar[S.COOKIE_NAME];
const uiClean = S.initialUiState(agreementsShort);
assert.strictEqual(uiClean.hasStoredState, false);

let ephemeral = S.checkedFromServerIds(agreementsShort, [7]);
ephemeral = S.checkedFromServerIds(agreementsShort, S.serverConsentIds({ids: []}));
assert.strictEqual(ephemeral[3], false);
assert.strictEqual(ephemeral[7], false);

console.log('auth-consent-storage-check: ok');