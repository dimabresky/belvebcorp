# AGENTS.md — разработка belvebcorp

Инструкции для AI-агентов и разработчиков **belvebcorp** (корпоративный портал belveb) на Bitrix Framework. Если пользователь явно просит иное — следуй запросу. У отдельного модуля может быть свой `AGENTS.md`.

**Корень репозитория = каталог `local/` на стенде** (`/home/bitrix/www/local/`). Пути ниже — от корня git; на сервере тот же путь под `local/`.

## Скиллы для агентов

Канонический каталог: **`.agents/skills/`** (`SKILL.md` + `rules/`). Те же скиллы подключают Cursor (`.cursor/rules/agent-skills.mdc`), Claude Code (`CLAUDE.md` + симлинк `.claude/skills` → `.agents/skills`), Copilot (`.github/copilot-instructions.md`). Обзор и происхождение Bitrix-правил — [.agents/skills/README.md](.agents/skills/README.md).

## Платформа

- **1С-Битрикс: Управление сайтом**, редакция «Стандарт», ядро **≥ 26.800.0**, PHP **≥ 8.1**.
- Новый код — **D7** (`Bitrix\Main`, ORM `DataManager`, `Loader`, `EventManager`, `Application`). Классы подключай через `use`.
- Ядро и чужие модули **не патчить**; расширяй событиями, настройками или локальным модулем.
- Секреты (`dbconn.php`, `.settings.php`, пароли, API-ключи) и `.env` **не коммитить**.

## Карта проекта

| Задача | Путь в репозитории |
|--------|---------------------|
| Шаблон сайта | `templates/belvebcorp/` |
| События, сервисы, агенты | `php_interface/` (`include/events.php`, `include/include.php`) |
| Доменная логика (бронирование и др.) | `php_interface/include/classes/` |
| Компоненты | `components/<namespace>/` |
| Общий UI (PHP + Vue) | `ui/` |
| AJAX вне компонента | `ajax/` |
| CLI, миграции, агенты вручную | `tools/` (веб-доступ закрыт через `tools/.htaccess`, только CLI) |
| Матрица прав | `config/access_matrix.json` |
| Локальный модуль (при необходимости) | `modules/<vendor>.<name>/` |
| Unit-тесты | `tests/unit/` |
| E2E | `tests/e2e/` |

`init.php` только подключает `include/include.php`. Классы вне модуля регистрируй в `Loader::registerAutoLoadClasses` в `include.php` (не PSR-4 в `php_interface`).

Суффиксы в `php_interface`: `*Events` — обработчик события; `*Service` — операция; `*Agent` — агент; `*Table` — ORM.

## Принципы

- **KISS / DRY**: минимальный diff; одна операция — один сервис; повторяй соседний код.
- Общие хелперы сайта — `php_interface/include/classes/Utils.php` (или `*Service` по области).
- Компонент и шаблон **выводят** данные; расчёты и интеграции — в `php_interface` или модуле.
- PSR-1/PSR-12; в модулях PSR-4 в `lib/`. Имена: классы `PascalCase`, методы `camelCase`, константы `UPPER_CASE`.
- Компонент: класс `*Component` в `class.php`, вызов `belveb:имя` без дублирования namespace в имени класса.

## Константы и окружение

- `belvebEnv()` в `php_interface/include/functions.php` — единственное чтение `local/.env` (на стенде: файл в корне `local/`).
- Константы — `php_interface/include/constants.php` через `define('ИМЯ', belvebEnv('ИМЯ'))`.
- В коде используй **константы**, не «магические» ID из `.env`. Список переменных — `.env.example`.

## Безопасность

- `ajax/`: только внешние входы; до работы с запросом — проверка авторизации Bitrix. Гость: **HTTP 403**, JSON `{"error":"forbidden"}`, без `AuthForm`. Общий фильтр — `Belveb\AjaxAccessEvents` на `OnProlog` + явная проверка в файле.
- Действия UI того же компонента — методы `*Action` в `class.php` (`Controllerable`, `Errorable`), вызов `BX.ajax.runComponentAction`; отдельный `ajax/` для этого **не создавать**. Гость на действие: **HTTP 401**, JSON. `sessid` в HTML **не вставлять** (подставляется при вызове).
- Параметры запроса в компоненте — `$this->request` (`Bitrix\Main\Request`), не `$_GET`/`$_POST`/`$_REQUEST`.

## Фразы (i18n)

- Видимый текст — в `lang/ru/`; ключ `BELVEB_<ОБЛАСТЬ>_<ИМЯ>`. Язык один: `ru`.
- Шаблон сайта: `templates/belvebcorp/lang/ru/…` зеркалит путь php. В шаблоне — `GetMessage('КОД')` без ручного подключения lang.
- Класс со своим lang: `Loc::loadMessages(__FILE__)` до класса; в коде — `Loc::getMessage`.
- **Не создавай** вложенный `lang` внутри `pages/` или `classes/` — ядро возьмёт его первым и сломает пути.
- Фразы компонента — только в `lang/ru` компонента/шаблона, не в общий lang сайта.

