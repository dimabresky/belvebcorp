function showSettings(arParams) {
    const editorName = 'JSettingsEditorObj' + arParams.propertyID;

    if (window[editorName]) {
        try {
            window[editorName].Close();
        } catch (e) {
        }
        window[editorName] = null;
    }

    window[editorName] = new BelvebLandingEditor(arParams, editorName);
}

function BelvebLandingEditor(arParams, editorName) {
    this.editorName = editorName;
    this.arParams = arParams;
    this.dialog = null;
    this.jsOptions = {};
    if (typeof arParams.data === 'string' && arParams.data !== '') {
        try {
            this.jsOptions = JSON.parse(arParams.data);
        } catch (e) {
            this.jsOptions = {};
        }
    } else if (arParams.data && typeof arParams.data === 'object') {
        this.jsOptions = arParams.data;
    }

    if (arParams.oInput) {
        arParams.oInput.style.display = 'none';
    }

    const button = arParams.oCont.appendChild(BX.create('input', {
        props: {
            type: 'button',
            value: this.jsOptions.LABEL || 'Настроить',
            className: 'adm-btn',
        },
    }));
    button.onclick = BX.delegate(this.open, this);
}

BelvebLandingEditor.prototype.Close = function () {
    const dialog = this.dialog;
    this.dialog = null;
    if (!dialog) {
        return;
    }
    try {
        dialog.Close();
    } catch (e) {
    }
    if (dialog.DIV && dialog.DIV.parentNode) {
        dialog.DIV.parentNode.removeChild(dialog.DIV);
    }
};

BelvebLandingEditor.prototype.open = function () {
    this.Close();

    let body = 'EDITOR_NAME=' + encodeURIComponent(this.editorName)
        + '&DATA=' + encodeURIComponent(this.arParams.oInput.value)
        + '&sessid=' + encodeURIComponent(BX.bitrix_sessid());
    if (this.jsOptions.USE_DATA) {
        body += '&DATA_SETTINGS=' + encodeURIComponent(this.jsOptions.USE_DATA);
    }

    BX.loadCSS('/bitrix/panel/main/popup.css');
    this.dialog = new BX.CDialog({
        content_url: '/local/components/belveb/landing/settings/settingForm.php',
        content_post: body,
        height: 500,
        resizable: true,
        width: 800,
    });
    this.dialog.Show();
    this.dialog.PARAMS.content_url = '';

    return false;
};

BelvebLandingEditor.prototype.saveData = function (strData) {
    this.arParams.oInput.value = strData;
    if (this.arParams.oInput.onchange) {
        this.arParams.oInput.onchange();
    }
    this.Close();
};

function belvebLandingOwn(field, selector) {
    const nodes = field.querySelectorAll(selector);
    for (let index = 0; index < nodes.length; index += 1) {
        if (nodes[index].closest('.belveb-field') === field) {
            return nodes[index];
        }
    }

    return null;
}

