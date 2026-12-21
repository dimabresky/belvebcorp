# Индекс тестовых спецификаций

Этот файл описывает все E2E-тесты и помогает выбрать релевантные при изменениях в коде.

## Как использовать

### Выбор тестов по изменённым файлам

```bash
npm run select -- templates/belvebcorp/header.php components/belveb/booking/class.php
```

Скрипт анализирует изменённые файлы и выбирает релевантные спецификации на основе поля `paths` в YAML frontmatter каждого теста.

### Fallback на smoke-тесты

Если ни один тест не соответствует изменённым файлам, скрипт выбирает все тесты с `priority: smoke`:
- `01-home-page.md` — базовая проверка главной страницы
- `02-navigation.md` — навигация между разделами

Smoke-тесты гарантируют, что сайт жив и доступен даже при неизвестных изменениях.

## Список тестов

### Smoke (приоритетные)

| ID | Файл | Описание | Затрагиваемые файлы |
|----|------|----------|---------------------|
| `home-page` | 01-home-page.md | Загрузка главной страницы | `templates/belvebcorp/header.php`, `templates/belvebcorp/footer.php`, `templates/belvebcorp/pages/home.php`, `templates/belvebcorp/lang/ru/pages/home.php`, `php_interface/init.php`, `php_interface/include/*.php`, `php_interface/include/classes/Landing/**/*.php`, `components/belveb/home.employees/**/*`, `components/belveb/home.events/**/*` |
| `navigation` | 02-navigation.md | Навигация по разделам | `templates/belvebcorp/header.php`, `templates/belvebcorp/components/bitrix/menu/**/*`, `templates/belvebcorp/components/bitrix/breadcrumb/**/*` |

### Normal (обычные)

