<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$items = [];
foreach (is_array($arResult) ? $arResult : [] as $item) {
    if (!is_array($item)) {
        continue;
    }
    if ((int) ($item['DEPTH_LEVEL'] ?? 1) > 1) {
        continue;
    }
    $text = trim((string) ($item['TEXT'] ?? ''));
    $link = trim((string) ($item['LINK'] ?? ''));
    if ($text === '' || $link === '') {
        continue;
    }
    $items[] = [
        'text' => $text,
        'link' => $link,
        'current' => !empty($item['SELECTED']),
    ];
}
if ($items === []) {
    return;
}
?>
<nav class="belveb-profile-tabs" aria-label="<?= GetMessage('BELVEB_PROFILE_TABS_LABEL') ?>">
    <span class="belveb-profile-tabs__thumb" aria-hidden="true"></span>
    <?php foreach ($items as $item) { ?>
        <a
            class="belveb-profile-tabs__item"
            href="<?= htmlspecialcharsbx($item['link']) ?>"
            <?= $item['current'] ? 'aria-current="page"' : '' ?>
        ><?= htmlspecialcharsbx($item['text']) ?></a>
    <?php } ?>
</nav>
<script>
(function () {
    var nav = document.querySelector('.belveb-profile-tabs');
    var current = nav && nav.querySelector('[aria-current="page"]');
    if (!nav || !current) {
        return;
    }
    var place = function (item) {
        var left = item.offsetLeft - (nav.clientWidth - item.offsetWidth) / 2;
        nav.scrollLeft = Math.max(0, left);
    };
    place(current);
    slide(nav, false);
    if (window.belvebProfileTabs) {
        return;
    }
    window.belvebProfileTabs = true;

    var styles = {
        'doc-favorites-app': '/local/components/belveb/doc.favorites/templates/.default/style.css',
        'booking-app': '/local/components/belveb/booking.my/templates/profile/style.css',
        'notify-list-root': '/local/components/belveb/notify.list/templates/.default/style.css',
        'awards-my-root': '/local/components/belveb/awards.my/templates/.default/style.css'
    };
    var templateJs = '/local/templates/belvebcorp/js/';
    var bookingJs = [
        templateJs + 'booking/values.js',
        templateJs + 'booking/people.js',
        templateJs + 'booking/schedule.js',
        templateJs + 'booking/view-mapper.js',
        templateJs + 'booking/app.js'
    ];
    var notifyJs = '/local/components/belveb/notify.list/templates/.default/script.js';
    var awardsJs = '/local/components/belveb/awards.my/templates/.default/script.js';
    var currentKey = tabKey(location.href);
    var request = 0;
    var sectionStyles = {page: false, paths: {}};

    function tabKey(url) {
        var path = new URL(url, location.origin).pathname;
        if (path.length > 1) {
            path = path.replace(/\/$/, '');
        }
        return path;
    }

    function isTab(key) {
        return key === '/profile'
            || key === '/profile/bookings'
            || key === '/profile/notifications'
            || key === '/profile/awards';
    }

    function release() {
        if (window.BX && BX.BelvebDocsApp) {
            BX.BelvebDocsApp.unmount();
            BX.BelvebDocsApp = null;
        }
        if (window.BX && BX.Belveb && BX.Belveb.NotifyList && BX.Belveb.NotifyList.app) {
            BX.Belveb.NotifyList.app.unmount();
            BX.Belveb.NotifyList.app = null;
        }
        if (window.BX && BX.Belveb && BX.Belveb.AwardsMy && BX.Belveb.AwardsMy.app) {
            BX.Belveb.AwardsMy.app.unmount();
            BX.Belveb.AwardsMy.app = null;
        }
        if (window.BX && BX.Booking && BX.Booking.app) {
            BX.Booking.app.unmount();
            BX.Booking.app = null;
        }
    }

    function styleKey(href) {
        try {
            var url = new URL(href, location.origin);
            return url.pathname + url.search;
        } catch (error) {
            return href;
        }
    }

    function ensureStyle(href) {
        if (!href) {
            return;
        }
        var key = styleKey(href);
        var links = document.querySelectorAll('link[rel="stylesheet"]');
        for (var i = 0; i < links.length; i++) {
            if (styleKey(links[i].href) === key) {
                return;
            }
        }
        var link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = href;
        link.setAttribute('data-profile-tab-style', key);
        document.head.appendChild(link);
    }

    function pullStyles(parsed) {
        var loaded = {page: false, paths: {}};
        parsed.querySelectorAll('link[rel="stylesheet"]').forEach(function (link) {
            var href = link.getAttribute('href') || '';
            if (href.indexOf('/bitrix/cache/css/') !== -1 && href.indexOf('/page_') === -1) {
                return;
            }
            if (href.indexOf('/bitrix/cache/css/') === -1 && href.indexOf('/local/') === -1) {
                return;
            }
            if (href.indexOf('/page_') !== -1) {
                loaded.page = true;
            }
            try {
                loaded.paths[new URL(href, location.origin).pathname] = true;
            } catch (error) {
                loaded.paths[href] = true;
            }
            ensureStyle(href);
        });
        return loaded;
    }

    function loadScript(src) {
        return new Promise(function (resolve, reject) {
            var found = document.querySelector('script[data-profile-tab-script="' + src + '"]');
            if (found) {
                if (found.getAttribute('data-loaded') === 'Y') {
                    resolve();
                    return;
                }
                found.addEventListener('load', function () { resolve(); }, {once: true});
                found.addEventListener('error', function () { reject(new Error(src)); }, {once: true});
                return;
            }
            var script = document.createElement('script');
            script.src = src;
            script.async = false;
            script.setAttribute('data-profile-tab-script', src);
            script.onload = function () {
                script.setAttribute('data-loaded', 'Y');
                resolve();
            };
            script.onerror = function () { reject(new Error(src)); };
            document.body.appendChild(script);
        });
    }

    function loadChain(list) {
        return list.reduce(function (queue, src) {
            return queue.then(function () { return loadScript(src); });
        }, Promise.resolve());
    }

    function runScripts(root) {
        root.querySelectorAll('script').forEach(function (old) {
            var type = (old.getAttribute('type') || '').toLowerCase();
            if (type && type !== 'text/javascript' && type !== 'application/javascript' && type !== 'module') {
                return;
            }
            var script = document.createElement('script');
            if (old.src) {
                script.src = old.src;
                script.async = false;
            } else {
                script.textContent = old.textContent;
            }
            try {
                old.replaceWith(script);
            } catch (error) {
                throw new Error((old.textContent || old.src || '').slice(0, 120) + ' :: ' + error.message);
            }
        });
    }

    function slide(bar, animate) {
        var thumb = bar.querySelector('.belveb-profile-tabs__thumb');
        var active = bar.querySelector('[aria-current="page"]');
        if (!thumb || !active) {
            return;
        }
        var top = active.offsetTop + 'px';
        var height = active.offsetHeight + 'px';
        var width = active.offsetWidth + 'px';
        var transform = 'translateX(' + active.offsetLeft + 'px)';
        if (
            thumb.style.top === top
            && thumb.style.height === height
            && thumb.style.width === width
            && thumb.style.transform === transform
        ) {
            bar.classList.add('is-ready');
            return;
        }
        if (!animate) {
            thumb.style.transition = 'none';
        }
        thumb.style.top = top;
        thumb.style.height = height;
        thumb.style.width = width;
        thumb.style.transform = transform;
        if (!animate) {
            thumb.offsetWidth;
            thumb.style.transition = '';
        }
        bar.classList.add('is-ready');
    }

    function mark(key) {
        nav.querySelectorAll('.belveb-profile-tabs__item').forEach(function (item) {
            if (tabKey(item.href) === key) {
                item.setAttribute('aria-current', 'page');
                place(item);
            } else {
                item.removeAttribute('aria-current');
            }
        });
        currentKey = key;
        slide(nav, true);
    }

    function bookingAssets() {
        ensureStyle(templateJs + 'modal/vue-final-modal.css');
        ensureStyle(templateJs + 'datepicker/datepicker.min.css');
        BX.namespace('Booking');
        if (!BX.Booking.modalJs) {
            BX.Booking.modalJs = templateJs + 'modal/vue-final-modal.js';
        }
        var chain = [];
        if (typeof Datepicker === 'undefined') {
            chain.push(templateJs + 'datepicker/datepicker-full.min.js');
            chain.push(templateJs + 'datepicker/datepicker-ru.js');
        }
        if (!(BX.Booking && BX.Booking.mount)) {
            chain = chain.concat(bookingJs);
        }
        return loadChain(chain);
    }

    function notifyAssets() {
        ensureStyle(templateJs + 'modal/vue-final-modal.css');
        if (BX.Belveb && BX.Belveb.NotifyFormat) {
            return Promise.resolve();
        }
        return loadScript(templateJs + 'notify/format.js');
    }

    function scriptNeeded(panel, text) {
        if (panel.querySelector('#doc-favorites-app')) {
            return text.indexOf('doc-favorites') !== -1
                || text.indexOf('BELVEB_DOC_') !== -1
                || text.indexOf('ui-modal') !== -1;
        }
        if (panel.querySelector('#notify-list-root')) {
            return text.indexOf('NotifyList') !== -1
                || text.indexOf('BELVEB_NOTIFY') !== -1
                || text.indexOf('ui-pager') !== -1
                || text.indexOf('ui-modal') !== -1;
        }
        if (panel.querySelector('#awards-my-root')) {
            return text.indexOf('AwardsMy') !== -1
                || text.indexOf('BELVEB_AWARDS') !== -1
                || text.indexOf('ui-loader') !== -1;
        }
        if (panel.querySelector('#booking-app')) {
            return text.indexOf('booking') !== -1
                || text.indexOf('BELVEB_BOOKING') !== -1
                || text.indexOf('ui-modal') !== -1
                || text.indexOf('ui-photoswipe') !== -1
                || text.indexOf('ui-loader') !== -1
                || text.indexOf('ui-pagination') !== -1
                || text.indexOf('flutter-tabs') !== -1;
        }
        return false;
    }

    function pullScripts(parsed, next) {
        var nodes = parsed.querySelectorAll('script');
        Array.prototype.forEach.call(nodes, function (script) {
            if (next.contains(script)) {
                return;
            }
            var type = (script.getAttribute('type') || '').toLowerCase();
            if (type && type !== 'text/javascript' && type !== 'application/javascript') {
                return;
            }
            var text = script.textContent || '';
            if (!text || text.indexOf('belvebProfileTabs') !== -1 || !scriptNeeded(next, text)) {
                return;
            }
            var copy = parsed.createElement('script');
            copy.textContent = text;
            next.appendChild(copy);
        });
    }

    function boot(root, ticket) {
        Object.keys(styles).forEach(function (id) {
            if (!root.querySelector('#' + id)) {
                return;
            }
            var path = styleKey(styles[id]).split('?')[0];
            if (sectionStyles.page || sectionStyles.paths[path]) {
                return;
            }
            ensureStyle(styles[id]);
        });
        var extras = Promise.resolve();
        if (root.querySelector('#booking-app')) {
            extras = bookingAssets();
        } else if (root.querySelector('#notify-list-root')) {
            extras = notifyAssets();
        }
        return extras.then(function () {
            if (ticket !== request) {
                return;
            }
            runScripts(root);
            if (root.querySelector('#notify-list-root')) {
                if (window.BX && BX.Belveb && BX.Belveb.NotifyList && BX.Belveb.NotifyList.mount) {
                    BX.Belveb.NotifyList.mount();
                    return;
                }
                return loadScript(notifyJs);
            }
            if (root.querySelector('#awards-my-root')) {
                if (window.BX && BX.Belveb && BX.Belveb.AwardsMy && BX.Belveb.AwardsMy.mount) {
                    BX.Belveb.AwardsMy.mount();
                    return;
                }
                return loadScript(awardsJs);
            }
        });
    }

    function open(url, push) {
        var panel = document.getElementById('profile-tab-panel');
        var key = tabKey(url);
        if (!panel || !isTab(key) || key === currentKey) {
            if (!panel && isTab(key)) {
                location.assign(url);
            }
            return;
        }
        var ticket = ++request;
        mark(key);
        nav.setAttribute('aria-busy', 'true');
        fetch(url, {credentials: 'same-origin', headers: {'X-Belveb-Profile-Tab': '1'}})
            .then(function (response) {
                if (!response.ok) {
                    throw new Error(String(response.status));
                }
                return response.text();
            })
            .then(function (html) {
                if (ticket !== request) {
                    return;
                }
                var parsed = new DOMParser().parseFromString(html, 'text/html');
                var next = parsed.getElementById('profile-tab-panel');
                if (!next) {
                    throw new Error('panel');
                }
                sectionStyles = pullStyles(parsed);
                pullScripts(parsed, next);
                release();
                panel.replaceChildren();
                while (next.firstChild) {
                    panel.appendChild(next.firstChild);
                }
                return boot(panel, ticket).then(function () {
                    if (ticket !== request) {
                        return;
                    }
                    if (push) {
                        history.pushState({belvebProfileTab: key}, '', url);
                    }
                    mark(key);
                });
            })
            .catch(function () {
                if (ticket === request) {
                    location.assign(url);
                }
            })
            .then(function () {
                if (ticket === request) {
                    nav.removeAttribute('aria-busy');
                }
            });
    }

    nav.addEventListener('click', function (event) {
        var link = event.target && event.target.closest ? event.target.closest('a') : null;
        if (!link || !nav.contains(link)) {
            return;
        }
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
            return;
        }
        if (!isTab(tabKey(link.href))) {
            return;
        }
        event.preventDefault();
        open(link.href, true);
    }, true);

    window.addEventListener('popstate', function () {
        var key = tabKey(location.href);
        if (!isTab(key) || key === currentKey) {
            return;
        }
        open(location.href, false);
    });

    window.addEventListener('resize', function () {
        slide(nav, false);
    });
})();
</script>
