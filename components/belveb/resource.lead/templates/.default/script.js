(function () {
    var onReady = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    onReady(function () {
        document.querySelectorAll('[data-resource-lead]').forEach(function (lead) {
            var button = lead.querySelector('[data-resource-lead-toggle]');
            var more = lead.querySelector('[data-resource-lead-more]');
            if (!button || !more) {
                return;
            }
            button.addEventListener('click', function () {
                var open = more.classList.toggle('hidden');
                button.setAttribute('aria-expanded', open ? 'false' : 'true');
            });
        });
    });
}());
