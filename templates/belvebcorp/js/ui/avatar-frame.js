BX.Vue3.BitrixVue.mutableComponent('belveb-avatar-frame', {
    props: {
        view: {type: Object, default: function () { return {}; }},
        size: {type: Number, default: 0},
        kind: {type: String, default: ''},
        decor: {type: Boolean, default: true},
    },
    computed: {
        resolved: function () {
            if (this.kind === 'auto') {
                return this.view && this.view.birthday ? 'birthday' : '';
            }
            return this.kind || '';
        },
        showDecor: function () {
            return this.decor && this.resolved === 'birthday' && this.size >= 48;
        },
        box: function () {
            return {'--avatar-size': this.size + 'px'};
        },
        gift: function () {
            return BX.message('BELVEB_AVATAR_FRAME_GIFT') || '';
        },
        cake: function () {
            return BX.message('BELVEB_AVATAR_FRAME_CAKE') || '';
        },
    },
    template: [
        '<span class="belveb-avatar-frame" :class="{\'belveb-avatar-frame--birthday\': resolved === \'birthday\'}" :style="box" :data-avatar-frame="resolved">',
        '<belveb-avatar :view="view" :size="size"></belveb-avatar>',
        '<img v-if="showDecor" class="belveb-avatar-frame__decor belveb-avatar-frame__decor--tr" :src="gift" alt="" aria-hidden="true">',
        '<img v-if="showDecor" class="belveb-avatar-frame__decor belveb-avatar-frame__decor--bl" :src="cake" alt="" aria-hidden="true">',
        '</span>',
    ].join(''),
});
