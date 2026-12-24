# P06 - Public Search, Slot Calendar, and Dashboard Charts: Padel Courtside

| | |
|---|---|
| **Assignment** | 7 |
| **Branch** | `feature/p06-calendar-and-charts` (builds on `feature/p05-auth-reports-scheduler`) |
| **Status** | ✅ Done, 2026-12-24 |

## Jobs

| Code | Job | Status |
|---|---|---|
| J1 | Public search page (`/`): city, court type, date, free slot count, rating | ✅ |
| J2 | Slot calendar per venue (`/explore/{venue}`): courts by hour, seven-day navigation | ✅ |
| J3 | Clicking a free slot opens the booking form with the slot selected, after login | ✅ |
| J4 | Dashboard charts for owners and admins: monthly revenue, busiest hours, top courts | ✅ |

## Design decisions

- Charts are plain HTML and CSS (`<x-bar-chart>`), so no chart library is needed. Every bar shows its value.
- The public review list shows only the first name of a customer.
- A slot that has already started is never offered (`Schedule::bookableOn`).

## How to verify

```bash
php artisan migrate:fresh --seed
php artisan test --filter=PadelExploreTest
```
