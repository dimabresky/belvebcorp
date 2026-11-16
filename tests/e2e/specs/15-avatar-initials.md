---
id: avatar-initials
title: Аватар с инициалами
paths:
  - ui/avatar.php
  - templates/belvebcorp/js/ui/avatar.js
  - php_interface/include/classes/User/**/*
  - components/belveb/employers.directory/**/*
  - components/belveb/profile.header/**/*
  - ui/booking/details.php
  - templates/belvebcorp/header.php
urls:
  - /employers/
  - /profile/
priority: medium
readonly: true
---

# Тест: Аватар с инициалами

## Описание
Проверка круга с инициалами у пользователей без фото. Спецификация **ничего не сохраняет**. Ленивая запись `UF_AVATAR_COLOR` при выводе — поведение приложения. Перед первым прогоном запустить `php tools/backfill_avatar_color.php`, чтобы рендер ничего не писал.

## Предусловия
- Пользователь авторизован в Bitrix под учётной записью `admin`
- Ширина окна от 1560px
- Поле `UF_AVATAR_COLOR` установлено, backfill уже выполнен
- В справочнике `/employers/` есть хотя бы одна строка без фото и одна с фото

## Шаги выполнения

1. Открыть `/employers/`, HTTP 200. Найти строку с `[data-avatar]` без `img`.
   - Инициалы — 1–2 заглавные буквы и совпадают с первыми буквами Фамилии и Имени в строке.
   - `data-avatar-color` один из `emerald`, `amber`, `rose`, `sky`.
   - Вычисленные `background-color` и `color` совпадают с парой:
     - emerald `#d1fae5` / `#047857`
     - amber `#fef3c7` / `#b45309`
     - rose `#ffe4e6` / `#be123c`
     - sky `#e0f2fe` / `#0369a1`
   - Круг (`border-radius` не меньше 50%), размер 50×50.
2. Открыть шторку этого сотрудника. Тот же `data-avatar-color` и те же инициалы, размер 115.
3. Перезагрузить страницу. Цвет того же сотрудника не изменился.
4. Строка с фото: `img` с непустым `alt`, равным ФИО. Инициалы под картинкой не видны.
5. Фолбэк битой картинки: перехватить запрос фото через `page.route` и оборвать его. Только на клиенте, без записи. После загрузки на месте фото видны инициалы в цвете пользователя.
6. Открыть `/profile/` под `admin`. Аватар в шапке сайта и в шапке профиля имеют один `data-avatar-color` (если у admin нет фото) или одно и то же фото.
7. В консоли нет ошибок JS. На страницах нет PHP Fatal/Warning/Notice.

## Ожидаемый результат
- нет PHP Fatal/Warning/Notice и JS-ошибок
- нет сетевых ответов ≥400
- данные пользователей не изменились
