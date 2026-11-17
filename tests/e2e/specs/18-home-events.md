---
id: home-events
title: Главная — строка «Сотрудники + События»
paths:
  - components/belveb/home.employees/**/*
  - components/belveb/home.events/**/*
  - components/belveb/employees.birthdays.home/**/*
  - php_interface/include/classes/Home/**/*
  - php_interface/include/classes/Absence/**/*
  - php_interface/include/classes/People/**/*
  - php_interface/include/classes/Birthday/**/*
  - php_interface/include/classes/Booking/BookingService.php
  - templates/belvebcorp/pages/home.php
  - templates/belvebcorp/lang/ru/pages/home.php
urls:
  - /
  - /employers/birthdays/
priority: normal
readonly: true
---

# Тест: строка «Сотрудники + События» на главной

## Описание
Проверка обёртки `belveb:home.employees` и вкладки «События» у `belveb:home.events`. Запись не создавать. Перехват `load` только читает ответ.

## Предусловия
- Ширина окна 1560px, затем 1920px
- Для шагов 1–6 пользователь авторизован под `admin`
- Шаг 7 — отдельный контекст без входа

## Шаги выполнения

1. Открыть `/`. HTTP 200. Нет `Fatal error`, `Warning:`, `Notice:` и ошибок JavaScript. В `[data-home-employees]` две карточки: `section[aria-labelledby="employees-title"]` и `section[aria-labelledby="events-title"]`. Верхние края совпадают, разница высот не больше 1px.

2. Равная высота держится, пока у «Сотрудников» скелетон (задержка ответа `load`) и ошибка (перехват `load` ответом с ошибкой). Перехват только читает, без записи.

3. Вкладка «События» активна (`aria-selected="true"`). Три строки в порядке «Дни рождения», «Новые сотрудники», «В отпуске», у каждой иконка.

4. Формат чисел: `^\+?\d+ сегодня$`, `^\+?\d+ в этом месяце$`, `^\d+ сотрудник(а|ов)?$`. Склонение верное для N (1 — «сотрудник», 2–4 — «сотрудника», 5–20 и 0 — «сотрудников», 21 — «сотрудник»). При N = 0 нет «+».

5. Число «Дни рождения» равно счётчику «Сегодня» на `/employers/birthdays/` (оба без себя).

6. «Дни рождения» — ссылка на `/employers/birthdays/`, клик открывает страницу (200). «Новые сотрудники» и «В отпуске» ссылками не являются. Текста и кнопки «Все события» нет. Вкладки «Календарь» нет.

7. Гость (отдельный контекст): есть `[data-home-guest-overlay]`, его прямоугольник покрывает обе карточки. Плашка «У вас нет доступа к этому разделу» и «Войти» (ссылка на форму входа). Тела обеих карточек размыты (`filter: blur`). В HTML строки нет ФИО и цифр счётчиков. POST на `summary` для гостя — 401. Клик по плитке ничего не открывает.

8. Данные на сайте не меняются.

## Ожидаемый результат
- На `/` две карточки одной высоты, вкладка «События» с реальными числами
- Гость видит один общий слой, без данных в HTML
