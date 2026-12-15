---
id: booking-past-unavailable
readonly: true
paths:
  - ui/booking/**/*
  - templates/belvebcorp/js/booking/**/*
  - components/belveb/booking.room/**/*
  - tests/e2e/tests/deterministic/booking-past-unavailable.spec.ts
urls:
  - /booking/
---

# Бронирование: прошлое время — «Недоступно», занятость — «Занято»

Playwright: `tests/e2e/tests/deterministic/booking-past-unavailable.spec.ts` — проект `deterministic`, только чтение.

## Сценарий

1. Открыть первую переговорную с `/booking/`.
2. Через домен `BX.Booking.Domain` убедиться, что на сегодня есть слоты `past` без брони и `rangeAvailability` для утреннего интервала — `unavailable`.
3. Выбрать прошедший интервал в селектах → бейдж `[data-testid=booking-room-availability]` показывает «Недоступно».
4. Если на шкале есть карточка занятости (`.border-bk-busy-edge`), она не подписана «Недоступно».

## Ожидание

- Прошедшее свободное время не маркируется как «Занято».
- Реальная бронь другого пользователя по-прежнему отображается как занятость.