# Права доступа belvebcorp: инструкция по группам

Источник: таблица «Доступы new» (12 ролей, гость и 5 матриц). Машиночитаемая версия — `config/access_matrix.json` (в репозитории; на сервере `local/config/access_matrix.json`). Из неё работают `local/tools/setup_access.php` и e2e-тест прав (`npm run test:access`).

Подтверждённые отклонения по умолчанию (меняются в матрице без правки кода):

| Область | Значение | Где менять |
|---|---|---|
| `/employers/` для гостя | `G2=D`, подпапки наследуют | `folders["/employers/"]` |
| Гость (G2), публичные разделы | Читает только `/`, `/about/` (кроме `/about/chronicle/` и `/about/obedineniya/`) и `/leisure/`. Остальные разделы — `G2=D`, `@auth=R`. У `/` не ставить `*`: это закроет весь сайт. `/auth/`, `/bitrix/` (кроме админки), `/local/`, `/upload/` гостю остаются | `folders` |
| Скидки для ContentManager | `iblock_rights.discounts.content_manager=W` | `iblock_rights.discounts` |
| Заказы для ShopManager | `iblock_rights.shop_orders.shop_manager=R` | `iblock_rights.shop_orders` |

### Матрица 1 — Медиатека (общая)

Медиатека живёт в `/employers/media/`; решение 2026-11-29: весь `/employers/` закрыт для неавторизованных, медиатека гостю не видна. Отдельной записи `folders["/employers/media/"]` в матрице нет — права наследуются от `/employers/`.

**TechSupport / СУС:** страницы настроек СУС пока нет, отложено (TZ-2). `belveb_auth_settings` доступна только админу; в e2e для tech_support на этот URL ожидается deny (`tech_support-482`).

## Быстрый старт

Порядок запуска на стенде (каждый шаг — только после проверки вывода предыдущего):

1. **Фикс** — в `dev` должен быть PR «setup_access: реальные права папок, D для гостя, бэкап» (до него `--apply` для папок запускать нельзя: «было» читалось неверно и перезаписывало `.access.php`).
2. **Dry-run:** `php local/tools/setup_access.php --dry-run`. Ожидаемо:
   - `group:<код>` — `set` для недостающих групп; их права ниже показаны как `new:<код>=…`;
   - `folder:/employers/` (и `/profile/`, `/booking/`, `/surveys/`, плюс остальные папки с `G2=D` в `folders`: новости, магазин, скидки, подразделения, столовая, ресурсы и их лендинги, летопись и объединения): «было» — реальные буквы из `/.access.php` (например `*=R`), «стало» — `*=D,1=W,2=D,5=R,6=R,7=R,new:…=R`;
   - `folder:/`, `folder:/about/`, `folder:/leisure/`, `folder:/auth/`: `2=R`, без `*=D`;
   - `folder:/bitrix/admin/`: «было» содержит `*=D` и `1=W`, «стало» — те же значения плюс `R` для ролевых групп;
   - `iblock:*` — добавления для существующих групп и `new:<код>`; понижений нет;
   - `module:main:*` и `module:fileman:*` — после первого деплоя фикса прав ролей часто `set`: в `b_module_group` уже есть буква, но не назначен **уровень доступа (task)** в `b_group_task` (операции `$USER->CanDoOperation()`). В колонке «было» может быть `R(task:T)` — буква и task расходятся;
   - `panel:show_panel_for_users` — добавляет `G<ID>` ролей из `panel.show_for` в опцию `main/show_panel_for_users` (панель `#bx-panel` на `/`).
   Значений вида `0=8` / `0=7` в «было» быть не должно — если они есть, фикс не задеплоен.
3. **Apply:** `php local/tools/setup_access.php --apply`. Перед записью `.access.php` родительский файл копируется в `upload/belveb_access_backup/<дата_время>/` (имя — путь с `__`); если бэкап не удался, папка пропускается.
4. **Повторный dry-run:** `php local/tools/setup_access.php --dry-run` — все строки `noop` (`new:` больше нет, группы найдены по STRING_ID; `module:*` и `panel:*` тоже `noop`).
5. Для e2e: `php local/tools/setup_access.php --dump-ids` (по умолчанию пишет в `tests/e2e/fixtures/access-ids.json` в корне репозитория) или `php local/tools/setup_access.php --dump-ids=<путь>`. **`--apply` для `--dump-ids` не нужен** — JSON создаётся при любом прогоне с этим флагом. Файл `tests/e2e/fixtures/access-ids.json` хранится в репозитории; после смены ID на стенде перегенерируйте его и закоммитьте. Для блока `user` задайте `ROLE_*_LOGIN` в `local/.env` **или** одноразово в shell (пароли в env для dump-ids не нужны):

   ```bash
   ROLE_DEPT_MANAGER_LOGIN=manager \
   ROLE_CONTENT_MANAGER_LOGIN=... \
   php local/tools/setup_access.php --dump-ids=/home/bitrix/www/local/tests/e2e/fixtures/access-ids.json
   ```

   В CI e2e логины берутся из секретов workflow, а не из `access-ids.json` (в репозитории — снимок ID стенда).
