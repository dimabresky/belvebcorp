import { Toaster, toast } from 'vue-sonner';

BX.namespace('BelvebToast');

var pending = BX.BelvebToast.pending || [];

BX.BelvebToast.Toaster = Toaster;
BX.BelvebToast.pending = pending;

/**
 * Show a success or error toast. Text is the only message content.
 * Calls made before the footer toaster is mounted stay queued.
 *
 * @param {string} kind success or error
 * @param {string} text message
 */
BX.BelvebToast.show = function (kind, text) {
    if (!BX.BelvebToast.mounted) {
        BX.BelvebToast.pending.push([kind, text]);
        return;
    }
    var message = text == null ? '' : String(text);
    if (kind === 'success') {
        toast.success(message);
        return;
    }
    toast.error(message);
};
