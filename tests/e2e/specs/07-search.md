---
id: search
title: Глобальный поиск
paths:
  - components/belveb/search.header/**/*
  - php_interface/include/classes/Site/GlobalSearch.php
  - php_interface/include/classes/Site/SectionPageIndex.php
  - php_interface/include/lang/ru/classes/Site/GlobalSearch.php
  - templates/belvebcorp/header.php
  - templates/belvebcorp/pages/about.php
  - templates/belvebcorp/pages/resources.php
  - templates/belvebcorp/pages/surveys.php
  - components/belveb/employers.directory/class.php
  - public_pages/**/*
urls:
  - /
priority: normal
readonly: true
---

# Тест: Глобальный поиск

## Описание
Глобальный поиск в шапке (`belveb:search.header`): подсказки из поискового индекса Битрикс, выпадающий список без отдельной страницы результатов.

Enter переходит к активному (или первому) пункту подсказки. Отдельной страницы `/search/` нет.

## Предусловия
- Пользователь авторизован
- Модуль `search` установлен, в индексе есть контент (инфоблоки с `INDEX_ELEMENT=Y`; для разделов «Страница» в document root нужен литеральный `$APPLICATION->SetTitle('…')` в `index.php` — см. `public_pages/` и `SectionPageIndex`; после смены — полная переиндексация статики)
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