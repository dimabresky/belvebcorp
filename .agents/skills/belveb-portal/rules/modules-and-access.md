# Модули и доступ

## Локальный модуль

Заводи, если нужны install/uninstall, своя БД или версия: `include.php`, `install/`, `lib/`, `lang/ru/`. Классы в карте `include.php`; компоненты модуля — `install/components/` (правка только в `local/components` пропадёт при переустановке). API модуля — `lib/Controller/` + `.settings.php`, `BX.ajax.runAction`.

Инфоблок при создании: `LIST_MODE` = `C`.

## Права

Матрица: `config/access_matrix.json`. Гайд: `docs/access/ACCESS_GUIDE.md`. Настройка: `php tools/setup_access.php --dry-run` / `--apply`.