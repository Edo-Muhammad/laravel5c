# P04 - Dashboard and Full CRUD: Padel Courtside

| | |
|---|---|
| **Assignment** | 5 |
| **Branch** | `feature/p04-crud` (builds on `feature/p03-ui`) |
| **Status** | ✅ Done, 2026-12-24 |

## Jobs

| Code | Job | Status |
|---|---|---|
| J1 | Venue and court CRUD with Indonesian validation messages | ✅ |
| J2 | Schedule: generate hourly slots for a date range, edit price, block, delete | ✅ |
| J3 | Booking: pick a court and date, choose a free slot, cancel, complete | ✅ |
| J4 | Payment: upload proof to private storage, approve, reject | ✅ |
| J5 | Review: one per completed booking | ✅ |

## Design decisions

- Rule violations throw `BookingException`; `bootstrap/app.php` turns them into a message on the form.
- Venues, courts, and slots with booking history cannot be deleted. They can be deactivated or blocked.
- A booked slot cannot be edited. The status check is part of the `UPDATE` query, so it cannot overwrite a booking made at the same moment.
- Payment proofs are stored outside `public/`.

## How to verify

```bash
php artisan migrate:fresh --seed
php artisan test --filter=PadelCrudTest
```
