(function () {
    const ready = function (fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
            return;
        }
        fn();
    };

    ready(function () {
        document.querySelectorAll('[data-belveb-balance]').forEach(function (root) {
            const ranges = Array.from(root.querySelectorAll('[data-belveb-balance-range]'));
            const shape = root.querySelector('[data-belveb-balance-shape]');
            const note = root.querySelector('[data-belveb-balance-note]');
            if (ranges.length === 0) {
                return;
            }
            let names = [];
            try {
                const parsed = JSON.parse(root.getAttribute('data-names') || '[]');
                names = Array.isArray(parsed) ? parsed : [];
            } catch (error) {
                names = [];
            }
            const highlight = root.getAttribute('data-highlight') === 'max' ? 'max' : 'min';
            const phraseOf = function (many) {
                const key = highlight === 'max'
                    ? (many ? 'data-phrase-max-many' : 'data-phrase-max')
                    : (many ? 'data-phrase-min-many' : 'data-phrase-min');
                return root.getAttribute(key) || '';
            };
            const cx = 159;
            const cy = 128;
            const radius = 99;
            const paint = function () {
                const values = ranges.map(function (range) {
                    return Number(range.value);
                });
                const points = values.map(function (value, index) {
                    const angle = -Math.PI / 2 + (2 * Math.PI * index) / values.length;
                    const distance = (value / 10) * radius;
                    const x = Math.round((cx + Math.cos(angle) * distance) * 10) / 10;
                    const y = Math.round((cy + Math.sin(angle) * distance) * 10) / 10;
                    return x + ',' + y;
                });
                if (shape) {
                    shape.setAttribute('points', points.join(' '));
                }
                ranges.forEach(function (range, index) {
                    const score = range.parentElement.querySelector('[data-belveb-balance-score]');
                    if (score) {
                        score.textContent = String(values[index]);
                    }
                    range.style.setProperty('--fill', ((values[index] - 1) / 9) * 100 + '%');
                });
                let extreme = null;
                const chosen = [];
                values.forEach(function (value, index) {
                    if (extreme === null || (highlight === 'max' ? value > extreme : value < extreme)) {
                        extreme = value;
                        chosen.length = 0;
                        chosen.push(index);
                    } else if (value === extreme) {
                        chosen.push(index);
                    }
                });
                if (note && chosen.length > 0) {
                    const many = chosen.length > 1;
                    const parts = phraseOf(many).split('#NAME#');
                    note.replaceChildren(document.createTextNode(parts[0] || ''));
                    chosen.forEach(function (index, order) {
                        if (many && order > 0) {
                            note.append(document.createTextNode(order === chosen.length - 1 ? ' и ' : ', '));
                        }
                        if (many) {
                            note.append(document.createTextNode('«'));
                        }
                        const name = document.createElement('strong');
                        name.textContent = names[index] || '';
                        note.append(name);
                        if (many) {
                            note.append(document.createTextNode('»'));
                        }
                    });
                    if (parts.length > 1) {
                        note.append(document.createTextNode(parts.slice(1).join('#NAME#')));
                    }
                }
            };
            ranges.forEach(function (range) {
                range.addEventListener('input', paint);
            });
        });
    });
}());