window.BelvebLandingForm = {
    encode(value) {
        const bytes = new TextEncoder().encode(value);
        let binary = '';
        for (let index = 0; index < bytes.length; index += 1) {
            binary += String.fromCharCode(bytes[index]);
        }

        return btoa(binary);
    },

    ownFields(scope) {
        const fields = [];
        const nodes = scope.querySelectorAll('.belveb-field');
        for (let index = 0; index < nodes.length; index += 1) {
            const field = nodes[index];
            const owner = field.parentElement.closest('.belveb-field, [data-item], #belveb-landing-root');
            if (owner === scope) {
                fields.push(field);
            }
        }

        return fields;
    },

    readControl(scope) {
        const box = scope.querySelector('input[type="checkbox"]');
        if (box) {
            return box.checked;
        }
        const field = scope.querySelector('textarea, input[type="text"]');

        return field ? field.value : '';
    },

    collect(scope) {
        const result = {};
        const fields = this.ownFields(scope);
        for (let index = 0; index < fields.length; index += 1) {
            const field = fields[index];
            const code = field.getAttribute('data-code');
            const multiple = field.getAttribute('data-multiple') === 'Y';
            const kind = field.getAttribute('data-kind');
            const list = belvebLandingOwn(field, '[data-list]');
            const items = list ? list.querySelectorAll(':scope > [data-item]') : [];
            if (kind === 'object') {
                if (!multiple) {
                    result[code] = items[0] ? this.collect(items[0]) : {};
                } else {
                    const rows = [];
                    for (let row = 0; row < items.length && row < 30; row += 1) {
                        rows.push(this.collect(items[row]));
                    }
                    result[code] = rows;
                }
            } else if (!multiple) {
                result[code] = this.readControl(field);
            } else {
                const values = [];
                for (let row = 0; row < items.length && row < 30; row += 1) {
                    values.push(this.readControl(items[row]));
                }
                result[code] = values;
            }
        }

        return result;
    },

    add(button) {
        const field = button.closest('.belveb-field');
        if (!field) {
            return false;
        }
        const proto = belvebLandingOwn(field, '[data-prototype]');
        const list = belvebLandingOwn(field, '[data-list]');
        const tabs = belvebLandingOwn(field, '[data-tabs]');
        const blank = proto ? proto.querySelector('[data-item]') : null;
        const tabBlank = proto ? proto.querySelector('[data-tab]') : null;
        const plus = tabs ? tabs.querySelector('[data-add]') : null;
        if (!blank || !tabBlank || !list || !tabs || !plus) {
            return false;
        }
        if (list.querySelectorAll(':scope > [data-item]').length >= 30) {
            return false;
        }
        const item = blank.cloneNode(true);
        const tab = tabBlank.cloneNode(true);
        tabs.appendChild(tab);
        list.appendChild(item);
        this.show(field, tab);

        return false;
    },

    tab(node) {
        const tab = node.closest('[data-tab]');
        const field = node.closest('.belveb-field');
        if (!tab || !field) {
            return false;
        }
        this.show(field, tab);

        return false;
    },

    show(field, tab) {
        const tabs = belvebLandingOwn(field, '[data-tabs]');
        const list = belvebLandingOwn(field, '[data-list]');
        if (!tabs || !list) {
            return;
        }
        const tabNodes = tabs.querySelectorAll(':scope > [data-tab]');
        const items = list.querySelectorAll(':scope > [data-item]');
        for (let index = 0; index < tabNodes.length; index += 1) {
            const on = tabNodes[index] === tab;
            tabNodes[index].classList.toggle('adm-detail-tab-active', on);
            if (items[index]) {
                items[index].style.display = on ? 'block' : 'none';
            }
        }
    },

    remove(node) {
        const field = node.closest('.belveb-field');
        if (!field) {
            return false;
        }
        const tabs = belvebLandingOwn(field, '[data-tabs]');
        const list = belvebLandingOwn(field, '[data-list]');
        if (!tabs || !list) {
            return false;
        }
        const tabNodes = Array.from(tabs.querySelectorAll(':scope > [data-tab]'));
        const items = Array.from(list.querySelectorAll(':scope > [data-item]'));
        let tab = node.closest('[data-tab]');
        let index = tab ? tabNodes.indexOf(tab) : -1;
        if (index < 0) {
            const item = node.closest('[data-item]');
            index = item ? items.indexOf(item) : -1;
            tab = index >= 0 ? tabNodes[index] : null;
        }
        if (index < 0 || !tab) {
            return false;
        }
        const next = tabNodes[index + 1] || tabNodes[index - 1] || null;
        if (items[index]) {
            items[index].remove();
        }
        tab.remove();
        if (next) {
            this.show(field, next);
        }

        return false;
    },

    label(input) {
        const item = input.closest('[data-item]');
        if (!item || !item.parentElement) {
            return false;
        }
        const field = item.parentElement.closest('.belveb-field');
        const list = field ? belvebLandingOwn(field, '[data-list]') : null;
        const tabs = field ? belvebLandingOwn(field, '[data-tabs]') : null;
        if (!list || !tabs) {
            return false;
        }
        const items = list.querySelectorAll(':scope > [data-item]');
        const tabNodes = tabs.querySelectorAll(':scope > [data-tab]');
        let index = -1;
        for (let row = 0; row < items.length; row += 1) {
            if (items[row] === item) {
                index = row;
            }
        }
        const slot = index >= 0 && tabNodes[index] ? tabNodes[index].querySelector('[data-tab-label]') : null;
        if (!slot) {
            return false;
        }
        const text = input.value.trim();
        slot.textContent = text === '' ? String(index + 1) : text.slice(0, 40);

        return false;
    },

    file(button) {
        const open = () => {
            const input = button.parentElement.querySelector('input[type="text"]');
            if (!input || typeof BXFileDialog === 'undefined' || typeof jsUtils === 'undefined' || typeof jsFloatDiv === 'undefined') {
                return;
            }
            window.belvebLandingSetFile = (name, path) => {
                input.value = path === '/' ? '/' + name : path + '/' + name;
            };
            if (window.oBXFileDialog && window.oBXFileDialog.bOpened) {
                try {
                    window.oBXFileDialog.Close();
                } catch (e) {
                    window.oBXFileDialog.bOpened = false;
                }
            }
            window.oBXFileDialog = new BXFileDialog();
            const site = button.getAttribute('data-site') || 's1';
            window.oBXFileDialog.Open({
                submitFuncName: 'belvebLandingSetFile',
                select: 'F',
                operation: 'O',
                showUploadTab: true,
                showAddToMenuTab: false,
                site: site,
                path: '/upload',
                lang: 'ru',
                fileFilter: '',
                allowAllFiles: true,
                saveConfig: true,
                sessid: button.getAttribute('data-sessid') || (window.BX && BX.bitrix_sessid ? BX.bitrix_sessid() : ''),
                checkChildren: true,
                genThumb: false,
                zIndex: 12000,
            }, {
                site: site,
                path: '/upload',
                view: 'list',
            });
        };
        const load = () => {
            if (typeof jsUtils === 'undefined' || typeof jsFloatDiv === 'undefined') {
                BX.loadScript('/bitrix/js/main/utils.js', () => {
                    BX.loadScript('/bitrix/js/main/file_dialog.js', open);
                });
                return;
            }
            if (typeof BXFileDialog === 'undefined') {
                BX.loadScript('/bitrix/js/main/file_dialog.js', open);
                return;
            }
            open();
        };
        load();

        return false;
    },

    saveFromPopup(editorName) {
        const editor = window[editorName];
        const root = document.getElementById('belveb-landing-root');
        return this.save(root, editor);
    },

    cancelFromPopup(editorName) {
        const editor = window[editorName];
        if (editor && typeof editor.Close === 'function') {
            editor.Close();
        }
        return false;
    },

    save(root, editor) {
        if (!root || !editor || typeof editor.saveData !== 'function') {
            return false;
        }
        editor.saveData(this.encode(JSON.stringify({data: {data: this.collect(root)}})));

        return false;
    },
};
