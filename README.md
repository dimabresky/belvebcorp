# belvebcorp

Корпоративный портал **belveb** на **1С-Битрикс: Управление сайтом** (редакция «Стандарт», ядро **≥ 26.800.0**).

**Корень этого репозитория** — содержимое каталога `local/` на сервере Bitrix. Ядро, `bitrix/` и секреты стенда в git не входят.

Правила для разработки и агентов — [AGENTS.md](AGENTS.md).

## Стек

- PHP ≥ 8.1, Bitrix D7
- Интерфейс: Vue 3 из ядра (`ui.vue3`), Tailwind CSS 4
- Зависимости PHP: `composer.json` (PhpSpreadsheet и др.)
- Сборка фронта шаблона: Node.js в `templates/belvebcorp/`

## Структура репозитория

| Путь | Назначение |
|------|------------|
| `templates/belvebcorp/` | Шаблон сайта, Tailwind, JS-бандлы |
| `php_interface/` | Автозагрузка, события, сервисы, агенты |
| `components/belveb/` | Компоненты портала |
| `ui/` | Общие PHP/Vue-фрагменты |
| `ajax/` | Точечные внешние эндпоинты |
| `admin_pages/` | Страницы админки |
| `config/` | Матрица доступа и конфигурация |
| `tools/` | CLI, импорт УП, миграции, `setup_access.php` |
| `tests/unit/` | PHP unit-тесты |
| `tests/e2e/` | Playwright + AI E2E |
| `docs/` | Документация (права доступа и др.) |

## Локальная разработка

1. Клонировать репозиторий в `local/` стенда Bitrix (или работать в отдельном clone и синхронизировать на сервер).
2. `composer install` в корне репозитория.
3. Скопировать `.env.example` → `.env`, заполнить ID инфоблоков и параметры стенда (см. комментарии в example).
4. Для правок вёрстки:

```bash
cd templates/belvebcorp
npm ci
npm run build:css    # при изменении Tailwind / app.css
# при изменении исходников modal/toast/docs/… — соответствующий npm run build:*
```

## Тесты

**Unit (PHP)** — на PR в `dev`/`main` в GitHub Actions; локально:

```bash
php tests/unit/UpImportTest.php   # и остальные tests/unit/*Test.php — см. .github/workflows/unit-tests.yml
node tools/booking-domain-check.js
```

**E2E** — [tests/e2e/README.md](tests/e2e/README.md):

```bash
cd tests/e2e
cp .env.example .env   # SITE_URL, DEV_SITE_*, при необходимости ROLE_* и ключи LLM
npm ci && npx playwright install chromium
npm run test:deterministic
npm run test:access    # матрица прав (read-only GET)
```

Выбор AI-spec по изменённым файлам: `npm run select -- <пути>`. Индекс spec — [tests/e2e/specs/INDEX.md](tests/e2e/specs/INDEX.md).

Ручной прогон матрицы прав в CI: workflow **Access role tests** (`workflow_dispatch`).

## Ветки и доставка

| Ветка | Роль |
|-------|------|
| `main` | Продакшен |
| `dev` | Интеграция |

Рабочая ветка от `dev` → PR в `dev` → PR `dev` → `main`.

После **merge PR в `dev`** workflow **Deploy Dev** (self-hosted runner, label `dev`) выполняет `git pull`, `composer install`, `rsync` в `/home/bitrix/www/local/` по списку [.deployignore](.deployignore) (`rsync --exclude-from`). На сервер не попадают исходники репозитория (`.git/`, `.github/`, агентские каталоги), `/tests/`, корневой `/docs/` (не `templates/.../js/docs/` с runtime-бандлами), все `*.md`, `/composer.json`/`composer.lock` (каталог `vendor/` синхронизируется отдельно), манифесты и исходники сборки шаблона (`/templates/belvebcorp/package.json`, `src/`, entry-файлы esbuild и т.п.), dev-утилиты в `/tools/` (`*.py`, `booking-domain-check.js`, `access_matrix.static.json`). В CI скрипт `.github/scripts/verify-deployignore.sh` проверяет rsync-список. Файл `.env` на стенде не перезаписывается. Лишние файлы в веб-корне workflow не удаляет (только `vendor/` синхронизируется с `--delete`).

Первичная настройка: self-hosted runner с лейблом `dev`, каталоги `/home/bitrix/belvebcorp-repo` и `/home/bitrix/www/local`. Deploy key (пользователь `bitrix`): `~/.ssh/belvebcorp_deploy_key`, публичный ключ в GitHub Deploy keys, в `~/.ssh/config` для `github.com` — `IdentityFile` и `IdentitiesOnly yes`. Подробности шагов — [.github/workflows/deploy-dev.yml](.github/workflows/deploy-dev.yml).

## Операции на стенде (кратко)

### Агенты и почтовые события на cron

Используем **только** штатный файл ядра `bitrix/modules/main/tools/cron_events.php`. Отдельный cron-скрипт в репозитории не нужен.

**Настройки на стенде** (вне git, пути относительно корня сайта `/home/bitrix/www/`):

