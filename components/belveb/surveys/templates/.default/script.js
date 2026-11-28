(function () {
    var boot = function () {
    var form = document.querySelector('[data-survey-form]');
    if (form) {
        var textFilled = function (block) {
            var fields = block.querySelectorAll('textarea, input.belveb-surveys__line');
            return Array.prototype.some.call(fields, function (field) {
                return field.value.trim() !== '';
            });
        };

        var answered = function (block) {
            var type = block.getAttribute('data-type');
            if (type === 'radio' || type === 'checkbox') {
                return block.querySelector('input:checked') !== null || textFilled(block);
            }
            if (type === 'dropdown') {
                var select = block.querySelector('select');
                return (select !== null && select.value !== '') || textFilled(block);
            }
            if (type === 'multiselect') {
                var many = block.querySelector('select');
                return (many !== null && many.selectedOptions.length > 0) || textFilled(block);
            }
            return textFilled(block);
        };

        var popup = document.querySelector('[data-survey-confirm]');
        var confirmSend = popup ? popup.querySelector('[data-survey-confirm-send]') : null;
        var lastFocus = null;

        var markInvalid = function () {
            var invalid = false;
            form.querySelectorAll('[data-required]').forEach(function (block) {
                var missing = !answered(block);
                block.classList.toggle('is-invalid', missing);
                var error = block.querySelector('.belveb-surveys__error');
                if (error) {
                    error.hidden = !missing;
                }
                if (missing) {
                    invalid = true;
                }
            });
            return invalid;
        };

        var showAlert = function (message) {
            var alert = form.querySelector('.belveb-surveys__alert');
            if (!message) {
                if (alert) {
                    alert.remove();
                }
                return;
            }
            if (!alert) {
                alert = document.createElement('p');
                alert.className = 'belveb-surveys__alert';
                alert.setAttribute('role', 'alert');
                form.insertBefore(alert, form.firstChild);
            }
            alert.textContent = message;
        };

        var motion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        var finishPopup = function () {
            popup.hidden = true;
            document.body.style.overflow = '';
            if (lastFocus && lastFocus.focus) {
                lastFocus.focus();
            }
        };

        var popupEnd = null;
        var dropPopupEnd = function () {
            if (!popupEnd || !popup) {
                return;
            }
            popup.removeEventListener('transitionend', popupEnd);
            popupEnd = null;
        };

        var closePopup = function () {
            if (!popup || popup.hidden || !popup.classList.contains('is-open')) {
                return;
            }
            dropPopupEnd();
            popup.classList.remove('is-open');
            if (motion) {
                finishPopup();
                return;
            }
            popupEnd = function (event) {
                if (event.target !== popup || event.propertyName !== 'opacity') {
                    return;
                }
                dropPopupEnd();
                if (popup.classList.contains('is-open')) {
                    return;
                }
                finishPopup();
            };
            popup.addEventListener('transitionend', popupEnd);
        };

        var openPopup = function () {
            if (!popup) {
                return;
            }
            dropPopupEnd();
            lastFocus = document.activeElement;
            popup.hidden = false;
            document.body.style.overflow = 'hidden';
            if (motion) {
                popup.classList.add('is-open');
            } else {
                window.requestAnimationFrame(function () {
                    window.requestAnimationFrame(function () {
                        popup.classList.add('is-open');
                    });
                });
            }
            var cancel = popup.querySelector('[data-survey-cancel]');
            if (cancel) {
                cancel.focus();
            }
        };

        var showThanks = function () {
            var source = document.getElementById('belveb-survey-thanks');
            if (!source || !source.content) {
                window.location.href = '/surveys/';
                return;
            }
            closePopup();
            form.replaceWith(source.content.cloneNode(true));
        };

        var sendAnswers = function () {
            if (!confirmSend || confirmSend.disabled) {
                return;
            }
            var body = new FormData(form);
            body.set('survey_action', 'send');
            body.set('surveys_ajax', 'send');
            confirmSend.disabled = true;
            fetch(form.action, {
                method: 'POST',
                body: body,
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).then(function (response) {
                return response.json().then(function (payload) {
                    return {ok: response.ok, payload: payload};
                });
            }).then(function (result) {
                var payload = result.payload || {};
                if (payload.ok) {
                    showThanks();
                    return;
                }
                if (payload.redirect) {
                    window.location.href = payload.redirect;
                    return;
                }
                closePopup();
                var ids = payload.questions || [];
                form.querySelectorAll('[data-question]').forEach(function (block) {
                    var missing = ids.indexOf(Number(block.getAttribute('data-question'))) !== -1;
                    block.classList.toggle('is-invalid', missing);
                    var error = block.querySelector('.belveb-surveys__error');
                    if (error) {
                        error.hidden = !missing;
                    }
                });
                showAlert(payload.error || '');
                var first = form.querySelector('.is-invalid');
                if (first && first.scrollIntoView) {
                    first.scrollIntoView({block: 'center'});
                }
            }).catch(function () {
                closePopup();
                showAlert(form.getAttribute('data-failed') || '');
            }).finally(function () {
                if (confirmSend) {
                    confirmSend.disabled = false;
                }
            });
        };

        var requestSend = function () {
            if (markInvalid()) {
                var first = form.querySelector('.is-invalid');
                if (first && first.scrollIntoView) {
                    first.scrollIntoView({block: 'center'});
                }
                return;
            }
            openPopup();
        };

        var sendButton = form.querySelector('.belveb-surveys__send');
        if (sendButton) {
            sendButton.addEventListener('click', function (event) {
                event.preventDefault();
                requestSend();
            });
        }

        form.addEventListener('submit', function (event) {
            var submitter = event.submitter || document.activeElement;
            var action = submitter && submitter.value ? submitter.value : '';
            if (action !== 'send') {
                return;
            }
            event.preventDefault();
            requestSend();
        });

        if (popup) {
            popup.addEventListener('click', function (event) {
                if (event.target === popup) {
                    closePopup();
                }
            });
            var cancel = popup.querySelector('[data-survey-cancel]');
            if (cancel) {
                cancel.addEventListener('click', closePopup);
            }
            if (confirmSend) {
                confirmSend.addEventListener('click', sendAnswers);
            }
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !popup.hidden) {
                    closePopup();
                }
            });
        }

        var clear = function (event) {
            var block = event.target.closest('[data-required]');
            if (block && answered(block)) {
                block.classList.remove('is-invalid');
                var error = block.querySelector('.belveb-surveys__error');
                if (error) {
                    error.hidden = true;
                }
            }
        };
        form.addEventListener('change', clear);
        form.addEventListener('input', clear);
    }

    var request = null;

    var placeLine = function (tabs, animate) {
        if (!tabs) {
            return;
        }
        var current = tabs.querySelector('.belveb-surveys__tab.is-current');
        if (!current) {
            return;
        }
        var from = tabs.getBoundingClientRect().left;
        var box = current.getBoundingClientRect();
        if (!animate) {
            tabs.classList.remove('is-ready');
        }
        tabs.style.setProperty('--tab-shift', (box.left - from) + 'px');
        tabs.style.setProperty('--tab-line', box.width + 'px');
        if (!animate) {
            window.requestAnimationFrame(function () {
                tabs.classList.add('is-ready');
            });
        }
    };

    var loadList = function (url, push) {
        var root = document.querySelector('[data-surveys-list]');
        if (!root) {
            window.location.href = url;
            return;
        }
        var requestUrl;
        try {
            requestUrl = new URL(url, window.location.origin);
        } catch (error) {
            window.location.href = url;
            return;
        }
        if (requestUrl.pathname.replace(/\/$/, '') !== '/surveys') {
            window.location.href = url;
            return;
        }
        requestUrl.searchParams.set('surveys_ajax', 'Y');
        if (request) {
            request.abort();
        }
        var controller = new AbortController();
        request = controller;
        root.setAttribute('aria-busy', 'true');
        fetch(requestUrl.toString(), {
            credentials: 'same-origin',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            signal: controller.signal
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('surveys');
            }
            return response.text();
        }).then(function (html) {
            var holder = document.createElement('div');
            holder.innerHTML = html;
            var next = holder.querySelector('[data-surveys-list]');
            if (!next) {
                throw new Error('surveys');
            }
            var oldTabs = root.querySelector('.belveb-surveys__tabs');
            var freshTabs = next.querySelector('.belveb-surveys__tabs');
            var keptTabs = null;
            if (oldTabs && freshTabs) {
                var freshCurrent = freshTabs.querySelector('.is-current');
                var href = freshCurrent ? freshCurrent.getAttribute('href') : '';
                oldTabs.querySelectorAll('.belveb-surveys__tab').forEach(function (tab) {
                    tab.classList.toggle('is-current', tab.getAttribute('href') === href);
                });
                freshTabs.replaceWith(oldTabs);
                keptTabs = oldTabs;
            }
            root.replaceWith(next);
            placeLine(keptTabs || next.querySelector('.belveb-surveys__tabs'), keptTabs !== null);
            if (push) {
                history.pushState({belvebSurveys: true}, '', url);
            }
        }).catch(function (error) {
            if (error && error.name === 'AbortError') {
                return;
            }
            window.location.href = url;
        }).finally(function () {
            if (request === controller) {
                request = null;
            }
        });
    };

    document.addEventListener('click', function (event) {
        var link = event.target.closest('[data-surveys-list] .belveb-surveys__tab');
        if (!link) {
            return;
        }
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
            return;
        }
        event.preventDefault();
        var tabs = link.closest('.belveb-surveys__tabs');
        if (tabs) {
            tabs.querySelectorAll('.belveb-surveys__tab').forEach(function (tab) {
                tab.classList.toggle('is-current', tab === link);
            });
            placeLine(tabs, true);
        }
        loadList(link.href, true);
    });

    placeLine(document.querySelector('.belveb-surveys__tabs'), false);
    window.addEventListener('resize', function () {
        placeLine(document.querySelector('.belveb-surveys__tabs'), false);
    });

    window.addEventListener('popstate', function () {
        if (!document.querySelector('[data-surveys-list]')) {
            return;
        }
        loadList(window.location.href, false);
    });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
}());
