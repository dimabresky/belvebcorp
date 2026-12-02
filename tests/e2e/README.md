# E2E-тестирование портала belvebcorp

Гибридная система сквозного (E2E) тестирования корпоративного портала, объединяющая:

1. **Детерминированные тесты Playwright** — быстрые проверки базового здоровья сайта (HTTP 200, отсутствие PHP/JS ошибок)
2. **AI-агент тесты на Stagehand** — автоматизация сложных сценариев на естественном языке с использованием LLM
3. **Assistant-driven mode** — запуск релевантных тестов внешним AI-агентом после merge на основе изменённых файлов

## Структура

```
tests/e2e/
├── specs/                    # Спецификации тестов на русском (Markdown)
│   ├── 01-home-page.md
│   ├── 02-navigation.md
│   ├── 03-news-listing.md
│   └── ...
├── src/                      # Исходный код AI-runner
│   ├── runner.ts             # Главный runner для AI-тестов
│   ├── spec-parser.ts        # Парсер Markdown спецификаций
│   └── types.ts              # TypeScript типы
├── tests/
│   ├── auth.setup.ts         # Аутентификация DEV_SITE (admin) → playwright/.auth/user.json
│   ├── role-user.setup.ts    # Сотрудник USER → playwright/.auth/role-user.json (опционально)
│   ├── access/
│   │   ├── access.setup.ts   # Отдельный setup на каждую роль из матрицы
│   │   └── access.spec.ts
│   └── deterministic/        # Детерминированные тесты Playwright
│       ├── api-readonly.spec.ts
│       ├── health.spec.ts
│       ├── home.spec.ts
│       ├── navigation.spec.ts
│       ├── sections.spec.ts
│       ├── shop.spec.ts
│       └── top-menu.spec.ts
├── package.json
├── playwright.config.ts
└── README.md                 # Этот файл
```

## Требования

- **Node.js** ≥ 18.0.0
- **Playwright** (устанавливается автоматически)
- **API-ключ LLM** (OpenAI, Anthropic или Google Gemini) для AI-тестов
- **Доступ к dev-серверу** http://177.177.212.67
- **Desktop-only**: тесты работают только на viewport ≥ 1560px (мобильные версии не тестируются)

## Установка

```bash
cd tests/e2e
npm install
npx playwright install chromium
```

## Настройка

### Локальный запуск

Создайте файл `.env` на основе `.env.example`:

```bash
cp .env.example .env
```

Заполните обязательные переменные:

```bash
# Credentials
DEV_SITE_LOGIN=ваш_логин
DEV_SITE_PASSWORD=ваш_пароль

# Выберите провайдера AI
AI_MODEL_PROVIDER=openai  # или anthropic

# API ключ для выбранного провайдера
OPENAI_API_KEY=sk-...     # если openai
# ANTHROPIC_API_KEY=sk-ant-...  # если anthropic
```

### GitHub Actions (CI)

Добавьте секреты в настройках репозитория (Settings → Secrets and variables → Actions):

**Обязательные секреты:**
- `DEV_SITE_LOGIN` — логин для Bitrix (опционально, тесты работают и без авторизации)
- `DEV_SITE_PASSWORD` — пароль (опционально)
- `ROLE_USER_LOGIN` / `ROLE_USER_PASSWORD` — учётка сотрудника USER для теста профиля в E2E Tests (те же секреты, что в `access-tests.yml`; без них профиль логинится заново через `DEV_SITE_*` в `beforeEach`)
- `OPENAI_API_KEY`, `ANTHROPIC_API_KEY` или `GOOGLE_GENERATIVE_AI_API_KEY` — API-ключ для AI-тестов (опционально для assistant-driven mode)

**Опциональные переменные (Variables):**
- `DEV_SITE_URL` — URL dev-сервера (по умолчанию: `http://177.177.212.67`)
- `AI_MODEL_PROVIDER` — `openai`, `anthropic` или `google` (по умолчанию: `openai`)
- `AI_MODEL_NAME` — название модели (по умолчанию: `openai/gpt-4o`, `anthropic/claude-sonnet-4-5-20250929` или `google/gemini-2.5-flash`)

**Важно**: Workflow файл `e2e-tests.yml` должен находиться в ветке `main`, чтобы `workflow_run` триггер сработал. Код тестов при этом checkout'ится из ветки `dev`.

## Запуск тестов

### Локально

