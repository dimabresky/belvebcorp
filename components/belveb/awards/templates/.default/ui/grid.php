<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div
    ref="grid"
    class="awards-grid-wrap"
    data-awards-grid
    :aria-busy="busy ? 'true' : 'false'"
    :style="{ minHeight: lockedHeight }"
>
    <template v-if="showSkeleton">
        <?php include __DIR__ . '/skeleton.php'; ?>
    </template>
    <template v-else-if="status === 'ready'">
        <div class="awards-grid">
            <?php include __DIR__ . '/card.php'; ?>
        </div>
    </template>
    <template v-else>
        <?php include __DIR__ . '/states.php'; ?>
    </template>
</div>
<ui-pager
    v-show="status === 'ready'"
    :page="page"
    :pages="pages"
    :labels="pagerLabels"
    @change="setPage"
></ui-pager>
