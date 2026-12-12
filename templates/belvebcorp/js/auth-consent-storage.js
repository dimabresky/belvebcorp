(function (root) {
    'use strict';

    var STORAGE_KEY = 'belveb_auth_consents';
    var COOKIE_NAME = 'belveb_auth_consents';
    var LEGACY_STORAGE_KEY = 'belveb.auth.consents';
    var COOKIE_MAX_AGE = 31536000;
    var FORMAT_VERSION = 1;

    function idKey(id) {
        return String(id);
    }

    function activeIdsFromAgreements(agreements) {
        var ids = [];
        if (!Array.isArray(agreements)) {
            return ids;
        }
        agreements.forEach(function (item) {
            var id = Number(item && item.id);
            if (Number.isFinite(id) && id > 0) {
                ids.push(id);
            }
        });
        ids.sort(function (a, b) {
            return a - b;
        });
        return ids;
    }

    function activeIdsFromItems(items) {
        var ids = [];
        if (!Array.isArray(items)) {
            return ids;
        }
        items.forEach(function (item) {
            var id = Number(item && item.id);
            if (Number.isFinite(id) && id > 0) {
                ids.push(id);
            }
        });
        ids.sort(function (a, b) {
            return a - b;
        });
        return ids;
    }

    function sameIdList(left, right) {
        if (!Array.isArray(left) || !Array.isArray(right) || left.length !== right.length) {
            return false;
        }
        for (var i = 0; i < left.length; i += 1) {
            if (Number(left[i]) !== Number(right[i])) {
                return false;
            }
        }
        return true;
    }

    function readCookie(name) {
        var prefix = name + '=';
        var parts = document.cookie.split(';');
        for (var i = 0; i < parts.length; i += 1) {
            var chunk = parts[i].replace(/^\s+/, '');
            if (chunk.indexOf(prefix) === 0) {
                var raw = chunk.substring(prefix.length);
                try {
                    return decodeURIComponent(raw);
                } catch (error) {
                    return raw;
                }
            }
        }
        return null;
    }

    function writeCookie(name, value) {
        document.cookie = name + '=' + encodeURIComponent(value)
            + '; path=/; max-age=' + String(COOKIE_MAX_AGE)
            + '; samesite=lax';
    }

    function parseSaved(raw) {
        if (raw === null || raw === '') {
            return null;
        }
        try {
            var saved = JSON.parse(raw);
            if (!saved || typeof saved !== 'object' || Array.isArray(saved)) {
                return null;
            }
            return saved;
        } catch (error) {
            return null;
        }
    }

    function isChecked(saved, id) {
        if (!saved) {
            return false;
        }
        return saved[id] === true || saved[idKey(id)] === true || saved[String(id)] === true;
    }

    function buildPayload(master, checkedById, activeIds) {
        var payload = {
            v: FORMAT_VERSION,
            active: activeIds.slice(),
            master: master === true,
        };
        activeIds.forEach(function (id) {
            if (checkedById[id] === true) {
                payload[idKey(id)] = true;
            }
        });
        return payload;
    }

    function checkedMapFromSaved(saved, activeIds) {
        var checked = {};
        activeIds.forEach(function (id) {
            checked[id] = isChecked(saved, id);
        });
        return checked;
    }

    function masterFromSaved(saved, checked, activeIds) {
        if (saved.master === true || saved.gate === true) {
            return true;
        }
        if (saved.master === false || saved.gate === false) {
            return false;
        }
        if (activeIds.length === 0) {
            return false;
        }
        return activeIds.every(function (id) {
            return checked[id] === true;
        });
    }

    function migrateLegacyStorage() {
        var legacy = null;
        try {
            legacy = localStorage.getItem(LEGACY_STORAGE_KEY);
        } catch (error) {
            return;
        }
        if (legacy === null) {
            return;
        }
        try {
            var current = localStorage.getItem(STORAGE_KEY);
            var fromCookie = readCookie(COOKIE_NAME);
            var hasValidCurrent = current !== null && current !== '' && parseSaved(current) !== null;
            var hasValidCookie = fromCookie !== null && fromCookie !== '' && parseSaved(fromCookie) !== null;
            if (!hasValidCurrent && !hasValidCookie && parseSaved(legacy) !== null) {
                localStorage.setItem(STORAGE_KEY, legacy);
            }
            localStorage.removeItem(LEGACY_STORAGE_KEY);
        } catch (error) {
            return;
        }
    }

    function readRaw() {
        migrateLegacyStorage();
        var fromStorage = null;
        try {
            fromStorage = localStorage.getItem(STORAGE_KEY);
        } catch (error) {
            fromStorage = null;
        }
        if (fromStorage !== null && fromStorage !== '' && parseSaved(fromStorage) !== null) {
            return fromStorage;
        }
        var fromCookie = readCookie(COOKIE_NAME);
        if (fromCookie !== null && fromCookie !== '' && parseSaved(fromCookie) !== null) {
            try {
                localStorage.setItem(STORAGE_KEY, fromCookie);
            } catch (error) {
                return fromCookie;
            }
            return fromCookie;
        }
        return null;
    }

    function write(rawJson) {
        try {
            localStorage.setItem(STORAGE_KEY, rawJson);
        } catch (error) {
            /* keep cookie path */
        }
        try {
            writeCookie(COOKIE_NAME, rawJson);
        } catch (error) {
            return;
        }
    }

    function initialUiState(agreements) {
        var activeIds = activeIdsFromAgreements(agreements);
        var checked = {};
        activeIds.forEach(function (id) {
            checked[id] = false;
        });
        var master = false;
        var hasStoredState = false;
        var saved = parseSaved(readRaw());
        if (saved !== null) {
            hasStoredState = true;
            var savedActive = Array.isArray(saved.active)
                ? saved.active.map(function (id) {
                    return Number(id);
                }).filter(function (id) {
                    return Number.isFinite(id) && id > 0;
                }).sort(function (a, b) {
                    return a - b;
                })
                : null;
            if (savedActive !== null && !sameIdList(savedActive, activeIds)) {
                activeIds.forEach(function (id) {
                    if (savedActive.indexOf(id) !== -1) {
                        checked[id] = isChecked(saved, id);
                    }
                });
            } else {
                checked = checkedMapFromSaved(saved, activeIds);
            }
            master = masterFromSaved(saved, checked, activeIds);
        }
        return {
            checked: checked,
            master: master,
            hasStoredState: hasStoredState,
        };
    }

    function storeUiState(master, checked, agreements) {
        var activeIds = activeIdsFromAgreements(agreements);
        var checkedById = {};
        activeIds.forEach(function (id) {
            checkedById[id] = checked[id] === true;
        });
        var payload = buildPayload(master, checkedById, activeIds);
        write(JSON.stringify(payload));
    }

    function consentIdsMatch(list, id) {
        var target = Number(id);
        if (!Number.isFinite(target)) {
            return false;
        }
        if (!Array.isArray(list)) {
            return false;
        }
        return list.some(function (item) {
            return Number(item) === target;
        });
    }

    function checkedFromServerIds(agreements, ids) {
        var checked = {};
        if (!Array.isArray(agreements)) {
            return checked;
        }
        agreements.forEach(function (item) {
            checked[item.id] = consentIdsMatch(ids, item.id);
        });
        return checked;
    }

    function shouldLoadServerConsentUi(hasStoredState, userTouched) {
        return hasStoredState !== true && userTouched !== true;
    }

    function serverConsentIds(data) {
        if (!data || typeof data !== 'object' || !Array.isArray(data.ids)) {
            return [];
        }
        return data.ids;
    }

    function syncFromConsents(consents) {
        var items = consents && Array.isArray(consents.items) ? consents.items : [];
        var activeIds = activeIdsFromItems(items);
        var checkedSrc = consents && consents.checked ? consents.checked : [];
        var checkedById = {};
        activeIds.forEach(function (id) {
            checkedById[id] = false;
        });
        if (Array.isArray(checkedSrc)) {
            checkedSrc.forEach(function (id) {
                var num = Number(id);
                if (Number.isFinite(num) && num > 0) {
                    checkedById[num] = true;
                }
            });
        } else if (checkedSrc && typeof checkedSrc === 'object') {
            Object.keys(checkedSrc).forEach(function (key) {
                var num = Number(key);
                if (checkedSrc[key] === true && Number.isFinite(num) && num > 0) {
                    checkedById[num] = true;
                }
            });
        }
        var allOn = activeIds.length > 0 && activeIds.every(function (id) {
            return checkedById[id] === true;
        });
        write(JSON.stringify(buildPayload(allOn, checkedById, activeIds)));
    }

    var api = {
        STORAGE_KEY: STORAGE_KEY,
        COOKIE_NAME: COOKIE_NAME,
        LEGACY_STORAGE_KEY: LEGACY_STORAGE_KEY,
        FORMAT_VERSION: FORMAT_VERSION,
        idKey: idKey,
        activeIdsFromAgreements: activeIdsFromAgreements,
        parseSaved: parseSaved,
        isChecked: isChecked,
        buildPayload: buildPayload,
        checkedMapFromSaved: checkedMapFromSaved,
        masterFromSaved: masterFromSaved,
        initialUiState: initialUiState,
        storeUiState: storeUiState,
        syncFromConsents: syncFromConsents,
        consentIdsMatch: consentIdsMatch,
        checkedFromServerIds: checkedFromServerIds,
        shouldLoadServerConsentUi: shouldLoadServerConsentUi,
        serverConsentIds: serverConsentIds,
        readRaw: readRaw,
        write: write,
    };

    if (root.BX && root.BX.namespace) {
        root.BX.namespace('Belveb.AuthConsentStorage');
        Object.assign(root.BX.Belveb.AuthConsentStorage, api);
    }
    root.BelvebAuthConsentStorage = api;
}(typeof window !== 'undefined' ? window : globalThis));