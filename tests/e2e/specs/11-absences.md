---
id: absences
title: Отсутствия в профиле
paths:
  - components/belveb/profile.header/**/*
  - php_interface/include/classes/AbsenceInstaller.php
  - php_interface/include/classes/Absence/**/*
  - php_interface/include/lang/ru/classes/AbsenceInstaller.php
  - templates/belvebcorp/images/icon-absence-*.svg
  - tools/create_absence_hlblock.php
urls:
  - /profile/
priority: normal
readonly: true
---

# Тест: Отсутствия в профиле

## Описание
Проверка формы ручного отсутствия в режиме редактирования профиля. Запись в базу не создаётся. CRUD с restore — `13-absences-crud.md`.

**Deterministic:** `tests/e2e/tests/deterministic/absences-ui.spec.ts` — секция `[data-testid="profile-absences-section"]` (`data-absences-ready="true"` после `list`); форма `[data-testid="profile-absence-form"]`.

## Предусловия
- Auth `admin`, ширина ≥ 1560px
- HL-блок может отсутствовать (пустой список допустим)

## Шаги (spec покрывает)
1. `/profile/` → «Редактировать профиль» → секция «Отсутствия»
2. «Добавить отсутствие» → форма `profile-absence-form`: заголовок «Новое отсутствие», типы Больничный / Командировка / Обучение, Отпуск с замком
3. Номер листа только для больничного; чипы 3 и 14 дней; кнопки «Добавить» и «Отмена» внутри формы
4. Нет open-end, замещающего, уведомления руководителю, блока видимости
5. Чип 3 дня заполняет дату окончания; «Добавить» без валидных дат → `role="alert"` с текстом ошибки, без ajax create
6. «Отмена» в форме закрывает форму
7. Чужие записи (в т.ч. self sick admin 11–20.12.2026, id 43) не изменять

## Ожидаемый результат
- HTTP 200, без PHP/JS ошибок
- Записи в HL не создаются