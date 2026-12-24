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
| 11 | Go live, see [deployment](deployment.md) | Started: site and images are online. Checks below are open |

Wallet and credit: not needed. The user chose Razorpay only (24/12/2026).

Still open for go-live:
- Upload the latest code: white sidebar and rupee amounts
- Force HTTPS in cPanel; make the GitHub repo private
- Strong admin password; remove test logins and test bookings
- Razorpay, email and WhatsApp details, then one small real payment
- Both cron jobs and the daily backup
- THB rate in Settings > Currency Rates, if the server gets no online rate

Open questions for the user:
- Until what time can a vendor cancel? No cancel until then
- Should the admin profit report count the package price change?
- Should the destination page show the 4% markup and the right currency sign?
