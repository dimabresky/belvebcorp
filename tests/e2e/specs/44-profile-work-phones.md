---
id: profile-work-phones
title: Доп. рабочие UF_WORK_PHONE (deterministic)
readonly: false
restore: true
components:
  - components/belveb/profile.header/**/*
  - components/belveb/employers.directory/**/*
  - php_interface/include/classes/User/WorkPhones.php
  - php_interface/include/classes/User/ProfileWorkPhones.php
  - php_interface/include/classes/People/DirectorySearch.php
  - php_interface/include/classes/People/WorkPhoneUtmSearch.php
  - tests/e2e/tests/deterministic/profile-work-phones.spec.ts
---

Playwright: `tests/e2e/tests/deterministic/profile-work-phones.spec.ts` (входит в `npm run test:deterministic` после Deploy Dev). Один serial-сценарий под admin/dev (`playwright/.auth/user.json`): сохранить дополнительные рабочие (`UF_WORK_PHONE`), проверить просмотр/редактирование после reload, шторку справочника (поиск по фрагменту номера) и `/profile/<id>/`. При полном лимите (5) временно заменяет два слота тестовыми номерами. **Restore** в `finally`: 2–3 попытки save + reload + сверка baseline; при провале restore — явный fail. Если baseline не удалось считать, сценарий не меняет данные (`test.skip`).

- Проект `deterministic`, `workers: 1` (в CI) — не параллелить с другими mutating-spec на том же admin-профиле