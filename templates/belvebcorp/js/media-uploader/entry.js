import Sortable from 'sortablejs';
import { call } from './api.js';
import { uploadAll } from './chunk-uploader.js';
import template from './app.html';

function bytes(value) {
    if (value < 1024) {
        return value + ' Б';
    }
    var units = ['КБ', 'МБ', 'ГБ', 'ТБ'];
    var number = value / 1024;
    var unit = units[0];
    for (var i = 0; i < units.length; i++) {
        unit = units[i];
        if (number < 1024 || i === units.length - 1) {
            break;
        }
        number /= 1024;
    }
    return String(Math.round(number * 10) / 10).replace('.', ',') + ' ' + unit;
}

function fillTemplate(template, number) {
    return String(template || '').replace(/\{n(?::(\d+))?\}/g, function (_, width) {
        var value = String(number);
        var size = Number(width || 0);
        if (size > 1) {
            while (value.length < size) {
                value = '0' + value;
            }
        }
        return value;
    });
}

function fill(template, map) {
    return String(template || '').replace(/#([A-Z]+)#/g, function (_, key) {
        return map[key] === undefined ? '' : map[key];
    });
}

BX.namespace('BelvebMediaUploader');

BX.BelvebMediaUploader.open = function () {
    var root = document.getElementById('belveb-media-uploader');
    if (!root || !BX.Vue3 || !BX.Vue3.BitrixVue || !BX.SidePanel || root.dataset.mounted === '1') {
        return;
    }
    var config = JSON.parse(root.dataset.config || '{}');
    root.dataset.mounted = '1';
    var host = document.createElement('div');
    var slider = null;
    var vm = null;
    var startedAt = 0;
    var sentAtStart = 0;

    var app = BX.Vue3.BitrixVue.createApp({
        template: template,
        data: function () {
            return {
                messages: config.messages || {},
                limits: config.limits || {},
                album: { id: config.elementId, name: '', counts: { photos: 0, bytes: 0 } },
                job: null,
                items: [],
                total: 0,
                offset: 0,
                loading: false,
                listDone: false,
                report: [],
                showReport: false,
                busy: false,
                uploading: false,
                processing: false,
                paused: false,
                loaded: 0,
                expected: 0,
                speed: 0,
                selected: [],
                anchor: -1,
                templateOpen: false,
                templateText: 'Сабантуй-{n:3}',
                templateStart: 1,
                sortable: null,
                alert: '',
                bar: null,
            };
        },
        computed: {
            summary: function () {
                return this.album.counts.photos + ' фото • ' + bytes(this.album.counts.bytes || 0);
            },
            progressText: function () {
                if (this.uploading) {
                    var left = this.speed > 0 ? Math.ceil((this.expected - this.loaded) / this.speed / 60) : 0;
                    return fill(this.messages.uploading, {
                        DONE: bytes(this.loaded),
                        TOTAL: bytes(this.expected),
                    }) + (left > 0 ? ' · ' + fill(this.messages.left, { MIN: left }) : '');
                }
                if (this.job && (this.processing || this.paused)) {
                    return fill(this.messages.processed, { DONE: this.job.done, TOTAL: this.job.total });
                }
                return '';
            },
            progress: function () {
                if (this.uploading && this.expected > 0) {
                    return { visible: true, value: Math.round((this.loaded / this.expected) * 100) };
                }
                if (this.job && (this.processing || this.paused) && this.job.total > 0) {
                    return { visible: true, value: Math.round((this.job.done / this.job.total) * 100) };
                }
                return { visible: false, value: 0 };
            },
            templatePreview: function () {
                var names = [];
                var start = Number(this.templateStart) || 1;
                for (var i = 0; i < 3; i++) {
                    names.push(fillTemplate(this.templateText, start + i));
                }
                return names;
            },
        },
        watch: {
            progress: function () {
                this.syncBar();
            },
            progressText: function () {
                this.syncBar();
            },
        },
        mounted: function () {
            var self = this;
            if (BX.UI && BX.UI.ProgressBar && this.$refs.progress) {
                this.bar = new BX.UI.ProgressBar({
                    maxValue: 100,
                    value: 0,
                    statusType: BX.UI.ProgressBar.Status.PERCENT,
                    size: BX.UI.ProgressBar.Size.MEDIUM,
                });
                this.bar.renderTo(this.$refs.progress);
            }
            this.start();
            this.observer = new IntersectionObserver(function (entries) {
                if (entries[0] && entries[0].isIntersecting) {
                    self.loadMore();
                }
            });
            this.$nextTick(function () {
                if (self.$refs.sentinel) {
                    self.observer.observe(self.$refs.sentinel);
                }
                if (self.$refs.grid) {
                    self.sortable = Sortable.create(self.$refs.grid, {
                        animation: 150,
                        draggable: '.tile',
                        filter: 'input, button, label',
                        preventOnFilter: false,
                        scroll: true,
                        bubbleScroll: true,
                        onEnd: function (event) {
                            self.onSort(event);
                        },
                    });
                }
                var dialog = self.$el.querySelector('[role="dialog"]') || self.$el;
                if (dialog && dialog.focus) {
                    dialog.setAttribute('tabindex', '-1');
                    dialog.focus();
                }
            });
            this.onLeave = function (event) {
                if (!self.uploading) {
                    return;
                }
                event.preventDefault();
                event.returnValue = '';
            };
            window.addEventListener('beforeunload', this.onLeave);
        },
        beforeUnmount: function () {
            window.removeEventListener('beforeunload', this.onLeave);
            if (this.observer) {
                this.observer.disconnect();
            }
            if (this.sortable) {
                this.sortable.destroy();
                this.sortable = null;
            }
        },
        methods: {
            syncBar: function () {
                if (!this.bar) {
                    return;
                }
                this.bar.setTextBefore(this.progressText);
                this.bar.update(this.progress.value);
            },
            ask: function (text, ok, cancel) {
                return new Promise(function (resolve) {
                    BX.UI.Dialogs.MessageBox.confirm(
                        text,
                        '',
                        function (box) {
                            box.close();
                            resolve(true);
                        },
                        ok || '',
                        function (box) {
                            box.close();
                            resolve(false);
                        },
                        cancel || ''
                    );
                });
            },
            fail: function (error) {
                this.alert = this.errorText(error);
            },
            notify: function (text) {
                if (BX.UI && BX.UI.Notification && BX.UI.Notification.Center) {
                    BX.UI.Notification.Center.notify({ content: text });
                }
            },
            errorText: function (error) {
                var item = error && error.errors && error.errors[0];
                return item && item.message ? item.message : this.messages.network;
            },
            request: async function (action, data) {
                var last;
                for (var attempt = 0; attempt < 10; attempt++) {
                    try {
                        return await call(config.componentName, config.signedParameters, action, data);
                    } catch (error) {
                        last = error;
                        var code = error && error.errors && error.errors[0] && error.errors[0].code;
                        if (code !== 'busy' || attempt === 9) {
                            throw error;
                        }
                        await new Promise(function (resolve) {
                            setTimeout(resolve, 2000);
                        });
                    }
                }
                throw last;
            },
            start: async function () {
                try {
                    await this.reload();
                } catch (error) {
                    this.fail(error);
                }
                await this.loadMore();
            },
            reload: async function () {
                var state = await this.request('state', {});
                this.album = state.album;
                this.job = state.job;
                this.report = state.report || [];
                if (this.job && (this.job.phase === 'extract' || this.job.phase === 'process')) {
                    var ask = fill(this.messages.continueAsk, { DONE: this.job.done, TOTAL: this.job.total });
                    if (await this.ask(ask)) {
                        this.resume();
                    } else {
                        this.paused = true;
                    }
                } else if (this.job && this.job.phase === 'upload') {
                    this.notify(this.messages.resumeFile);
                }
            },
            loadMore: async function () {
                if (this.loading || this.listDone) {
                    return;
                }
                this.loading = true;
                try {
                    var page = await this.request('list', { offset: this.offset, limit: 60 });
                    var rows = page.items || [];
                    this.total = page.total;
                    this.items = this.items.concat(rows);
                    this.offset += rows.length;
                    if (rows.length === 0 || this.items.length >= this.total) {
                        this.listDone = true;
                    }
                } catch (error) {
                    this.fail(error);
                    this.listDone = true;
                } finally {
                    this.loading = false;
                }
            },
            pick: function (kind) {
                var input = kind === 'zip' ? this.$refs.zip : this.$refs.files;
                if (input) {
                    input.click();
                }
            },
            onPick: function (kind, event) {
                this.take(kind, Array.prototype.slice.call(event.target.files || []));
                event.target.value = '';
            },
            onDrop: async function (event) {
                var files = [];
                var items = event.dataTransfer && event.dataTransfer.items;
                if (items && items.length && items[0].webkitGetAsEntry) {
                    var pending = [];
                    for (var i = 0; i < items.length; i++) {
                        var entry = items[i].webkitGetAsEntry && items[i].webkitGetAsEntry();
                        if (entry) {
                            pending.push(this.readEntry(entry));
                        }
                    }
                    var groups = await Promise.all(pending);
                    groups.forEach(function (group) {
                        files = files.concat(group);
                    });
                } else if (event.dataTransfer) {
                    files = Array.prototype.slice.call(event.dataTransfer.files || []);
                }
                var zip = files.filter(function (file) {
                    return /\.zip$/i.test(file.name);
                });
                this.take(zip.length === 1 && files.length === 1 ? 'zip' : 'files', zip.length === 1 && files.length === 1 ? zip : files);
            },
            readEntry: function (entry) {
                return new Promise(function (resolve) {
                    if (entry.isFile) {
                        entry.file(function (file) {
                            resolve([file]);
                        });
                        return;
                    }
                    if (!entry.isDirectory) {
                        resolve([]);
                        return;
                    }
                    var reader = entry.createReader();
                    var all = [];
                    var read = function () {
                        reader.readEntries(function (entries) {
                            if (!entries.length) {
                                resolve(all);
                                return;
                            }
                            var nested = [];
                            entries.forEach(function (child) {
                                nested.push(this.readEntry(child));
                            }, this);
                            Promise.all(nested).then(function (groups) {
                                groups.forEach(function (group) {
                                    all = all.concat(group);
                                });
                                read();
                            });
                        }.bind(this));
                    }.bind(this);
                    read();
                }.bind(this));
            },
            take: async function (kind, files) {
                var accepted = [];
                var rejected = [];
                var exts = this.limits.photoExt || [];
                files.forEach(function (file) {
                    var ext = (file.name.split('.').pop() || '').toLowerCase();
                    var zip = ext === 'zip';
                    if (kind === 'zip' && !zip) {
                        rejected.push({ name: file.name, reason: 'type' });
                        return;
                    }
                    if (kind === 'files' && exts.indexOf(ext) === -1) {
                        rejected.push({ name: file.name, reason: 'type' });
                        return;
                    }
                    if (file.size > (kind === 'files' ? this.limits.maxPhotoBytes : this.limits.maxUploadBytes)) {
                        rejected.push({ name: file.name, reason: 'size' });
                        return;
                    }
                    accepted.push(file);
                }, this);
                this.report = this.report.concat(rejected);
                if (!accepted.length) {
                    this.showReport = rejected.length > 0;
                    return;
                }
                if (this.job && (this.job.phase === 'extract' || this.job.phase === 'process')) {
                    this.notify(this.messages.wait);
                    return;
                }
                if (this.job && this.job.phase === 'upload') {
                    var same = this.matchUploads(accepted);
                    if (!same) {
                        if (await this.ask(this.messages.otherFile)) {
                            await this.request('cancel', { jobId: this.job.id, rollback: '1' });
                            this.job = null;
                        } else {
                            return;
                        }
                    } else {
                        await this.send(accepted, same);
                        return;
                    }
                }
                try {
                    this.busy = true;
                    var started = await this.request('startUpload', {
                        kind: kind,
                        takeover: '0',
                        files: accepted.map(function (file) {
                            return {
                                name: file.name,
                                size: file.size,
                                type: file.type,
                                lastModified: file.lastModified,
                            };
                        }),
                    });
                    this.job = started.job;
                    await this.send(accepted, this.matchUploads(accepted));
                } catch (error) {
                    var code = error && error.errors && error.errors[0] && error.errors[0].code;
                    if (code === 'takeover' && (await this.ask(this.errorText(error), this.messages.takeover))) {
                        var again = await this.request('startUpload', {
                            kind: kind,
                            takeover: '1',
                            files: accepted.map(function (file) {
                                return { name: file.name, size: file.size, type: file.type, lastModified: file.lastModified };
                            }),
                        });
                        this.job = again.job;
                        await this.send(accepted, this.matchUploads(accepted));
                        return;
                    }
                    this.fail(error);
                } finally {
                    this.busy = false;
                }
            },
            matchUploads: function (files) {
                if (!this.job) {
                    return null;
                }
                var pairs = [];
                for (var i = 0; i < files.length; i++) {
                    var file = files[i];
                    var upload = (this.job.uploads || []).find(function (item) {
                        return item.name === file.name && item.size === file.size;
                    });
                    if (!upload) {
                        return null;
                    }
                    pairs.push({ file: file, upload: upload });
                }
                return pairs;
            },
            send: async function (files, pairs) {
                if (!pairs) {
                    return;
                }
                this.uploading = true;
                this.expected = pairs.reduce(function (sum, pair) {
                    return sum + pair.file.size;
                }, 0);
                this.loaded = pairs.reduce(function (sum, pair) {
                    return sum + (pair.upload.received || 0);
                }, 0);
                startedAt = Date.now();
                sentAtStart = this.loaded;
                var self = this;
                try {
                    await uploadAll({
                        kind: this.job.kind,
                        component: config.componentName,
                        signed: config.signedParameters,
                        jobId: this.job.id,
                        chunkBytes: this.limits.chunkBytes,
                        parallel: this.limits.parallel || 1,
                        pairs: pairs,
                        stopped: function () {
                            return !self.uploading;
                        },
                        onBytes: function (id, value) {
                            var known = 0;
                            pairs.forEach(function (pair) {
                                known += pair.upload.id === id ? value : (pair.upload.received || 0);
                            });
                            self.loaded = known;
                            var seconds = (Date.now() - startedAt) / 1000;
                            self.speed = seconds > 0 ? (self.loaded - sentAtStart) / seconds : 0;
                        },
                    });
                    var finished = await this.request('finishUpload', { jobId: this.job.id });
                    this.job = finished.job;
                    this.uploading = false;
                    await this.resume();
                } catch (error) {
                    this.uploading = false;
                    this.paused = true;
                    this.fail(error);
                }
            },
            resume: async function () {
                if (!this.job) {
                    return;
                }
                this.paused = false;
                this.processing = true;
                try {
                    while (this.job && (this.job.phase === 'extract' || this.job.phase === 'process') && !this.paused) {
                        var step = await this.request('process', { jobId: this.job.id });
                        this.job = step.job;
                        (step.added || []).forEach(function (item) {
                            if (item) {
                                this.items.unshift(item);
                                this.total += 1;
                            }
                        }, this);
                        this.report = this.report.concat(step.skipped || []);
                        if (this.job && this.job.phase === 'done') {
                            var fresh = await this.request('state', {});
                            this.album = fresh.album;
                        }
                    }
                } catch (error) {
                    this.fail(error);
                } finally {
                    this.processing = false;
                }
            },
            cancel: async function () {
                if (!this.job) {
                    return;
                }
                var keep = await this.ask('Оставить уже добавленные ' + (this.job.done || 0) + ' файлов?', 'Оставить', 'Удалить');
                this.uploading = false;
                this.paused = true;
                var result = await this.request('cancel', { jobId: this.job.id, rollback: keep ? '0' : '1' });
                this.job = result.job;
                if (!keep) {
                    this.items = [];
                    this.offset = 0;
                    this.total = 0;
                    await this.loadMore();
                }
            },
            askClose: function () {
                if (slider) {
                    slider.close();
                }
            },
            resetList: async function () {
                this.items = [];
                this.offset = 0;
                this.total = 0;
                this.selected = [];
                this.listDone = false;
                await this.loadMore();
            },
            toggle: function (item, index, event) {
                // No preventDefault: it makes the browser undo the check after Vue has rendered it.
                if (event.shiftKey && this.anchor >= 0) {
                    event.target.checked = true;
                    var from = Math.min(this.anchor, index);
                    var to = Math.max(this.anchor, index);
                    var next = this.selected.slice();
                    for (var i = from; i <= to; i++) {
                        if (next.indexOf(this.items[i].id) < 0) {
                            next.push(this.items[i].id);
                        }
                    }
                    this.selected = next;
                    return;
                }
                this.anchor = index;
                var pos = this.selected.indexOf(item.id);
                if (pos >= 0) {
                    this.selected.splice(pos, 1);
                } else {
                    this.selected.push(item.id);
                }
            },
            selectLoaded: function () {
                this.selected = this.items.map(function (item) {
                    return item.id;
                });
            },
            saveTitle: async function (item, event) {
                var next = event.target.value.trim();
                if (next === '' || next === item.title) {
                    event.target.value = item.title;
                    return;
                }
                try {
                    var result = await this.request('rename', { id: item.id, title: next });
                    item.title = result.item.title;
                } catch (error) {
                    event.target.value = item.title;
                    this.fail(error);
                }
            },
            revertTitle: function (item, event) {
                event.target.value = item.title;
                event.target.blur();
            },
            removeOne: async function (item) {
                if (!(await this.ask(this.messages.deleteAsk))) {
                    return;
                }
                var result = await this.request('delete', { ids: [item.id] });
                this.album.counts = result.counts;
                await this.resetList();
            },
            removeSelected: async function () {
                if (!this.selected.length || !(await this.ask(this.messages.deleteAsk))) {
                    return;
                }
                var ids = this.selected.slice();
                var counts = this.album.counts;
                try {
                    while (ids.length) {
                        var result = await this.request('delete', { ids: ids.splice(0, 500) });
                        counts = result.counts;
                    }
                } catch (error) {
                    this.fail(error);
                }
                this.album.counts = counts;
                await this.resetList();
            },
            removeAll: async function () {
                if (!(await this.ask(this.messages.deleteAll + '?'))) {
                    return;
                }
                var left = 1;
                try {
                    while (left > 0) {
                        var result = await this.request('deleteAll', {});
                        var removed = Number(result.deleted || 0);
                        left = Number(result.left || 0);
                        if (removed < 1) {
                            break;
                        }
                    }
                } catch (error) {
                    this.fail(error);
                }
                var fresh = await this.request('state', {});
                this.album = fresh.album;
                await this.resetList();
            },
            replaceItems: function (items) {
                var self = this;
                items.forEach(function (next) {
                    var index = self.items.findIndex(function (row) {
                        return row.id === next.id;
                    });
                    if (index >= 0) {
                        self.items.splice(index, 1, next);
                    }
                });
            },
            retryOne: async function (item) {
                var result = await this.request('retry', { ids: [item.id] });
                this.replaceItems(result.items || []);
                var fresh = await this.request('state', {});
                this.album = fresh.album;
            },
            retrySelected: async function () {
                var ids = this.items.filter(function (item) {
                    return item.status === 'error' && this.selected.indexOf(item.id) >= 0;
                }, this).map(function (item) {
                    return item.id;
                });
                if (!ids.length) {
                    return;
                }
                var result = await this.request('retry', { ids: ids });
                this.replaceItems(result.items || []);
                var fresh = await this.request('state', {});
                this.album = fresh.album;
            },
            onSort: async function (event) {
                if (event.oldIndex === event.newIndex || !this.items[event.oldIndex]) {
                    return;
                }
                var parent = event.from;
                if (parent && event.item) {
                    parent.insertBefore(event.item, parent.children[event.oldIndex] || null);
                }
                var moved = this.items.splice(event.oldIndex, 1)[0];
                this.items.splice(event.newIndex, 0, moved);
                var before = this.items[event.newIndex - 1];
                var after = this.items[event.newIndex + 1];
                try {
                    var result;
                    if (!after && this.listDone) {
                        result = await this.request('move', { id: moved.id, place: 'end' });
                    } else {
                        result = await this.request('move', {
                            id: moved.id,
                            beforeId: before ? before.id : 0,
                            afterId: after ? after.id : 0,
                        });
                    }
                    if (result.renumbered) {
                        await this.resetList();
                    } else if (result.item) {
                        moved.sort = result.item.sort;
                    }
                } catch (error) {
                    this.fail(error);
                    await this.resetList();
                }
            },
            movePlace: async function (item, place) {
                item.menu = false;
                await this.request('move', { id: item.id, place: place });
                await this.resetList();
            },
            moveToPosition: async function (item) {
                item.menu = false;
                var raw = window.prompt(this.messages.positionAsk, '1');
                if (raw === null) {
                    return;
                }
                var position = parseInt(raw, 10);
                if (!position || position < 1) {
                    return;
                }
                await this.request('move', { id: item.id, position: position });
                await this.resetList();
            },
            sortBy: async function (by) {
                await this.request('sortAll', { by: by, dir: 'asc' });
                await this.resetList();
            },
            openTemplate: function () {
                this.templateOpen = true;
            },
            applyTemplate: async function (all) {
                if (!all && !this.selected.length) {
                    this.notify(this.messages.templateEmpty);
                    return;
                }
                try {
                    await this.request('renameByTemplate', {
                        template: this.templateText,
                        ids: all ? [] : this.selected,
                        all: all ? '1' : '0',
                        start: Number(this.templateStart) || 1,
                    });
                    this.templateOpen = false;
                    await this.resetList();
                } catch (error) {
                    this.fail(error);
                }
            },
            skipText: function (reason) {
                return this.messages['skip_' + reason] || reason;
            },
            copyReport: function () {
                var text = this.report.map(function (row) {
                    return row.name + ' — ' + this.skipText(row.reason);
                }, this).join('\n');
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(text);
                }
            },
        },
    });
    app.config.errorHandler = function (error) {
        if (vm) {
            vm.fail(error);
        }
    };
    vm = app.mount(host);

    BX.SidePanel.Instance.open('belveb-media-uploader-' + config.elementId, {
        contentCallback: function (panel) {
            slider = panel;

            return Promise.resolve(host);
        },
        width: window.innerWidth,
        customLeftBoundary: 0,
        cacheable: false,
        allowChangeHistory: false,
        closeByEsc: false,
        events: {
            onClose: function (event) {
                if (!vm.uploading) {
                    return;
                }
                event.denyAction();
                vm.ask(vm.messages.closeConfirm).then(function (yes) {
                    if (yes) {
                        vm.uploading = false;
                        vm.paused = true;
                        slider.close(true);
                    }
                });
            },
            onCloseComplete: function () {
                vm.paused = true; // stops the client process loop, the job resumes on reopen
                document.querySelectorAll('[data-belveb-media-summary]').forEach(function (node) {
                    node.textContent = vm.summary;
                });
                app.unmount();
                host.remove();
                root.dataset.mounted = '0';
            },
        },
    });
};
