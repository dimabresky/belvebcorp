---
id: home-page
title: Загрузка главной страницы
paths:
  - templates/belvebcorp/header.php
  - templates/belvebcorp/footer.php
  - templates/belvebcorp/pages/home.php
  - templates/belvebcorp/lang/ru/pages/home.php
  - php_interface/init.php
  - components/belveb/employees.birthdays.home/**/*
  - components/belveb/home.employees/**/*
  - components/belveb/home.events/**/*
  - php_interface/include/*.php
  - php_interface/include/classes/Landing/**/*.php
urls:
  - /
priority: smoke
readonly: true
---

# Тест: Загрузка главной страницы

## Описание
Проверка корректной загрузки главной страницы портала без ошибок PHP и JavaScript.

## Предусловия
- Пользователь авторизован в Bitrix
- Сервер доступен на http://177.177.212.67

## Шаги выполнения
1. Открыть главную страницу по URL `/`
2. Дождаться полной загрузки страницы (элемент `main.page-main` виден)
3. Проверить HTTP статус ответа (должен быть 200)
4. Проверить HTML-код страницы на отсутствие текста "Fatal error", "Warning:", "Notice:"
5. Открыть консоль браузера и проверить отсутствие ошибок JavaScript (красных сообщений)
6. Убедиться, что видны следующие элементы:
   - Логотип банка (изображение в `.logo-frame`)
   - Главное меню навигации (элемент с классом `site-header`)
   - Блок новостей с заголовком "Новости"
   - Блок департаментов с заголовком "Подразделения"
   - Боковая панель `.page-sidebar` с виджетами

## Ожидаемый результат
- HTTP статус страницы: 200
- В HTML-коде отсутствуют строки "Fatal error", "Warning:", "Notice:"
- В консоли браузера нет критических ошибок JavaScript
- Все перечисленные элементы видны на странице
- Логотип кликабелен и ведёт на `/`
- Страница не содержит пустых или незагруженных блоков
