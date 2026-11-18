(function () {
    'use strict';

    var BACK_KEY = 'belveb.media.back';
    var AJAX_URL = '/bitrix/services/main/ajax.php';

    // 1 -> 0, 2..4 -> 1, 5.. -> 2: the index of the Russian plural form.
    function pluralIndex(count) {
        var rest = count % 100;
        var last = count % 10;
        if (rest >= 11 && rest <= 14) {
            return 2;
        }

        return last === 1 ? 0 : (last >= 2 && last <= 4 ? 1 : 2);
    }

    function storageGet(key) {
        try {
            return window.sessionStorage.getItem(key);
        } catch (error) {
            return null;
        }
    }

    function storageSet(key, value) {
        try {
            window.sessionStorage.setItem(key, value);
        } catch (error) {
            // Storage is optional: the selection then lives until the page is reloaded.
        }
    }

    function readCookie(name) {
        var match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));

        return match ? decodeURIComponent(match[1]) : null;
    }

    // A fresh random token for one download.
    function downloadToken() {
        var bytes = new Uint8Array(12);
        if (window.crypto && window.crypto.getRandomValues) {
            window.crypto.getRandomValues(bytes);
        } else {
            bytes = bytes.map(function () {
                return Math.floor(Math.random() * 256);
            });
        }

        return Array.from(bytes, function (byte) {
            return ('0' + byte.toString(16)).slice(-2);
        }).join('');
    }

    function formatBytes(bytes) {
        var units = [['GB', 1073741824], ['MB', 1048576], ['KB', 1024]];
        for (var i = 0; i < units.length; i++) {
            if (bytes >= units[i][1] || i === units.length - 1) {
                var value = Math.round(bytes / units[i][1] * 10) / 10;

                return String(value).replace('.', ',') + ' ' + BX.message('BELVEB_MEDIA_ALBUM_UNIT_' + units[i][0]);
            }
        }

        return '';
    }

    function pageFromUrl() {
        return Math.max(1, parseInt(new URLSearchParams(window.location.search).get('page'), 10) || 1);
    }

    BX.ready(function () {
        var dataNode = document.getElementById('media-album-data');
        if (!dataNode) {
            return;
        }
        var payload = JSON.parse(dataNode.textContent);
        var bitrixVue = BX.Vue3.BitrixVue;
        var selectionKey = 'belveb.media.selection.' + payload.elementId;

        // "Back" returns to the list or folder with its last filter, but only to the page the album belongs to.
        var back = document.getElementById('media-album-back');
        var remembered = storageGet(BACK_KEY);
        if (back && remembered && remembered.split('?')[0] === payload.backUrl) {
            back.setAttribute('href', remembered);
        }

        var stored = [];
        try {
            stored = JSON.parse(storageGet(selectionKey) || '[]');
        } catch (error) {
            stored = [];
        }

        var app = bitrixVue.createApp({
            template: '#media-album',
            data: function () {
                return {
                    status: 'ready',
                    photos: payload.view.photos,
                    page: payload.view.page,
                    pages: payload.view.pages,
                    total: payload.view.total,
                    selected: new Set(Array.isArray(stored) ? stored : []),
                    lastIndex: -1,
                    token: 0,
                    controller: null,
                    dlStatus: 'idle',
                    confirmOpen: false,
                    pending: null,
                    icons: {gallery: payload.iconGallery, cross: payload.iconCross},
                };
            },
            computed: {
                selectedCount: function () {
                    return this.selected.size;
                },
                selectedText: function () {
                    return this.text('BELVEB_MEDIA_ALBUM_SELECTED_PLURAL_' + pluralIndex(this.selected.size)).replace('#N#', String(this.selected.size));
                },
                canDownload: function () {
                    return this.total > 0 && this.dlStatus === 'idle';
                },
                downloadLabel: function () {
                    if (this.dlStatus !== 'idle') {
                        return this.text('BELVEB_MEDIA_ALBUM_DL_PREPARING');
                    }

                    return this.selected.size > 0
                        ? this.text('BELVEB_MEDIA_ALBUM_DL_SELECTED').replace('#N#', String(this.selected.size))
                        : this.text('BELVEB_MEDIA_ALBUM_DL_ALBUM');
                },
                pagerLabels: function () {
                    return {
                        nav: this.text('BELVEB_MEDIA_ALBUM_PAGER_NAV'),
                        prev: this.text('BELVEB_MEDIA_ALBUM_PAGER_PREV'),
                        next: this.text('BELVEB_MEDIA_ALBUM_PAGER_NEXT'),
                    };
                },
                pswpOptions: function () {
                    return {
                        loop: false,
                        returnFocus: true,
                        closeTitle: this.text('BELVEB_MEDIA_ALBUM_PSWP_CLOSE'),
                        zoomTitle: this.text('BELVEB_MEDIA_ALBUM_PSWP_ZOOM'),
                        arrowPrevTitle: this.text('BELVEB_MEDIA_ALBUM_PSWP_PREV'),
                        arrowNextTitle: this.text('BELVEB_MEDIA_ALBUM_PSWP_NEXT'),
                        errorMsg: this.text('BELVEB_MEDIA_ALBUM_PSWP_ERROR'),
                        indexIndicatorSep: ' / ',
                    };
                },
            },
            mounted: function () {
                window.addEventListener('popstate', this.onPopState);
            },
            beforeUnmount: function () {
                window.removeEventListener('popstate', this.onPopState);
            },
            methods: {
                text: function (key) {
                    return BX.message(key) || '';
                },
                // Number of the photo in the album, for the checkbox label.
                photoNumber: function (index) {
                    return (this.page - 1) * payload.pageSize + index + 1;
                },
                saveSelection: function () {
                    storageSet(selectionKey, JSON.stringify(Array.from(this.selected)));
                },
                clearSelection: function () {
                    this.selected.clear();
                    this.lastIndex = -1;
                    this.saveSelection();
                },
                // A click on the checkbox only marks the photo: it never opens the viewer.
                toggle: function (photo, index, event) {
                    var checked = event.target.checked;
                    var ids = [photo.id];
                    if (event.shiftKey && this.lastIndex >= 0 && this.lastIndex < this.photos.length) {
                        var from = Math.min(this.lastIndex, index);
                        var to = Math.max(this.lastIndex, index);
                        ids = this.photos.slice(from, to + 1).map(function (item) {
                            return item.id;
                        });
                    }
                    var added = ids.filter(function (id) {
                        return checked && !this.selected.has(id);
                    }, this).length;
                    if (added > 0 && this.selected.size + added > payload.maxSelect) {
                        event.target.checked = false;
                        BX.BelvebToast.show('error', this.text('BELVEB_MEDIA_ALBUM_LIMIT').replace('#N#', String(payload.maxSelect)));

                        return;
                    }
                    ids.forEach(function (id) {
                        if (checked) {
                            this.selected.add(id);
                        } else {
                            this.selected.delete(id);
                        }
                    }, this);
                    this.lastIndex = index;
                    this.saveSelection();
                },
                load: function (page, push) {
                    var self = this;
                    var token = ++this.token;
                    if (this.controller) {
                        this.controller.abort();
                    }
                    var controller = typeof AbortController === 'function' ? new AbortController() : null;
                    this.controller = controller;
                    this.status = 'loading';
                    this.lastIndex = -1;
                    BX.ajax.runComponentAction(payload.component, 'page', {
                        mode: 'class',
                        signedParameters: payload.signed,
                        data: {elementId: payload.elementId, page: page},
                        signal: controller ? controller.signal : undefined,
                    }).then(function (response) {
                        if (token !== self.token) {
                            return;
                        }
                        var data = response.data;
                        if (!data || !Array.isArray(data.photos)) {
                            self.status = 'error';

                            return;
                        }
                        self.photos = data.photos;
                        self.page = data.page;
                        self.pages = data.pages;
                        self.total = data.total;
                        self.status = 'ready';
                        if (push) {
                            window.history.pushState({}, '', window.location.pathname + (data.page > 1 ? '?page=' + data.page : ''));
                        }
                    }, function () {
                        if (token === self.token) {
                            self.status = 'error';
                        }
                    });
                },
                goPage: function (page) {
                    this.load(page, true);
                    var root = document.getElementById('media-album-root');
                    if (root) {
                        root.scrollIntoView({behavior: 'smooth', block: 'start'});
                    }
                },
                reload: function () {
                    this.load(this.page, false);
                },
                onPopState: function () {
                    this.load(pageFromUrl(), false);
                },
                // The archive of the selection, or of the whole album when nothing is marked.
                // archiveInfo checks the request first; a big album asks the user in a dialog.
                download: function () {
                    if (this.dlStatus !== 'idle') {
                        return;
                    }
                    var self = this;
                    var request = this.selected.size > 0 ? {ids: Array.from(this.selected).join(',')} : {all: 'Y'};
                    this.dlStatus = 'checking';
                    BX.ajax.runComponentAction(payload.component, 'archiveInfo', {
                        mode: 'class',
                        signedParameters: payload.signed,
                        data: Object.assign({elementId: payload.elementId}, request),
                    }).then(function (response) {
                        var info = response.data;
                        if (info && info.confirm && BX.BelvebModal) {
                            self.pending = {request: request, info: info};
                            self.confirmOpen = true;
                            self.dlStatus = 'idle';

                            return;
                        }
                        self.startDownload(request, info || {});
                    }, function (response) {
                        self.dlStatus = 'idle';
                        self.fail(response && response.errors && response.errors[0] ? response.errors[0].message : '');
                    });
                },
                confirmDownload: function () {
                    if (this.pending && this.dlStatus === 'idle') {
                        this.startDownload(this.pending.request, this.pending.info);
                    }
                },
                closeConfirm: function () {
                    if (this.dlStatus === 'downloading') {
                        return;
                    }
                    this.confirmOpen = false;
                    this.pending = null;
                },
                fail: function (message) {
                    BX.BelvebToast.show('error', message || this.text('BELVEB_MEDIA_ALBUM_DL_ERROR'));
                },
                // The browser gets the archive through a hidden form posted into a hidden frame, so the page stays.
                // The server sets the cookie with our token in the response headers: that is how we know it began.
                startDownload: function (request, info) {
                    var self = this;
                    var token = downloadToken();
                    var name = 'media-album-dl-' + token;
                    var frame = document.createElement('iframe');
                    frame.name = name;
                    frame.hidden = true;
                    document.body.appendChild(frame);

                    var form = document.createElement('form');
                    form.method = 'post';
                    form.target = name;
                    form.hidden = true;
                    form.action = AJAX_URL + '?' + new URLSearchParams({mode: 'class', c: payload.component, action: 'archive'}).toString();
                    var fields = Object.assign({
                        sessid: BX.bitrix_sessid(),
                        signedParameters: payload.signed,
                        elementId: String(payload.elementId),
                        token: token,
                    }, request);
                    Object.keys(fields).forEach(function (key) {
                        var input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = key;
                        input.value = fields[key];
                        form.appendChild(input);
                    });

                    var timer = null;
                    var finish = function (ok, message) {
                        window.clearInterval(timer);
                        frame.onload = null;
                        document.cookie = payload.cookie + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
                        self.dlStatus = 'idle';
                        self.confirmOpen = false;
                        self.pending = null;
                        if (ok) {
                            BX.BelvebToast.show('success', self.startedText(info));
                        } else {
                            self.fail(message);
                        }
                    };
                    // A download from the frame never fires load. A page does: that is the error of the server.
                    frame.onload = function () {
                        var message = '';
                        try {
                            if (frame.contentWindow.location.href === 'about:blank') {
                                return;
                            }
                            var answer = JSON.parse(frame.contentDocument.body.textContent);
                            message = answer.errors && answer.errors[0] ? answer.errors[0].message : '';
                        } catch (error) {
                            message = '';
                        }
                        finish(false, message);
                    };
                    var waited = 0;
                    timer = window.setInterval(function () {
                        waited += 500;
                        if (readCookie(payload.cookie) === token) {
                            finish(true);
                        } else if (waited >= 60000) {
                            finish(false, self.text('BELVEB_MEDIA_ALBUM_DL_FAILED'));
                        }
                    }, 500);

                    this.dlStatus = 'downloading';
                    document.body.appendChild(form);
                    form.submit();
                    form.remove();
                },
                startedText: function (info) {
                    var count = info.count || 0;

                    return this.text('BELVEB_MEDIA_ALBUM_DL_STARTED_PLURAL_' + pluralIndex(count))
                        .replace('#N#', String(count))
                        .replace('#SIZE#', formatBytes(info.bytes || 0));
                },
                // The original of a photo of the opened page; sessid is read at the moment of use.
                fileUrl: function (id) {
                    var query = new URLSearchParams({
                        mode: 'class',
                        c: payload.component,
                        action: 'file',
                        signedParameters: payload.signed,
                        elementId: String(payload.elementId),
                        id: String(id),
                        sessid: BX.bitrix_sessid(),
                    });

                    return AJAX_URL + '?' + query.toString();
                },
                // The "download original" button of the viewer, see PhotoSwipe "Adding UI elements".
                onRegister: function (lightbox) {
                    var self = this;
                    lightbox.on('uiRegister', function () {
                        lightbox.pswp.ui.registerElement({
                            name: 'download',
                            order: 8,
                            isButton: true,
                            tagName: 'a',
                            title: self.text('BELVEB_MEDIA_ALBUM_PSWP_DOWNLOAD'),
                            html: {
                                isCustomSVG: true,
                                inner: '<path d="M20.5 14.3 17.1 18V10h-2.2v7.9l-3.4-3.6L10 16l6 6.1 6-6.1ZM23 23H9v2h14Z" id="pswp__icn-download"/>',
                                outlineID: 'pswp__icn-download',
                            },
                            onInit: function (el, pswp) {
                                el.setAttribute('download', '');
                                var update = function () {
                                    el.href = self.fileUrl(pswp.currSlide.data.element.dataset.photoId);
                                };
                                pswp.on('change', update);
                            },
                            onClick: function (event, el, pswp) {
                                el.href = self.fileUrl(pswp.currSlide.data.element.dataset.photoId);
                            },
                        });
                    });
                },
            },
        });
        Object.keys(bitrixVue.components).forEach(function (name) {
            app.component(name, bitrixVue.getMutableComponent(name));
        });
        // The dialog library comes first, so that the dialog tag exists in the app. Without it the page still works.
        var start = function () {
            if (BX.BelvebModal) {
                BX.BelvebModal.install(app);
            }
            app.mount('#media-album-root');
        };
        if (BX.BelvebModal) {
            start();
        } else {
            BX.load([payload.modalJs], start, document, start);
        }
    });
}());
