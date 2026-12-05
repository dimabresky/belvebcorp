# Окружение и константы

- `belvebEnv()` в `php_interface/include/functions.php` — единственное чтение `local/.env`.
- Константы — `php_interface/include/constants.php` через `define('ИМЯ', belvebEnv('ИМЯ'))`.
- В коде — **константы**, не «магические» ID из `.env`. Список переменных — `.env.example`.
- Не коммитить: `dbconn.php`, `.settings.php`, пароли, API-ключи, `.env`.

Платформа: PHP ≥ 8.1, ядро Bitrix ≥ 26.800.0, новый код — D7 (`use`, ORM, `EventManager`). Ядро и чужие модули не патчить.