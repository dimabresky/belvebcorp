<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="ui-loader">
<span class="ui-loader" aria-hidden="true"></span>
</template>
<style>
.ui-loader {
  display: block;
  width: 36px;
  height: 36px;
  border: 3px solid rgb(91 120 251 / 35%);
  border-top-color: var(--color-accent);
  border-radius: 9999px;
  animation: ui-loader-spin 0.8s linear infinite;
}

@keyframes ui-loader-spin {
  to {
    transform: rotate(360deg);
  }
}
</style>
<script data-skip-moving="true">
BX.Vue3.BitrixVue.mutableComponent('ui-loader', {
    template: '#ui-loader',
});
</script>
