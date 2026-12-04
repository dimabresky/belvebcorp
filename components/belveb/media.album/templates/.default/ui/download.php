<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<teleport to="#media-album-actions">
    <button type="button" class="album-download btn btn-primary gap-2" :disabled="!canDownload" :aria-busy="dlStatus !== 'idle'" @click="download">
        <span v-if="dlStatus !== 'idle'" class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white" aria-hidden="true"></span>
        {{ downloadLabel }}
    </button>
</teleport>
<ui-modal v-if="confirmOpen" panel-class="w-full max-w-[420px]" labelled-by="media-album-modal-title" @close="closeConfirm">
    <div class="relative rounded-[20px] bg-surface px-6 pb-6 pt-8 text-center shadow-[0_25px_50px_-12px_rgba(0,0,0,0.25)]">
        <button
            v-if="dlStatus !== 'downloading'"
            type="button"
            class="absolute right-3 top-3 inline-flex size-[35px] items-center justify-center rounded-full bg-tint hover:bg-canvas"
            :aria-label="text('BELVEB_MEDIA_ALBUM_MODAL_CLOSE_X')"
            @click="closeConfirm"
        >
            <img :src="icons.cross" width="13" height="13" alt="">
        </button>
        <span class="mx-auto flex size-[50px] items-center justify-center rounded-[10px] bg-tint">
            <img :src="icons.gallery" width="24" height="24" alt="">
        </span>
        <h2 id="media-album-modal-title" class="mt-4 text-[20px] font-medium leading-6 text-heading">{{ text('BELVEB_MEDIA_ALBUM_MODAL_TITLE') }}</h2>
        <p class="mx-auto mt-2 max-w-[260px] text-[15px] leading-5 text-heading">{{ text('BELVEB_MEDIA_ALBUM_MODAL_TEXT') }}</p>
        <div class="mt-6 flex justify-center gap-3">
            <button type="button" class="btn h-[45px] min-w-[120px] rounded-md bg-tint px-6 text-[15px] text-muted-strong hover:bg-toast-error hover:text-surface disabled:opacity-60 disabled:hover:bg-tint disabled:hover:text-muted-strong" :disabled="dlStatus === 'downloading'" @click="closeConfirm">
                {{ text('BELVEB_MEDIA_ALBUM_MODAL_CLOSE') }}
            </button>
            <button type="button" class="btn btn-primary min-w-[150px] gap-2 disabled:bg-accent/60 disabled:text-surface" :disabled="dlStatus === 'downloading'" @click="confirmDownload">
                <span v-if="dlStatus === 'downloading'" class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white" aria-hidden="true"></span>
                {{ dlStatus === 'downloading' ? text('BELVEB_MEDIA_ALBUM_MODAL_DOWNLOADING') : text('BELVEB_MEDIA_ALBUM_MODAL_DOWNLOAD') }}
            </button>
        </div>
    </div>
</ui-modal>
