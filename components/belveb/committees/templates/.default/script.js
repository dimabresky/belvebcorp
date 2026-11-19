(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    const motion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const finish = function (body, done) {
        const onEnd = function (event) {
            if (event.target !== body || event.propertyName !== 'height') {
                return;
            }
            body.removeEventListener('transitionend', onEnd);
            done();
        };
        body.addEventListener('transitionend', onEnd);
    };

    const bound = new WeakSet();

    const init = function (root) {
        if (motion) {
            return;
        }
        const scope = root && root.querySelectorAll ? root : document;
        scope.querySelectorAll('.belveb-committee').forEach(function (item) {
            if (bound.has(item)) {
                return;
            }
            const summary = item.querySelector('.belveb-committee__summary');
            const body = item.querySelector('.belveb-committee__body');
            if (!summary || !body) {
                return;
            }
            bound.add(item);
            summary.addEventListener('click', function (event) {
                event.preventDefault();
                if (item.open) {
                    body.style.height = body.scrollHeight + 'px';
                    window.requestAnimationFrame(function () {
                        body.style.height = '0px';
                    });
                    finish(body, function () {
                        item.open = false;
                        body.style.height = '';
                    });
                    return;
                }
                item.open = true;
                body.style.height = '0px';
                window.requestAnimationFrame(function () {
                    body.style.height = body.scrollHeight + 'px';
                });
                finish(body, function () {
                    body.style.height = '';
                });
            });
        });
    };

    window.belvebCommitteeInit = init;

    ready(function () {
        init(document);
    });
})();
