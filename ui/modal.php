<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="ui-modal">
<vue-final-modal
    :model-value="true"
    :teleport-to="false"
    class="flex items-center justify-center p-4"
    :content-class="panelClass"
    :aria-labelledby="labelledBy || undefined"
    :focus-trap="trap"
    overlay-transition="vfm-fade"
    content-transition="vfm-pop"
    :z-index-fn="zIndex"
    @update:model-value="onModel"
>
    <slot></slot>
</vue-final-modal>
</template>
<script data-skip-moving="true">
BX.Vue3.BitrixVue.mutableComponent('ui-modal', {
    props: {
        panelClass: {type: String, default: 'w-full max-w-[448px]'},
        labelledBy: {type: String, default: ''},
        initialFocus: {type: String, default: ''},
    },
    computed: {
        trap: function () {
            return this.initialFocus ? {initialFocus: this.initialFocus} : {};
        },
    },
    methods: {
        // Keep the dialog in the page tree. Footer toasts paint above this layer.
        zIndex: function () {
            return 40;
        },
        onModel: function (open) {
            if (!open) {
                this.$emit('close');
            }
        },
    },
    template: '#ui-modal',
});
</script>
