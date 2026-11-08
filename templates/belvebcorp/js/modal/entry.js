import { createVfm, VueFinalModal } from 'vue-final-modal';
import 'vue-final-modal/style.css';

BX.namespace('BelvebModal');

BX.BelvebModal.install = function (app) {
    app.use(createVfm());
    app.component('vue-final-modal', VueFinalModal);
};
