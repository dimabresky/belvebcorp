(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    const initBoard = function (board) {
        if (!(board instanceof HTMLElement) || board.getAttribute('data-board-ready') === 'Y') {
            return;
        }
        const layer = board.querySelector('[data-board-layer]');
        const panel = board.querySelector('[data-board-panel]');
        const title = board.querySelector('[data-board-panel-title]');
        const body = board.querySelector('[data-board-panel-body]');
        const closeButton = board.querySelector('[data-board-close]');
        const shade = board.querySelector('[data-board-shade]');
        if (!layer || !panel || !title || !body || !closeButton || !shade) {
            return;
        }
        board.setAttribute('data-board-ready', 'Y');

        let opener = null;
        let open = false;
        let hideTimer = 0;

        const focusable = () => [...panel.querySelectorAll('a[href], button:not([disabled])')];

        const show = (button) => {
            const index = button.getAttribute('data-board-open');
            const source = board.querySelector('[data-board-person="' + index + '"]');
            title.textContent = button.getAttribute('data-board-title') || '';
            body.replaceChildren();
            if (source instanceof HTMLTemplateElement) {
                body.appendChild(source.content.cloneNode(true));
            }
            window.clearTimeout(hideTimer);
            opener = button;
            open = true;
            layer.classList.add('is-visible');
            window.requestAnimationFrame(() => {
                layer.classList.add('is-open');
            });
            document.body.style.overflow = 'hidden';
            closeButton.focus();
        };

        const hide = () => {
            if (!open) {
                return;
            }
            open = false;
            layer.classList.remove('is-open');
            document.body.style.overflow = '';
            hideTimer = window.setTimeout(() => {
                if (!open) {
                    layer.classList.remove('is-visible');
                    body.replaceChildren();
                }
            }, 300);
            if (opener instanceof HTMLElement) {
                opener.focus();
            }
        };

        board.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof Element)) {
                return;
            }
            const button = target.closest('[data-board-open]');
            if (button instanceof HTMLButtonElement && board.contains(button)) {
                show(button);
            }
        });

        shade.addEventListener('click', hide);
        closeButton.addEventListener('click', hide);
        document.addEventListener('keydown', (event) => {
            if (!open) {
                return;
            }
            if (event.key === 'Escape') {
                event.preventDefault();
                hide();
                return;
            }
            if (event.key !== 'Tab') {
                return;
            }
            const nodes = focusable();
            if (nodes.length === 0) {
                event.preventDefault();
                return;
            }
            const first = nodes[0];
            const last = nodes[nodes.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });
    };

    const initBoards = function (root) {
        const scope = root instanceof Element || root instanceof Document ? root : document;
        scope.querySelectorAll('[data-board]').forEach(initBoard);
    };

    ready(function () {
        initBoards(document);
    });

    window.belvebBoardInit = initBoards;
})();
