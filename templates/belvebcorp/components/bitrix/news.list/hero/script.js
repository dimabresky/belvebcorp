(function () {
    var markReady = function () {
        if (window.Swiper && document.querySelector('.hero-swiper')) {
            new Swiper('.hero-swiper', {
                slidesPerView: 1,
                pagination: {
                    el: '.hero-pagination',
                    clickable: true,
                },
                observer: true,
                observeParents: true,
                resizeObserver: true,
            });
        }

        document.querySelectorAll('.hero-slide-video video').forEach(function (video) {
            var slide = video.closest('.hero-slide-video');
            if (!slide) {
                return;
            }
            var ready = function () {
                slide.classList.add('is-ready');
            };
            if (video.readyState >= 3 || video.error) {
                ready();
                return;
            }
            video.addEventListener('canplay', ready, { once: true });
            video.addEventListener('error', ready, { once: true });
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', markReady);
        return;
    }
    markReady();
})();
