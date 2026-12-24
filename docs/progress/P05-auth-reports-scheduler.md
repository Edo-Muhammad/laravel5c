# P05 - Login, Access Levels, PDF Reports, and Scheduler: Padel Courtside

| | |
|---|---|
| **Assignment** | 6 |
| **Branch** | `feature/p05-auth-reports-scheduler` (builds on `feature/p04-crud`) |
| **Status** | ✅ Done, 2026-12-24 |

## Jobs

| Code | Job | Status |
|---|---|---|
| J1 | Login with rate limit, registration (customer or owner), profile, change password | ✅ |
| J2 | `role` middleware, policies, and `visibleTo()` scopes; user management for admin | ✅ |
| J3 | PDF: booking report, revenue report, booking invoice | ✅ |
| J4 | Scheduler: `courtside:sync-bookings` (every 15 minutes) and `courtside:generate-schedules` (01:00) | ✅ |

## Access levels

| | Customer | Owner | Admin |
|---|---|---|---|
| Venues | Active only | Own | All, and verifies new ones |
| Bookings and payments | Own | Own venues, verifies payments | All |
| Make a booking | For self | - | For any customer |
| Reports | Own invoice | Own venues | All |
| Users | - | - | Yes |

## Design decisions

- **PDF library.** The course material uses `spipu/html2pdf`, but Composer blocks its TCPDF 6 dependency because of a security advisory. `dompdf/dompdf` is used instead.
- **Automatic cancellation.** A non-cash booking without payment proof is cancelled after 2 hours. A booking that has proof is never cancelled automatically.
- Registration accepts only `customer` and `owner`. New owner venues stay `pending` until an admin activates them.

## Demo accounts

Password for all accounts: `password`

| Role | Email |
|---|---|
| Admin | `admin@padelcourtside.test` |
| Owner | `yeori@padelcourtside.test`, `eunbining@padelcourtside.test` |
| Customer | `customer@padelcourtside.test` |

## How to verify

```bash
composer install
php artisan migrate:fresh --seed
php artisan schedule:list
php artisan test --filter="PadelAuthTest|PadelReportSchedulerTest"
```