```bash
# Все тесты (детерминированные + AI)
npm test

# Только детерминированные Playwright тесты
npm run test:deterministic

# Тест прав ролей (матрица ACCESS_MATRIX, только GET)
npm run test:access

# Только AI-тесты
npm run test:ai

# С альтернативным URL
SITE_URL=http://другой-сервер npm test
```

**Файлы проекта `deterministic` (read-only, Playwright):**

| Файл | Назначение |
|------|------------|
| `health.spec.ts` | Базовое здоровье ключевых URL, 404 |
| `home.spec.ts` | Блоки главной (сотрудники, события, сайдбар) |
| `navigation.spec.ts` | Обход публичных разделов и ссылок из шапки |
| `sections.spec.ts` | Новости, ресурсы, бронирование, профиль |
| `api-readonly.spec.ts` | `belveb:notify` component actions без записи |
| `shop.spec.ts` | `/shop/` для гостя, admin и USER без 5xx и PHP-ошибок |
| `top-menu.spec.ts` | Пункты `nav.site-nav` в шапке: валидный `href`, GET same-origin &lt; 400 |

### Тест прав ролей

Read-only прогон по `config/access_matrix.json`. На сайт ничего не пишется (POST/PUT/DELETE блокируются, кроме логина в setup).

```bash
cd tests/e2e
# .env: SITE_URL, DEV_SITE_LOGIN/PASSWORD (ADMIN), ROLE_<ROLE>_LOGIN/PASSWORD для тестовых аккаунтов
npm run test:access
```

Секреты в CI: workflow `access-tests.yml` (`workflow_dispatch`). `tests/e2e/fixtures/access-ids.json` в репозитории (ID dev-стенда); при смене ID на стенде: `php local/tools/setup_access.php --dump-ids` и коммит. Для блока `user` нужны `ROLE_*_LOGIN` в окружении.

**Pre-flight (CI и локально):** перед полным прогоном access (и в job `e2e-preflight` на pull request) выполняются `npm run typecheck` и `npx playwright test --project=access --list` — без браузеров и без обращения к dev-стенду; синтаксические ошибки и пустой набор тестов отлавливаются за секунды.

```bash
cd tests/e2e
npm run typecheck
npx playwright test --project=access --list
```

Для **`dept_manager-474`** e2e **всегда** (read-only) подставляет `user.DEPT_COLLEAGUE`:

1. Под сессией **ADMIN**: `user_edit.php?ID=<manager>&tabControl_active_tab=edit2` — checked `GROUP_ID_ACT_*` / `GROUP_ID[]`; несколько `group_edit` → `dept_manager_<N>` и `dept_<N>`. Fallback: до 5 проверок `user_admin` (`find_group_id[]`+`find_id`). **DEPT_ALIEN**: один список «Отдел:» в `group_admin`, не более **5** чужих `dept_<M>`, по одному `group_edit` и `user_admin` на кандидата. Бюджет загрузок **240s** (ошибка `DEPT_RESOLVER_BUDGET` до hook timeout).
2. Один проход по `user_admin` (пагинация) под **ADMIN**: на пользователя `user_edit` вкладки `edit2` (группы) и `edit3` (`UF_DEPARTMENT`), кэш `userId→groups` / `userId→departmentId` и `groupId→STRING_ID`. Коллега — `UF_DEPARTMENT` = элемент отдела из `dept_manager_<N>` (как вкладка «Работники» карточки); alien — другой `dept_<M>` + `candidatePassesAlienRules`.

Если в отделе нет коллеги — `beforeAll` падает с понятным сообщением (`dept_manager-474` не подставляет «любого» из общего списка).

**Другой отдел (негатив на редактирование):**

- **`dept_manager-477`** — `user.DEPT_ALIEN`: под сессией **ADMIN** (read-only) ищется активный сотрудник в группе `dept_<ID>` другого подразделения (без пересечения с `dept_<ID>` ответственного), не админ и без ролевых групп; под **DEPT_MANAGER** открывается `user_edit.php` — ожидается отказ (без отправки формы).
- **`dept_manager-476`** — дополнительно deny для учётки роли USER из `access-ids.json` (не гарантирует отдел).

Локально одна проверка:

```bash
cd tests/e2e
npm run test:access -- -g "dept_manager-477"
```

Для снимка ID в репозитории:

```bash
ROLE_DEPT_MANAGER_LOGIN=manager php local/tools/setup_access.php --dump-ids
```

`DEPT_COLLEAGUE` в JSON опционален: при прогоне access e2e перезаписывает значение из того же отдела.

