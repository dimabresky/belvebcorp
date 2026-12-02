---
id: access-roles
title: Права ролей (матрица ACCESS_MATRIX)
paths:
  - config/access_matrix.json
  - tools/setup_access.php
  - php_interface/include/classes/Access/**/*
  - tests/e2e/tests/access/**/*
  - docs/access/**/*
urls:
  - /
  - /employers/
  - /profile/
  - /bitrix/admin/
priority: normal
readonly: true
---

# Тест: права ролей по матрице

## Предусловия

- Прогон только чтение: без POST/PUT/DELETE (кроме логина в setup).
- Роли без `ROLE_*_LOGIN` / `ROLE_*_PASSWORD` в env — skipped, не failed.
- Проверки с `requires: TZ-1|TZ-3|feature:*` — `test.fixme` до `ACCESS_ENABLED_REQUIRES` на стенде/CI.

## Шаги

1. Запустить `npm run test:access` в `tests/e2e` (проект Playwright `access`).
2. Убедиться, что гость читает только `/`, `/about/` (включая board, supervisors, strategy-mission, holding) и `/leisure/`. Закрыты остальные публичные разделы: `/news/`, `/shop/`, `/discount/`, `/departments/`, `/canteen/`, `/resources/` и его лендинги, `/about/chronicle/`, `/about/obedineniya/`, а также `/employers/`, `/profile/`, `/booking/`, `/surveys/`. `/auth/` остаётся открытым.
3. Для ролей с кредами — выборочно сверить allow/deny для админ-страниц из `config/access_matrix.json`.
4. Артефакт: `test-results/access-report.json` (роль → pass/fail/skip по check id).

## Ожидаемый результат

- Повторный прогон детерминирован при неизменной матрице и стенде.
- Нет записей на сайт из тестов.