| Что | Значение |
|-----|----------|
| `bitrix/php_interface/dbconn.php` | `define('BX_CRONTAB_SUPPORT', true);` |
| опция `main` / `check_agents` | `Y` («Выполнять агенты на хитах» в админке **включено**) |
| опция `main` / `agents_use_crontab` | `N` |

Изменить опции: «Настройки → Настройки продукта → Настройки модулей → Главный модуль» или командная PHP-строка:

```php
COption::SetOptionString('main', 'check_agents', 'Y');
COption::SetOptionString('main', 'agents_use_crontab', 'N');
```

**Как это устроено в ядре.** Коробочный `cron_events.php` сам `CAgent::CheckAgents()` не вызывает: задаёт `BX_CRONTAB` и завершает работу через `CMain::FinalActions()` → `Application::end()`. В `Application::initializeBackgroundJobs()` задача `CAgent::CheckAgents()` добавляется **только** при `check_agents == 'Y'`; почтовые события (`\Bitrix\Main\Mail\EventManager::checkEvents`) — при `check_events != 'N'`. При `BX_CRONTAB_SUPPORT` логика `CAgent::OnCron()` делит агенты: с cron (`BX_CRONTAB`) выполняются записи с `IS_PERIOD='N'` (почти все проектные агенты), на хитах — только `IS_PERIOD='Y'`. **Важно:** при `check_agents=N` штатный cron агентов **не выполняет вовсе** — на dev в таком режиме агенты фактически не работали с 2026-12-07, пока не включили `check_agents=Y`.

**Crontab** (пользователь веб-сервера `bitrix`, каждую минуту). Рекомендуется защита от наложения запусков — иначе при долгом проходе cron может копить параллельные процессы:

```cron
*/1 * * * * /usr/bin/flock -n /tmp/bitrix_cron_events.lock /usr/bin/timeout 600 /usr/bin/php -f /home/bitrix/www/bitrix/modules/main/tools/cron_events.php > /dev/null 2>&1
```

- `flock -n` — новый запуск **не стартует**, пока предыдущий держит файл блокировки `/tmp/bitrix_cron_events.lock`.
- `timeout 600` — зависший процесс завершается через 10 минут.
- Пути `/usr/bin/php`, `/usr/bin/flock`, `/usr/bin/timeout` уточните на сервере: `which php`, `which flock`, `which timeout` (в cron PATH часто урезан).

**Установка:**

1. `crontab -u bitrix -e`
2. Удалить старую строку с `cron_events.php` (если есть).
3. Вставить строку выше (с актуальными путями).
4. Сохранить и проверить: `crontab -u bitrix -l`.

**Минимальный вариант** (без `flock`/`timeout`, возможны наложения при долгом проходе):

```cron
*/1 * * * * /usr/bin/php -f /home/bitrix/www/bitrix/modules/main/tools/cron_events.php > /dev/null 2>&1
```

Проверка, что не копятся процессы: `ps aux | grep cron_events | grep -v grep` — обычно **не больше одной** строки.

**Проверка:**

1. Вручную под `bitrix`: `/usr/bin/php -f /home/bitrix/www/bitrix/modules/main/tools/cron_events.php` (путь к `php` — свой)
2. В MySQL:

```sql
SELECT ID, NAME, LAST_EXEC, NEXT_EXEC
FROM b_agent
WHERE ACTIVE = 'Y' AND NEXT_EXEC < NOW();
```

Список просроченных агентов должен пустеть; у отработавших обновляется `LAST_EXEC`. Сообщение CLI `Failed loading Zend extension opcache.so` безвредно.

На **prod** в `.settings.php` в блоке `exception_handling` держите `'debug' => false`.

- **Импорт УП:** `php tools/up_import.php` (inbox — `BELVEB_UP_INBOX` в `.env`); журнал — `upload/up/logs/`. Сценарии и фикстуры — `tests/fixtures/up_import/README.md`.
- **Медиатека:** пересчёт счётчиков — `php tools/media_recalc_counters.php`; миграция фото — `php tools/migrate_media_photo.php`; тип свойств — `php tools/media_counter_type.php` (см. `--help` у скриптов).
- **Права доступа:** `php tools/setup_access.php --dry-run` / `--apply` — [docs/access/ACCESS_GUIDE.md](docs/access/ACCESS_GUIDE.md).

## Документация

| Файл | Содержание |
|------|------------|
| [AGENTS.md](AGENTS.md) | Конвенции кода, Vue, безопасность, тесты |
| [tests/e2e/README.md](tests/e2e/README.md) | E2E, CI, assistant-driven режим |
| [docs/access/ACCESS_GUIDE.md](docs/access/ACCESS_GUIDE.md) | Роли и `setup_access` |
| [docs/access/TZ_CUSTOM_ACCESS.md](docs/access/TZ_CUSTOM_ACCESS.md) | ТЗ по кастомным правам |
| [UP_IMPORT_FIXES.md](UP_IMPORT_FIXES.md) | История исправлений импорта УП |