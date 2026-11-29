<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (defined('BELVEB_PHOTOSWIPE_UI')) {
    return;
}

define('BELVEB_PHOTOSWIPE_UI', true);
?>
<template id="ui-photoswipe">
<div ref="gallery"><slot></slot></div>
</template>
<script data-skip-moving="true">
// PhotoSwipe 5 over the links `a[data-pswp-width]` inside the slot. The bundle comes from
// js/photoswipe/photoswipe.js (BX.BelvebPhotoSwipe) and is loaded by the page component.
BX.Vue3.BitrixVue.mutableComponent('ui-photoswipe', {
    template: '#ui-photoswipe',
    props: {
        options: {type: Object, default: function () { return {}; }},
        // A new key (the page number) rebuilds the gallery for the new links.
        groupKey: {type: [String, Number], default: ''},
    },
    emits: ['register'],
    watch: {
        groupKey: function () {
            this.destroy();
            this.$nextTick(this.init);
        },
    },
    mounted: function () {
        this.init();
    },
    unmounted: function () {
        this.destroy();
    },
    methods: {
        init: function () {
            var pswp = BX.BelvebPhotoSwipe;
            if (!pswp || !pswp.Lightbox || !pswp.Core) {
                return;
            }
            this.lightbox = new pswp.Lightbox(Object.assign({
                gallery: this.$refs.gallery,
                children: 'a[data-pswp-width]',
                pswpModule: pswp.Core,
            }, this.options));
            this.$emit('register', this.lightbox);
            this.lightbox.init();
        },
        destroy: function () {
            if (this.lightbox) {
                this.lightbox.destroy();
                this.lightbox = null;
            }
        },
    },
});
</script>
