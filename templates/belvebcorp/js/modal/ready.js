BX.namespace('BelvebModal');

BX.BelvebModal.ready = function (callback) {
    if (typeof BX.BelvebModal.install === 'function') {
        callback();
        return;
    }
    if (!BX.BelvebModal.queue) {
        BX.BelvebModal.queue = [];
        BX.load([BX.message('BELVEB_MODAL_JS')], function () {
            var queue = BX.BelvebModal.queue || [];
            BX.BelvebModal.queue = null;
            queue.forEach(function (item) {
                item();
            });
        });
    }
    BX.BelvebModal.queue.push(callback);
};
