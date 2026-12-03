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
            loadState(source);
        }
        paintSaved();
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

    const favoriteUrl = board.getAttribute('data-edi-favorite-url') || '';
    const markLabel = board.getAttribute('data-edi-mark') || '';
    const unmarkLabel = board.getAttribute('data-edi-unmark') || '';
    const pending = {};

    const starNodes = (fileId) => {
        const nodes = [];
        board.querySelectorAll('template[data-edi-files]').forEach((source) => {
            if (!(source instanceof HTMLTemplateElement)) {
                return;
            }
            source.content.querySelectorAll('[data-edi-star][data-file-id="' + fileId + '"]').forEach((node) => {
                nodes.push(node);
            });
        });
        panel.querySelectorAll('[data-edi-star][data-file-id="' + fileId + '"]').forEach((node) => {
            nodes.push(node);
        });
        return nodes;
    };

    const paintStar = (fileId, active) => {
        if (!/^[1-9][0-9]{0,9}$/.test(fileId)) {
            return;
        }
        starNodes(fileId).forEach((node) => {
            node.setAttribute('aria-pressed', active ? 'true' : 'false');
            node.setAttribute('aria-label', active ? unmarkLabel : markLabel);
        });
    };

    const favoriteIds = new Set();

    function paintSaved() {
        favoriteIds.forEach((fileId) => {
            paintStar(fileId, true);
        });
    }

    const loadState = (source) => {
        if (!(source instanceof HTMLTemplateElement) || favoriteUrl === '') {
            return;
        }
        const pairs = [];
        source.content.querySelectorAll('[data-edi-star]').forEach((node) => {
            const fileId = node.getAttribute('data-file-id') || '';
            const elementId = node.getAttribute('data-element-id') || '';
            if (!/^[1-9][0-9]{0,9}$/.test(fileId) || !/^[1-9][0-9]{0,9}$/.test(elementId)) {
                return;
            }
            pairs.push([fileId, elementId]);
        });
        const chunkSize = 100;
        for (let offset = 0; offset < pairs.length; offset += chunkSize) {
            const chunk = pairs.slice(offset, offset + chunkSize);
            const stateBody = new URLSearchParams();
            stateBody.set('action', 'state');
            if (typeof BX !== 'undefined' && typeof BX.bitrix_sessid === 'function') {
                stateBody.set('sessid', BX.bitrix_sessid());
            }
            chunk.forEach(([fileId, elementId]) => {
                stateBody.append('fileId[]', fileId);
                stateBody.append('elementId[]', elementId);
            });
            fetch(favoriteUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                },
                body: stateBody.toString(),
            }).then((response) => response.json().then((payload) => {
                if (!response.ok || !payload || !Array.isArray(payload.fileId)) {
                    return;
                }
                payload.fileId.forEach((id) => {
                    const fileId = String(id);
                    if (/^[1-9][0-9]{0,9}$/.test(fileId)) {
                        favoriteIds.add(fileId);
                    }
                });
                paintSaved();
            })).catch(() => {});
        }
    };

    const toggleStar = (star) => {
        const fileId = star.getAttribute('data-file-id') || '';
        const elementId = star.getAttribute('data-element-id') || '';
        if (!/^[1-9][0-9]{0,9}$/.test(fileId) || !/^[1-9][0-9]{0,9}$/.test(elementId) || pending[fileId] || favoriteUrl === '') {
            return;
        }
        pending[fileId] = true;
        const body = new URLSearchParams();
        body.set('fileId', fileId);
        body.set('elementId', elementId);
        body.set('on', star.getAttribute('aria-pressed') === 'true' ? 'N' : 'Y');
        if (typeof BX !== 'undefined' && typeof BX.bitrix_sessid === 'function') {
            body.set('sessid', BX.bitrix_sessid());
        }
        fetch(favoriteUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            },
            body: body.toString(),
        }).then((response) => response.json().then((payload) => {
            pending[fileId] = false;
            if (!response.ok || !payload || String(payload.fileId) !== fileId || (payload.favorite !== true && payload.favorite !== false)) {
                return;
            }
            if (payload.favorite === true) {
                favoriteIds.add(fileId);
            } else {
                favoriteIds.delete(fileId);
            }
            paintStar(fileId, payload.favorite === true);
        })).catch(() => {
            pending[fileId] = false;
        });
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
            toggleStar(star);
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
