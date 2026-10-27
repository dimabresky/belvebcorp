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
                var expanded = button.getAttribute('aria-expanded') !== 'true';
                var label = button.querySelector('[data-resource-lead-label]');
                var chevron = button.querySelector('[data-resource-lead-chevron]');
                button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                more.classList.toggle('hidden', !expanded);
                if (label) {
                    label.textContent = expanded
                        ? (button.getAttribute('data-label-less') || '')
                        : (button.getAttribute('data-label-more') || '');
                }
                if (chevron) {
                    chevron.className = expanded
                        ? (chevron.getAttribute('data-class-open') || '')
                        : (chevron.getAttribute('data-class-closed') || '');
                }
            });
        });
    });
}());
