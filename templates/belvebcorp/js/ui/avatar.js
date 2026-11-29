BX.Vue3.BitrixVue.mutableComponent('belveb-avatar', {
    props: {
        view: {type: Object, default: function () { return {}; }},
        size: {type: Number, default: 0},
        ring: {type: Boolean, default: false},
    },
    data: function () {
        return {broken: false};
    },
    computed: {
        box: function () {
            var view = this.view || {};
            var style = {
                background: view.bg || '',
                color: view.text || '',
            };
            if (this.size > 0) {
                style['--avatar-size'] = this.size + 'px';
            }
            return style;
        },
        shown: function () {
            return !!(this.view && this.view.photo) && !this.broken;
        },
        icon: function () {
            return BX.message('BELVEB_AVATAR_ICON') || '';
        },
    },
    watch: {
        'view.photo': function () {
            this.broken = false;
        },
    },
    template: [
        '<span class="belveb-avatar" :class="{\'belveb-avatar--ring\': ring}" :style="box" data-avatar :data-avatar-photo="shown ? \'1\' : \'0\'" :data-avatar-color="view.color || \'\'" :data-avatar-initials="view.initials || \'\'" :role="shown ? null : \'img\'" :aria-label="shown ? null : (view.alt || \'\')">',
        '<img v-if="shown" :src="view.photo" :alt="view.alt || \'\'" loading="lazy" @error="broken = true">',
        '<span v-if="view.initials" aria-hidden="true">{{ view.initials }}</span>',
        '<img v-else class="belveb-avatar__mark" :src="icon" alt="">',
        '</span>',
    ].join(''),
});
