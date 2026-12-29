# Database

B2B has its own database, separate from the online site. It starts from a copy of the online data.

## Rules
- Never connect B2B to the live online database.
- New B2B tables use the `b2b_` prefix. Change cloned tables only by a new migration.
- Keep the cloned migration filenames unchanged, so the copied `migrations` table treats them as done.
- Remove the fresh Laravel default migrations; the clone brings its own.

## First setup from the SQL export
Source: `booking152_booking.sql` (MariaDB 10.11). It holds real customer data and settings: never commit,
upload or share it.

| Data | Action |
|---|---|
| Packages, destinations, hotels, routes, spots, vehicles, taxes, countries, media, coupons | Keep |
| `customers` | Remove. First drop the foreign keys from `bookings`, `transfer_bookings` and `coupon_usages` |
| `bookings`, `transfer_bookings`, `payment_sessions`, `coupon_usages`, `inquiries` | Keep the tables. Remove the old B2C rows (`b2b_vendor_id` empty). Done on the local database on 24/12/2026. Never remove travel packages |
| `sessions`, `cache`, `jobs`, `password_reset_tokens` | Empty |
| `smtp_settings` | Replace with the B2B domain's email. The old password is encrypted with the online `APP_KEY` |
| `settings` | Review: replace the online site's URLs, keys and contact details |
| `users` | Keep admin logins, then change the passwords |
| `media` | Holds records only. The image files must be copied from the online server |

## New tables and columns
| Table | Purpose |
|---|---|
| `b2b_vendors` | Business, login, address, status |
| `b2b_vendor_documents` | ID documents; the files are private |
| `b2b_package_price_periods` | From date, to date, %, active. Indian booking dates (24/12/2026) |
| `b2b_unfinished_trips` | Half-filled Customize package page, one row per vendor, kept 7 days (29/12/2026) |

- `bookings`, `transfer_bookings`, `coupon_usages`, package drafts and `inquiries` have `b2b_vendor_id`
  instead of `customer_id`. Empty means an old B2C row.
- Their `vendor_id` column means **supplier**, not B2B vendor.
- `transfer_bookings.exchange_rate` is the rate at booking time.
- `users.is_active` and `blog_categories.is_active` are for the toggles in their lists (24/12/2026).
- `b2b_vendors.discount_percent` is the vendor's discount. `bookings` and `transfer_bookings` keep the % of
  that booking in `b2b_discount_percent` (24/12/2026).
- `bookings.b2b_price_change` is what the package price change added or took away, for the admin profit (29/12/2026).
- The migration that removes `customers` cannot be undone. Back up first.
