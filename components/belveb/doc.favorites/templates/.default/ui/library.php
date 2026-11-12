<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="doc-favorites">
<section class="doc-favorites flex w-full flex-col gap-[40px]" aria-labelledby="doc-favorites-title">
    <div class="flex flex-col gap-[30px]">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-[10px]">
                <h2 id="doc-favorites-title" class="doc-favorites-title text-[30px] font-bold leading-[28px] tracking-[-0.8px] text-foreground"><?= GetMessage('BELVEB_DOC_TITLE') ?></h2>
                <div ref="hintRoot" class="doc-info relative">
                    <button type="button" :aria-expanded="hintOpen ? 'true' : 'false'" aria-controls="doc-favorites-hint" aria-label="<?= GetMessage('BELVEB_DOC_INFO') ?>" @click.stop="hintOpen = !hintOpen">
                        <img :src="payload.assets.info" alt="">
                    </button>
                    <div v-if="hintOpen" id="doc-favorites-hint" class="doc-hint" role="note">
                        <p><?= GetMessage('BELVEB_DOC_HINT_BEFORE') ?><span class="font-bold"><?= GetMessage('BELVEB_DOC_HINT_ALL') ?></span><?= GetMessage('BELVEB_DOC_HINT_AFTER') ?></p>
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-[15px]">
                <button v-if="!showZone" type="button" class="btn doc-add h-[50px] gap-[10px] rounded-[10px] bg-primary px-[10px] text-[20px] leading-[18px] font-medium text-white" :disabled="payload.error !== ''" @click="openUpload">
                    <img :src="payload.assets.addDocument" width="25" height="25" alt="">
                    <?= GetMessage('BELVEB_DOC_ADD') ?>
                </button>
                <button v-if="!current" type="button" class="btn doc-add-folder h-[50px] gap-[10px] rounded-[10px] border border-[#c3c2d3] bg-transparent px-[10px] text-[20px] leading-[18px] font-medium text-heading" :disabled="creating || payload.error !== ''" @click="addFolder">
                    <img :src="payload.assets.addFolder" width="25" height="25" alt="">
                    <?= GetMessage('BELVEB_DOC_ADD_FOLDER') ?>
                </button>
            </div>
        </div>
        <input ref="fileInput" class="hidden" type="file" accept=".pdf,.docx,.xlsx,application/pdf" multiple @change="onPick">
        <p v-if="payload.error" class="text-[15px] text-[#e25b5b]">{{ message(payload.error) }}</p>
        <div v-if="current" class="flex flex-wrap items-center gap-[30px]">
            <button type="button" class="inline-flex h-[34px] cursor-pointer items-center gap-[5px] rounded-full bg-tint px-[13px] text-[15px] leading-[22.5px] text-heading" @click="showZone ? closeUpload() : openFolder(0)">
                <img :src="payload.assets.back" width="16" height="16" alt="">
                <?= GetMessage('BELVEB_DOC_BACK') ?>
            </button>
            <p class="flex flex-wrap items-center gap-[5px] text-[20px] leading-[22.5px] text-muted">
                <button type="button" class="inline-flex cursor-pointer items-center gap-[10px]" @click="openFolder(0)">
                    <img :src="payload.assets.crumb" width="20" height="20" alt="">
                    <span><?= GetMessage('BELVEB_DOC_TITLE') ?></span>
                </button>
                <span class="text-[15px]" aria-hidden="true">/</span>
                <span>{{ current.name }}</span>
            </p>
        </div>
        <div v-if="current && !showZone" class="flex items-center gap-5">
            <img :src="payload.assets.folderSm" width="48" height="43" alt="">
            <p class="text-[20px] font-medium leading-[22px] text-heading">{{ current.name }}</p>
        </div>
        <div v-if="!showZone && !current && folders.length" class="flex flex-wrap gap-[30px]">
            <div v-for="folder in folders" :key="folder.id" class="doc-folder flex flex-col items-center gap-[15px]" :class="{ 'is-filled': filled(folder) }">
                <button type="button" class="doc-folder-open" :disabled="renaming" :aria-label="payloadOpen + ' ' + folder.name" @click="openFolder(folder.id)">
                    <span class="doc-folder-art" aria-hidden="true">
                        <img v-if="!filled(folder)" class="doc-folder-empty" :src="payload.assets.folder" width="150" height="134" alt="">
                        <template v-else>
                            <img class="doc-folder-back" :src="payload.assets.folderBack" alt="">
                            <span class="doc-folder-sheet doc-folder-sheet-xls">
                                <span class="doc-folder-sheet-file">
                                    <img :src="payload.assets.file" alt="">
                                    <span class="doc-folder-sheet-badge">xls</span>
                                </span>
                            </span>
                            <span class="doc-folder-sheet doc-folder-sheet-doc">
                                <span class="doc-folder-sheet-file">
                                    <img :src="payload.assets.file" alt="">
                                    <span class="doc-folder-sheet-badge">doc</span>
                                </span>
                            </span>
                            <img class="doc-folder-front" :src="payload.assets.folderFront" width="150" height="101" alt="">
                        </template>
                    </span>
                </button>
                <div v-if="editingKind !== 'folder' || editingId !== folder.id" class="doc-folder-name">
                    <button type="button" class="doc-folder-label" @click="beginRename(folder)">{{ folder.name }}</button>
                    <button type="button" class="doc-name-btn" :aria-label="renameText + ' ' + folder.name" @click="beginRename(folder)">
                        <span class="doc-name-icon" :style="iconMask(payload.assets.pencil)"></span>
                    </button>
                    <button type="button" class="doc-name-btn is-delete" :aria-label="deleteText + ' ' + folder.name" @click="removeFolder(folder)">
                        <span class="doc-name-icon" :style="iconMask(payload.assets.trash)"></span>
                    </button>
                </div>
                <div v-else class="doc-folder-edit">
                    <div class="doc-folder-edit-row">
                        <label class="doc-folder-field">
                            <input :ref="bindNameInput" v-model="draft" type="text" maxlength="255" autocomplete="off" :readonly="renaming" :aria-invalid="renameError ? 'true' : 'false'" :aria-label="renameText" :aria-describedby="renameError ? 'doc-folder-error' : null" @keydown.enter.prevent="saveRename" @keydown.esc="cancelRename">
                            <span class="doc-folder-line" :class="{ 'is-error': renameError !== '' }"></span>
                        </label>
                        <div class="doc-folder-actions">
                            <button type="button" class="doc-name-btn" :class="{ 'is-busy': renaming }" :disabled="renaming" :aria-label="saveText" @click="saveRename">
                                <span v-if="renaming" class="doc-name-spin" aria-hidden="true"></span>
                                <span v-else class="doc-name-icon" :style="iconMask(payload.assets.check)"></span>
                            </button>
                            <button type="button" class="doc-name-btn" :disabled="renaming" :aria-label="cancelText" @click="cancelRename">
                                <span class="doc-name-icon" :style="iconMask(payload.assets.close)"></span>
                            </button>
                        </div>
                    </div>
                    <p v-if="renameError" id="doc-folder-error" class="doc-folder-error">{{ renameMessage(renameError) }}</p>
                </div>
            </div>
        </div>
        <div v-if="!showZone && visibleFiles.length" class="grid grid-cols-1 items-start gap-5 lg:grid-cols-2">
            <article v-for="file in listedFiles" :key="file.id" class="doc-file flex min-w-0 items-center gap-[13px] rounded-[15px] border border-[#c3c2d3] py-3 pr-11 pl-[11px]" :class="{ 'is-editing': editingKind === 'file' && editingId === file.id }">
                <span class="flex size-20 shrink-0 items-center justify-center rounded-[10px] bg-tint">
                    <span class="relative">
                        <img :src="payload.assets.file" width="45" height="60" alt="">
                        <span v-if="file.label" class="absolute top-7 left-0 rounded px-[5px] py-1 text-[10px] font-bold tracking-[-0.2px] text-white uppercase" :style="{backgroundColor: file.color}">{{ file.label }}</span>
                    </span>
                </span>
                <span class="min-w-0 flex-1">
                    <span v-if="editingKind !== 'file' || editingId !== file.id" class="block break-words text-[20px] font-medium leading-[22px] text-[#252525]">{{ file.name }}</span>
                    <div v-else class="doc-file-edit">
                        <div class="doc-file-edit-row">
                            <label class="doc-file-field">
                                <input :ref="bindNameInput" v-model="draft" type="text" :maxlength="fileStemMax(file)" autocomplete="off" :readonly="renaming" :aria-invalid="renameError ? 'true' : 'false'" :aria-label="renameText" :aria-describedby="renameError ? 'doc-file-error-' + file.id : null" @keydown.enter.prevent="saveRename" @keydown.esc="cancelRename">
                                <span class="doc-folder-line" :class="{ 'is-error': renameError !== '' }"></span>
                            </label>
                            <div class="doc-folder-actions">
                                <button type="button" class="doc-name-btn" :class="{ 'is-busy': renaming }" :disabled="renaming" :aria-label="saveText" @click="saveRename">
                                    <span v-if="renaming" class="doc-name-spin" aria-hidden="true"></span>
                                    <span v-else class="doc-name-icon" :style="iconMask(payload.assets.check)"></span>
                                </button>
                                <button type="button" class="doc-name-btn" :disabled="renaming" :aria-label="cancelText" @click="cancelRename">
                                    <span class="doc-name-icon" :style="iconMask(payload.assets.close)"></span>
                                </button>
                            </div>
                        </div>
                        <p v-if="renameError" :id="'doc-file-error-' + file.id" class="doc-folder-error">{{ renameMessage(renameError) }}</p>
                    </div>
                    <span class="mt-[5px] flex items-center gap-[9px]">
                        <button type="button" class="inline-flex size-[25px] cursor-pointer" :aria-label="downloadText + ' ' + file.name" @click="download(file)">
                            <span class="size-[25px]" :style="mask(payload.assets.download, '#acacac')"></span>
                        </button>
                        <button v-if="file.source === 'upload' && (editingKind !== 'file' || editingId !== file.id)" type="button" class="inline-flex size-[25px] cursor-pointer" :aria-label="renameText + ' ' + file.name" @click="beginFileRename(file)">
                            <span class="size-[25px]" :style="mask(payload.assets.pencil, '#acacac')"></span>
                        </button>
                        <img v-if="file.favorite" :src="payload.assets.star" width="25" height="25" alt="" aria-hidden="true">
                        <button type="button" class="inline-flex size-[25px] cursor-pointer" :aria-label="deleteText + ' ' + file.name" @click="remove(file)">
                            <span class="size-[25px]" :style="mask(payload.assets.trash, '#e24f72')"></span>
                        </button>
                    </span>
                </span>
            </article>
        </div>
        <button v-if="showZone && !current && (folders.length || visibleFiles.length)" type="button" class="inline-flex h-[34px] cursor-pointer items-center gap-[5px] self-start rounded-full bg-tint px-[13px] text-[15px] leading-[22.5px] text-heading" @click="closeUpload">
            <img :src="payload.assets.back" width="16" height="16" alt="">
            <?= GetMessage('BELVEB_DOC_BACK') ?>
        </button>
        <div v-if="showZone" class="doc-upload doc-upload-form flex w-full max-w-[760px] flex-col items-center gap-[25px]">
            <div v-if="!visibleFiles.length" class="text-center">
                <p class="text-[30px] font-medium leading-[32px] text-heading">{{ current ? emptyTitle : emptyRootTitle }}</p>
                <p class="mt-[10px] text-[20px] leading-[22px] text-muted">{{ current ? emptyText : emptyRootText }}</p>
            </div>
            <div ref="dropZoneRef" class="doc-drop flex min-h-[120px] w-full items-center justify-center gap-6 rounded-[10px] border px-4 py-4" style="border-style: dashed" :class="isOverDropZone ? 'border-primary' : 'border-muted'">
                <img :src="payload.assets.upload" width="46" height="38" alt="">
                <div class="flex min-w-0 flex-1 flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-[18px] font-medium leading-[22px] text-heading"><?= GetMessage('BELVEB_DOC_DROP') ?></p>
                        <p class="mt-1 text-[15px] leading-[18px] text-muted"><?= GetMessage('BELVEB_DOC_DROP_HINT') ?></p>
                    </div>
                    <button type="button" class="btn doc-pick h-[45px] shrink-0 rounded-sm border border-primary bg-white px-4 text-[18px] font-bold text-primary" @click="pick"><?= GetMessage('BELVEB_DOC_ADD') ?></button>
                </div>
            </div>
        </div>
        <div v-if="showZone && uploads.length" class="doc-upload flex w-full max-w-[760px] flex-col gap-[15px]">
            <p class="text-[20px] font-medium text-foreground"><?= GetMessage('BELVEB_DOC_UPLOADING') ?></p>
            <div v-for="item in uploads" :key="item.id" class="flex items-center gap-[10px] rounded-[10px] bg-white px-[10px] py-4">
                <span class="relative shrink-0">
                    <img :src="payload.assets.file" width="30" height="40" alt="">
                    <span class="absolute top-4 left-0 rounded px-1 py-0.5 text-[10px] font-bold tracking-[-0.16px] text-white uppercase" :style="{backgroundColor: item.color}">{{ item.label }}</span>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="flex items-center justify-between gap-3 text-[15px]">
                        <span class="truncate text-foreground">{{ item.name }}</span>
                        <span class="shrink-0 text-muted">{{ item.size }}</span>
                    </span>
                    <span class="mt-3 block h-[5px] overflow-hidden rounded-full bg-[#e7e7f0]" role="progressbar" :aria-valuenow="item.progress" aria-valuemin="0" aria-valuemax="100">
                        <span class="block h-full bg-primary" :style="{width: item.progress + '%'}"></span>
                    </span>
                </span>
            </div>
        </div>
    </div>
    <button v-if="!showZone && visibleFiles.length > shown" type="button" class="btn h-[50px] gap-[10px] self-start rounded-[10px] bg-primary px-[10px] text-[20px] leading-[18px] font-medium text-white" @click="moreFiles">
        <img :src="payload.assets.all" width="25" height="25" alt="">
        <?= GetMessage('BELVEB_DOC_ALL') ?>
    </button>
    <ui-modal v-if="payload.modal && pendingDelete" panel-class="w-full max-w-[448px]" labelled-by="doc-delete-title" initial-focus="#doc-delete-cancel" @close="cancelRemove">
        <div class="w-full rounded-[16px] bg-white px-6 py-8">
            <h2 id="doc-delete-title" class="text-[20px] font-medium leading-[28px] text-foreground">{{ deleteHeading }}</h2>
            <p class="mt-2 break-words text-[16px] leading-[22px] text-muted">{{ pendingDelete.name }}</p>
            <p v-if="pendingDelete.kind === 'folder' && pendingDelete.hasFiles" class="mt-2 text-[16px] leading-[22px] text-muted">{{ deleteFolderFilesText }}</p>
            <div class="mt-6 flex gap-3">
                <button type="button" id="doc-delete-cancel" class="h-12 flex-1 cursor-pointer rounded-[8px] border border-border bg-white text-[16px] font-medium leading-[22px] text-foreground hover:bg-tint" @click="cancelRemove"><?= GetMessage('BELVEB_DOC_CANCEL') ?></button>
                <button type="button" class="h-12 flex-1 cursor-pointer rounded-[8px] bg-primary text-[16px] font-medium leading-[22px] text-white hover:bg-heading disabled:cursor-default disabled:opacity-40 disabled:hover:bg-primary" :disabled="deleting" @click="confirmRemove"><?= GetMessage('BELVEB_DOC_DELETE') ?></button>
            </div>
        </div>
    </ui-modal>
