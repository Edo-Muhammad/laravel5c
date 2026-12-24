# P10 - Open Match, Favorites, Waitlist, and Notifications: Padel Courtside

| | |
|---|---|
| **Assignment** | 11 |
| **Branch** | `feature/p10-open-match-and-waitlist` (builds on `feature/p09-commission-and-payouts`) |
| **Status** | ✅ Done, 2026-12-24 |

## Jobs

| Code | Job | Status |
|---|---|---|
| J1 | Open match ("Main Bareng"): a customer opens 1 to 3 seats on a confirmed booking, others join or leave | ✅ |
| J2 | Favorite venues and a favorites filter on the search page | ✅ |
| J3 | Waitlist for a booked slot | ✅ |
| J4 | In-app notifications with an unread counter in the navbar | ✅ |
| J5 | README with features, setup, demo accounts, and progress links | ✅ |

## Design decisions

- **Privacy.** Phone numbers are visible only between the host and the players who joined. Others see first names only.
- **Last seat.** `MatchService::join` locks the match row, so two players cannot take the last seat.
- **Waitlist.** When a slot reopens, everyone waiting is notified and the list is cleared. The first to book gets the slot.
- Players are notified when the host cancels or reschedules.
- Splitting the cost is only an estimate. Players settle it with the host directly.

## How to verify

```bash
php artisan migrate:fresh --seed
php artisan test
```
