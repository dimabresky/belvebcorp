(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    ready(function () {
    document.querySelectorAll('[data-belveb-video]').forEach((card) => {
        const frame = card.querySelector('[data-belveb-video-frame]');
        if (!frame) {
            return;
        }
        const id = card.getAttribute('data-youtube-id') || '';
        if (!/^[A-Za-z0-9_-]{11}$/.test(id)) {
            return;
        }
        const open = () => {
            const iframe = document.createElement('iframe');
            iframe.src = 'https://www.youtube-nocookie.com/embed/' + id + '?rel=0&autoplay=1';
            iframe.title = card.getAttribute('data-title') || '';
            iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
            iframe.allowFullscreen = true;
            iframe.referrerPolicy = 'strict-origin-when-cross-origin';
            frame.classList.add('is-playing');
            frame.replaceChildren(iframe);
        };
        card.querySelectorAll('[data-belveb-video-open]').forEach((button) => {
            button.addEventListener('click', open);
        });
    });
    });
})();