</section>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('doc-favorites', {
    props: {
        payload: {type: Object, required: true},
    },
    setup: function (props) {
        var Vue = BX.Vue3;
        var payload = props.payload;
        var folderId = Vue.ref(payload.folder || 0);
        var folders = Vue.ref(payload.folders || []);
        var files = Vue.ref(payload.files || []);
        var uploads = Vue.ref([]);
        var creating = Vue.ref(false);
        var dropZoneRef = Vue.ref(null);
        var fileInput = Vue.ref(null);
        var isOverDropZone = Vue.ref(false);
        var hintOpen = Vue.ref(false);
        var hintRoot = Vue.ref(null);
        var uploadOpen = Vue.ref(false);
        var pendingDelete = Vue.ref(null);
        var deleting = Vue.ref(false);
        var editingKind = Vue.ref('');
        var editingId = Vue.ref(0);
        var draft = Vue.ref('');
        var renameError = Vue.ref('');
        var renaming = Vue.ref(false);
        var nameInput = Vue.ref(null);
        var seq = 0;
        var queue = [];
        var pumping = false;
        var badges = {
            pdf: ['PDF', '#EB4254'],
            docx: ['DOC', '#3873FF'],
            xlsx: ['XLS', '#46BE87'],
        };

        function knownFolder(id) {
            return folders.value.some(function (folder) {
                return folder.id === id;
            });
        }

        function filled(folder) {
            return files.value.some(function (file) {
                return file.folderId === folder.id;
            });
        }

        function folderFromLocation() {
            var raw = new URLSearchParams(window.location.search).get('folder') || '';
            if (!/^[1-9][0-9]{0,9}$/.test(raw)) {
                return 0;
            }
            var id = Number(raw);

            return knownFolder(id) ? id : 0;
        }

        function closeRename() {
            editingKind.value = '';
            editingId.value = 0;
            draft.value = '';
            renameError.value = '';
        }

        function openFolder(id) {
            if (renaming.value) {
                return;
            }
            id = Number(id) || 0;
            if (id > 0 && !knownFolder(id)) {
                id = 0;
            }
            if (folderId.value === id) {
                return;
            }
            if (!renaming.value) {
                closeRename();
            }
            uploadOpen.value = false;
            uploads.value = [];
            shown.value = pageSize;
            folderId.value = id;
            var url = new URL(window.location.href);
            if (id > 0) {
                url.searchParams.set('folder', String(id));
            } else {
                url.searchParams.delete('folder');
            }
            history.pushState({folder: id}, '', url);
        }

        function onPop() {
            if (!renaming.value) {
                closeRename();
            }
            uploadOpen.value = false;
            uploads.value = [];
            shown.value = pageSize;
            folderId.value = folderFromLocation();
        }

        window.addEventListener('popstate', onPop);

        function closeHintFromOutside(event) {
            if (!hintOpen.value || !hintRoot.value || hintRoot.value.contains(event.target)) {
                return;
            }
            hintOpen.value = false;
        }

        function closeHintFromKey(event) {
            if (event.key === 'Escape') {
                hintOpen.value = false;
            }
        }

        document.addEventListener('click', closeHintFromOutside);
        document.addEventListener('keydown', closeHintFromKey);
        Vue.onBeforeUnmount(function () {
            window.removeEventListener('popstate', onPop);
            document.removeEventListener('click', closeHintFromOutside);
            document.removeEventListener('keydown', closeHintFromKey);
        });

        if (new URLSearchParams(window.location.search).has('folder') && folderFromLocation() === 0) {
            var clean = new URL(window.location.href);
            clean.searchParams.delete('folder');
            history.replaceState({folder: 0}, '', clean);
        }

        var pageSize = Number(payload.pageSize);
        if (!pageSize || pageSize < 1) {
            pageSize = 6;
        }
        var shown = Vue.ref(pageSize);
        var visibleFiles = Vue.computed(function () {
            return files.value.filter(function (file) {
                return file.folderId === folderId.value;
            });
        });
        var listedFiles = Vue.computed(function () {
            return visibleFiles.value.slice(0, shown.value);
        });
        var current = Vue.computed(function () {
            return folders.value.find(function (folder) {
                return folder.id === folderId.value;
            }) || null;
        });
        var deleteHeading = Vue.computed(function () {
            var item = pendingDelete.value;
            var key = item && item.kind === 'folder' ? 'BELVEB_DOC_DELETE_FOLDER' : 'BELVEB_DOC_DELETE_CONFIRM';

            return BX.message(key) || '';
        });
        var showZone = Vue.computed(function () {
            if (payload.error) {
                return false;
            }
            if (uploadOpen.value) {
                return true;
            }

            return visibleFiles.value.length === 0 && (folderId.value > 0 || folders.value.length === 0);
        });

        function message(code) {
            var key = {
                type: 'BELVEB_DOC_ERROR_TYPE',
                size: 'BELVEB_DOC_ERROR_SIZE',
                empty: 'BELVEB_DOC_ERROR_EMPTY',
                missing: 'BELVEB_DOC_ERROR_MISSING',
                unavailable: 'BELVEB_DOC_ERROR_UNAVAILABLE',
            }[code] || 'BELVEB_DOC_ERROR';

            return BX.message(key) || '';
        }

        function fail(error) {
            var text = '';
            if (error && error.errors && error.errors[0]) {
                text = error.errors[0].message || message(error.errors[0].code);
            } else if (typeof error === 'string') {
                text = message(error);
            }
            if (!text) {
                text = message('');
            }
            if (BX.BelvebToast) {
                BX.BelvebToast.show('error', text);
            }
        }

        function run(name, data) {
            return BX.ajax.runComponentAction(payload.component, name, {
                mode: 'class',
                signedParameters: payload.signedParameters || '',
                data: data || {},
            }).then(function (response) {
                return response;
            }, function (response) {
                fail(response);
                return null;
            });
        }

        function withSession(url, extra) {
            var target = new URL(url, window.location.origin);
            Object.keys(extra || {}).forEach(function (key) {
                target.searchParams.set(key, String(extra[key]));
            });
            target.searchParams.set('sessid', BX.bitrix_sessid());

            return target.pathname + target.search;
        }

        function extensionOf(name) {
            var parts = String(name || '').toLowerCase().split('.');

            return parts.length > 1 ? parts.pop() : '';
        }

        function problem(file) {
            var extension = extensionOf(file && file.name);
            if (!badges[extension]) {
                return 'type';
            }
            if (!file.size) {
                return 'empty';
            }
            if (file.size > payload.maxBytes) {
                return 'size';
            }

            return '';
        }

        function formatSize(bytes) {
            var value = bytes / 1024;
            var units = ['KB', 'MB', 'GB'];
            var unit = 'KB';
            var index;
            for (index = 0; index < units.length; index += 1) {
                unit = units[index];
                if (value < 1024 || unit === 'GB') {
                    break;
                }
                value /= 1024;
            }
            var text = value >= 10 ? String(Math.round(value)) : String(Math.round(value * 10) / 10);

            return text + unit;
        }

        function send(file, item, folder) {
            // shortcut: runComponentAction does not report upload progress, post this same action over XHR until it does
            return new Promise(function (resolve) {
                var data = new FormData();
                data.append('sessid', BX.bitrix_sessid());
                data.append('signedParameters', payload.signedParameters || '');
                data.append('folder', String(folder));
                data.append('file', file);
                var xhr = new XMLHttpRequest();
                xhr.open('POST', withSession(payload.uploadUrl));
                xhr.withCredentials = true;
                xhr.upload.onprogress = function (event) {
                    if (!event.lengthComputable || event.total <= 0) {
                        return;
                    }
                    item.progress = Math.min(100, Math.round(event.loaded / event.total * 100));
                };
                xhr.onload = function () {
                    var body = {};
                    try {
                        body = JSON.parse(xhr.responseText || '{}');
                    } catch (error) {
                        body = {};
                    }
                    if (body.status === 'success' && body.data && body.data.id) {
                        resolve(body.data);
                        return;
                    }
                    resolve({error: body});
                };
                xhr.onerror = function () {
                    resolve({error: {}});
                };
                xhr.send(data);
            });
        }

        function dropUpload(id) {
            uploads.value = uploads.value.filter(function (item) {
                return item.id !== id;
            });
        }

        function pump() {
            if (pumping || queue.length === 0) {
                return;
            }
            pumping = true;
            var job = queue.shift();
            send(job.file, job.item, job.folder).then(function (result) {
                if (result && result.id) {
                    job.item.progress = 100;
                    files.value.unshift(result);
                    if (BX.BelvebToast) {
                        BX.BelvebToast.show('success', BX.message('BELVEB_DOC_UPLOADED') || '');
                    }
                } else {
                    dropUpload(job.item.id);
                    fail(result && result.error);
                }
                pumping = false;
                pump();
            });
        }

        function enqueue(list) {
            Array.prototype.forEach.call(list || [], function (file) {
                var code = problem(file);
                if (code) {
                    fail(code);
                    return;
                }
                var extension = extensionOf(file.name);
                var badge = badges[extension];
                var item = Vue.reactive({
                    id: ++seq,
                    name: file.name,
                    size: formatSize(file.size),
                    progress: 0,
                    label: badge[0],
                    color: badge[1],
                });
                uploads.value.push(item);
                queue.push({file: file, item: item, folder: folderId.value});
                uploadOpen.value = true;
            });
            pump();
        }

        function onDrop(dropped) {
            enqueue(dropped || []);
        }

        if (BX.BelvebDocs && BX.BelvebDocs.useDropZone) {
            var zone = BX.BelvebDocs.useDropZone(dropZoneRef, {onDrop: onDrop, multiple: true});
            isOverDropZone = zone.isOverDropZone;
        } else {
            Vue.watch(dropZoneRef, function (el, prev) {
                if (prev) {
                    prev.ondragover = null;
                    prev.ondragleave = null;
                    prev.ondrop = null;
                }
                if (!el) {
                    isOverDropZone.value = false;
                    return;
                }
                el.ondragover = function (event) {
                    event.preventDefault();
                    isOverDropZone.value = true;
                };
                el.ondragleave = function () {
                    isOverDropZone.value = false;
                };
                el.ondrop = function (event) {
                    event.preventDefault();
                    isOverDropZone.value = false;
                    onDrop(event.dataTransfer && event.dataTransfer.files);
                };
            });
        }

        function openUpload() {
            uploadOpen.value = true;
        }

        function closeUpload() {
            if (current.value && visibleFiles.value.length === 0) {
                openFolder(0);
                return;
            }
            uploadOpen.value = false;
            uploads.value = [];
        }

        function moreFiles() {
            shown.value += pageSize;
        }

        function pick() {
            if (fileInput.value) {
                fileInput.value.click();
            }
        }

        function onPick(event) {
            var input = event.target;
            enqueue(input.files);
            input.value = '';
        }

        Vue.watch(draft, function () {
            renameError.value = '';
        });

        function bindNameInput(el) {
            nameInput.value = el || null;
            if (!el) {
                return;
            }
            Vue.nextTick(function () {
                if (nameInput.value !== el) {
                    return;
                }
                el.focus();
                var length = el.value.length;
                if (typeof el.setSelectionRange === 'function') {
                    el.setSelectionRange(length, length);
                }
            });
        }

        function beginRename(folder) {
            if (renaming.value || !folder) {
                return;
            }
            editingKind.value = 'folder';
            editingId.value = folder.id;
            draft.value = folder.name;
            renameError.value = '';
        }

        function fileSuffix(name) {
            var value = String(name || '');
            var dot = value.lastIndexOf('.');
            if (dot <= 0) {
                return '';
            }
            var ext = value.slice(dot).toLowerCase();
            if (ext !== '.pdf' && ext !== '.docx' && ext !== '.xlsx') {
                return '';
            }

            return value.slice(dot);
        }

        function fileStem(name) {
            var suffix = fileSuffix(name);
            var value = String(name || '');

            return suffix ? value.slice(0, value.length - suffix.length) : value;
        }

        function fileStemMax(file) {
            var room = 255 - fileSuffix(file && file.name).length;

            return room > 0 ? room : 1;
        }

        function beginFileRename(file) {
            if (renaming.value || !file || file.source !== 'upload') {
                return;
            }
            editingKind.value = 'file';
            editingId.value = file.id;
            draft.value = fileStem(file.name);
            renameError.value = '';
        }

        function cancelRename() {
            if (renaming.value) {
                return;
            }
            closeRename();
        }

        function renameMessage(code) {
            var key = {
                blank: 'BELVEB_DOC_FOLDER_EMPTY',
                duplicate: 'BELVEB_DOC_FOLDER_DUPLICATE',
            }[code] || 'BELVEB_DOC_FOLDER_SAVE_ERROR';

            return BX.message(key) || '';
        }

        function saveRename() {
            if (renaming.value || editingId.value <= 0) {
                return;
            }
            if (editingKind.value === 'file') {
                saveFileRename();
                return;
            }
            if (editingKind.value !== 'folder') {
                return;
            }
            var id = editingId.value;
            var folder = folders.value.find(function (item) {
                return item.id === id;
            });
            if (!folder) {
                closeRename();
                return;
            }
            var name = draft.value.replace(/[\u0000-\u001F\u007F]/g, '').trim();
            if (name === '') {
                renameError.value = 'blank';
                return;
            }
            var key = name.toLowerCase();
            var clash = folders.value.some(function (item) {
                return item.id !== id && item.name.trim().toLowerCase() === key;
            });
            if (clash) {
                renameError.value = 'duplicate';
                return;
            }
            if (folder.name === name) {
                closeRename();
                return;
            }
            renaming.value = true;
            renameError.value = '';
            BX.ajax.runComponentAction(payload.component, 'renameFolder', {
                mode: 'class',
                signedParameters: payload.signedParameters || '',
                data: {id: id, name: name},
            }).then(function (response) {
                renaming.value = false;
                var data = response && response.data;
                if (!data || Number(data.id) !== id || editingId.value !== id) {
                if (editingId.value === id) {
                    renameError.value = 'failed';
                    if (folderId.value > 0 && BX.BelvebToast) {
                        BX.BelvebToast.show('error', renameMessage('failed'));
                    }
                }
                    return;
                }
                folder.name = data.name;
                closeRename();
            }, function (response) {
                renaming.value = false;
                if (editingId.value !== id) {
                    return;
                }
                var code = response && response.errors && response.errors[0] && response.errors[0].code;
                renameError.value = code === 'blank' || code === 'duplicate' ? code : 'failed';
                if (folderId.value > 0 && BX.BelvebToast) {
                    BX.BelvebToast.show('error', renameMessage(renameError.value));
                }
            });
        }

        function saveFileRename() {
            var id = editingId.value;
            var file = files.value.find(function (item) {
                return item.id === id;
            });
            if (!file || file.source !== 'upload') {
                closeRename();
                return;
            }
            var stem = draft.value.replace(/[\u0000-\u001F\u007F]/g, '').trim();
            var suffix = fileSuffix(file.name);
            if (suffix && stem.toLowerCase().slice(-suffix.length) === suffix.toLowerCase()) {
                stem = stem.slice(0, -suffix.length).trim();
            }
            if (stem === '' || stem === '.' || stem === '..') {
                renameError.value = 'blank';
                return;
            }
            var name = stem + suffix;
            if (name.length > 255) {
                renameError.value = 'failed';
                return;
            }
            var key = name.toLowerCase();
            var clash = files.value.some(function (item) {
                return item.id !== id && item.folderId === file.folderId && String(item.name || '').trim().toLowerCase() === key;
            });
            if (clash) {
                renameError.value = 'duplicate';
                return;
            }
            if (file.name === name) {
                closeRename();
                return;
            }
            renaming.value = true;
            renameError.value = '';
            BX.ajax.runComponentAction(payload.component, 'renameFile', {
                mode: 'class',
                signedParameters: payload.signedParameters || '',
                data: {id: id, name: stem},
            }).then(function (response) {
                renaming.value = false;
                var data = response && response.data;
                if (!data || Number(data.id) !== id || editingKind.value !== 'file' || editingId.value !== id) {
                    if (editingKind.value === 'file' && editingId.value === id) {
                        renameError.value = 'failed';
                    }
                    return;
                }
                file.name = data.name;
                closeRename();
            }, function (response) {
                renaming.value = false;
                if (editingKind.value !== 'file' || editingId.value !== id) {
                    return;
                }
                var code = response && response.errors && response.errors[0] && response.errors[0].code;
                renameError.value = code === 'blank' || code === 'duplicate' ? code : 'failed';
            });
        }

        function iconMask(url) {
            var image = 'url("' + url + '")';

            return {
                WebkitMaskImage: image,
                maskImage: image,
            };
        }

        function addFolder() {
            if (creating.value || payload.error) {
                return;
            }
            creating.value = true;
            run('addFolder').then(function (response) {
                creating.value = false;
                var data = response && response.data;
                if (!data || !data.id) {
                    return;
                }
                folders.value.unshift({id: data.id, name: data.name});
                openFolder(0);
            });
        }

        function remove(file) {
            if (deleting.value) {
                return;
            }
            if (!payload.modal && !window.confirm(BX.message('BELVEB_DOC_DELETE_CONFIRM') || '')) {
                return;
            }
            pendingDelete.value = file;
            if (!payload.modal) {
                confirmRemove();
            }
        }

        function removeFolder(folder) {
            if (deleting.value || renaming.value || !folder) {
                return;
            }
            var hasFiles = files.value.some(function (file) {
                return file.folderId === folder.id;
            });
            var ask = BX.message('BELVEB_DOC_DELETE_FOLDER') || '';
            if (hasFiles) {
                ask += '\n' + (BX.message('BELVEB_DOC_DELETE_FOLDER_FILES') || '');
            }
            if (!payload.modal && !window.confirm(ask)) {
                return;
            }
            pendingDelete.value = {kind: 'folder', id: folder.id, name: folder.name, hasFiles: hasFiles};
            if (!payload.modal) {
                confirmRemove();
            }
        }

        function cancelRemove() {
            if (deleting.value) {
                return;
            }
            pendingDelete.value = null;
        }

        function confirmRemove() {
            var item = pendingDelete.value;
            if (!item || deleting.value) {
                return;
            }
            var folder = item.kind === 'folder';
            deleting.value = true;
            run(folder ? 'deleteFolder' : 'delete', {id: item.id}).then(function (response) {
                deleting.value = false;
                if (!response || !response.data || Number(response.data.id) !== Number(item.id)) {
                    return;
                }
                pendingDelete.value = null;
                if (folder) {
                    folders.value = folders.value.filter(function (entry) {
                        return entry.id !== item.id;
                    });
                    files.value = files.value.filter(function (file) {
                        return file.folderId !== item.id;
                    });
                    if (editingKind.value === 'folder' && editingId.value === item.id) {
                        closeRename();
                    }
                    if (folderId.value === item.id) {
                        openFolder(0);
                    }
                    return;
                }
                files.value = files.value.filter(function (file) {
                    return file.id !== item.id;
                });
            });
        }

        function download(file) {
            window.location.assign(withSession(payload.downloadUrl, {id: file.id}));
        }

        function mask(url, color) {
            var image = 'url("' + url + '")';

            return {
                backgroundColor: color,
                WebkitMaskImage: image,
                maskImage: image,
                WebkitMaskRepeat: 'no-repeat',
                maskRepeat: 'no-repeat',
                WebkitMaskPosition: 'center',
                maskPosition: 'center',
                WebkitMaskSize: 'contain',
                maskSize: 'contain',
            };
        }

        return {
            payload: payload,
            folders: folders,
            uploads: uploads,
            creating: creating,
            dropZoneRef: dropZoneRef,
            fileInput: fileInput,
            isOverDropZone: isOverDropZone,
            hintOpen: hintOpen,
            hintRoot: hintRoot,
            visibleFiles: visibleFiles,
            listedFiles: listedFiles,
            shown: shown,
            current: current,
            showZone: showZone,
            deleteHeading: deleteHeading,
            filled: filled,
            openFolder: openFolder,
            openUpload: openUpload,
            closeUpload: closeUpload,
            moreFiles: moreFiles,
            pick: pick,
            onPick: onPick,
            addFolder: addFolder,
            editingKind: editingKind,
            editingId: editingId,
            draft: draft,
            renameError: renameError,
            renaming: renaming,
            bindNameInput: bindNameInput,
            beginRename: beginRename,
            beginFileRename: beginFileRename,
            fileStemMax: fileStemMax,
            cancelRename: cancelRename,
            saveRename: saveRename,
            renameMessage: renameMessage,
            iconMask: iconMask,
            remove: remove,
            removeFolder: removeFolder,
            cancelRemove: cancelRemove,
            confirmRemove: confirmRemove,
            pendingDelete: pendingDelete,
            deleting: deleting,
            download: download,
            mask: mask,
            message: message,
            downloadText: BX.message('BELVEB_DOC_DOWNLOAD') || '',
            deleteText: BX.message('BELVEB_DOC_DELETE') || '',
            deleteFolderFilesText: BX.message('BELVEB_DOC_DELETE_FOLDER_FILES') || '',
            payloadOpen: BX.message('BELVEB_DOC_OPEN_FOLDER') || '',
            renameText: BX.message('BELVEB_DOC_FOLDER_RENAME') || '',
            saveText: BX.message('BELVEB_DOC_FOLDER_SAVE') || '',
            cancelText: BX.message('BELVEB_DOC_CANCEL') || '',
            emptyTitle: BX.message('BELVEB_DOC_EMPTY_TITLE') || '',
            emptyText: BX.message('BELVEB_DOC_EMPTY_TEXT') || '',
            emptyRootTitle: BX.message('BELVEB_DOC_EMPTY_ROOT_TITLE') || '',
            emptyRootText: BX.message('BELVEB_DOC_EMPTY_ROOT_TEXT') || '',
        };
    },
    template: '#doc-favorites',
});
</script>
