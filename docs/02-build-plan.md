# Build Plan

| Step | Work | Status |
|---|---|---|
| 1 | Clone without secrets and junk; local database copy; modules | Done |
| 2 | Shared: files, dates, currency, security headers | Done |
| 3 | Vendor: login, sign-up, documents, approval, admin menu | Done |
| 4 | Catalog and Transfer behind the vendor login | Done |
| 5 | Pricing and coupons, as in B2C | Done |
| 6 | Booking, vendor panel, PDF, Razorpay | Done; real Razorpay test pending |
| 7 | Custom package builder, requests, inquiries | Done |
| 8 | Notification and reports | Done; real email and WhatsApp test pending |
| 9 | Security and correctness review, fixes, package updates | Done; 409 tests pass on 19/12/2026 |
| 10 | User answers the open questions in the [overview](01-overview.md) | Mostly answered on 24/12/2026 |
| 10a | No vendor cancel, vendor's name in messages, toggle and import/export on admin lists | Done; 478 tests pass on 24/12/2026 |
| 10b | Vendor earning: discount % per vendor, full price on the PDF | Done; 486 tests pass on 24/12/2026 |
| 10c | Remove old B2C bookings, inquiries, payment and coupon use records from the B2B data | Done on the local database on 24/12/2026, after a backup |
| 10d | Package price change: % up or down by booking date | Done; 536 tests pass on 24/12/2026 |
| 10e | White admin sidebar; vendor panel amounts in rupees; blocked images on the server | Done; 557 tests pass on 24/12/2026 |
| 10f | Destination menu; right price on the destination page | Done; 567 tests pass on 29/12/2026 |
| 10g | Tour voucher PDF, vendor cancel up to 24 hours before travel, price change counted in the profit report | Done; 644 tests pass on 29/12/2026 |
| 10h | From the online project (19/12/2026): Pay Now on the Customize page, unfinished booking opens again, invoice day by day in rupees | Done; 712 tests pass on 29/12/2026 |
| 10i | `.env` switch `USE_RAZORPAY_PAYMENT`: `false` skips the payment, also on the live site, to see the PDF. Nobody pays then: set it back to `true` after testing | Done; 766 tests pass on 31/12/2026 |
| 10j | Fix: PDF button on the success page after "Pay now" on a single transfer booking opens the wrong address | Done; 742 tests pass on 31/12/2026 |
| 11 | Go live, see [deployment](deployment.md) | Started: site and images are online. Checks below are open |

Wallet and credit: not needed. The user chose Razorpay only (24/12/2026).

Still open for go-live:
- Upload the latest code (work up to 29/12/2026) and run `php artisan migrate --force`, after a database backup.
  Without it, package, activity and custom package bookings cannot be saved
- The hosting and repository settings given to the user
- Razorpay, email and WhatsApp details, then one small real payment
- The other checks in [deployment](deployment.md), with both cron jobs and the daily backup
- THB rate in Settings > Currency Rates, if the server gets no online rate

Open questions for the user:
- Should a vendor be stopped from moving the travel date in the last 24 hours? Today they can move it later, then cancel
- Should the "Admin Earnings Details" box show the package price change as its own line?
