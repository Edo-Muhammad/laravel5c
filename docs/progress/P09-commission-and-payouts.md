# P09 - Platform Commission, Owner Payouts, and CSV Export: Padel Courtside

| | |
|---|---|
| **Assignment** | 10 |
| **Branch** | `feature/p09-commission-and-payouts` (builds on `feature/p08-tickets-and-reschedule`) |
| **Status** | ✅ Done, 2026-12-24 |

## Jobs

| Code | Job | Status |
|---|---|---|
| J1 | Commission rate stored on every payment (default 10%) | ✅ |
| J2 | Owner balance and payout requests (`payouts`) | ✅ |
| J3 | Admin page: balance per owner, mark payouts as transferred or rejected | ✅ |
| J4 | CSV export for bookings and payouts | ✅ |

## How the balance is calculated

```
balance = income - commission - cash already received - payouts (transferred or requested)
```

- Income counts only completed bookings and the part of a cancelled booking that was not refunded.
- Cash is paid directly to the owner, so a cash booking only adds the commission the owner owes.
- The commission rate is copied when the booking is made, so a later rate change does not affect old bookings.
- The app records payouts. The bank transfer itself is done outside the app.
- CSV cells that start with a formula character are escaped before export.

## How to verify

```bash
php artisan migrate:fresh --seed
php artisan test --filter=PadelFinanceTest
```
