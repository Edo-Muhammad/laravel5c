# P03 - Application UI (AdminLTE 4): Padel Courtside

| | |
|---|---|
| **Assignment** | 4 |
| **Branch** | `feature/p03-ui` (builds on `feature/p02-application`) |
| **Status** | ✅ Done, 2026-12-24 |

## Jobs

| Code | Job | Status |
|---|---|---|
| J1 | AdminLTE 4 layout with an Indonesian sidebar and light/dark theme | ✅ |
| J2 | `App\Support\Format`: rupiah, dates, and status labels in one place | ✅ |
| J3 | Dashboard summary and upcoming bookings | ✅ |
| J4 | Searchable, filterable, paginated lists: venues, courts, schedules, bookings, payments, reviews | ✅ |
| J5 | Venue and booking detail pages | ✅ |

## Design decisions

- Only the AdminLTE files that are used are included (`adminlte.min.css` and `adminlte.min.js`), not the whole `dist` folder.
- The list pages share one Blade component, `<x-data-card>`, for the filter, table, empty state, and pagination.

## How to verify

```bash
php artisan migrate:fresh --seed
php artisan serve
php artisan test --filter=PadelUiTest
```
