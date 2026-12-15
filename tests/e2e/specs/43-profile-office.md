---
id: profile-office
title: Редактируемый офис в профиле
paths:
  - components/belveb/profile.header/**/*
  - components/belveb/employers.directory/**/*
  - php_interface/include/classes/User/ProfileOffice.php
urls:
  - /profile/
  - /employers/
priority: normal
readonly: false
restore: true
---

# Тест: Офис (UF_ADDRESS) — редактирование и просмотр

## Описание

Playwright: `tests/e2e/tests/deterministic/profile-office.spec.ts` (входит в `npm run test:deterministic` после Deploy Dev). Один serial-сценарий под admin/dev: изменить **свой** офис (`UF_ADDRESS`, подпись «Офис»), проверить просмотр после reload, шторку справочника и `/profile/<id>/`. Маркер: `E2E-TEST-PROFILE-OFFICE-*`. **Restore** в `finally`: 2–3 попытки save + reload + сверка baseline; при провале restore — явный fail. Если baseline не удалось считать, сценарий не меняет данные (`test.skip`).

Значение — произвольная строка (не справочник), максимум 255 символов.

## Предусловия

- `DEV_SITE_LOGIN` / `DEV_SITE_PASSWORD` (auth setup)
- Ширина окна ≥ 1560px
- Проект `deterministic`, `workers: 1` — не параллелить с другими mutating-spec на том же admin-профиле

## Шаги (один тест)

1. Захват baseline `#profile-office` в edit без save.
2. В edit подставить в DOM >255 code points (256×«а») без `input`-события, «Сохранить изменения» → клиентская ошибка (`BELVEB_PROFILE_OFFICE_INVALID`), режим edit остаётся, запрос на сервер не уходит.
3. Save маркированного тестового офиса, reload, проверка view (`[data-testid="profile-office-value"]`) + edit.
4. Справочник: шторка текущего пользователя, вкладка «Контакты» — адрес; затем `/profile/<userId>/`.
5. `finally`: restore baseline с повторами.

## Ожидаемый результат

- Тестовый офис виден после сохранения и перезагрузки
- После restore — исходное значение из шага 1

## Риски (документация)

- Импорт УП (`UpImport/EmployeeSync::buildFields`) **не** перезаписывает `UF_ADDRESS`; при синхронизации из УП офис в профиле не меняется.