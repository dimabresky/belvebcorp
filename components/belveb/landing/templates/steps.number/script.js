(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    ready(function () {
        document.querySelectorAll('[data-belveb-steps]').forEach(function (block) {
            if (block.getAttribute('data-belveb-steps-ready') === 'Y') {
                return;
            }
            block.setAttribute('data-belveb-steps-ready', 'Y');
            const itemsContainer = block.querySelector('[data-belveb-steps-items]');
            const items = itemsContainer ? itemsContainer.querySelectorAll('[data-belveb-steps-item]') : [];
            if (!itemsContainer) {
                return;
            }

            let active = false;
            let dragging = false;
            let pointerId = null;
            let startX = 0;
            let startScrollLeft = 0;

            const updateActive = function () {
                const containerRect = itemsContainer.getBoundingClientRect();
                const mobile = window.innerWidth <= 768;
                const midX = mobile
                    ? containerRect.left + containerRect.width / 2
                    : containerRect.left + containerRect.width / 1.75;
                const lastIndex = items.length - 1;
                items.forEach(function (item, index) {
                    const number = item.querySelector('[data-belveb-steps-number]') || item;
                    const numberRect = number.getBoundingClientRect();
                    let on = numberRect.left <= midX;
                    if (!mobile && index === lastIndex) {
                        const itemRect = item.getBoundingClientRect();
                        on = itemRect.left >= containerRect.left - 1 && itemRect.right <= containerRect.right + 1;
                    }
                    item.classList.toggle('is-active', on);
                });
            };

            const refresh = function () {
                const overflow = itemsContainer.scrollWidth > itemsContainer.clientWidth + 1;
                if (overflow && !active) {
                    active = true;
                    itemsContainer.classList.add('is-scroll');
                    itemsContainer.addEventListener('pointerdown', onPointerDown);
                    window.addEventListener('pointermove', onPointerMove);
                    window.addEventListener('pointerup', onPointerUp);
                } else if (!overflow && active) {
                    active = false;
                    itemsContainer.classList.remove('is-scroll');
                    itemsContainer.removeEventListener('pointerdown', onPointerDown);
                    window.removeEventListener('pointermove', onPointerMove);
                    window.removeEventListener('pointerup', onPointerUp);
                }
                updateActive();
            };

            const onPointerDown = function (event) {
                if (event.pointerType === 'touch') {
                    return;
                }
                if (event.target.closest('a, button')) {
                    return;
                }
                dragging = true;
                pointerId = event.pointerId;
                startX = event.clientX;
                startScrollLeft = itemsContainer.scrollLeft;
                itemsContainer.setPointerCapture(event.pointerId);
            };

            const onPointerMove = function (event) {
                if (!dragging) {
                    return;
                }
                itemsContainer.scrollLeft = startScrollLeft - (event.clientX - startX);
            };

            const onPointerUp = function (event) {
                if (!dragging) {
                    return;
                }
                dragging = false;
                try {
                    itemsContainer.releasePointerCapture(pointerId != null ? pointerId : event.pointerId);
                } catch (error) {
                    return;
                }
                pointerId = null;
            };

            itemsContainer.addEventListener('scroll', updateActive, { passive: true });
            refresh();
            requestAnimationFrame(refresh);
            window.addEventListener('load', refresh);
            window.addEventListener('resize', refresh);
            if (window.ResizeObserver) {
                new ResizeObserver(refresh).observe(itemsContainer);
            }
        });
    });
}());
