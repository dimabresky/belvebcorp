(function () {
    var onReady = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    onReady(function () {
        document.querySelectorAll('[data-charity-board]').forEach(function (board) {
            var buttons = board.querySelectorAll('[data-charity-filter]');
            var cards = board.querySelectorAll('[data-charity-card]');
            var empty = board.querySelector('[data-charity-empty]');
            var thanks = board.querySelector('[data-charity-thanks]');
            var show = function (status) {
                var visible = 0;
                buttons.forEach(function (button) {
                    var on = button.getAttribute('data-charity-filter') === status;
                    button.setAttribute('aria-pressed', on ? 'true' : 'false');
                    button.className = on ? button.getAttribute('data-class-on') : button.getAttribute('data-class-off');
                });
                cards.forEach(function (card) {
                    var match = card.getAttribute('data-charity-status') === status;
                    card.classList.toggle('hidden', !match);
                    if (match) {
                        visible += 1;
                    }
                });
                if (empty) {
                    empty.classList.toggle('hidden', visible !== 0);
                }
                if (thanks) {
                    var showThanks = status === 'closed' && visible !== 0;
                    thanks.className = showThanks ? thanks.getAttribute('data-class-on') : thanks.getAttribute('data-class-off');
                }
            };
            buttons.forEach(function (button) {
                button.addEventListener('click', function () {
                    show(button.getAttribute('data-charity-filter'));
                });
            });
            show('active');
        });
    });
}());
