---
id: notify-api
title: Уведомления — API только чтение
paths:
  - components/belveb/notify/**/*
  - php_interface/include/classes/Notify/**/*
  - php_interface/include/classes/Notify/Dispatcher.php
  - php_interface/include/classes/Notify/DispatchAgent.php
  - php_interface/include/classes/Notify/DispatchSettings.php
  - php_interface/include/classes/NotifyInstaller.php
  - tools/create_notify_tables.php
urls:
  - /
priority: normal
readonly: true
---

# Тест: Уведомления — API только чтение

## Описание
Проверка действий компонента `belveb:notify` с главной. Запись не создавать: действия `read`, `readAll` и `hide` запрещены. Перехват только читает ответ.

Пока на стенде не запускали `php local/tools/create_notify_tables.php`, шаг 2 может вернуть ошибку `BELVEB_NOTIFY_STORAGE`. Это ожидаемо.

## Предусловия
- Ширина окна 1560px
- Шаги 1–4 — вход под `admin`
- Шаг 5 — отдельный контекст без входа. Если сайт в закрытом режиме — шаг пропускается, как в спеке 21
- `sessid` подставляет `BX.ajax.runComponentAction`, в HTML его нет

## Шаги выполнения

1. Под `admin` открыть `/`. HTTP 200. Нет `Fatal error`, `Warning:`, `Notice:` и ошибок JavaScript.

2. В странице вызвать `BX.ajax.runComponentAction('belveb:notify', 'unread', { mode: 'class', data: {} })`.
   - `status=success`
   - `unread` — целое ≥ 0
   - `latestId` — целое ≥ 0
   - `pollAfter=30`
   - `seenId` — целое ≥ 0
   - `now` — ISO 8601 с поясом (`+03:00` или `Z`)
   - Если таблиц нет: `status=error`, код `BELVEB_NOTIFY_STORAGE`. Это допустимо до запуска установщика.

3. `BX.ajax.runComponentAction('belveb:notify', 'list', { mode: 'class', data: { limit: 5 } })`.
   - `status=success`
   - `items` — массив не длиннее 5. Пустой список допустим.
   - У каждого элемента: `id` > 0, `type` из `meeting|birthday|urgent`, `isRead` boolean, `createdAt` ISO с поясом. В `view` нет полей `url` и `link`.
   - `nextCursor` — целое или `null`.
   - Если таблиц нет: та же ошибка `BELVEB_NOTIFY_STORAGE`, что в шаге 2.

4. `list` с `limit=500` → ошибка `BELVEB_NOTIFY_LIMIT`.

5. `list` с `{ page: 1, filter: 'read' }`:
   - `status=success`
   - есть целые `total`, `page`, `pages` (`page` ≥ 1, `pages` ≥ 1, `total` ≥ 0)
   - `counts`: `BX.ajax.runComponentAction('belveb:notify', 'counts', { mode: 'class', data: {} })` → `status=success`, `all = unread + read`

6. Отдельный контекст без входа: POST `unread` → отказ (401). Если сайт в закрытом режиме — шаг пропускается.

7. Данные на сайте не меняются. Не вызывать `read`, `readAll`, `hide` и не создавать уведомления.

## Ожидаемый результат
- Авторизованный пользователь читает `unread` и `list` без записи
- Гость получает 401
- Некорректный `limit` даёт `BELVEB_NOTIFY_LIMIT`
