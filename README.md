# belvebcorp

Корпоративный портал банковской системы **belveb**. Проект работает на **1С-Битрикс: Управление сайтом** (Bitrix Framework), редакция **«Стандарт»**, ядро **≥ 26.800.0**.

Репозиторий хранит кастомный код сайта из каталога `local/`: шаблон, обработчики, компоненты и локальные модули. Ядро Bitrix, обновления и секреты стенда в репозиторий не входят.

Правила разработки — в [AGENTS.md](AGENTS.md).

## Стек

- 1С-Битрикс: Управление сайтом, редакция «Стандарт»
- Bitrix Framework, API ядра D7 (`Bitrix\Main` и модули ядра)
- PHP

## Что лежит в репозитории

| Путь | Назначение |
|------|------------|
| `templates/belvebcorp/` | Шаблон сайта |
| `php_interface/` | События, сервисы, агенты, константы |
| `components/` | Свои компоненты |
| `modules/` | Локальные модули со своей установкой |
| `ajax/` | Точечные AJAX-эндпоинты |
| `tools/` | Разовые скрипты и миграции |

## Ветки

| Ветка | Роль |
|-------|------|
| `main` | Стабильная ветка |
| `dev` | Интеграция изменений |

Изменение начинается с ветки от `dev` (`feat/…`, `fix/…`, `docs/…`). В `dev` и `main` код попадает только через pull request: рабочая ветка → `dev` → `main`.

## Медиатека: счётчики альбомов

`FILES_COUNT_PHOTO` и `FILES_SIZE` альбома считает только `Belveb\Media\AlbumCounters` по HL `BelvebMediaFile` (`UF_STATUS = ready`). В форме элемента поля только для чтения (тип `belveb_media_counter`).

- Пересчёт: `php tools/media_recalc_counters.php --album=<ID>|--all [--dry-run]`.
- Импорт из старого свойства `PHOTO`: `php tools/migrate_media_photo.php --album=<ID>|--all [--dry-run] [--clear-property] [--user=<ID>]`. Оригинал копируется в `/upload/media/<ID>/`, порядок берётся по `PROPERTY_VALUE_ID`, `--clear-property` срабатывает только если у всех файлов альбома есть читаемая копия и нет пропущенных значений.
- Один раз на стенде: `php tools/media_counter_type.php`, он переводит свойства в тип «только чтение».
- Значения пишутся через `CIBlockElement::SetPropertyValuesEx` и только при изменении. Но ядро всё равно двигает дату «Изменён» (`TIMESTAMP_X`) при реальной записи, поэтому альбомы нельзя сортировать или фильтровать по ней: для этого есть свойство `DATE`.

## Агенты

Периодические агенты (`Belveb\Notify\CleanupAgent`, `Belveb\Notify\DispatchAgent`, `Belveb\UpImport\ImportAgent`) на хитах не запускаются, пока на сайт никто не заходит. Для dev и прода в `/bitrix/php_interface/dbconn.php` (файл вне репозитория):

```php
define('BX_CRONTAB_SUPPORT', true);
```

Crontab пользователя веб-сервера, раз в минуту (путь к `www` — по стенду):

```text
* * * * * /usr/bin/php -f /home/bitrix/www/bitrix/modules/main/tools/cron_events.php > /dev/null 2>&1
```

Без cron очередь рассылки двигается на первом заходе. В админке «Настройки → Инструменты → Агенты» у `\Belveb\Notify\DispatchAgent::run();` дата последнего запуска обновляется раз в минуту.

Альтернатива для UP Import: запуск напрямую через cron:

```text
*/15 * * * * /usr/bin/php -f /home/bitrix/www/local/tools/up_import.php --local --inbox=/path/to/inbox > /dev/null 2>&1
```

## Импорт УП: подразделение

Подразделение берётся из активного элемента инфоблока `BELVEB_DEPARTMENTS_IBLOCK_ID`.

