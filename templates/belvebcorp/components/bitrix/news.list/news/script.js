(function () {
    const ready = function (run) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', run);
        } else {
            run();
        }
    };

    ready(function () {
        const root = document.querySelector('.belveb-news');
        if (!root) {
            return;
        }

        const closeMenus = function () {
            root.querySelectorAll('[data-news-toggle]').forEach(function (button) {
                button.setAttribute('aria-expanded', 'false');
                const menu = button.parentElement.querySelector('[data-news-menu]');
                if (menu) {
                    menu.hidden = true;
                }
            });
        };

        const markCurrent = function (selector, value) {
            root.querySelectorAll(selector).forEach(function (link) {
                const current = link.getAttribute(selector.slice(1, -1)) === value
                    || (value === '' && link.getAttribute(selector.slice(1, -1)) === '');
                if (current) {
                    link.setAttribute('aria-current', 'true');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        };

        const applyState = function (node) {
            const dateLabel = root.querySelector('[data-news-date-label]');
            const sectionLabel = root.querySelector('[data-news-section-label]');
            if (dateLabel) {
                dateLabel.textContent = node.getAttribute('data-date-label') || '';
            }
            if (sectionLabel) {
                sectionLabel.textContent = node.getAttribute('data-section-label') || '';
            }
            markCurrent('[data-news-date]', node.getAttribute('data-date') || 'all');
            markCurrent('[data-news-section]', node.getAttribute('data-section') || '');
        };

        const safeUrl = function (value) {
            const url = String(value || '').replace(/[\u0000-\u001F\s]+/g, '');
            if (/^(javascript|data|vbscript):/i.test(url)) {
                return false;
            }
            if (url.startsWith('/') && !url.startsWith('//') && !url.includes('..')) {
                return true;
            }

            return /^https?:\/\//i.test(url);
        };

        const sanitizeFragment = function (html) {
            const doc = new DOMParser().parseFromString(String(html), 'text/html');
            doc.querySelectorAll('script, iframe, object, embed, link, meta, base, form, style').forEach(function (node) {
                node.remove();
            });
            doc.body.querySelectorAll('*').forEach(function (node) {
                Array.from(node.attributes).forEach(function (attr) {
                    const name = attr.name.toLowerCase();
                    if (name.startsWith('on') || name === 'srcdoc') {
                        node.removeAttribute(attr.name);
                        return;
                    }
                    if ((name === 'href' || name === 'src' || name === 'xlink:href') && !safeUrl(attr.value)) {
                        node.removeAttribute(attr.name);
                        return;
                    }
                    if (name === 'style' && /url\s*\(|expression\s*\(|javascript:/i.test(attr.value)) {
                        node.removeAttribute(attr.name);
                    }
                });
            });

            return doc.body;
        };

        const trustedEditScript = function (source) {
            const text = String(source || '').trim();
            const match = text.match(/^if\(window\.BX\)BX\.ready\(function\(\)\{([\s\S]*)\}\);$/);
            if (!match) {
                return false;
            }
            const body = match[1]
                .replace(/\(new BX\.CMenuOpener\([\s\S]*?\)\)\.Show\(\);/g, '')
                .replace(/BX\.admin\.setComponentBorder\('(?:\\'|[^'])*'\);/g, '')
                .replace(/\s+/g, '');

            return body === '';
        };

        let request = null;

        const load = function (url, push) {
            if (request) {
                request.abort();
            }
            const current = root.querySelector('[data-news-results]');
            if (!current) {
                window.location.href = url;
                return;
            }
            const requestUrl = new URL(url, window.location.origin);
            if (!requestUrl.pathname.startsWith('/news/')) {
                window.location.href = url;
                return;
            }
            requestUrl.searchParams.set('belveb_news_ajax', 'Y');
            const controller = new AbortController();
            request = controller;
            current.setAttribute('aria-busy', 'true');
            closeMenus();

            fetch(requestUrl.toString(), {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: controller.signal
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('news');
                }
                return response.text();
            }).then(function (html) {
                const parsed = window.BX && BX.processHTML
                    ? BX.processHTML(html)
                    : { HTML: html, SCRIPT: [] };
                const holder = sanitizeFragment(parsed.HTML);
                const next = holder.querySelector('[data-news-results]');
                const incoming = holder.querySelector('.belveb-news');
                if (!next || !incoming) {
                    throw new Error('news');
                }
                const menus = incoming.querySelectorAll('[data-news-menu]');
                root.querySelectorAll('[data-news-menu]').forEach(function (menu, index) {
                    const source = menus[index];
                    if (!source) {
                        return;
                    }
                    menu.replaceChildren();
                    while (source.firstChild) {
                        menu.appendChild(source.firstChild);
                    }
                });
                current.replaceWith(next);
                applyState(next);
                const scripts = (parsed.SCRIPT || []).filter(function (item) {
                    return item.isInternal && trustedEditScript(item.JS);
                });
                if (window.BX && BX.ajax && scripts.length) {
                    BX.ajax.processScripts(scripts);
                }
                if (push) {
                    history.pushState({ belvebNews: true }, '', url);
                }
            }).catch(function (error) {
                if (error && error.name === 'AbortError') {
                    return;
                }
                window.location.href = url;
            }).finally(function () {
                if (request !== controller) {
                    return;
                }
                request = null;
                const node = root.querySelector('[data-news-results]');
                if (node) {
                    node.removeAttribute('aria-busy');
                }
            });
        };

        root.addEventListener('click', function (event) {
            const button = event.target.closest('[data-news-toggle]');
            if (button && root.contains(button)) {
                const menu = button.parentElement.querySelector('[data-news-menu]');
                const open = button.getAttribute('aria-expanded') === 'true';
                closeMenus();
                if (!open && menu) {
                    menu.hidden = false;
                    button.setAttribute('aria-expanded', 'true');
                }
                return;
            }

            const link = event.target.closest('[data-news-nav]');
            if (!link || !root.contains(link)) {
                return;
            }
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
                return;
            }
            event.preventDefault();
            load(link.href, true);
        });

        document.addEventListener('click', function (event) {
            const filter = event.target.closest('.belveb-news__filter');
            if (!filter || !root.contains(filter)) {
                closeMenus();
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeMenus();
            }
        });
        window.addEventListener('popstate', function () {
            if (window.location.pathname.startsWith('/news/')) {
                load(window.location.href, false);
            }
        });
    });
}());
