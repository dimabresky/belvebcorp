<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div
    ref="list"
    class="awards-my-list-wrap"
    data-awards-list
    :aria-busy="busy ? 'true' : 'false'"
    :style="{ minHeight: lockedHeight }"
>
    <template v-if="showSkeleton">
        <?php include __DIR__ . '/skeleton.php'; ?>
    </template>
    <template v-else-if="status === 'ready'">
        <div class="awards-my-list">
            <?php include __DIR__ . '/card.php'; ?>
        </div>
    </template>
    <template v-else>
        <?php include __DIR__ . '/states.php'; ?>
    </template>
</div>