**Авторизация по ролям:** перед блоком проверок роли `describe.beforeAll` выполняет вход в **чистом контексте** (`storageState: { cookies: [], origins: [] }`) и сохраняет `playwright/.auth/role-<role>.json` (ADMIN — `role-admin.json`, без проекта `setup`). Каждый тест открывает свой `browser.newContext({ storageState: файл })` — **без** `test.use({ storageState })`, чтобы не читать несуществующий файл до `beforeAll`.

**Параллельность access:** `npm run test:access` — 4 воркера, проверки ролей в `describe` с `mode: 'parallel'`, в CI `retries: 1` только у проекта `access`. Цель — ~10–15 минут.

**Отказ доступа:** по видимому тексту страницы (`body.innerText`), не по HTML. Регулярка `запрещ[её]н` / «Недостаточно прав» (ложные срабатывания на `/departments/` из JS-фраз исключены).

**Панель админки:** для ролей с `/bitrix/admin/` в матрице ожидается `#bx-panel` на главной (`kind: public_panel`); USER и GUEST — deny.

`guest-008` (`/shop/`): гость видит витрину с шапкой сайта или страницу входа портала (`belveb-auth-page`) без 5xx.

**Таймауты:** `navigationTimeout: 60_000` мс; проект `access` — `timeout: 90_000` мс на тест.

Проверки с `requires: TZ-1|TZ-3|feature:*` — `test.fixme`, пока в env нет `ACCESS_ENABLED_REQUIRES=TZ-1,TZ-3,...`.

### В GitHub Actions

**Детерминированные тесты** запускаются автоматически после успешного развёртывания на dev-сервер (workflow `Deploy Dev`).

**AI-тесты в CI** пропускаются, если нет API-ключа LLM (выводится информационное сообщение, не ошибка). Specs с `readonly: false` / `restore: true` в CI AI-runner тоже пропускаются — запись данных только в assistant-driven режиме.

Ручной запуск:
1. Откройте Actions → E2E Tests
2. Нажмите "Run workflow"
3. Выберите ветку и запустите

### Assistant-driven mode (рекомендуемый для AI-тестов)

Вместо запуска AI-тестов в CI, их запускает внешний AI-агент (например, Claude, ChatGPT):

1. **После каждого merge в dev**: агент получает список изменённых файлов
2. **Выбор тестов**: агент запускает `npm run select -- file1.php file2.js` для выбора релевантных specs
3. **Выполнение**: агент читает выбранные specs и выполняет их в браузере
4. **Результаты**: агент сообщает о пройденных/проваленных тестах

**Еженедельно**: агент запускает все specs (полная регрессия)

Такой подход:
- ✅ Не требует API-ключ в репозитории
- ✅ Гибкий (агент сам решает, как выполнять шаги)
- ✅ Экономичный (запускаются только релевантные тесты)
- ✅ Масштабируемый (добавление specs не усложняет CI)

## Выбор релевантных тестов

Каждая спецификация содержит YAML frontmatter с метаданными:

```yaml
---
id: home-page
title: Загрузка главной страницы
paths:                              # Файлы, при изменении которых тест актуален
  - templates/belvebcorp/header.php
  - templates/belvebcorp/pages/home.php
urls:
  - /
priority: smoke                     # smoke = критичный, normal = обычный
readonly: true                      # Тест не изменяет данные
# restore: true                   # Опционально: пишет данные и обязан восстановить исходные;
                                  # такие specs — только последовательно, не в CI AI-runner
---
```

### Автоматический выбор

```bash
# Выбрать тесты для изменённых файлов
npm run select -- templates/belvebcorp/header.php components/belveb/booking/class.php

# Если ничего не совпало → запускаются smoke-тесты
npm run select -- some/unknown/file.php
```

Скрипт анализирует `paths` каждого spec и возвращает список релевантных тестов.

### Fallback на smoke-тесты

Если изменения не совпали ни с одним spec, запускаются smoke-тесты:
- `01-home-page.md` — главная страница работает
- `02-navigation.md` — навигация работает

Это гарантирует, что базовая функциональность проверена даже при неизвестных изменениях.

## Как работают AI-тесты

1. **Спецификации** пишутся на русском языке в формате Markdown (`specs/*.md`)
2. **Внешний агент или Runner** (`src/runner.ts`) читает спецификации
3. **Stagehand** использует LLM для понимания инструкций и взаимодействия с браузером
4. **Скриншоты** сохраняются на каждом шаге и при ошибках
5. **Результаты** записываются в JSON и GitHub Actions Summary (если в CI)

