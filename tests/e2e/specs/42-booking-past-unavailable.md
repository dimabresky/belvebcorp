---
id: booking-past-unavailable
readonly: true
paths:
  - ui/booking/bits.php
  - ui/booking/room-card.php
  - components/belveb/booking.room/**/*
  - templates/belvebcorp/js/booking/schedule.js
  - tests/e2e/tests/deterministic/booking-past-unavailable.spec.ts
urls:
  - /booking/
---

# Бронирование: бейдж на карточке переговорной

Playwright: `tests/e2e/tests/deterministic/booking-past-unavailable.spec.ts` — проект `deterministic`, только чтение.

**Не проверяет** шкалу времени (timeline): только бейдж `[data-testid=booking-room-availability]` на странице комнаты.

## Сценарий

1. Открыть первую переговорную из `#booking-app` (без ссылок logout/admin).
2. Дождаться `booking-until-day-end` и видимого бейджа.
3. В браузере: для текущего диапазона из селектов «Начало/Окончание» вычислить `timeline.rangeAvailability` и ожидаемую фразу (`Доступно` / `Занято` / `Недоступно`).
4. Сверить текст бейджа с ожиданием.

Если `rangeAvailability` на стенде ещё нет — skip.