## Фронтенд: Vue и Bitrix

- Vue **3 из ядра** — `Extension::load('ui.vue3')`, `BX.Vue3.BitrixVue`; **отдельной сборки Vue нет**.
- Общий UI: `ui/<имя>.php` + `mutableComponent`; теги `belveb-*` (домен), `ui-*` (контролы). Сейчас: `belveb-avatar`, `belveb-avatar-frame`, `belveb-person-card`, `ui-segmented`, `ui-choice-chips`, `ui-status-chip`, `ui-textarea`, `ui-modal`.
- Модалки/тосты: бандлы в `templates/belvebcorp/js/modal|toast/`, сборка из `templates/belvebcorp/` (`npm run build:modal`, `build:toast`). Один тостер в футере — `BX.BelvebToast.show('success'|'error', текст)`.
- Стили — **Tailwind CLI** в `templates/belvebcorp/` (`npm run build:css`). Кнопки: классы `btn-*` / `text-button*` в `templates/belvebcorp/src/app.css`.
- Скрипты вне шаблона компонента подключай через `Bitrix\Main\Page\Asset::getInstance()` (`addCss`/`addJs`/`addString`), не сырыми `<script>` в `php_interface`.
- `script.js`/`style.css` шаблона компонента ядро подключает само.

Подробности Vue в Bitrix: [курс ядра](https://dev.1c-bitrix.ru/learning/course/index.php?COURSE_ID=176&INDEX=Y). E2E и выбор spec — [tests/e2e/README.md](tests/e2e/README.md), [tests/e2e/specs/INDEX.md](tests/e2e/specs/INDEX.md).

## Конструктор `belveb:landing`

Один компонент, блок — шаблон в `components/belveb/landing/templates/<имя>/`. Параметр `ITEMS` (base64 JSON) разбирает `Belveb\Landing\Payload`; поля схемы — `.parameters.php` (`FieldBuilder`). Вывод через `Belveb\Landing\Values`.

## Локальные модули

Заводи модуль, если нужны установка/удаление, своя БД или версия. Структура: `include.php`, `install/`, `lib/`, `lang/ru/`. Классы в карте `include.php`; компоненты модуля — исходники в `install/components/` (правка только в `local/components` пропадёт при переустановке). Действия API модуля — `lib/Controller/` + `.settings.php`, `BX.ajax.runAction`.

Инфоблок при создании: `LIST_MODE` = `C` (совместный просмотр разделов и элементов).

## Сборка и зависимости

```bash
composer install                    # корень репозитория → vendor/
cd templates/belvebcorp && npm ci   # Tailwind, modal, toast, …
npm run build:css && npm run build:modal && npm run build:toast
```

Собранные `js`/`css` коммитятся; `node_modules/` — нет.

## Тесты и CI

| Проверка | Как запустить локально |
|----------|-------------------------|
| PHP unit | `php tests/unit/<Name>Test.php` (каждый файл отдельно; список — [.github/workflows/unit-tests.yml](.github/workflows/unit-tests.yml)) |
| Booking domain | `node tools/booking-domain-check.js` |
| E2E typecheck + access list | `cd tests/e2e && npm ci && npm run typecheck` |
| E2E deterministic | `cd tests/e2e && npm run test:deterministic` (нужен `SITE_URL`, учётки в `.env`) |
| E2E access matrix | `cd tests/e2e && npm run test:access` |

**E2E:** детерминированные тесты — read-only, где возможно. AI-specs в `tests/e2e/specs/*.md`: `readonly: true` — без записи; `restore: true` / `readonly: false` — запись с откатом, в CI AI-runner **пропускает** (только assistant-driven). Маркеры тестовых данных: `E2E-TEST-*`, `E2E-NO-SUCH-*` и т.п. — не трогать чужие данные.

Права доступа: [docs/access/ACCESS_GUIDE.md](docs/access/ACCESS_GUIDE.md), матрица `config/access_matrix.json`.

На PR в `dev`/`main`: workflow **Unit Tests**. После merge в `dev`: **Deploy Dev** на self-hosted runner → E2E на стенде.

## Git

- Ветки: `feat|fix|…` → PR → **`dev`** → PR → **`main`**. Прямых коммитов и PR в `main` с фиче-веток — нет.
- Коммиты на английском, [Conventional Commits](https://www.conventionalcommits.org/).
- Merge после зелёного CI; удалённую ветку удалить после merge. Force-push — только по явной просьбе.