6. **Подчинённые и main V для `dept_manager`:** после деплоя на dev:
   `php local/tools/setup_access.php --apply --only=iblocks,extended,dept_subordinates,modules`
   — глобальная группа `dept_manager`: main **V**, подчинённые = все группы кроме администраторов (`BELVEB_ACCESS_PROTECTED_GROUP_STRING_IDS`, опция `belveb.access_admin_group_id`); на ИБ `departments` и `job_instructions` — **W** (для `RIGHTS_MODE=E` права пишутся через `CIBlockRights`, не `SetPermission`; id ИБ подразделений — из `BELVEB_DEPARTMENTS_IBLOCK_ID` / код `belveb_department`); шаг `extended` создаёт ИБ `job_instructions` при отсутствии. Для каждого `dept_manager_<ID>` по-прежнему `[employer, dept_<ID>]`. Строка `audit:employer_users_without_dept_staff` — диагностика employer без `dept_*`.
7. Кодовые доработки, которые матрица не покрывает: `docs/access/TZ_CUSTOM_ACCESS.md` (TZ-1 … TZ-3) — отдельный PR.

Откат папок: скопировать файл из `upload/belveb_access_backup/<дата_время>/` обратно (`__` → `/`).

### Как скрипт пишет права папок

- Права папки хранятся в `.access.php` **родителя** под ключом имени папки (`/.access.php` → `$PERM["employers"]`).
- Для групп из матрицы значение ставится ровно (включая `D`); группы, которых нет в матрице, не трогаются; группа 1 (администраторы) не меняется никогда.
- `G2=D` автоматически добавляет `"*"=D`, иначе группы без своей записи унаследуют доступ.

## Механизмы Bitrix

| Механизм | Где в админке | Что даёт |
|---|---|---|
| Права на инфоблок | Контент → Инфоблоки → Доступ | D/R/U/W/X |
| Права на папку | Структура сайта → Свойства папки → Доступ | D/R/W; `@auth` в матрице раскрывается в группы сотрудников |
| Уровни модулей | Настройки модулей → Доступ | main / iblock / fileman (буква + уровень доступа/task для main и fileman) |
| Панель на сайте | Настройки → Главный модуль → «Всегда показывать панель для пользователей» | список `G<ID>`; шаг `panel` в setup_access |
| Наш код | `*/Access.php`, `GROUPS` | Кастомные страницы `belveb_*` |
| Админ-UI инфоблоков | `Belveb\Access\IblockAdminGuard` (`OnProlog`) | Закрывает `iblock_*_admin.php`, если у пользователя нет **явной** строки в `iblock_rights` для его ролевой группы (`content_manager`, `editor_career`, …). Наследие `G2=R` на инфоблоке остаётся для **публичного чтения** компонентов, но не открывает чужие списки в админке. |

### Уровни модулей из матрицы

Для групп, перечисленных в `modules`, `setup_access.php` **задаёт букву авторитетно** (не max-merge) и для **main** / **fileman** дополнительно назначает **уровень доступа (task)** — то же, что вкладка «Доступ» в настройках модуля: `CMain::SetGroupRight` + `CGroup::SetModulePermission` (операции вроде `view_all_users`, `fileman_view_file_structure`). Для **fileman** в ядре есть уровни `D` / `F` / `W`; буквы `R` нет — в матрице для tech_support и редакторов ресурсов стоит `F`.

Штатный уровень **main** `R` (`main_view_all_settings`) даёт `view_all_users`, но **не** `view_event_log` (журнал событий — только в `W`). Для **TechSupport** в матрице `module_custom_tasks.main.belveb_main_tech_support`: task с операциями `view_all_users` + `view_event_log` **без** `edit_all_users`; в `modules.main` по-прежнему `R` как **логический** уровень. В Битрикс после назначения кастомного task в `b_module_group` и в task хранится **`task_letter` `Q`** — `setup_access` сравнивает id task и эту букву, а не `R`. Повторный dry-run после `--apply` — `noop` для `module:main:tech_support`.

Шаг: `--only=modules` или полный прогон. Секция `module_custom_tasks` в `config/access_matrix.json` обязательна: без неё `tech_support` получает букву из `modules.main` (штатный **T** без `view_event_log`). После смены матрицы: `php local/tools/setup_access.php --apply --only=modules`.

### Панель `#bx-panel`

Шаблон вызывает `$APPLICATION->ShowPanel()` в `templates/belvebcorp/header.php`. У не-админа ядро показывает панель, только если группа пользователя входит в опцию `main/show_panel_for_users` (`G<ID>`) или на странице есть доступная кнопка. Шаг **`panel`** в `setup_access.php` дописывает `G<ID>` для ролей из `panel.show_for` (те же, что имеют `R` в `folders["/bitrix/admin/"]`), ничего не удаляя. `employer`, `boss` и гость не добавляются.

Ручной путь: *Настройки → Настройки продукта → Настройки модулей → Главный модуль → «Всегда показывать панель для пользователей»* — добавить группы ролей.

Шаг: `--only=panel` или полный прогон.

Проверки `public_panel` в e2e (`*-panel-home`).

Детальная построчная разбивка матриц 1–5, список групп, инфоблоков и ручная настройка — в исходном документе «ACCESS_GUIDE» из брифа; здесь источник правды — JSON и `setup_access.php`.

См. также: `docs/access/TZ_CUSTOM_ACCESS.md`.
