---
id: absence-self-api
title: API ручных отсутствий в профиле (бэкенд)
paths:
  - php_interface/include/classes/Absence/SelfPolicy.php
  - php_interface/include/classes/Absence/AbsenceService.php
  - php_interface/include/classes/Absence/RecordService.php
  - php_interface/include/classes/Absence/Badge.php
  - php_interface/include/classes/Absence/Period.php
  - components/belveb/profile.header/class.php
urls:
  - /profile/
priority: normal
readonly: false
restore: true
---

# Тест: API ручных отсутствий (sick / trip / training)

## Описание

Playwright: `tests/e2e/tests/deterministic/absence-self-api.spec.ts`. Проверка серверной логики **без изменения UI**: `BX.ajax.runComponentAction('belveb:profile.header', …)` под admin. Создаётся и удаляется **своя** запись `source=self`, тип `trip`, с обязательным концом периода. Негативные вызовы: `type=vacation`, открытый период без даты окончания. **Restore:** удалить тестовую запись в `finally`, список по `list` совпадает со снимком id.

## Предусловия

- Auth setup (`playwright/.auth/user.json`)
- HL-блок `belveb_absence` установлен
- Ширина ≥ 1560px не обязательна (только API)

## Шаги

1. Открыть `/profile/`, из inline `payload` считать `signedParameters` и `card.COMPONENT`.
2. `list` → `today`, снимок id всех записей.
3. Подобрать прошедший период `start`–`end` (оба ≤ `today`), без пересечения с существующими записями (анализ `items` из `list`).
4. `create` с `type: 'trip'`, `open: 'N'`, пустой `num` → `status=success`, в `items` есть запись с `type=trip`, `source=self`, `canEdit=true`.
5. `create` с `type: 'vacation'` и теми же датами → ошибка (`BELVEB_ABSENCE_ERR_TYPE_PROFILE` или локализованный текст).
6. `create` с `open: 'Y'`, без `end` → ошибка (`BELVEB_ABSENCE_ERR_END_REQUIRED` или текст про последний день).
7. `delete` для id записи шага 4 → success.
8. Повторный `list`: множество id = снимок шага 2.

## Ожидаемый результат

- Trip создаётся и удаляется только через API
- Vacation и открытый период без конца отклоняются сервером
- Чужие записи не затронуты