### Пример спецификации

```markdown
---
id: home-page
title: Загрузка главной страницы
paths:
  - templates/belvebcorp/header.php
  - templates/belvebcorp/pages/home.php
urls:
  - /
priority: smoke
readonly: true
---

# Тест: Загрузка главной страницы

## Описание
Проверка корректной загрузки главной страницы портала без ошибок PHP и JavaScript.

## Предусловия
- Пользователь авторизован в Bitrix
- Сервер доступен на http://177.177.212.67

## Шаги выполнения
1. Открыть главную страницу `/`
2. Дождаться полной загрузки (элемент `main.page-main` виден)
3. Проверить HTTP статус (должен быть 200)
4. Проверить HTML-код на отсутствие "Fatal error", "Warning:", "Notice:"
5. Проверить консоль браузера на отсутствие ошибок JavaScript
6. Убедиться, что видны элементы:
   - Логотип в `.logo-frame`
   - Главное меню `site-header`
   - Блок новостей
   - Блок департаментов
   - Боковая панель `.page-sidebar`

## Ожидаемый результат
- HTTP статус: 200
- Отсутствуют ошибки PHP и JavaScript
- Все перечисленные элементы видны
- Логотип кликабелен и ведёт на `/`
```

**Ключевые особенности спецификаций:**
- **Явные селекторы**: `.page-main`, `.logo-frame`, не "найти меню где-то"
- **Проверяемые критерии**: HTTP 200, отсутствие текста "Fatal error"
- **Конкретные URL**: `/`, `/news/`, не "перейти на новости"
- **READ-ONLY по умолчанию**: `readonly: true` — без сохранений и изменений данных
- **`restore: true`**: редкий write-spec; пишет данные, финальный шаг восстанавливает исходные значения; запускать только последовательно (assistant-driven), не параллельно и не в CI AI-runner

## Как добавить новый тест

1. Создайте файл `specs/NN-название.md` (где NN — порядковый номер)
2. Добавьте YAML frontmatter с метаданными:
   ```yaml
   ---
   id: unique-id
   title: Название теста
   paths:
     - templates/belvebcorp/новый-раздел.php
     - components/belveb/новый-компонент/**/*
   urls:
     - /новый-раздел/
   priority: normal  # или smoke для критичных
   readonly: true
   ---
   ```
3. Опишите тест на русском языке по структуре выше (максимально явно)
4. Обновите `specs/INDEX.md` с новой записью
5. AI-агент автоматически подхватит новый spec при следующем запуске

### Рекомендации для спецификаций

- **Будьте конкретны**: указывайте точные селекторы (`.page-main`, `#header-search`), URL (`/news/`), ожидаемые тексты ("Новости")
- **READ-ONLY**: по умолчанию НЕ создавайте заказы, не удаляйте данные, не изменяйте настройки
- **Write + restore**: если сохранение необходимо и владелец стенда разрешил, ставьте `readonly: false` и `restore: true`, фиксируйте исходные значения в шаге 0 и восстанавливайте их в финальном шаге даже при сбое середины сценария
- **Проверяйте результат**: явно указывайте критерии успеха ("HTTP 200", "элемент виден")
- **Декомпозируйте**: один spec — одна функциональная область
- **Актуализируйте paths**: при изменении структуры проекта обновляйте `paths` в frontmatter

### Поддержка paths актуальными

При разработке новых функций:

1. **Новая страница/раздел**: создайте новый spec с `paths` на все файлы раздела
2. **Изменение существующей функции**: обновите `paths` в соответствующем spec
3. **Новый модуль**: добавьте `modules/vendor.module/**/*` в `paths` релевантных specs
4. **Рефакторинг**: если файлы переименованы/перемещены, обновите `paths` во всех затронутых specs
5. **Общие изменения** (header.php, footer.php): затрагивают smoke-тесты и многие другие specs

**Проверка актуальности:**
```bash
# После изменения файла проверьте, какие тесты выбираются
npm run select -- ваш/изменённый/файл.php

# Если тест не выбрался, но должен был → обновите paths
```

**Примеры patterns в paths:**
- `templates/belvebcorp/header.php` — конкретный файл
- `components/belveb/booking/**/*` — все файлы в каталоге рекурсивно
- `php_interface/include/classes/Booking/**/*.php` — только PHP-файлы
- `*.php` — все PHP-файлы в корне (для теста 404)
- `templates/belvebcorp/**/*.css` — все CSS-файлы шаблона

