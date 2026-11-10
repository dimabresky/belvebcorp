(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    ready(function () {
    const board = document.querySelector('[data-edi-board]');
    if (!board) {
        return;
    }
    const layer = board.querySelector('[data-edi-layer]');
    const panel = board.querySelector('[data-edi-panel]');
    const title = board.querySelector('[data-edi-panel-title]');
    const body = board.querySelector('[data-edi-panel-body]');
    const closeButton = board.querySelector('[data-edi-close]');
    const shade = board.querySelector('[data-edi-shade]');
    if (!layer || !panel || !title || !body || !closeButton || !shade) {
        return;
    }

    let opener = null;
    let open = false;
    let hideTimer = 0;

    const focusable = () => [...panel.querySelectorAll('a[href], button:not([disabled])')];

    const show = (button) => {
        const index = button.getAttribute('data-edi-open');
        const source = board.querySelector('[data-edi-files="' + index + '"]');
        title.textContent = button.getAttribute('data-edi-title') || '';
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
        const button = target.closest('[data-edi-open]');
        if (button instanceof HTMLButtonElement && board.contains(button)) {
            show(button);
            return;
        }
        const star = target.closest('[data-edi-star]');
        if (star instanceof HTMLButtonElement && panel.contains(star)) {
            const marked = star.getAttribute('aria-pressed') === 'true';
            star.setAttribute('aria-pressed', marked ? 'false' : 'true');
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
    });
})();
