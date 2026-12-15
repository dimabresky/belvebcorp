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
  - tests/e2e/tests/deterministic/absences-crud.spec.ts
urls:
  - /profile/
priority: normal
readonly: false
restore: true
---

# Тест: CRUD отсутствия в профиле

## Описание
Создание/удаление своей записи `source=self` под `admin` с обязательным restore.

**Deterministic:** `tests/e2e/tests/deterministic/absences-crud.spec.ts`.

Маркер `E2E-TEST-<unix>` (≤20) в `UF_NUM` / `#profile-abs-num`. Удалять только записи прогона. **Не трогать** id **43** (sick 11–20.12.2026). HR-записи не менять.

Read-only UI — `11-absences.md`.

## Предусловия
- Auth `admin`, HL установлен, ширина ≥ 1560px

## Шаги (spec покрывает)
0. `list` → снимок id; `pickFreePastRange` без пересечений (включая 11–20.12.2026)
1. Ajax `create` sick с маркером и закрытым периодом в прошлом
2. Повторный `create` на те же даты → overlap error
3. Reload, edit mode: строка с «Лист № MARKER» в `[data-testid="profile-absences-section"]`
4. UI «Удалить» в строке (scoped к `[data-testid="profile-absences-section"]`) → тост «Отсутствие удалено.»
5. `finally`: ajax `delete` при сбое UI; `list`: id записей с `num` `E2E-TEST-*` = снимок маркеров (не полный список — параллельный `absence-self-api` допустим)

## Ожидаемый результат
- После прогона список совпадает со снимком
- Завершённые self-записи: кнопки «Изменить» нет (удаление допустимо по ТЗ PR3)