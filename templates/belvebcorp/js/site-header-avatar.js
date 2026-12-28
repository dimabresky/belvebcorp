(function (root) {
    'use strict';

    var HEX_COLOR = /^#[0-9a-fA-F]{6}$/;

    function avatarHex(value) {
        return typeof value === 'string' && HEX_COLOR.test(value) ? value : '';
    }

    function defaultIconSrc() {
        if (root.BX && typeof root.BX.message === 'function') {
            var fromMsg = root.BX.message('BELVEB_AVATAR_ICON');
            if (typeof fromMsg === 'string' && fromMsg !== '') {
                return fromMsg;
            }
        }
        var host = document.querySelector('.header-profile[data-avatar-default-icon]');
        if (host) {
            var attr = host.getAttribute('data-avatar-default-icon');
            if (typeof attr === 'string' && attr !== '') {
                return attr;
            }
        }

        return '';
    }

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
        var bg = avatarHex(typeof view.bg === 'string' ? view.bg : '');
        var text = avatarHex(typeof view.text === 'string' ? view.text : '');
        var color = typeof view.color === 'string' ? view.color : '';
        var showPhoto = photo !== '' && photo.indexOf('..') === -1 && photo.indexOf('blob:') !== 0;

        rootEl.setAttribute('data-avatar-photo', showPhoto ? '1' : '0');
        rootEl.setAttribute('data-avatar-color', color);
        rootEl.setAttribute('data-avatar-initials', initials);
        rootEl.setAttribute('data-avatar-alt', alt);

        var style = '--avatar-size:40px';
        if (bg !== '' && text !== '') {
            style += ';background:' + bg + ';color:' + text;
        }
        rootEl.setAttribute('style', style);

        var photoImg = null;
        var initSpan = rootEl.querySelector('span[aria-hidden="true"]');
        var marks = rootEl.querySelectorAll('img');
        var i;
        for (i = 0; i < marks.length; i += 1) {
            if (marks[i].classList.contains('belveb-avatar__mark')) {
                continue;
            }
            photoImg = marks[i];
            break;
        }

        if (showPhoto) {
            if (!photoImg) {
                photoImg = document.createElement('img');
                photoImg.setAttribute('loading', 'lazy');
                photoImg.onerror = function () {
                    if (typeof root.belvebAvatarFallback === 'function') {
                        root.belvebAvatarFallback(photoImg);
                    }
                };
                rootEl.insertBefore(photoImg, rootEl.firstChild);
            }
            photoImg.src = photo;
            photoImg.alt = alt;
            photoImg.classList.remove('belveb-avatar__mark');
            rootEl.removeAttribute('role');
            rootEl.removeAttribute('aria-label');
            if (initSpan) {
                initSpan.remove();
                initSpan = null;
            }
        } else if (photoImg) {
            photoImg.remove();
            photoImg = null;
            rootEl.setAttribute('role', 'img');
            rootEl.setAttribute('aria-label', alt);
        }

        if (!showPhoto && initials !== '') {
            if (!initSpan) {
                initSpan = document.createElement('span');
                initSpan.setAttribute('aria-hidden', 'true');
                rootEl.appendChild(initSpan);
            }
            initSpan.textContent = initials;
        } else if (!showPhoto && initSpan) {
            initSpan.remove();
            initSpan = null;
        }

        var markImg = rootEl.querySelector('img.belveb-avatar__mark');
        if (!showPhoto && initials === '') {
            var iconSrc = defaultIconSrc();
            if (iconSrc !== '') {
                if (!markImg) {
                    markImg = document.createElement('img');
                    markImg.className = 'belveb-avatar__mark';
                    markImg.alt = '';
                    rootEl.appendChild(markImg);
                }
                markImg.src = iconSrc;
            } else if (markImg) {
                markImg.remove();
            }
        } else if (markImg) {
            markImg.remove();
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
