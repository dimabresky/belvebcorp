import { call } from './api.js';
import { uploadAll } from './chunk-uploader.js';

function bytes(value) {
    if (value < 1024) {
        return value + ' Б';
    }
    var units = ['КБ', 'МБ', 'ГБ', 'ТБ'];
    var number = value / 1024;
    var unit = units[0];
    units.forEach(function (name) {
        unit = name;
        if (number < 1024) {
            return;
        }
        number /= 1024;
    });
    return String(Math.round(number * 10) / 10).replace('.', ',') + ' ' + unit;
}

function fill(template, map) {
    return String(template || '').replace(/#([A-Z]+)#/g, function (_, key) {
        return map[key] === undefined ? '' : map[key];
    });
}

BX.namespace('BelvebMediaUploader');

BX.BelvebMediaUploader.open = function () {
    var root = document.getElementById('belveb-media-uploader');
    var source = document.getElementById('belveb-media-uploader-app');
    if (!root || !source || !BX.Vue3 || !BX.Vue3.BitrixVue || root.dataset.mounted === '1') {
        return;
    }
    var config = JSON.parse(root.dataset.config || '{}');
    root.dataset.mounted = '1';
    var host = document.createElement('div');
    root.appendChild(host);
    var startedAt = 0;
    var sentAtStart = 0;

    var app = BX.Vue3.BitrixVue.createApp({
        template: source.innerHTML,
        data: function () {
            return {
                messages: config.messages || {},
                limits: config.limits || {},
                album: { id: config.elementId, name: '', counts: { photos: 0, bytes: 0 } },
                job: null,
                items: [],
                total: 0,
                offset: 0,
                report: [],
                showReport: false,
                busy: false,
                uploading: false,
                processing: false,
                paused: false,
                loaded: 0,
                expected: 0,
                speed: 0,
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
        },
        mounted: function () {
            var self = this;
            this.reload();
            this.observer = new IntersectionObserver(function (entries) {
                if (entries[0] && entries[0].isIntersecting) {
                    self.loadMore();
                }
            });
            this.$nextTick(function () {
                if (self.$refs.sentinel) {
                    self.observer.observe(self.$refs.sentinel);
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
        },
        methods: {
            notify: function (text) {
                if (BX.UI && BX.UI.Notification && BX.UI.Notification.Center) {
                    BX.UI.Notification.Center.notify({ content: text });
                }
            },
            errorText: function (error) {
                var item = error && error.errors && error.errors[0];
                return item && item.message ? item.message : this.messages.busy;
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
            reload: async function () {
                var state = await this.request('state', {});
                this.album = state.album;
                this.job = state.job;
                this.report = state.report || [];
                if (this.job && (this.job.phase === 'extract' || this.job.phase === 'process')) {
                    var ask = fill(this.messages.continueAsk, { DONE: this.job.done, TOTAL: this.job.total });
                    if (window.confirm(ask)) {
                        this.resume();
                    }
                } else if (this.job && this.job.phase === 'upload') {
                    this.notify(this.messages.resumeFile);
                }
            },
            loadMore: async function () {
                if (this.loading || (this.total && this.items.length >= this.total)) {
                    return;
                }
                this.loading = true;
                try {
                    var page = await this.request('list', { offset: this.offset, limit: 60 });
                    this.total = page.total;
                    this.items = this.items.concat(page.items || []);
                    this.offset += (page.items || []).length;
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
                        if (window.confirm(this.messages.otherFile)) {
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
                    if (code === 'takeover' && window.confirm(this.errorText(error))) {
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
                    this.notify(this.errorText(error));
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
                    this.notify(this.errorText(error));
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
                    this.notify(this.errorText(error));
                } finally {
                    this.processing = false;
                }
            },
            cancel: async function () {
                if (!this.job) {
                    return;
                }
                var keep = window.confirm('Оставить уже добавленные ' + (this.job.done || 0) + ' файлов?');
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
                if (this.uploading && !window.confirm(this.messages.closeConfirm)) {
                    return;
                }
                this.uploading = false;
                this.paused = true;
                app.unmount();
                host.remove();
                root.dataset.mounted = '0';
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
    app.mount(host);
};
