(function () {
    var boot = function () {
        var root = document.querySelector('[data-shop]');
        if (root) {
            var sort = new URL(window.location.href).searchParams.get('sort') || 'popular';
            var section = new URL(window.location.href).searchParams.get('section') || '';
            var request = null;

            var closeMenus = function (except) {
                root.querySelectorAll('[data-shop-filter]').forEach(function (filter) {
                    if (filter === except) {
                        return;
                    }
                    filter.classList.remove('is-open');
                    var toggle = filter.querySelector('.belveb-shop__toggle');
                    if (toggle) {
                        toggle.setAttribute('aria-expanded', 'false');
                    }
                });
            };

            root.querySelectorAll('[data-shop-filter]').forEach(function (filter) {
                var toggle = filter.querySelector('.belveb-shop__toggle');
                if (!toggle) {
                    return;
                }
                toggle.addEventListener('click', function () {
                    var open = filter.classList.contains('is-open');
                    closeMenus(filter);
                    filter.classList.toggle('is-open', !open);
                    toggle.setAttribute('aria-expanded', open ? 'false' : 'true');
                });
            });

            document.addEventListener('click', function (event) {
                if (!root.contains(event.target)) {
                    closeMenus(null);
                }
            });

            var markCurrent = function () {
                root.querySelectorAll('[data-shop-sort]').forEach(function (button) {
                    var current = (button.getAttribute('data-shop-sort') || 'popular') === sort;
                    button.classList.toggle('is-current', current);
                    if (current) {
                        var sortLabel = root.querySelector('[data-shop-sort-label]');
                        if (sortLabel) {
                            sortLabel.textContent = button.textContent;
                        }
                    }
                });
                root.querySelectorAll('[data-shop-section]').forEach(function (button) {
                    var current = (button.getAttribute('data-shop-section') || '') === section;
                    button.classList.toggle('is-current', current);
                    if (current) {
                        var sectionLabel = root.querySelector('[data-shop-section-label]');
                        if (sectionLabel) {
                            sectionLabel.textContent = button.textContent;
                        }
                    }
                });
            };

            var load = function (remember) {
                var url = new URL(window.location.href);
                url.searchParams.set('shop_ajax', 'Y');
                if (sort && sort !== 'popular') {
                    url.searchParams.set('sort', sort);
                } else {
                    url.searchParams.delete('sort');
                }
                if (section) {
                    url.searchParams.set('section', section);
                } else {
                    url.searchParams.delete('section');
                }
                var next = new URL(url.href);
                next.searchParams.delete('shop_ajax');
                if (request) {
                    request.abort();
                }
                request = new AbortController();
                fetch(url.href, {
                    credentials: 'same-origin',
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    signal: request.signal
                }).then(function (response) {
                    return response.text();
                }).then(function (html) {
                    var grid = root.querySelector('[data-shop-grid]');
                    if (!grid) {
                        return;
                    }
                    var holder = document.createElement('div');
                    holder.innerHTML = html;
                    var fresh = holder.querySelector('[data-shop-grid]');
                    if (fresh) {
                        grid.replaceWith(fresh);
                    }
                    if (remember) {
                        history.pushState({sort: sort, section: section}, '', next.pathname + next.search);
                    }
                }).catch(function (error) {
                    if (error.name !== 'AbortError') {
                        window.location.href = next.href;
                    }
                });
            };

            root.addEventListener('click', function (event) {
                var sortButton = event.target.closest('[data-shop-sort]');
                var sectionButton = event.target.closest('[data-shop-section]');
                if (!sortButton && !sectionButton) {
                    return;
                }
                if (sortButton) {
                    sort = sortButton.getAttribute('data-shop-sort') || 'popular';
                    var sortLabel = root.querySelector('[data-shop-sort-label]');
                    if (sortLabel) {
                        sortLabel.textContent = sortButton.textContent;
                    }
                    root.querySelectorAll('[data-shop-sort]').forEach(function (button) {
                        button.classList.toggle('is-current', button === sortButton);
                    });
                }
                if (sectionButton) {
                    section = sectionButton.getAttribute('data-shop-section') || '';
                    var sectionLabel = root.querySelector('[data-shop-section-label]');
                    if (sectionLabel) {
                        sectionLabel.textContent = sectionButton.textContent;
                    }
                    root.querySelectorAll('[data-shop-section]').forEach(function (button) {
                        button.classList.toggle('is-current', button === sectionButton);
                    });
                }
                closeMenus(null);
                load(true);
            });

            window.addEventListener('popstate', function () {
                var params = new URL(window.location.href).searchParams;
                sort = params.get('sort') || 'popular';
                section = params.get('section') || '';
                markCurrent();
                closeMenus(null);
                load(false);
            });
        }

        var detail = document.querySelector('[data-shop-detail]');
        if (!detail) {
            return;
        }
        var popup = detail.querySelector('[data-shop-popup]');
        var zoom = detail.querySelector('[data-shop-zoom-view]');
        var form = detail.querySelector('[data-shop-form]');
        var error = detail.querySelector('[data-shop-error]');
        var done = detail.querySelector('[data-shop-done]');
        var motion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var lockPage = function () {
            var zoomOpen = zoom && !zoom.hidden;
            var orderOpen = popup && !popup.hidden;
            document.body.style.overflow = zoomOpen || orderOpen ? 'hidden' : '';
        };
        var dropFinish = function (node) {
            if (!node || !node._shopFinish) {
                return;
            }
            node.removeEventListener('transitionend', node._shopFinish);
            node._shopFinish = null;
        };
        var reveal = function (node) {
            if (!node) {
                return;
            }
            dropFinish(node);
            node.hidden = false;
            lockPage();
            if (motion) {
                node.classList.add('is-open');
                return;
            }
            window.requestAnimationFrame(function () {
                window.requestAnimationFrame(function () {
                    node.classList.add('is-open');
                });
            });
        };
        var conceal = function (node) {
            if (!node || node.hidden) {
                return;
            }
            dropFinish(node);
            node.classList.remove('is-open');
            if (motion) {
                node.hidden = true;
                lockPage();
                return;
            }
            var finish = function (event) {
                if (event.target !== node || event.propertyName !== 'opacity') {
                    return;
                }
                node.removeEventListener('transitionend', finish);
                if (node._shopFinish === finish) {
                    node._shopFinish = null;
                }
                if (node.classList.contains('is-open')) {
                    return;
                }
                node.hidden = true;
                lockPage();
            };
            node._shopFinish = finish;
            node.addEventListener('transitionend', finish);
        };
        var open = function () {
            reveal(popup);
        };
        var close = function () {
            conceal(popup);
        };
        var openZoom = function () {
            reveal(zoom);
        };
        var closeZoom = function () {
            conceal(zoom);
        };
        var zoomButton = detail.querySelector('[data-shop-zoom]');
        if (zoomButton) {
            zoomButton.addEventListener('click', openZoom);
        }
        if (zoom) {
            zoom.querySelectorAll('[data-shop-zoom-close]').forEach(function (button) {
                button.addEventListener('click', closeZoom);
            });
            zoom.addEventListener('click', function (event) {
                if (event.target === zoom) {
                    closeZoom();
                }
            });
        }
        var opener = detail.querySelector('[data-shop-open]');
        if (opener) {
            opener.addEventListener('click', open);
        }
        detail.querySelectorAll('[data-shop-close]').forEach(function (button) {
            button.addEventListener('click', close);
        });
        if (popup) {
            popup.addEventListener('click', function (event) {
                if (event.target === popup) {
                    close();
                }
            });
        }
        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') {
                return;
            }
            if (zoom && !zoom.hidden) {
                closeZoom();
                return;
            }
            close();
        });
        if (!form) {
            return;
        }
        var busy = false;
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (busy) {
                return;
            }
            busy = true;
            var submit = form.querySelector('[type="submit"]');
            if (submit) {
                submit.disabled = true;
            }
            if (error) {
                error.hidden = true;
            }
            var data = new FormData(form);
            data.set('shop_action', 'order');
            data.set('shop_ajax', 'order');
            data.set('product', form.getAttribute('data-product') || '');
            fetch(window.location.href, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            }).then(function (response) {
                return response.json();
            }).then(function (payload) {
                if (payload.ok) {
                    if (done) {
                        done.textContent = form.getAttribute('data-done') || '';
                        done.hidden = false;
                    }
                    form.querySelector('.belveb-shop__dialog-actions').hidden = true;
                    return;
                }
                var message = form.getAttribute('data-failed') || '';
                if (payload.error === 'required') {
                    message = form.getAttribute('data-required') || message;
                } else if (payload.error === 'email') {
                    message = form.getAttribute('data-email') || message;
                }
                if (error) {
                    error.textContent = message;
                    error.hidden = false;
                }
                busy = false;
                if (submit) {
                    submit.disabled = false;
                }
            }).catch(function () {
                busy = false;
                if (submit) {
                    submit.disabled = false;
                }
                if (error) {
                    error.textContent = form.getAttribute('data-failed') || '';
                    error.hidden = false;
                }
            });
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
}());
