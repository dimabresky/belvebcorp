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

3. **Создать директорию для репозитория и дать права доступа**
   
   ```bash
   # От пользователя bitrix или с правами на запись
   mkdir -p /home/bitrix/belvebcorp-repo
   ```
   
   Первое развёртывание само клонирует репозиторий в эту директорию.

4. **Настроить deploy key (опционально, для приватных репозиториев)**
   
   Если репозиторий приватный, создать SSH-ключ для доступа на чтение:
   
   ```bash
   # От пользователя bitrix
   ssh-keygen -t ed25519 -C "belvebcorp-dev-deploy" -f ~/.ssh/belvebcorp_deploy_key
   # Не ставить пароль на ключ для автоматизации
   ```
   
   Добавить публичный ключ (`~/.ssh/belvebcorp_deploy_key.pub`) в Settings → Deploy keys репозитория с правами только на чтение.
   
   Настроить SSH config:
   
   ```bash
   # ~/.ssh/config
   Host github.com-belvebcorp
       HostName github.com
       IdentityFile ~/.ssh/belvebcorp_deploy_key
       IdentitiesOnly yes
   ```
   
   И изменить remote в `/home/bitrix/belvebcorp-repo/.git/config` после первого клонирования:
   
   ```
   [remote "origin"]
       url = git@github.com-belvebcorp:<owner>/<repo>.git
   ```

5. **Проверить доступ к директории**
   
   ```bash
   # Проверить, что /home/bitrix/www/local существует и доступен для записи
   test -d /home/bitrix/www/local && echo "OK" || echo "Нужно создать /home/bitrix/www/local"
   ```

### Что развёртывается

Из репозитория на сервер копируются все файлы, кроме:

- `.git/`, `.github/` — служебные файлы git и CI/CD
- `node_modules/` — зависимости для сборки (в продакшене не нужны)
- `.gitignore`, `.env.example`, `README.md`, `AGENTS.md` — документация и примеры
- `tools/` — скрипты миграций и разовые утилиты (запускаются вручную по SSH, не через веб)

Файл `.env` на сервере не затрагивается и содержит настройки окружения (ID инфоблоков и другие параметры стенда). Если его ещё нет, создать на основе `.env.example` и заполнить значения вручную.
