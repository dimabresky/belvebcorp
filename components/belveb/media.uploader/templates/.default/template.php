<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();

}

$config = [
    'elementId' => (int) $arResult['ELEMENT_ID'],
    'componentName' => (string) $arResult['COMPONENT'],
    'signedParameters' => (string) $arResult['SIGNED'],
    'limits' => $arResult['LIMITS'],
    'messages' => $arResult['MESSAGES'],
];
$json = json_encode($config, JSON_UNESCAPED_UNICODE);
?>
<div id="belveb-media-uploader" class="belveb-uploader" data-config="<?= htmlspecialcharsbx((string) $json) ?>"></div>
<template id="belveb-media-uploader-app">
    <div class="fixed inset-0 z-[1100] flex flex-col bg-white text-foreground" role="dialog" aria-modal="true" @keydown.esc.prevent="askClose">
        <div class="flex items-center justify-between gap-4 border-b border-border px-5 py-3">
            <div>
                <div class="text-lg font-medium">{{ messages.title }}<span v-if="album.name"> — {{ album.name }}</span></div>
                <div class="text-sm text-muted">{{ summary }}</div>
            </div>
            <button type="button" class="adm-btn" @click="askClose">{{ messages.close }}</button>
        </div>
        <div class="flex flex-wrap items-center gap-2 border-b border-border px-5 py-3">
            <button type="button" class="adm-btn" @click="pick('zip')" :disabled="uploading || processing">{{ messages.pickZip }}</button>
            <button type="button" class="adm-btn" @click="pick('files')" :disabled="uploading || processing">{{ messages.pickFiles }}</button>
            <button type="button" class="adm-btn" v-if="processing" @click="paused = true">{{ messages.pause }}</button>
            <button type="button" class="adm-btn" v-if="paused && job" @click="resume">{{ messages.resume }}</button>
            <button type="button" class="adm-btn" v-if="job && job.phase !== 'done'" @click="cancel">{{ messages.cancel }}</button>
            <span v-if="progressText" class="text-sm">{{ progressText }}</span>
            <button type="button" class="adm-btn" v-if="report.length" @click="showReport = true">{{ messages.skipped.replace('#COUNT#', report.length) }}</button>
        </div>
        <div
            class="mx-5 mt-4 rounded border border-dashed border-border px-4 py-8 text-center text-muted"
            @dragover.prevent
            @drop.prevent="onDrop"
        >{{ messages.drop }}</div>
        <input ref="zip" type="file" accept=".zip,application/zip" class="hidden" @change="onPick('zip', $event)">
        <input ref="files" type="file" multiple class="hidden" @change="onPick('files', $event)">
        <div class="grid flex-1 grid-cols-[repeat(auto-fill,minmax(160px,1fr))] gap-3 overflow-auto p-5" ref="grid">
            <div v-for="item in items" :key="item.id" class="tile overflow-hidden rounded border border-border" :class="item.status === 'error' ? 'border-red-500' : ''">
                <img v-if="item.preview" :src="item.preview" :alt="item.title" loading="lazy" class="h-40 w-full object-cover">
                <div class="truncate px-2 py-1 text-sm" :title="item.title">{{ item.title }}</div>
                <div v-if="item.status === 'error'" class="px-2 pb-2 text-xs text-red-600">{{ item.error }}</div>
            </div>
            <div ref="sentinel" class="h-8"></div>
        </div>
        <div v-if="showReport" class="absolute inset-0 z-10 flex items-center justify-center bg-black/40" @click.self="showReport = false">
            <div class="max-h-[80%] w-[640px] overflow-auto rounded bg-white p-4">
                <div class="mb-3 font-medium">{{ messages.report }}</div>
                <table class="w-full text-sm">
                    <tr v-for="(row, index) in report" :key="index">
                        <td class="py-1 pr-3">{{ row.name }}</td>
                        <td class="py-1 text-muted">{{ skipText(row.reason) }}</td>
                    </tr>
                </table>
                <button type="button" class="adm-btn mt-3" @click="copyReport">{{ messages.copy }}</button>
            </div>
        </div>
    </div>
</template>
