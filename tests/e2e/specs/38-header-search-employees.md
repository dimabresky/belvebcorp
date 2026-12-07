---
id: header-search-employees
title: Глобальный поиск — сотрудники в шапке
paths:
  - components/belveb/search.header/**/*
  - php_interface/include/classes/Site/GlobalSearch.php
  - php_interface/include/classes/People/Employees.php
  - php_interface/include/classes/People/DirectorySearch.php
  - php_interface/include/classes/User/ProfilePage.php
  - php_interface/include/lang/ru/classes/Site/GlobalSearch.php
  - templates/belvebcorp/header.php
urls:
  - /
priority: normal
readonly: true
---

# Тест: сотрудники в глобальном поиске шапки

Проверка, что при запросе ≥3 символов (как в телефонном справочнике) в подсказках появляются сотрудники с меткой «Сотрудники», переход ведёт на `/profile/{id}/`. Только чтение.

## Предусловия

- Авторизованный пользователь (`DEV_SITE_LOGIN` / `DEV_SITE_PASSWORD`)
- На `/employers/` в `#employers-data` есть работник с фамилией длиной ≥3 символов

## Шаги

1. Открыть `/employers/`, взять фамилию из ФИО первого подходящего работника
2. Открыть `/`, сфокусировать `[data-header-search-input]`, ввести фамилию
3. Дождаться `[data-header-search-dropdown].is-open`
4. Убедиться, что есть пункт с `data-url` вида `/profile/{id}/` и меткой типа «Сотрудники»
5. Клик по пункту — URL соответствует профилю коллеги, без `/search/`

## Ожидаемый результат

- Подсказки сотрудников через тот же фильтр, что телефонный справочник (`DirectorySearch` + `Employees`)
- Экранирование и авторизация на `suggest` без изменений