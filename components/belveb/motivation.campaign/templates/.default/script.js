(function () {
    var ready = function (callback) {
        if (document.readyState !== 'loading') {
            callback();
            return;
        }
        document.addEventListener('DOMContentLoaded', callback);
    };

    ready(function () {
        var root = document.querySelector('[data-motivation]');
        var form = root ? root.querySelector('[data-motivation-form]') : null;
        var text = window.BelvebMotivationText || {};
        if (!root || !form || !window.BX) {
            return;
        }

        var userId = root.getAttribute('data-user') || '0';
        var draftKey = 'belveb-motivation-draft-' + userId;
        var note = form.querySelector('[data-motivation-note]');
        var notify = function (kind, message) {
            if (!message) {
                return;
            }
            if (note) {
                note.hidden = true;
                note.textContent = '';
            }
            if (window.BX && BX.BelvebToast && typeof BX.BelvebToast.show === 'function') {
                BX.BelvebToast.show(kind, message);
                return;
            }
            if (note) {
                note.hidden = false;
                note.textContent = message;
            }
        };
        var clearDraft = function () {
            try {
                window.localStorage.removeItem(draftKey);
            } catch (error) {
                /* the request is already stored */
            }
        };
        var resetForm = function () {
            form.reset();
            Array.prototype.forEach.call(form.querySelectorAll('input[type="hidden"]'), function (input) {
                var initial = input.hasAttribute('data-initial') ? input.getAttribute('data-initial') || '' : '';
                input.value = initial;
                input.defaultValue = initial;
            });
            Array.prototype.forEach.call(form.querySelectorAll('[aria-pressed="true"]'), function (button) {
                button.setAttribute('aria-pressed', 'false');
            });
            Array.prototype.forEach.call(form.querySelectorAll('[data-motivation-search]'), function (search) {
                search.value = '';
                filterMenu(search);
            });
            refreshPickers();
            paint();
        };

        var fields = function () {
            return form.querySelectorAll('[data-motivation-field]');
        };
        var valueOf = function (field) {
            var type = field.getAttribute('data-type');
            if (type === 'readonly') {
                var value = field.querySelector('[data-value]');
                return value ? value.getAttribute('data-value') || '' : '';
            }
            if (type === 'choice') {
                var pressed = field.querySelector('[aria-pressed="true"]');
                return pressed ? pressed.getAttribute('data-value') || '' : '';
            }
            var input = field.querySelector('input:not([type="search"]), select');
            return input ? input.value.trim() : '';
        };
        var valid = function (field) {
            var value = valueOf(field);
            var code = field.getAttribute('data-motivation-field');
            if (code === 'client_unp') {
                return /^[1-9]\d{8}$/.test(String(value));
            }
            if (code === 'contact_phone') {
                return /^375\d{9}$/.test(String(value).replace(/\D/g, ''));
            }
            return String(value) !== '';
        };
        var paint = function () {
            var total = 0;
            var filled = 0;
            var bySection = {};
            Array.prototype.forEach.call(fields(), function (field) {
                if (field.getAttribute('data-required') !== '1') {
                    return;
                }
                var section = field.closest('[data-motivation-section]');
                var code = section ? section.getAttribute('data-motivation-section') : '';
                if (!bySection[code]) {
                    bySection[code] = { total: 0, filled: 0 };
                }
                bySection[code].total += 1;
                total += 1;
                if (valid(field)) {
                    bySection[code].filled += 1;
                    filled += 1;
                }
            });
            var percent = total === 0 ? 0 : Math.round(filled / total * 100);
            var sideBar = root.querySelector('[data-motivation-side-bar]');
            var totalBar = root.querySelector('[data-motivation-total-bar]');
            if (sideBar) {
                sideBar.style.width = percent + '%';
            }
            if (totalBar) {
                totalBar.style.width = percent + '%';
            }
            var sideCount = root.querySelector('[data-motivation-side-count]');
            if (sideCount) {
                sideCount.textContent = filled + ' ' + text.of + ' ' + total + ' обязательных';
            }
            var totalText = root.querySelector('[data-motivation-total]');
            if (totalText) {
                totalText.textContent = text.filled + ' ' + filled + ' ' + text.of + ' ' + total;
            }
            Array.prototype.forEach.call(root.querySelectorAll('[data-motivation-step]'), function (step) {
                var code = step.getAttribute('data-motivation-step');
                var stat = bySection[code] || { total: 0, filled: 0 };
                var done = stat.total > 0 && stat.filled === stat.total;
                var count = step.querySelector('[data-motivation-step-count]');
                var badge = step.querySelector('[data-motivation-badge]');
                if (count) {
                    count.textContent = done ? text.ready : stat.filled + ' ' + text.of + ' ' + stat.total;
                }
                step.classList.toggle('is-done', done);
                paintBadge(badge, done);
            });
            Array.prototype.forEach.call(root.querySelectorAll('[data-motivation-section]'), function (section) {
                var code = section.getAttribute('data-motivation-section');
                var stat = bySection[code] || { total: 0, filled: 0 };
                var done = stat.total > 0 && stat.filled === stat.total;
                var status = section.querySelector('[data-motivation-section-status]');
                var badge = section.querySelector('[data-motivation-section-badge]');
                section.classList.toggle('is-done', done);
                if (status) {
                    status.textContent = done ? text.ready : stat.filled + ' ' + text.of + ' ' + stat.total;
                }
                paintBadge(badge, done);
            });
            placeSubmit();
        };
        var paintBadge = function (badge, done) {
            if (!badge) {
                return;
            }
            if (!badge.getAttribute('data-index')) {
                badge.setAttribute('data-index', badge.textContent.trim());
            }
            var next = done ? 'done' : 'index';
            if (badge.getAttribute('data-state') === next) {
                return;
            }
            var first = !badge.hasAttribute('data-state');
            badge.setAttribute('data-state', next);
            badge.innerHTML = done
                ? '<img src="' + text.check + '" width="18" height="18" alt="">'
                : badge.getAttribute('data-index');
            if (first) {
                return;
            }
            badge.classList.remove('is-swap');
            void badge.offsetWidth;
            badge.classList.add('is-swap');
        };
        var pickerOf = function (input) {
            return input ? input.closest('[data-motivation-picker]') : null;
        };
        var showPicker = function (input, fallback) {
            var picker = pickerOf(input);
            if (!picker) {
                return;
            }
            var label = picker.querySelector('.motivation-select__value');
            var current = '';
            Array.prototype.forEach.call(picker.querySelectorAll('.motivation-select__option'), function (option) {
                var selected = input.value !== '' && option.getAttribute('data-value') === input.value;
                option.classList.toggle('is-current', selected);
                option.setAttribute('aria-selected', selected ? 'true' : 'false');
                if (selected) {
                    current = option.textContent;
                }
            });
            if (label) {
                label.textContent = current || fallback;
                label.classList.toggle('is-placeholder', current === '');
            }
        };
        var closePickers = function () {
            Array.prototype.forEach.call(form.querySelectorAll('.motivation-select.is-open'), function (picker) {
                picker.classList.remove('is-open');
                var toggle = picker.querySelector('.motivation-select__button');
                var menu = picker.querySelector('.motivation-select__menu');
                if (toggle) {
                    toggle.setAttribute('aria-expanded', 'false');
                }
                if (menu) {
                    menu.hidden = true;
                }
                var search = picker.querySelector('[data-motivation-search]');
                if (search && search.value !== '') {
                    search.value = '';
                    filterMenu(search);
                }
            });
        };
        var filterMenu = function (search) {
            var menu = search.closest('.motivation-select__menu');
            if (!menu) {
                return;
            }
            var needle = search.value.trim().toLocaleLowerCase();
            var regions = menu.querySelectorAll('.motivation-select__region');
            if (!regions.length) {
                Array.prototype.forEach.call(menu.querySelectorAll('.motivation-select__option'), function (option) {
                    option.hidden = needle !== '' && option.textContent.toLocaleLowerCase().indexOf(needle) === -1;
                });
                return;
            }
            Array.prototype.forEach.call(regions, function (region) {
                var visible = 0;
                Array.prototype.forEach.call(region.querySelectorAll('.motivation-select__option'), function (option) {
                    var match = needle === '' || option.textContent.toLocaleLowerCase().indexOf(needle) !== -1;
                    option.hidden = !match;
                    if (match) {
                        visible += 1;
                    }
                });
                region.hidden = visible === 0;
            });
        };
        var refreshPickers = function () {
            Array.prototype.forEach.call(form.querySelectorAll('[data-motivation-picker] input[type="hidden"]'), function (input) {
                showPicker(input, input.getAttribute('data-placeholder') || '');
            });
        };
        var formatPhone = function (input) {
            var digits = input.value.replace(/\D/g, '');
            if (digits.indexOf('375') === 0) {
                digits = digits.slice(3);
            }
            digits = digits.slice(0, 9);
            var parts = ['+375'];
            if (digits.length > 0) {
                parts.push(' (' + digits.slice(0, 2));
            }
            if (digits.length >= 2) {
                parts[parts.length - 1] += ')';
            }
            if (digits.length > 2) {
                parts.push(' ' + digits.slice(2, 5));
            }
            if (digits.length > 5) {
                parts.push('-' + digits.slice(5, 7));
            }
            if (digits.length > 7) {
                parts.push('-' + digits.slice(7, 9));
            }
            input.value = digits.length === 0 ? '' : parts.join('');
        };
        var payload = function () {
            var data = {};
            Array.prototype.forEach.call(fields(), function (field) {
                var code = field.getAttribute('data-motivation-field');
                if (field.getAttribute('data-type') === 'readonly') {
                    return;
                }
                data[code] = valueOf(field);
            });
            var phone = form.querySelector('[name="contact_phone"]');
            if (phone) {
                data.contact_phone = phone.value.replace(/\D/g, '');
                if (data.contact_phone !== '' && data.contact_phone.indexOf('375') !== 0) {
                    data.contact_phone = '375' + data.contact_phone;
                }
            }
            return data;
        };
        var applyDraft = function (data) {
            if (!data || typeof data !== 'object') {
                return;
            }
            Array.prototype.forEach.call(fields(), function (field) {
                var code = field.getAttribute('data-motivation-field');
                if (data[code] === undefined || field.getAttribute('data-type') === 'readonly') {
                    return;
                }
                var type = field.getAttribute('data-type');
                if (type === 'choice') {
                    var picked = Array.isArray(data[code]) ? data[code] : [data[code]];
                    Array.prototype.forEach.call(field.querySelectorAll('[data-value]'), function (button) {
                        button.setAttribute('aria-pressed', picked.indexOf(button.getAttribute('data-value')) !== -1 ? 'true' : 'false');
                    });
                    return;
                }
                var input = field.querySelector('input:not([type="search"]), select');
                if (!input) {
                    return;
                }
                input.value = String(data[code] || '');
            });
            refreshPickers();
            var phone = form.querySelector('[name="contact_phone"]');
            if (phone && phone.value) {
                formatPhone(phone);
            }
        };

        form.addEventListener('input', function (event) {
            if (event.target && event.target.name === 'contact_phone') {
                formatPhone(event.target);
            }
            if (event.target && event.target.name === 'client_unp') {
                event.target.value = event.target.value.replace(/\D/g, '').slice(0, 9);
            }
            paint();
        });
        form.addEventListener('change', paint);
        form.addEventListener('click', function (event) {
            var toggle = event.target.closest('.motivation-select__button');
            if (toggle && form.contains(toggle)) {
                var picker = toggle.closest('.motivation-select');
                if (!picker || picker.classList.contains('is-locked') || toggle.disabled) {
                    return;
                }
                var opened = picker.classList.contains('is-open');
                closePickers();
                if (!opened) {
                    picker.classList.add('is-open');
                    toggle.setAttribute('aria-expanded', 'true');
                    var menu = picker.querySelector('.motivation-select__menu');
                    if (menu) {
                        menu.hidden = false;
                        var search = menu.querySelector('[data-motivation-search]');
                        if (search) {
                            search.focus();
                        }
                    }
                }
                return;
            }
            var option = event.target.closest('.motivation-select__option');
            if (option && form.contains(option)) {
                var picker = option.closest('.motivation-select');
                var input = picker ? picker.querySelector('input[type="hidden"]') : null;
                if (input) {
                    input.value = option.getAttribute('data-value') || '';
                    showPicker(input, input.getAttribute('data-placeholder') || '');
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                }
                closePickers();
                return;
            }
            var button = event.target.closest('[data-value]');
            if (!button || !form.contains(button)) {
                return;
            }
            var group = button.parentNode;
            var multiple = group && group.getAttribute('data-motivation-choices') === 'products';
            if (multiple) {
                button.setAttribute('aria-pressed', button.getAttribute('aria-pressed') === 'true' ? 'false' : 'true');
            } else if (group) {
                Array.prototype.forEach.call(group.querySelectorAll('[data-value]'), function (item) {
                    item.setAttribute('aria-pressed', item === button ? 'true' : 'false');
                });
            }
            paint();
        });

        var draftButton = form.querySelector('[data-motivation-draft]');
        if (draftButton) {
            draftButton.addEventListener('click', function () {
                try {
                    window.localStorage.setItem(draftKey, JSON.stringify(payload()));
                } catch (error) {
                    notify('error', text.invalid);
                    return;
                }
                notify('success', text.draftSaved);
            });
        }
        try {
            applyDraft(JSON.parse(window.localStorage.getItem(draftKey) || 'null'));
        } catch (error) {
            applyDraft(null);
        }
        refreshPickers();
        Array.prototype.forEach.call(form.querySelectorAll('[data-motivation-search]'), function (search) {
            search.addEventListener('input', function () {
                filterMenu(search);
            });
            search.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                }
            });
        });
        document.addEventListener('click', function (event) {
            if (!event.target.closest('.motivation-select')) {
                closePickers();
            }
        });
        var submitBar = form.querySelector('.motivation-submit');
        var submitSlot = form.querySelector('.motivation-submit-slot');
        var placeSubmit = function () {
            if (!submitBar || !submitSlot) {
                return;
            }
            var height = submitBar.offsetHeight;
            submitSlot.style.minHeight = height + 'px';
            var box = submitSlot.getBoundingClientRect();
            var floating = box.top > window.innerHeight - height - 20;
            submitBar.classList.toggle('is-floating', floating);
            submitBar.style.left = floating ? box.left + 'px' : '';
            submitBar.style.width = floating ? box.width + 'px' : '';
        };
        window.addEventListener('scroll', placeSubmit, { passive: true });
        document.addEventListener('scroll', placeSubmit, { passive: true });
        window.addEventListener('resize', placeSubmit);
        paint();
        placeSubmit();

        var sendButton = form.querySelector('[data-motivation-send]');
        var sendLabel = sendButton ? sendButton.querySelector('[data-motivation-send-label]') : null;
        var sending = false;
        var setSending = function (active) {
            sending = active;
            if (sendButton) {
                sendButton.disabled = active;
                sendButton.classList.toggle('is-loading', active);
                sendButton.setAttribute('aria-busy', active ? 'true' : 'false');
            }
            if (sendLabel) {
                sendLabel.textContent = active ? (text.sending || 'Отправка') : (text.submit || sendLabel.getAttribute('data-label') || sendLabel.textContent);
            }
            if (draftButton) {
                draftButton.disabled = active;
            }
        };
        if (sendLabel) {
            sendLabel.setAttribute('data-label', sendLabel.textContent);
        }
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (sending) {
                return;
            }
            var pending = false;
            Array.prototype.forEach.call(fields(), function (field) {
                if (field.getAttribute('data-required') === '1' && !valid(field)) {
                    pending = true;
                }
            });
            if (pending) {
                notify('error', text.invalid);
                return;
            }
            var body = payload();
            setSending(true);
            BX.ajax.runComponentAction('belveb:motivation.campaign', 'submit', {
                mode: 'class',
                timeout: 120,
                signedParameters: root.getAttribute('data-signed') || '',
                data: { payload: JSON.stringify(body) }
            }).then(function () {
                setSending(false);
                clearDraft();
                resetForm();
                notify('success', text.sent);
            }, function (response) {
                setSending(false);
                var message = response && response.errors && response.errors[0] ? response.errors[0].message : '';
                notify('error', message || text.invalid);
            });
        });
    });
})();
