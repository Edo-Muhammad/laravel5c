# P08 - Refund Policy, Reschedule, E-Ticket, and Check-in: Padel Courtside

| | |
|---|---|
| **Assignment** | 9 |
| **Branch** | `feature/p08-tickets-and-reschedule` (builds on `feature/p07-facilities-and-pricing`) |
| **Status** | ✅ Done, 2026-12-24 |

## Jobs

| Code | Job | Status |
|---|---|---|
| J1 | Refund policy for customer cancellations, with an optional reason | ✅ |
| J2 | Reschedule once to a free slot with the same price in the same venue | ✅ |
| J3 | E-ticket with a unique code and QR | ✅ |
| J4 | Check-in page for owners, opened by scanning the QR or typing the code | ✅ |
| J5 | Revenue figures count what is left after refunds | ✅ |

## Rules (`config/courtside.php`)

| Customer cancels | Refund |
|---|---|
| 24 hours or more before play | 100% |
| 6 to 24 hours before play | 50% |
| Less than 6 hours before play | 0% |

- A cancellation by the owner or admin always refunds in full.
- Reschedule closes 12 hours before play. Check-in opens 60 minutes before play.
- The app records the refund amount. Sending the money back is done outside the app.

## How to verify

```bash
php artisan migrate:fresh --seed
php artisan test --filter=PadelTicketTest
```