## Преобразование AI-теста в детерминированный

Когда AI-тест стабильно проходит, рекомендуется переписать его в детерминированный Playwright-тест:

1. Изучите скриншоты и шаги из AI-теста
2. Создайте файл `tests/deterministic/имя.spec.ts`
3. Напишите обычный Playwright-тест с явными селекторами и ожиданиями
4. Детерминированные тесты быстрее, дешевле и надёжнее

Пример:

```typescript
import { test, expect } from '@playwright/test';

test('news page loads and displays articles', async ({ page }) => {
  await page.goto('/news/');
  
  await expect(page.locator('h1')).toContainText('Новости');
  await expect(page.locator('.news-card').first()).toBeVisible();
  
  const newsCount = await page.locator('.news-card').count();
  expect(newsCount).toBeGreaterThan(0);
});
```

## Безопасность

### ⚠️ Важно

- **НЕ коммитьте** `.env` файл с реальными credentials
- **НЕ логируйте** пароли в консоль или скриншоты
- **Используйте** тестового пользователя для CI (не администратора)
- **Все формы** с отправкой данных должны только тестировать валидацию или явно помечаться как безопасные

### Создание тестового пользователя

Рекомендуется создать отдельного пользователя для тестов:

1. В админке Bitrix: Настройки → Пользователи → Добавить пользователя
2. Логин: `test_ci` или аналогичный
3. Права: только чтение (не администратор)
4. Использовать эти credentials в `DEV_SITE_LOGIN`/`DEV_SITE_PASSWORD`

## Assistant-driven режим (рекомендуется)

Вместо запуска AI-тестов в CI рекомендуется использовать **внешний AI-агент** (Claude, ChatGPT и т.п.):

### Workflow

1. **После каждого merge в dev:**
   - Получить список изменённых файлов из git diff или PR
   - Запустить `npm run select -- file1.php file2.js ...`
   - Выполнить выбранные specs (2–5 тестов обычно)
   - Сообщить результаты в Slack/Email/Issue

2. **Еженедельно (полная регрессия):**
   - Запустить все specs (10 тестов)
   - Проверить, что все критические функции работают

3. **При обнаружении бага:**
   - Запустить smoke-тесты + релевантный spec
   - Убедиться в воспроизводимости

### Преимущества

- ✅ **Гибкость**: агент сам решает, как выполнить шаги
- ✅ **Экономичность**: платите только за релевантные тесты
- ✅ **Нет секретов в CI**: API-ключ остаётся у агента
- ✅ **Простота**: добавление specs не усложняет CI
- ✅ **Масштабируемость**: можно добавлять сколько угодно specs

### Пример для агента

```markdown
Задача: выполнить E2E-тесты для merge в dev

Изменённые файлы:
- templates/belvebcorp/header.php
- components/belveb/booking/class.php

Действия:
1. cd tests/e2e
2. npm run select -- templates/belvebcorp/header.php components/belveb/booking/class.php
3. Прочитать выбранные specs
4. Выполнить каждый spec в браузере (открыть http://177.177.212.67, войти, выполнить шаги)
5. Проверить ожидаемые результаты
6. Сообщить: "✅ 4 теста пройдено" или "❌ Тест booking-page провален: элемент не найден"
```

## Стоимость и лимиты

### Стоимость AI-тестов

AI-тесты используют вызовы LLM API. Ориентировочная стоимость одного прогона (10 specs):

| Модель | Стоимость за прогон | Примечание |
|--------|---------------------|------------|
| GPT-4o | ~$0.10–0.30 | Рекомендуемая по умолчанию |
| GPT-4o-mini | ~$0.01–0.05 | Дешевле, но менее точная |
| Claude Sonnet 4.5 | ~$0.15–0.40 | Хорошая альтернатива |
| Gemini 2.5 Flash | ~$0.005–0.02 | Самая дешёвая, быстрая |
| Gemini 2.5 Pro | ~$0.05–0.15 | Баланс цены и качества |

**Факторы влияния:**
- Сложность страниц (чем больше элементов, тем дороже)
- Количество шагов на тест
- Количество retry при ошибках

**Экономия в assistant-driven режиме:**
- После каждого merge: ~2–5 specs вместо 10 → **экономия 50–75%**
- Еженедельная полная регрессия: 10 specs → 1 раз в неделю вместо после каждого merge
- Итого: **экономия до 80–90% стоимости**

### Ограничения

