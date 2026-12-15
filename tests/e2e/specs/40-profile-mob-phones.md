---
id: profile-mob-phones
title: Дополнительные мобильные телефоны профиля
paths:
  - components/belveb/profile.header/**/*
  - components/belveb/employers.directory/**/*
  - php_interface/include/classes/User/MobPhones.php
  - php_interface/include/classes/User/ProfileMobPhones.php
urls:
  - /profile/
  - /employers/
priority: normal
readonly: false
restore: true
---

# Тест: UF_MOB_PHONE — редактирование и просмотр

## Описание

Playwright: `tests/e2e/tests/deterministic/profile-mob-phones.spec.ts` (входит в `npm run test:deterministic` после Deploy Dev). Один serial-сценарий под admin/dev (`playwright/.auth/user.json`): сохранить дополнительные мобильные (`UF_MOB_PHONE`), проверить просмотр/редактирование после reload, шторку справочника и `/profile/<id>/`. При полном лимите (5) временно заменяет два слота тестовыми номерами. **Restore** в `finally`: 2–3 попытки save + reload + сверка baseline; при провале restore — явный fail. Если baseline не удалось считать, сценарий не меняет данные (`test.skip`).

## Предусловия

- `DEV_SITE_LOGIN` / `DEV_SITE_PASSWORD` (auth setup)
- Ширина окна ≥ 1560px
- Проект `deterministic`, `workers: 1` (в CI) — не параллелить с другими mutating-spec на том же admin-профиле

## Шаги (один тест)

1. Захват baseline в edit без save.
2. Save тестовых extras (с учётом лимита 5), reload, проверка view + edit.
3. Справочник: дождаться `#employers-data` (attached) и списка; если строки текущего пользователя нет в первой странице (50), найти через поиск по фрагменту тестового доп. номера и открыть шторку кнопкой `button[data-person="<userId>"]`; вкладка «Контакты» — основной и доп. мобильные; затем `/profile/<userId>/`.
4. `finally`: restore baseline с повторами.

## Ожидаемый результат

- Тестовые номера видны после сохранения и перезагрузки
- После restore — исходные мобильные из шага 1