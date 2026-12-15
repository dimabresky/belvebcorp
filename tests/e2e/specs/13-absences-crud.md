---
id: absences-crud
title: CRUD отсутствия в профиле
paths:
  - components/belveb/profile.header/**/*
  - php_interface/include/classes/AbsenceInstaller.php
  - php_interface/include/classes/Absence/**/*
  - php_interface/include/lang/ru/classes/Absence/**/*
  - php_interface/include/lang/ru/classes/AbsenceInstaller.php
  - tools/create_absence_hlblock.php
urls:
  - /profile/
priority: normal
readonly: false
restore: true
---

# Тест: CRUD отсутствия в профиле

## Описание
Проверка создания, правки, закрытия («Вышел(а) на работу») и удаления **своих** ручных записей (`source=self`, типы sick / trip / training) в секции «Отсутствия» профиля под `admin`. Спецификация **записывает** в HL-блок `belveb_absence` через UI / ajax-действия компонента `belveb:profile.header` (`list`, `create`, `update`, `delete`, `markReturned`) и обязана удалить все свои записи.

Playwright (deterministic): `tests/e2e/tests/deterministic/absences-crud.spec.ts`.

Маркер тестовых записей — номер листа нетрудоспособности вида `E2E-TEST-<unix_sec>` (≤20 символов, поле `UF_NUM` / `#profile-abs-num`). Для trip/training маркер в `num` не обязателен; отличать записи прогона по периоду и отсутствию в снимке шага 0. Кадровые отпуска/командировки (`source=hr`) не изменять. Запись admin id **43** (больничный 11–20.12.2026) — не трогать.

Read-only UI формы — в `11-absences.md`.

## Предусловия
- Пользователь авторизован под `admin`
- Ширина окна ≥ 1560px
- HL-блок установлен
- Только `/profile/` своего профиля

## Шаги выполнения

0. **Снимок.** `list` через UI или ajax. Зафиксировать все `id`, типы, периоды. Выбрать свободный закрытый период в прошлом (sick: `start` и `end` ≤ `today`) без пересечений (включая 11–20.12.2026). Если нет окна — остановить прогон.

1. **Создать sick.** «Добавить отсутствие», тип «Больничный», свободные даты, `num = E2E-TEST-<ts>`. «Добавить» → тост «Отсутствие добавлено.»

2. **Персистентность.** Reload + edit + запись с маркером на месте.

3. **Валидация.** Ajax `create` с пересечением и с `end < start` → ошибки без новых id.

4. **Редактирование.** «Изменить», сдвинуть дату окончания в том же окне, «Сохранить изменения».

5. **markReturned.** Если нет текущего окна — честно пропустить. Иначе отдельная запись sick с периодом, включающим `today`, без пересечений → «Вышел(а) на работу».

6. **HR read-only.** При наличии `source=hr` — нет кнопок редактирования.

7. **Очистка.** Удалить все записи прогона (по маркеру или id, созданным в шагах 1 и 5). Список = снимок шага 0.

## Ожидаемый результат
- Создание/правка/закрытие/удаление self sick работает
- После очистки список совпадает со снимком
- id 43 и HR-записи не изменены