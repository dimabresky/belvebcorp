---
id: search
title: Глобальный поиск
paths:
  - components/belveb/search.header/**/*
  - php_interface/include/classes/Site/GlobalSearch.php
  - php_interface/include/classes/People/Employees.php
  - php_interface/include/classes/People/DirectorySearch.php
  - php_interface/include/lang/ru/classes/Site/GlobalSearch.php
  - templates/belvebcorp/header.php
urls:
  - /
priority: normal
readonly: true
---

# Тест: Глобальный поиск

## Описание
Глобальный поиск в шапке (`belveb:search.header`): подсказки из поискового индекса Битрикс и сотрудники (как в телефонном справочнике, с 3 символов), выпадающий список без отдельной страницы результатов.

Enter переходит к активному (или первому) пункту подсказки. Отдельной страницы `/search/` нет.

## Гость (без входа)
- На `/` в шапке нет `[data-header-search]`, `[data-search-toggle]` и разметки `.belveb-header-search` (компонент не подключается для неавторизованных)
- Действие `suggest` защищено фильтром `Authentication` (401 для гостя)

## Предусловия
- Пользователь авторизован
- Модуль `search` установлен, в индексе есть контент (инфоблоки с `INDEX_ELEMENT=Y`, переиндексация при необходимости)
- Ширина окна 1560px

## Шаги выполнения
1. Открыть `/`
2. Убедиться, что в шапке есть `[data-header-search]` и поле `[data-header-search-input]`
3. Кликнуть в поле поиска
4. Ввести запрос длиной не меньше `MIN_QUERY_LENGTH` (по умолчанию 2)
5. Дождаться появления `[data-header-search-dropdown].is-open`
6. Убедиться, что в списке есть `[data-header-search-item]` или сообщение пустого состояния
7. Кликнуть по пункту списка — открывается его URL
8. Вернуться на `/`, ввести текст и нажать Enter — URL не должен содержать `/search/`
9. Проверить клавиатуру: ArrowDown/ArrowUp подсвечивают пункты, Escape закрывает список
10. На мобильной ширине кнопка `[data-search-toggle]` открывает поле, вёрстка шапки не ломается

## Ожидаемый результат
- Подсказки приходят через `belveb:search.header` → `suggest` (модуль `search`, права доступа учитываются ядром)
- Debounce и минимальная длина запроса соблюдаются
- Нет перехода на страницу результатов по Enter без выбора
- Нет ошибок JavaScript в консоли