# Права доступа belvebcorp: инструкция по группам

Источник: таблица «Доступы new» (12 ролей, гость и 5 матриц). Машиночитаемая версия — `config/access_matrix.json` (в репозитории; на сервере `local/config/access_matrix.json`). Из неё работают `local/tools/setup_access.php` и e2e-тест прав (`npm run test:access`).

Подтверждённые отклонения по умолчанию (меняются в матрице без правки кода):

| Область | Значение | Где менять |
|---|---|---|
| `/employers/` для гостя | `G2=D`, подпапки наследуют | `folders["/employers/"]` |
| Скидки для ContentManager | `iblock_rights.discounts.content_manager=W` | `iblock_rights.discounts` |
| Заказы для ShopManager | `iblock_rights.shop_orders.shop_manager=R` | `iblock_rights.shop_orders` |

### Матрица 1 — Медиатека (общая)

Медиатека живёт в `/employers/media/`; решение 2026-11-29: весь `/employers/` закрыт для неавторизованных, медиатека гостю не видна. Отдельной записи `folders["/employers/media/"]` в матрице нет — права наследуются от `/employers/`.

**TechSupport / СУС:** страницы настроек СУС пока нет, отложено (TZ-2). `belveb_auth_settings` доступна только админу; в e2e для tech_support на этот URL ожидается deny (`tech_support-482`).

## Быстрый старт

1. На стенде: `php local/tools/setup_access.php --dry-run`, затем `php local/tools/setup_access.php --apply`.
2. Для e2e: `php local/tools/setup_access.php --dump-ids=tests/e2e/fixtures/access-ids.json` (файл в `.gitignore`).
3. Кодовые доработки, которые матрица не покрывает: `docs/access/TZ_CUSTOM_ACCESS.md` (TZ-1 … TZ-3) — отдельный PR.

## Механизмы Bitrix

| Механизм | Где в админке | Что даёт |
|---|---|---|
| Права на инфоблок | Контент → Инфоблоки → Доступ | D/R/U/W/X |
| Права на папку | Структура сайта → Свойства папки → Доступ | D/R/W; `@auth` в матрице раскрывается в группы сотрудников |
| Уровни модулей | Настройки модулей → Доступ | main / iblock / fileman |
| Наш код | `*/Access.php`, `GROUPS` | Кастомные страницы `belveb_*` |

Детальная построчная разбивка матриц 1–5, список групп, инфоблоков и ручная настройка — в исходном документе «ACCESS_GUIDE» из брифа; здесь источник правды — JSON и `setup_access.php`.

См. также: `docs/access/TZ_CUSTOM_ACCESS.md`.
