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

### Агенты и cron

На стенде в опциях модуля `main` часто стоят `check_agents=N` и `agents_use_crontab=N`: агенты с хитов отключены, их должен запускать cron.

Штатный `bitrix/modules/main/tools/cron_events.php` **сам агентов не вызывает**. В конце цепочки `CMain::FinalActions()` → `Application::end()` выполняются фоновые задачи (`Application::initializeBackgroundJobs`), в том числе почтовые события (`\Bitrix\Main\Mail\EventManager::checkEvents`, пока `check_events != N`). Задача `CAgent::CheckAgents()` в эту очередь попадает **только** при `main/check_agents = Y`. При `check_agents=N` коробочный cron агентов не выполняет.

В репозитории (корень = каталог `local/` на сервере) — `php_interface/cron_events.php`: повторяет коробочный сценарий (рассылки `sender`, `backup.php`, `CMain::FinalActions()` для почты и прочих фоновых задач) и **явно** вызывает `CAgent::CheckAgents()` после `backup.php`. Отдельный `CEvent::CheckEvents()` не нужен — почта обрабатывается через `FinalActions()`.

Строка crontab для пользователя `bitrix` (каждую минуту):

```cron
*/1 * * * * php -f /home/bitrix/www/local/php_interface/cron_events.php > /dev/null 2>&1
```

Проверка, что агенты снова планируются:

```sql
SELECT MIN(NEXT_EXEC) FROM b_agent WHERE ACTIVE='Y';
```

`MIN(NEXT_EXEC)` не должен отставать от текущего времени дольше интервала cron (при минутном cron — более чем на несколько минут).

**`BX_CRONTAB_SUPPORT` в `dbconn.php` (вне git).** При `define('BX_CRONTAB_SUPPORT', true)` логика `CAgent` делит агенты: с cron (`BX_CRONTAB`) выполняются только `IS_PERIOD='N'`, на хитах — только `IS_PERIOD='Y'`. При `check_agents=N` хиты агентов не трогают, поэтому **периодические** агенты (`IS_PERIOD='Y'`) не выполнятся никогда. Проверка:

```sql
SELECT COUNT(*) FROM b_agent WHERE ACTIVE='Y' AND IS_PERIOD='Y';
```

Если счётчик больше нуля — рекомендуется **убрать** `BX_CRONTAB_SUPPORT` из `dbconn.php`: тогда cron выполняет все due-агенты, а при `check_agents=N` хиты по-прежнему их не запускают.

Файл попадает на стенд через **Deploy Dev** (`rsync` всего дерева `local/`, каталог `php_interface/` не в `.deployignore`).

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