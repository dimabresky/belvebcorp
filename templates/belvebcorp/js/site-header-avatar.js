(function (root) {
    'use strict';

    /**
     * Keep the top bar avatar in sync after profile consent changes (SSR only updates on reload).
     *
     * @param {{photo?: string, initials?: string, alt?: string, bg?: string, text?: string, color?: string}} view
     */
    function apply(view) {
        if (!view || typeof view !== 'object') {
            return;
        }
        var rootEl = document.querySelector('.header-profile [data-avatar]');
        if (!rootEl) {
            return;
        }

        var photo = typeof view.photo === 'string' ? view.photo : '';
        var initials = typeof view.initials === 'string' ? view.initials : '';
        var alt = typeof view.alt === 'string' ? view.alt : '';
        var bg = typeof view.bg === 'string' ? view.bg : '';
        var text = typeof view.text === 'string' ? view.text : '';
        var color = typeof view.color === 'string' ? view.color : '';
        var showPhoto = photo !== '' && photo.indexOf('..') === -1;

        rootEl.setAttribute('data-avatar-photo', showPhoto ? '1' : '0');
        rootEl.setAttribute('data-avatar-color', color);
        rootEl.setAttribute('data-avatar-initials', initials);
        rootEl.setAttribute('data-avatar-alt', alt);

        var style = '--avatar-size:40px';
        if (bg !== '' && text !== '') {
            style += ';background:' + bg + ';color:' + text;
        }
        rootEl.setAttribute('style', style);

        var img = rootEl.querySelector('img');
        if (showPhoto) {
            if (!img) {
                img = document.createElement('img');
                img.setAttribute('loading', 'lazy');
                img.onerror = function () {
                    if (typeof root.belvebAvatarFallback === 'function') {
                        root.belvebAvatarFallback(img);
                    }
                };
                rootEl.insertBefore(img, rootEl.firstChild);
            }
            img.src = photo;
            img.alt = alt;
            rootEl.removeAttribute('role');
            rootEl.removeAttribute('aria-label');
        } else if (img) {
            img.remove();
            rootEl.setAttribute('role', 'img');
            rootEl.setAttribute('aria-label', alt);
        }

        var initSpan = rootEl.querySelector('span[aria-hidden="true"]');
        if (initials !== '') {
            if (!initSpan) {
                initSpan = document.createElement('span');
                initSpan.setAttribute('aria-hidden', 'true');
                rootEl.appendChild(initSpan);
            }
            initSpan.textContent = initials;
        } else if (initSpan) {
            initSpan.remove();
        }
    }

    var api = {apply: apply};

    if (root.BX && typeof root.BX.namespace === 'function') {
        root.BX.namespace('Belveb');
        root.BX.namespace('Belveb.SiteHeaderAvatar');
        if (root.BX.Belveb && root.BX.Belveb.SiteHeaderAvatar) {
            Object.assign(root.BX.Belveb.SiteHeaderAvatar, api);
        }
    }
    root.BelvebSiteHeaderAvatar = api;
}(typeof window !== 'undefined' ? window : globalThis));