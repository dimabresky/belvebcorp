<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$weekdays = explode(',', (string) GetMessage('BELVEB_HOME_EVENTS_WEEKDAYS'));
?>
<div
    v-if="tab === 'calendar'"
    id="home-events-panel-calendar"
    class="flex min-h-0 flex-1 flex-col"
    role="tabpanel"
    aria-labelledby="home-events-tab-calendar"
    :aria-busy="calendarBusy ? 'true' : 'false'"
>
    <div v-if="calendarStatus === 'error'" class="flex flex-1 flex-col items-center justify-center px-4 py-8 text-center">
        <span class="flex size-[60px] items-center justify-center rounded-[10px] bg-[#ffd9dd]">
            <img src="<?= htmlspecialcharsbx($errorIcon) ?>" width="30" height="30" alt="">
        </span>
        <p class="home-events__error-title">{{ text('BELVEB_HOME_EVENTS_ERROR_TITLE') }}</p>
        <p class="home-events__error-text">{{ text('BELVEB_HOME_EVENTS_ERROR_TEXT') }}</p>
        <button type="button" class="home-events__retry" @click="reloadMonth">{{ text('BELVEB_HOME_EVENTS_RETRY') }}</button>
    </div>
    <div v-else-if="calendarStatus === 'ready'" class="flex min-h-0 flex-1 flex-col">
        <div class="home-events__nav">
            <button class="home-events__arrow" type="button" :disabled="calendarBusy" :aria-label="text('BELVEB_HOME_EVENTS_PREV')" @click="shift(-1)">
                <svg width="8" height="12" viewBox="0 0 8 12" aria-hidden="true"><path d="M6.5 1 1.5 6l5 5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <span class="home-events__nav-label">
                <span class="home-events__label">{{ calendar.label }}</span>
                <button v-if="!currentMonth" class="home-events__today" type="button" @click="goToday">{{ text('BELVEB_HOME_EVENTS_TODAY') }}</button>
            </span>
            <button class="home-events__arrow" type="button" :disabled="calendarBusy" :aria-label="text('BELVEB_HOME_EVENTS_NEXT')" @click="shift(1)">
                <svg width="8" height="12" viewBox="0 0 8 12" aria-hidden="true"><path d="M1.5 1 6.5 6l-5 5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </div>
        <div class="home-events__weekdays">
            <?php foreach ($weekdays as $weekday) { ?>
                <span><?= htmlspecialcharsbx($weekday) ?></span>
            <?php } ?>
        </div>
        <div class="home-events__grid">
            <button
                v-for="(cell, index) in cells"
                :key="index"
                class="home-events__day"
                :class="{ 'is-today': isToday(cell), 'is-selected': isSelected(cell), 'is-empty': !cell }"
                type="button"
                :disabled="!cell"
                :aria-hidden="cell ? 'false' : 'true'"
                :aria-pressed="cell && dateKey(cell) === selected ? 'true' : 'false'"
                :aria-current="isToday(cell) ? 'date' : false"
                @click="select(cell)"
            >
                <span v-if="cell" class="home-events__num">{{ cell }}</span>
                <i v-if="cell && marked(cell)" class="home-events__dot"></i>
            </button>
        </div>
        <div class="home-events__caption">
            <p v-if="selectedItems.length === 0" class="home-events__empty">{{ text('BELVEB_HOME_EVENTS_EMPTY_DAY') }}</p>
            <ul v-if="eventItems.length" class="home-events__items">
                <li v-for="(item, index) in eventItems" :key="'event-' + index" class="home-events__item">
                    <a v-if="item.href" :href="item.href">{{ item.title }}</a>
                    <span v-else>{{ item.title }}</span>
                </li>
            </ul>
            <div v-if="birthdayItems.length">
                <p class="home-events__birthday-label">{{ text('BELVEB_HOME_EVENTS_BIRTHDAY') }}</p>
                <ul class="home-events__items">
                    <li v-for="(item, index) in birthdayItems" :key="'birthday-' + index" class="home-events__item">
                        <a v-if="item.href" :href="item.href">{{ item.title }}</a>
                        <span v-else>{{ item.title }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