| ID | Файл | Описание | Затрагиваемые файлы |
|----|------|----------|---------------------|
| `news-listing` | 03-news-listing.md | Список новостей | `templates/belvebcorp/pages/news.php`, `templates/belvebcorp/components/bitrix/news/**/*`, `templates/belvebcorp/components/bitrix/system.pagenavigation/**/*`, `templates/belvebcorp/lang/ru/pages/news.php`, `php_interface/include/classes/News*.php`, `php_interface/include/classes/RichText.php` |
| `news-detail` | 04-news-detail.md | Детальная страница новости | `templates/belvebcorp/components/bitrix/news/news/**/*`, `templates/belvebcorp/lang/ru/components/bitrix/news/**/*`, `php_interface/include/classes/News*.php`, `php_interface/include/classes/RichText.php` |
| `resources` | 05-resources.md | Страница ресурсов | `templates/belvebcorp/pages/resources.php`, `templates/belvebcorp/components/bitrix/news.list/resources/**/*`, `templates/belvebcorp/lang/ru/pages/resources.php`, `ajax/resources_*.php`, `components/belveb/resource.*/**/*`, `php_interface/include/classes/Resources*.php` |
| `booking-page` | 06-booking-page.md | Бронирование переговорных | `components/belveb/booking/**/*`, `modules/belveb.booking/**/*`, `ui/booking/**/*`, `ui/people-picker.php`, `php_interface/include/classes/Booking/**/*`, `php_interface/include/classes/People/**/*` |
| `booking-participants-capacity` | 35-booking-participants-capacity.md | Бронь: участников больше вместимости комнаты | `components/belveb/booking/**/*`, `ui/booking/**/*`, `templates/belvebcorp/js/booking/**/*`, `php_interface/include/classes/Booking/**/*` |
| `booking-mine-unique` | 41-booking-mine-unique.md | Мои бронирования — уникальные id, без дублей в списках (deterministic) | `components/belveb/booking.my/**/*`, `templates/belvebcorp/js/booking/**/*`, `php_interface/include/classes/Booking/BookingService.php`, `tests/e2e/tests/deterministic/booking-mine-unique.spec.ts` |
| `search` | 07-search.md | Глобальный поиск | `components/belveb/search.header/**/*`, `php_interface/include/classes/Site/GlobalSearch.php`, `php_interface/include/classes/People/Employees.php`, `php_interface/include/classes/People/DirectorySearch.php`, `templates/belvebcorp/header.php` |
| `header-search-employees` | 38-header-search-employees.md | Глобальный поиск — сотрудники в шапке, только чтение | `components/belveb/search.header/**/*`, `php_interface/include/classes/Site/GlobalSearch.php`, `php_interface/include/classes/People/Employees.php`, `php_interface/include/classes/People/DirectorySearch.php`, `php_interface/include/classes/User/ProfilePage.php`, `templates/belvebcorp/header.php` |
| `404-page` | 08-404-page.md | Страница 404 | `templates/belvebcorp/header.php`, `templates/belvebcorp/footer.php`, `urlrewrite.php`, `.htaccess`, `404.php`, `php_interface/include/404_include.php` |
| `sidebar-widgets` | 09-sidebar-widgets.md | Виджеты боковой панели | `templates/belvebcorp/header.php`, `templates/belvebcorp/lang/ru/header.php` |
| `job-instruction` | 10-job-instruction.md | Попап должностной инструкции | `templates/.default/snippets/**/*`, `templates/belvebcorp/src/app.css`, `templates/belvebcorp/styles.css`, `templates/belvebcorp/template_styles.css`, `components/belveb/profile.header/**/*`, `php_interface/include/classes/RichText.php`, `php_interface/include/classes/JobInstructions*.php`, `php_interface/include/classes/JobInstruction.php` |
| `absences` | 11-absences.md | Отсутствия в профиле (read-only UI) | `components/belveb/profile.header/**/*`, `php_interface/include/classes/AbsenceInstaller.php`, `php_interface/include/classes/Absence/**/*`, `templates/belvebcorp/images/icon-absence-*.svg`, `tests/e2e/tests/deterministic/absences-ui.spec.ts` |
| `profile-edit` | 12-profile-edit.md | Редактирование профиля (запись + restore) | `components/belveb/profile.header/**/*` |
| `profile-mob-phones` | 40-profile-mob-phones.md | Доп. мобильные UF_MOB_PHONE (deterministic, запись + restore) | `components/belveb/profile.header/**/*`, `components/belveb/employers.directory/**/*`, `php_interface/include/classes/User/MobPhones.php`, `php_interface/include/classes/User/ProfileMobPhones.php`, `tests/e2e/tests/deterministic/profile-mob-phones.spec.ts` |
| `profile-work-phones` | 44-profile-work-phones.md | Доп. рабочие UF_WORK_PHONE (deterministic, запись + restore + поиск) | `components/belveb/profile.header/**/*`, `components/belveb/employers.directory/**/*`, `php_interface/include/classes/User/WorkPhones.php`, `php_interface/include/classes/People/WorkPhoneUtmSearch.php`, `tests/e2e/tests/deterministic/profile-work-phones.spec.ts` |
| `profile-email` | 42-profile-email.md | Редактируемый EMAIL профиля (deterministic, запись + restore) | `components/belveb/profile.header/**/*`, `components/belveb/employers.directory/**/*`, `php_interface/include/classes/User/ProfileEmail.php`, `tests/e2e/tests/deterministic/profile-email.spec.ts` |
| `profile-office` | 43-profile-office.md | Редактируемый офис UF_ADDRESS (deterministic, запись + restore) | `components/belveb/profile.header/**/*`, `components/belveb/employers.directory/**/*`, `php_interface/include/classes/User/ProfileOffice.php`, `tests/e2e/tests/deterministic/profile-office.spec.ts` |
| `absences-crud` | 13-absences-crud.md | CRUD отсутствия в профиле (запись + restore) | `components/belveb/profile.header/**/*`, `php_interface/include/classes/AbsenceInstaller.php`, `php_interface/include/classes/Absence/**/*`, `php_interface/include/lang/ru/classes/Absence/**/*`, `tools/create_absence_hlblock.php`, `tests/e2e/tests/deterministic/absences-crud.spec.ts` |
| `absence-self-api` | 43-absence-self-api.md | API ручных отсутствий sick/trip/training (бэкенд, restore) | `php_interface/include/classes/Absence/SelfPolicy.php`, `php_interface/include/classes/Absence/AbsenceService.php`, `php_interface/include/classes/Absence/RecordService.php`, `php_interface/include/classes/Absence/Badge.php`, `php_interface/include/classes/Absence/Period.php`, `components/belveb/profile.header/class.php`, `tests/e2e/tests/deterministic/absence-self-api.spec.ts` |
| `profile-cover` | 14-profile-cover.md | Обложка профиля (запись + restore) | `components/belveb/profile.header/**/*`, `php_interface/include/classes/Profile/**/*`, `php_interface/include/classes/ProfileCoverInstaller.php`, `php_interface/include/lang/ru/classes/ProfileCoverInstaller.php`, `php_interface/include/events.php`, `tools/create_profile_cover.php` |
| `profile-colleague` | 36-profile-colleague.md | Профиль коллеги (только просмотр) | `components/belveb/profile.user/**/*`, `components/belveb/profile.header/**/*`, `components/belveb/employers.birthdays/**/*`, `php_interface/include/classes/User/ProfilePage.php`, `ui/people/person-card.php`, `templates/belvebcorp/header.php` |
| `avatar-initials` | 15-avatar-initials.md | Аватар с инициалами (read-only) | `ui/avatar.php`, `templates/belvebcorp/js/ui/avatar.js`, `php_interface/include/classes/User/**/*`, `components/belveb/employers.directory/**/*`, `components/belveb/profile.header/**/*`, `ui/booking/details.php`, `templates/belvebcorp/header.php` |
| `birthdays-congratulate` | 16-birthdays-congratulate.md | Поздравление коллеги (отправка отключена) | `components/belveb/employers.birthdays/**/*`, `php_interface/include/classes/Birthday/**/*`, `ui/birthday/**/*`, `ui/avatar-frame.php`, `templates/belvebcorp/js/ui/avatar-frame.js` |
| `home-employees` | 17-home-employees.md | Блок «Работники» на главной | `components/belveb/home.employees/**/*`, `components/belveb/employees.birthdays.home/**/*`, `components/belveb/birthday.congratulate/**/*`, `php_interface/include/classes/Birthday/**/*`, `php_interface/include/classes/People/**/*` |
| `home-events` | 18-home-events.md | Строка «Работники + События» | `components/belveb/home.employees/**/*`, `components/belveb/home.events/**/*`, `components/belveb/employees.birthdays.home/**/*`, `php_interface/include/classes/Home/**/*`, `php_interface/include/classes/Absence/**/*`, `php_interface/include/classes/People/**/*`, `templates/belvebcorp/pages/home.php` |
| `mediateka-list` | 19-mediateka-list.md | Медиатека: список, папка, фильтры | `components/belveb/media/**/*`, `components/belveb/media.list/**/*`, `php_interface/include/classes/Media/**/*`, `tools/seed_media.php`, `templates/belvebcorp/pages/mediateka.php`, `ui/pager.php`, `ui/date-range.php` |
| `mediateka-album` | 20-mediateka-album.md | Медиатека: альбом, выбор, PhotoSwipe, ZIP | `components/belveb/media/**/*`, `components/belveb/media.album/**/*`, `php_interface/include/classes/Media/**/*`, `ui/pagination.php`, `ui/loader.php`, `ui/photoswipe.php`, `templates/belvebcorp/js/photoswipe/**/*` |
| `home-photos` | 21-home-photos.md | Главная — «Фото компании» | `components/belveb/media.home/**/*`, `php_interface/include/classes/Media/**/*`, `ui/date-range.php`, `templates/belvebcorp/pages/home.php`, `tools/seed_media.php` |
| `notify-api` | 22-notify-api.md | Уведомления — API только чтение | `components/belveb/notify/**/*`, `php_interface/include/classes/Notify/**/*`, `php_interface/include/classes/NotifyInstaller.php`, `tools/create_notify_tables.php` |
| `notify-admin` | 23-notify-admin.md | Уведомления — админка, только чтение | `admin_pages/**/*`, `php_interface/include/classes/Notify/**/*`, `php_interface/include/classes/NotifyInstaller.php`, `php_interface/include/events.php` |
| `notify-bell` | 24-notify-bell.md | Уведомления — колокольчик в шапке, только чтение | `components/belveb/notify.bell/**/*`, `components/belveb/notify/**/*`, `php_interface/include/classes/Notify/**/*`, `templates/belvebcorp/header.php`, `templates/belvebcorp/lang/ru/header.php`, `templates/belvebcorp/js/notify/**/*`, `ui/avatar.php` |
| `notify-profile` | 25-notify-profile.md | Уведомления — Центр уведомлений в ЛК, только чтение | `components/belveb/notify.list/**/*`, `components/belveb/notify/**/*`, `php_interface/include/classes/Notify/**/*`, `templates/belvebcorp/js/notify/**/*`, `templates/belvebcorp/lang/ru/notify/**/*`, `ui/modal.php` |
| `notify-events` | 26-notify-events.md | Уведомления — приглашения и поздравления от событий | `php_interface/include/classes/Notify/BookingNotifier.php`, `php_interface/include/classes/Notify/BirthdayNotifier.php`, `php_interface/include/classes/Booking/BookingService.php`, `php_interface/include/events.php` |
| `awards-admin` | 27-awards-admin.md | Награды — административная часть | `admin_pages/belveb_awards_list.php`, `admin_pages/belveb_awards_edit.php`, `admin_pages/belveb_awards_user_search.php`, `php_interface/include/classes/Awards/` |
| `awards-public` | 28-awards-public.md | Награды — публичная страница и ЛК (Vue), только чтение | `components/belveb/awards/**/*`, `components/belveb/awards.my/**/*`, `php_interface/include/classes/Awards/**/*`, `templates/belvebcorp/pages/awards.php`, `templates/belvebcorp/images/awards/**/*`, `ui/pager.php`, `ui/loader.php`, `ui/people/person-card.php`, `ui/avatar-frame.php` |
| `vacancies-admin` | 29-vacancies-admin.md | Вакансии — админка откликов и меню «Карьера в банке», только чтение | `admin_pages/belveb_vacancies_*.php`, `admin_pages/lang/ru/belveb_vacancies_*.php`, `php_interface/include/classes/Vacancies/**/*` |
| `vacancies-public` | 30-vacancies-public.md | Вакансии — страница «Карьера в банке» (Vue), только чтение | `components/belveb/vacancies/**/*`, `php_interface/include/classes/Vacancies/**/*`, `ui/modal.php`, `ui/pager.php`, `ui/textarea.php` |
| `departments-public` | 31-departments-public.md | Подразделения — посадочная и детальная (Vue), только чтение | `components/belveb/departments/**/*`, `php_interface/include/classes/Departments/**/*`, `templates/belvebcorp/pages/departments.php`, `ui/choice-chips.php`, `ui/avatar.php`, `ui/avatar-frame.php`, `ui/people/person-card.php` |
| `absent-managers-admin` | 32-absent-managers-admin.md | Отсутствия руководителей — админка, только чтение | `admin_pages/belveb_absence_*.php`, `php_interface/include/classes/Absence/**/*`, `php_interface/include/classes/AbsenceInstaller.php` |
| `absent-managers-public` | 33-absent-managers-public.md | Отсутствующие руководители — публичная страница, только чтение | `components/belveb/absent.managers/**/*`, `php_interface/include/classes/Absence/**/*`, `templates/belvebcorp/pages/absent-managers.php` |
| `new-employees-public` | 34-new-employees-public.md | Новый работник — публичная страница и модалка, только чтение | `components/belveb/employers.new/**/*`, `components/belveb/welcome.greet/**/*`, `php_interface/include/classes/Welcome/**/*`, `templates/belvebcorp/pages/new-employees.php`, `ui/period-pills.php`, `ui/textarea.php` |
| `access-roles` | 35-access-roles.md | Права ролей по `config/access_matrix.json`, только GET | `config/access_matrix.json`, `tools/setup_access.php`, `php_interface/include/classes/Access/**/*`, `tests/e2e/tests/access/**/*` |
| `employers-duties` | 36-employers-duties.md | Должностные обязанности в шторке справочника, только чтение | `components/belveb/employers.directory/**/*`, `php_interface/include/classes/JobInstruction.php` |
| `employers-search` | 37-employers-search.md | Поиск работников в телефонном справочнике, только чтение | `components/belveb/employers.directory/**/*`, `php_interface/include/classes/People/DirectorySearch.php`, `php_interface/include/classes/People/Search.php` |
| `employers-drawer-profile` | 38-employers-drawer-profile.md | Кнопка «Смотреть профиль» в шторке справочника, только чтение | `components/belveb/employers.directory/**/*`, `php_interface/include/classes/User/ProfilePage.php` |

