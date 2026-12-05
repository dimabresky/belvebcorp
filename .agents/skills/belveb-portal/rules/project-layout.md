# Карта проекта

Корень git = `local/` на стенде (`/home/bitrix/www/local/`).

| Задача | Путь |
|--------|------|
| Шаблон | `templates/belvebcorp/` |
| События, сервисы, агенты | `php_interface/` |
| Домен | `php_interface/include/classes/` |
| Компоненты | `components/belveb/` |
| Общий UI | `ui/` |
| Внешний AJAX | `ajax/` |
| CLI / миграции | `tools/` |
| Права | `config/access_matrix.json` |
| Модули | `modules/<vendor>.<name>/` |

`init.php` → только `include/include.php`. Классы вне модуля — `Loader::registerAutoLoadClasses` в `include.php` (не PSR-4 в `php_interface`).

Суффиксы: `*Events`, `*Service`, `*Agent`, `*Table`.

Принцип: компонент/шаблон **выводят**; расчёты и интеграции — `php_interface` или модуль. KISS, один сервис на операцию.