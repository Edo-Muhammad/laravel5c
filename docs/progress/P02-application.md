# P02 - Migrations, Models, and Seeders: Padel Courtside

| | |
|---|---|
| **Assignment** | 3 |
| **Branch** | `feature/p02-application` (builds on `feature/database-design`) |
| **Status** | ✅ Done, 2026-12-24 |

## Jobs

| Code | Job | Status |
|---|---|---|
| J1 | 7 migrations: `role`/`phone` on `users`, plus `venues`, `courts`, `schedules`, `bookings`, `payments`, `reviews` | ✅ |
| J2 | Eloquent models with all 11 relationships from P01, including both `hasManyThrough` | ✅ |
| J3 | `BookingService`: create, confirm, reject, cancel, complete | ✅ |
| J4 | `ScheduleGenerator`: hourly slots that follow venue opening hours | ✅ |
| J5 | Factories and `PadelSeeder` (P01 section 6 data plus six months of history) | ✅ |

## Design decisions

- **No double booking.** `BookingService::create` locks the slot row (`lockForUpdate`) before checking its status, so two customers cannot take the same slot.
- **SCHEDULES to BOOKINGS.** A cancelled booking stays in the history and its slot reopens, so one slot may have several bookings but only one active one (`activeBooking`).
- **Nullable columns.** `users.phone`, `venues.latitude`, and `venues.longitude` are optional.
- **Timezone.** `Asia/Makassar` (WITA), because "has this slot started" depends on local time.
- **`composer.lock`.** Updated to versions that run on PHP 8.3; the original lock required PHP 8.4.

## How to verify

```bash
php artisan migrate:fresh --seed
php artisan test --filter=PadelRelationshipTest
```