## Формат YAML frontmatter

Каждая спецификация начинается с YAML блока:

```yaml
---
id: unique-id              # Уникальный идентификатор
title: Название теста      # Человекочитаемое название
paths:                     # Глобы файлов, при изменении которых тест актуален
  - templates/belvebcorp/header.php
  - components/belveb/booking/**/*
urls:                      # URL-ы, которые тест посещает
  - /
  - /booking/
priority: smoke|normal     # Приоритет (smoke — критичные)
readonly: true             # Тест READ-ONLY, не изменяет данные
restore: true              # Опционально: тест пишет данные и обязан восстановить исходные;
                           # runner/агент выполняет такие specs последовательно (не параллельно)
---
```

### Ключ `restore`

- `restore: true` — спецификация **изменяет данные** на стенде и в финальном шаге обязана вернуть исходные значения через тот же UI.
- Такие specs идут с `readonly: false`.
- Внешний AI-агент и любой runner запускают specs с `restore: true` **последовательно** (один за другим), чтобы два прогона не перетирали одни и те же поля.
- В CI (`npm run test:ai` / Stagehand) specs с `restore: true` или `readonly: false` **пропускаются**: запись под `admin` допускается только в assistant-driven режиме с явным контролем восстановления.

## Поддержка paths актуальными

