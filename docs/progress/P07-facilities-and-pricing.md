# P07 - Facilities, Venue Photos, and Peak Pricing: Padel Courtside

| | |
|---|---|
| **Assignment** | 8 |
| **Branch** | `feature/p07-facilities-and-pricing` (builds on `feature/p06-calendar-and-charts`) |
| **Status** | ✅ Done, 2026-12-24 |

## Jobs

| Code | Job | Status |
|---|---|---|
| J1 | `facilities` and pivot `facility_venue` (many-to-many), managed by admin, chosen by owner | ✅ |
| J2 | `venue_photos`: up to six photos per venue, with one cover | ✅ |
| J3 | `pricing_rules`: price changes by day type and hour | ✅ |
| J4 | Recalculate the price of free upcoming slots | ✅ |
| J5 | Public search by facility, with cover photo and facility badges | ✅ |

## Design decisions

- Percentages of all matching rules are added together, and the result is rounded to the nearest Rp 1,000.
- Rules apply when slots are generated. Existing slots change only when the owner asks, and booked slots never change.

## How to verify

```bash
php artisan storage:link
php artisan migrate:fresh --seed
php artisan test --filter=PadelFacilityPricingTest
```
