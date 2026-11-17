<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var string $errorIcon */
?>
<div v-if="status === 'loading'" class="employees-home-pulse mt-[15px] grid grid-cols-1 gap-x-[30px] gap-y-[26px] lg:grid-cols-2" aria-hidden="true">
    <div v-for="item in 4" :key="item" class="flex items-center gap-[21px]">
        <span class="size-[85px] shrink-0 rounded-full bg-border"></span>
        <span class="min-w-0 flex-1">
            <span class="block h-4 w-3/4 rounded bg-border"></span>
            <span class="mt-2 block h-3 w-1/2 rounded bg-border"></span>
            <span class="mt-2 block h-3 w-2/3 rounded bg-border"></span>
            <span class="mt-4 block h-[30px] w-[105px] rounded-[5px] bg-border"></span>
        </span>
    </div>
</div>
<div v-else-if="status === 'error'" class="flex flex-1 flex-col items-center justify-center px-6 py-8 text-center">
    <span class="flex size-[60px] items-center justify-center rounded-[10px] bg-[#ffd9dd]">
        <img src="<?= htmlspecialcharsbx($errorIcon) ?>" width="30" height="30" alt="">
    </span>
    <p class="mt-6 text-[25px] font-medium leading-[22px] text-heading">{{ text('BELVEB_EMPLOYEES_HOME_ERROR_TITLE') }}</p>
    <p class="mt-2.5 text-[20px] leading-[22px] text-muted">{{ text('BELVEB_EMPLOYEES_HOME_ERROR_TEXT') }}</p>
    <button type="button" class="btn btn-primary mt-6 h-[35px] rounded-[10px] px-6 text-[18px]" @click="reload">{{ text('BELVEB_EMPLOYEES_HOME_RETRY') }}</button>
</div>
<p v-else-if="mode === 'empty'" class="mt-8 text-[17px] text-heading">{{ text('BELVEB_EMPLOYEES_HOME_EMPTY') }}</p>
<div v-else class="mt-[15px] grid grid-cols-1 gap-x-[30px] gap-y-[26px] lg:grid-cols-2">
    <belveb-birthday-home-card v-for="person in people" :key="person.id + person.date" :person="person" :mode="mode" :busy="active && active.id === person.id" @congratulate="active = person"></belveb-birthday-home-card>
</div>
