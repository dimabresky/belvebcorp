(function () {
    var ready = function (run) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', run);
            return;
        }
        run();
    };

    ready(function () {
        var gallery = document.querySelector('[data-news-gallery]');
        if (gallery && window.BX && BX.BelvebPhotoSwipe && BX.BelvebPhotoSwipe.Lightbox && BX.BelvebPhotoSwipe.Core) {
            var lightbox = new BX.BelvebPhotoSwipe.Lightbox({
                gallery: gallery,
                children: 'a[data-pswp-width]',
                pswpModule: BX.BelvebPhotoSwipe.Core
            });
            lightbox.init();
        }
        if (gallery) {
            var track = gallery.querySelector('[data-news-gallery-track]');
            var prev = gallery.querySelector('[data-news-gallery-prev]');
            var next = gallery.querySelector('[data-news-gallery-next]');
            var photos = track ? track.querySelectorAll('a') : [];
            var cols = parseInt(gallery.style.getPropertyValue('--news-gallery-cols'), 10) || 3;
            var index = 0;
            var startY = 0;
            var axis = '';
            var visibleCols = function () {
                return window.matchMedia('(max-width: 700px)').matches ? 1 : cols;
            };
            var place = function () {
                if (!track) {
                    return;
                }
                var shown = visibleCols();
                var max = Math.max(0, photos.length - shown);
                if (photos.length <= shown) {
                    track.style.transform = '';
                    if (prev) {
                        prev.hidden = true;
                    }
                    if (next) {
                        next.hidden = true;
                    }
                    return;
                }
                if (index < 0) {
                    index = 0;
                }
                if (index > max) {
                    index = max;
                }
                var step = photos.length > 1
                    ? photos[1].offsetLeft - photos[0].offsetLeft
                    : photos[0].offsetWidth;
                track.style.transform = 'translateX(' + (-index * step) + 'px)';
                if (prev) {
                    prev.hidden = index === 0;
                }
                if (next) {
                    next.hidden = index >= max;
                }
            };
            if (prev) {
                prev.addEventListener('click', function () {
                    index -= 1;
                    place();
                });
            }
            if (next) {
                next.addEventListener('click', function () {
                    index += 1;
                    place();
                });
            }
            var view = gallery.querySelector('.belveb-news-gallery__view');
            var dragging = false;
            var moved = false;
            var startX = 0;
            var startShift = 0;
            var stepSize = function () {
                if (!photos.length) {
                    return 0;
                }
                return photos.length > 1
                    ? photos[1].offsetLeft - photos[0].offsetLeft
                    : photos[0].offsetWidth;
            };
            var canSlide = function () {
                return !!track && photos.length > visibleCols();
            };
            if (view && track) {
                var onMove = function (event) {
                    if (!dragging) {
                        return;
                    }
                    var delta = event.clientX - startX;
                    if (axis === '' && event.pointerType !== 'mouse') {
                        var vertical = event.clientY - startY;
                        if (Math.abs(vertical) < 8 && Math.abs(delta) < 8) {
                            return;
                        }
                        if (Math.abs(vertical) > Math.abs(delta)) {
                            dragging = false;
                            window.removeEventListener('pointermove', onMove);
                            window.removeEventListener('pointerup', endDrag);
                            window.removeEventListener('pointercancel', endDrag);
                            view.classList.remove('is-dragging');
                            track.style.transition = '';
                            place();
                            return;
                        }
                        axis = 'x';
                    }
                    if (Math.abs(delta) > 4) {
                        moved = true;
                    }
                    var step = stepSize();
                    var maxShift = -Math.max(0, photos.length - visibleCols()) * step;
                    var shift = startShift + delta;
                    if (shift > 0) {
                        shift = shift / 3;
                    } else if (shift < maxShift) {
                        shift = maxShift + (shift - maxShift) / 3;
                    }
                    track.style.transform = 'translateX(' + shift + 'px)';
                };
                var endDrag = function (event) {
                    if (!dragging) {
                        return;
                    }
                    dragging = false;
                    window.removeEventListener('pointermove', onMove);
                    window.removeEventListener('pointerup', endDrag);
                    window.removeEventListener('pointercancel', endDrag);
                    view.classList.remove('is-dragging');
                    track.style.transition = '';
                    if (event.type !== 'pointercancel') {
                        var delta = event.clientX - startX;
                        var step = stepSize();
                        if (step > 0 && Math.abs(delta) > step * 0.2) {
                            index += delta < 0 ? 1 : -1;
                        }
                    }
                    place();
                };
                view.addEventListener('pointerdown', function (event) {
                    if (!canSlide() || event.button !== 0 || dragging) {
                        return;
                    }
                    if (event.pointerType === 'mouse') {
                        event.preventDefault();
                    }
                    dragging = true;
                    moved = false;
                    axis = event.pointerType === 'mouse' ? 'x' : '';
                    startX = event.clientX;
                    startY = event.clientY;
                    startShift = -index * stepSize();
                    track.style.transition = 'none';
                    view.classList.add('is-dragging');
                    window.addEventListener('pointermove', onMove);
                    window.addEventListener('pointerup', endDrag);
                    window.addEventListener('pointercancel', endDrag);
                });
                view.addEventListener('dragstart', function (event) {
                    event.preventDefault();
                });
                track.addEventListener('click', function (event) {
                    if (!moved) {
                        return;
                    }
                    event.preventDefault();
                    event.stopPropagation();
                    moved = false;
                }, true);
            }
            window.addEventListener('resize', place);
            place();
        }

        var form = document.querySelector('[data-news-form]');
        var like = document.querySelector('[data-news-like]');
        if (!form && !like) {
            return;
        }

        var post = function (body) {
            return fetch('/local/ajax/news_reaction.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                body: body
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('news');
                }
                return response.json();
            });
        };

        if (like && form) {
            like.addEventListener('click', function () {
                var body = new URLSearchParams();
                body.set('sessid', form.getAttribute('data-sessid') || '');
                body.set('action', 'like');
                body.set('id', form.getAttribute('data-news-id') || '');
                post(body).then(function (data) {
                    like.classList.toggle('is-liked', !!data.liked);
                    like.setAttribute('aria-pressed', data.liked ? 'true' : 'false');
                    var icon = like.querySelector('img');
                    if (icon) {
                        icon.src = data.liked ? (like.getAttribute('data-like-on') || '') : (like.getAttribute('data-like-off') || '');
                    }
                    var count = like.querySelector('[data-news-like-count]');
                    if (count) {
                        count.textContent = String(data.likes || 0);
                    }
                }).catch(function () {});
            });
        }

        var commentLink = document.querySelector('[data-news-comments-link]');
        if (commentLink) {
            commentLink.addEventListener('click', function (event) {
                var comments = document.querySelector('[data-news-comments]');
                var target = comments && !comments.hidden ? comments : form;
                if (!target) {
                    return;
                }
                event.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        }

        if (!form) {
            return;
        }

        var box = form.querySelector('[data-news-form-box]');
        var text = form.querySelector('[data-news-text]');
        var counter = form.querySelector('[data-news-counter]');
        var mention = form.querySelector('[data-news-mention]');
        var cancel = form.querySelector('[data-news-cancel]');
        var parentId = 0;

        var reset = function () {
            parentId = 0;
            if (text) {
                text.value = '';
            }
            if (counter) {
                counter.textContent = '0/10000';
            }
            if (mention) {
                mention.hidden = true;
                mention.textContent = '';
            }
            if (box) {
                box.classList.remove('is-reply');
            }
            if (cancel) {
                cancel.hidden = true;
            }
        };

        if (text && counter) {
            text.addEventListener('input', function () {
                counter.textContent = String(text.value.length) + '/10000';
            });
        }
        if (cancel) {
            cancel.addEventListener('click', reset);
        }

        document.addEventListener('click', function (event) {
            var button = event.target.closest('[data-news-reply]');
            if (!button) {
                return;
            }
            parentId = parseInt(button.getAttribute('data-parent') || '0', 10) || 0;
            if (mention) {
                mention.hidden = false;
                mention.textContent = '@' + (button.getAttribute('data-name') || '');
            }
            if (box) {
                box.classList.add('is-reply');
            }
            if (cancel) {
                cancel.hidden = false;
            }
            if (text) {
                text.focus();
            }
            form.scrollIntoView({ block: 'nearest' });
        });

        var send = form.querySelector('[data-news-send]');
        if (!send || !text) {
            return;
        }
        send.addEventListener('click', function () {
            var value = text.value.trim();
            if (value === '') {
                return;
            }
            var body = new URLSearchParams();
            body.set('sessid', form.getAttribute('data-sessid') || '');
            body.set('action', 'comment');
            body.set('id', form.getAttribute('data-news-id') || '');
            if (parentId > 0) {
                body.set('parent', String(parentId));
            }
            body.set('text', value);
            send.disabled = true;
            post(body).then(function (data) {
                var comments = document.querySelector('[data-news-comments]');
                if (comments) {
                    comments.hidden = false;
                }
                var title = form.querySelector('[data-news-form-title]');
                if (title && title.getAttribute('data-title')) {
                    title.textContent = title.getAttribute('data-title');
                }
                var list = document.querySelector('[data-news-thread]');
                if (list) {
                    var node = document.createElement('article');
                    node.className = 'belveb-news-comments__item' + (data.parentId > 0 ? ' belveb-news-comments__item--reply' : '');
                    node.setAttribute('data-comment-id', String(data.id || ''));
                    var person = document.createElement('div');
                    person.className = 'belveb-news-comments__person';
                    var avatar = document.createElement('span');
                    avatar.className = 'belveb-news-comments__avatar';
                    if (data.photo) {
                        var photo = document.createElement('img');
                        photo.src = data.photo;
                        photo.alt = '';
                        photo.width = 50;
                        photo.height = 50;
                        avatar.appendChild(photo);
                    } else {
                        var letter = document.createElement('span');
                        letter.textContent = (data.name || '').slice(0, 1);
                        avatar.appendChild(letter);
                    }
                    var bodyNode = document.createElement('div');
                    var head = document.createElement('p');
                    head.className = 'belveb-news-comments__head';
                    var name = document.createElement('strong');
                    name.textContent = data.name || '';
                    var time = document.createElement('time');
                    time.textContent = data.date || '';
                    head.appendChild(name);
                    head.appendChild(time);
                    var message = document.createElement('p');
                    message.className = 'belveb-news-comments__text';
                    message.textContent = data.text || '';
                    bodyNode.appendChild(head);
                    bodyNode.appendChild(message);
                    var actions = document.createElement('p');
                    actions.className = 'belveb-news-comments__actions';
                    var reply = document.createElement('button');
                    reply.type = 'button';
                    reply.setAttribute('data-news-reply', '');
                    reply.setAttribute('data-parent', String(data.id || ''));
                    reply.setAttribute('data-name', data.name || '');
                    reply.textContent = form.getAttribute('data-reply-label') || '';
                    actions.appendChild(reply);
                    bodyNode.appendChild(actions);
                    person.appendChild(avatar);
                    person.appendChild(bodyNode);
                    node.appendChild(person);
                    var root = data.parentId > 0 ? list.querySelector('[data-comment-id="' + data.parentId + '"]') : null;
                    if (root) {
                        root.appendChild(node);
                    } else {
                        list.appendChild(node);
                    }
                }
                var total = document.querySelector('[data-news-comment-count]');
                if (total && typeof data.comments === 'number') {
                    total.textContent = String(data.comments);
                }
                reset();
            }).catch(function () {}).finally(function () {
                send.disabled = false;
            });
        });
    });
})();
