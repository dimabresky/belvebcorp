<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<button
    type="button"
    class="header-notify icon-button relative shrink-0"
    :class="{ 'is-open': open }"
    data-notify-bell-button
    aria-haspopup="dialog"
    :aria-expanded="open ? 'true' : 'false'"
    aria-controls="notify-bell-panel"
    :aria-label="buttonLabel"
    @click="toggle"
>
    <span class="notify-bell-icon-wrap">
        <img
            class="notify-bell-icon"
            :class="{ 'is-shake': shaking }"
            :src="icon('bell')"
            width="13.4998"
            height="14.8333"
            alt=""
        >
    </span>
    <span
        v-if="unread > 0"
        class="badge absolute top-[-1.5px] left-[26px]"
        data-notify-bell-badge
    >{{ badgeText }}</span>
</button>