- **Максимум шагов на spec**: 20 (настраивается через `MAX_STEPS_PER_SPEC`)
- **Timeout**: 120 секунд на spec (настраивается через `TEST_TIMEOUT`)
- **AI-тесты non-blocking**: при ошибке они не блокируют deploy
- **Детерминированные тесты blocking**: при ошибке workflow падает

## Отчёты и артефакты

После прогона в GitHub Actions доступны:

- **Playwright HTML Report** — интерактивный отчёт детерминированных тестов
- **AI Test Screenshots** — скриншоты каждого AI-теста
- **AI Test Results JSON** — структурированные результаты
- **GitHub Actions Summary** — краткая сводка в UI Actions

## Troubleshooting

### Тесты не запускаются в CI

- Проверьте, что секреты `DEV_SITE_LOGIN` и `DEV_SITE_PASSWORD` добавлены
- Убедитесь, что dev-сервер доступен из GitHub Actions runners
- Проверьте логи workflow

### AI-тесты пропускаются

- Убедитесь, что добавлен `OPENAI_API_KEY` или `ANTHROPIC_API_KEY`
- Проверьте баланс API-ключа
- Попробуйте запустить локально для диагностики

### Ошибка аутентификации

- **Портал доступен как гостю**: большинство тестов не требуют авторизации
- Проверьте корректность логина/пароля, если используете аутентификацию
- Успешный вход определяется по `BX.message('USER_ID')` на **публичном сайте** после перехода на `SITE_URL`, а не по наличию `.adm-header` в `/bitrix/admin/`
- `auth.setup` дополнительно проверяет закрытую страницу `/profile/`: должен быть `header.site-header`, не должно быть `.belveb-auth-page`
- Тест профиля в `sections.spec.ts` идёт под сессией **USER** (`role-user.setup.ts` + `playwright/.auth/role-user.json`), потому что сессия admin из общего setup может слетать после длительного прогона. Перед `/profile/` в лог пишется `BX.message('USER_ID')`. Если `ROLE_USER_*` нет — в `beforeEach` выполняется свежий вход через `DEV_SITE_*`
- **Никогда не используйте админ-панель** (`/bitrix/admin/`) для проверки «вошли на портал» в тестах — главная может быть открыта гостям

#### Диагностика падения входа в CI или локально

1. **Шаг `authenticate` в логе Playwright** — первая точка отказа:
   - `Site login failed: BX.message("USER_ID") on the public site is empty or "0"` — сессия на портале не создана
   - `belveb-auth-page` в тексте ошибки — вы всё ещё гость на закрытых страницах
2. **Секреты GitHub Actions**: `DEV_SITE_LOGIN` и `DEV_SITE_PASSWORD` (workflow E2E Tests). Значения не логируются; проверьте вручную тем же логином в браузере на dev-стенде.
3. **Смена пароля / OTP**: если вход в админку проходит, а `USER_ID` на сайте пустой — аккаунт может требовать смену пароля или второй фактор.
4. **CAPTCHA**: сообщение про CAPTCHA — сбросьте попытки входа или отключите CAPTCHA для тестового пользователя на стенде.
5. **Локальная проверка**:
   ```bash
   cd tests/e2e
   cp .env.example .env   # задайте DEV_SITE_LOGIN/PASSWORD и SITE_URL
   npx playwright test tests/auth.setup.ts --project=setup
   ```
   После успешного setup откройте `/profile/` в том же storage state — не должно быть формы входа.
6. **Ложный «успех» раньше**: если детерминированные тесты падают на `header.site-header` при HTTP 200 — чаще всего setup сохранил гостевую сессию; исправьте учётку, затем перезапустите workflow.

### AI-тест "ложно проходит"

- Уточните спецификацию: добавьте явные проверки
- Конвертируйте в детерминированный Playwright-тест
- Уменьшите `MAX_STEPS_PER_SPEC` для более строгого контроля

### Обнаруженные баги сайта

- **404 страница возвращает 200**: несуществующие URL отдают HTTP 200 с пустым body вместо 404 (тест `health.spec.ts` документирует это)
- **Верхнее меню с `href="#"`**: на dev у пунктов «О Банке», «Новости», «Подразделения» нет реальной ссылки; ловит `top-menu.spec.ts`

## Ссылки

- [Playwright Documentation](https://playwright.dev/)
- [Stagehand Documentation](https://docs.stagehand.dev/)
- [OpenAI API](https://platform.openai.com/docs)
- [Anthropic API](https://docs.anthropic.com/)

## Лицензия

Внутренний проект belveb. Все права защищены.
