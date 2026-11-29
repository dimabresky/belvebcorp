<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

include dirname(__DIR__) . '/people-picker.php';
?>
<template id="booking-people-picker">
<belveb-people-picker :selected="selected" :multiple="true" :search="search" :placeholder="placeholder" :empty="empty" @toggle="$emit('toggle', $event)" @close="$emit('close')"></belveb-people-picker>
</template>
<script data-skip-moving="true">
BX.Vue3.BitrixVue.mutableComponent('booking-people-picker', {
    props: {
        selected: {type: Array, default: function () { return []; }},
    },
    computed: {
        placeholder: function () {
            return BX.message('BELVEB_BOOKING_PEOPLE_SEARCH');
        },
        empty: function () {
            return BX.message('BELVEB_BOOKING_PEOPLE_EMPTY');
        },
    },
    methods: {
        search: function (query) {
            return BX.Booking.action('people', {query: query}).then(function (response) {
                return (response.data && response.data.people) || [];
            });
        },
    },
    template: '#booking-people-picker',
});
</script>