1. Сначала `XML_ID` сравнивается с `IndexZP`. Одно совпадение — это подразделение, даже если название в строке пустое.
2. Если такой `XML_ID` есть у нескольких элементов, по названию поиск не идёт и строка попадает в отчёт как `unknown_department`.
3. Если `IndexZP` пуст или такого `XML_ID` нет — ищется одно совпадение по нормализованному названию: пробелы схлопнуты, регистр не учитывается.
4. Без поиска функция выходит только когда пусты и `IndexZP`, и название.

Если ID инфоблока не задан, один раз за прогон в журнал импорта пишется WARN. В пробном прогоне та же строка уходит в его лог. Назначение подразделения пропускается, импорт продолжается.

`php_interface/include/config/up_department_map.php` задаёт только группу пользователя, ключи `_group_`. Подразделение по этой карте не ищется.

## Автоматическое развёртывание на dev

При merge pull request в ветку `dev` код автоматически разворачивается на dev-сервер через GitHub Actions.

### Первоначальная настройка сервера

Выполняется один раз администратором сервера:

1. **Установить GitHub Actions Runner**
   
   Зайти на странице репозитория: Settings → Actions → Runners → New self-hosted runner.
   
   Выполнить команды установки для Linux x64 (как показано на странице), работая от пользователя `bitrix`:
   
   ```bash
   # От пользователя bitrix
   mkdir -p ~/actions-runner && cd ~/actions-runner
   # Скачать и распаковать runner (URL с GitHub)
   # Выполнить конфигурацию с лейблом dev
   ./config.sh --url https://github.com/<owner>/<repo> --token <TOKEN> --labels dev
   ```
   
   При конфигурации указать лейбл `dev`, чтобы воркер обрабатывал только задачи dev-развёртывания.

2. **Настроить runner как сервис**
   
   ```bash
   # От root или через sudo
   cd /home/bitrix/actions-runner
   sudo ./svc.sh install bitrix
   sudo ./svc.sh start
   ```
   
   Сервис запустится от пользователя `bitrix` и будет автоматически стартовать при перезагрузке.

3. **Настроить deploy key для доступа к репозиторию**
   
   Создать SSH-ключ для доступа на чтение:
   
   ```bash
   # От пользователя bitrix
   ssh-keygen -t ed25519 -C "belvebcorp-dev-deploy" -f ~/.ssh/belvebcorp_deploy_key
   # Не ставить пароль на ключ для автоматизации
   
   # Установить правильные права доступа
   chmod 600 ~/.ssh/belvebcorp_deploy_key
   chmod 644 ~/.ssh/belvebcorp_deploy_key.pub
   ```
   
   Добавить публичный ключ (`~/.ssh/belvebcorp_deploy_key.pub`) в Settings → Deploy keys репозитория с правами только на чтение.
   
   Настроить SSH config для использования этого ключа:
   
   ```bash
   # ~/.ssh/config
   Host github.com
       IdentityFile ~/.ssh/belvebcorp_deploy_key
       IdentitiesOnly yes
   ```
   
   Проверить SSH-доступ:
   
   ```bash
   # От пользователя bitrix
   ssh -T git@github.com
   # Должно вывести: "Hi <username>! You've successfully authenticated..."
   ```
   
   **Важно**: Workflow автоматически клонирует репозиторий через SSH при первом запуске. Deploy key обязателен для работы развёртывания.

4. **Проверить доступ к директории**
   
   ```bash
   # Проверить, что /home/bitrix/www/local существует и доступен для записи
   test -d /home/bitrix/www/local && echo "OK" || echo "Нужно создать /home/bitrix/www/local"
   ```

### Что развёртывается

Из репозитория на сервер копируются все файлы, кроме:

- `.git/`, `.github/` — служебные файлы git и CI/CD
- `node_modules/` — зависимости для сборки (в продакшене не нужны)
- `.gitignore`, `.env.example`, `README.md`, `AGENTS.md` — документация и примеры

Файл `.env` на сервере не затрагивается и содержит настройки окружения (ID инфоблоков и другие параметры стенда). Если его ещё нет, создать на основе `.env.example` и заполнить значения вручную.
