---
id: profile-email
title: Редактируемый email в профиле
paths:
  - components/belveb/profile.header/**/*
  - components/belveb/employers.directory/**/*
  - php_interface/include/classes/User/ProfileEmail.php
urls:
  - /profile/
  - /employers/
priority: normal
readonly: false
restore: true
---

# Тест: EMAIL — редактирование и просмотр

## Описание

Playwright: `tests/e2e/tests/deterministic/profile-email.spec.ts` (входит в `npm run test:deterministic` после Deploy Dev). Один serial-сценарий под admin/dev: изменить **свой** `EMAIL`, проверить клиентскую ошибку на невалидном формате без сохранения, просмотр после reload, шторку справочника и `/profile/<id>/`. Маркер: `e2e.test.profile.*@example.com`. **Restore** в `finally`: 2–3 попытки save + reload + сверка baseline; при провале restore — явный fail. Если baseline не удалось считать, сценарий не меняет данные (`test.skip`).

## Предусловия

- `DEV_SITE_LOGIN` / `DEV_SITE_PASSWORD` (auth setup)
- Ширина окна ≥ 1560px
- Проект `deterministic`, `workers: 1` — не параллелить с другими mutating-spec на том же admin-профиле

## Шаги (один тест)

1. Захват baseline `#profile-email` в edit без save.
2. Невалидный email → «Сохранить изменения» → ошибка валидации, режим edit остаётся.
3. Save маркированного тестового email, reload, проверка view + edit.
4. Справочник: шторка текущего пользователя, вкладка «Контакты» — почта; затем `/profile/<userId>/`.
5. `finally`: restore baseline с повторами.

## Ожидаемый результат

- Тестовый email виден после сохранения и перезагрузки
- После restore — исходный email из шага 1

## Риски (документация)

- Импорт УП (`UpImport/EmployeeSync`) **не** перезаписывает `EMAIL`; логин — `up{табельный}`, не привязан к почте.
- LDAP-аутентификация по email не меняется; смена `EMAIL` не меняет `LOGIN`.