При добавлении новых функций:

1. **Новая страница**: создайте новый spec с paths на шаблон и компоненты
2. **Изменение существующей функции**: обновите paths в соответствующем spec
3. **Новый модуль**: добавьте `modules/vendor.module/**/*` в paths
4. **Общие изменения** (header, footer): затрагивают smoke-тесты

### Примеры

```bash
# Изменили header.php → smoke тесты
npm run select -- templates/belvebcorp/header.php

# Изменили booking → тест бронирования
npm run select -- components/belveb/booking/class.php

# Изменили новости → тесты новостей
npm run select -- templates/belvebcorp/components/bitrix/news/news/detail.php

# Неизвестный файл → smoke тесты
npm run select -- some/unknown/file.php
```

## Рекомендации для внешнего AI-агента

1. **После каждого merge в dev**: запустить `npm run select` с изменёнными файлами
2. **Еженедельно**: запустить все тесты (все spec-файлы)
3. **При багах**: запустить smoke + релевантный spec
4. **Обновление paths**: если тест не сработал, проверьте актуальность paths

## Расширение набора тестов

Для добавления нового теста:

1. Создайте файл `specs/NN-название.md`
2. Добавьте YAML frontmatter с paths и urls
3. Опишите предусловия, шаги и ожидаемый результат максимально явно
4. Обновите эту таблицу в INDEX.md
5. Smoke тесты добавляйте редко — только критичные проверки
