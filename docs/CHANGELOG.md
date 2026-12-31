# Changelog

## 31/12/2026
- New `.env` line `USE_RAZORPAY_PAYMENT`. `false` skips the Razorpay payment, also on the live site, for all vendors: the booking is
  Confirmed and Paid at once and the PDF opens. It covers the cart, "Pay Now" of a custom package, and "Pay now" in My Bookings.
  While it is `false` nobody pays, so set it back to `true` after testing. `true`, or no such line, works as before.
  After a change on the live site, run `php artisan config:cache`. No migration and no new package.
- Fixed: after "Pay now" on a single transfer booking, the PDF button on the success page opens the transfer PDF.

## 29/12/2026
- Vendors can cancel their own booking until 24 hours before travel, in Indian time. For a transfer the pickup time counts,
  for all others 12:00 AM on the travel date. Only the booking status changes; refunds are given by hand.
- Top menu: new item Destination, separate from Packages, with a list of all published places, on desktop and mobile. In the classic
  design the list opens under the Destinations item it already had.
  A place opens the Prebuild Packages page with only the packages of that place. New places from admin appear by themselves.
- Fixed: the page of one destination shows the same price and currency as the package cards. It left out the markup and always showed ₹.
- Admin report: the profit now includes what the package price change added or took away. The amount is saved with each new
  booking; older bookings count as 0. Prices do not change. New column: run `php artisan migrate`
  (`2026_12_29_100000`) together with the new code.
- New tour voucher: a paid package booking has two buttons, "Download Voucher" (tour plan, no prices, `Voucher-<client name>.pdf`)
  and "Download Invoice" (the booking PDF, unchanged). Activities and transfers keep one PDF. No new package and no server step.
- Customize package page: "Book Now" is now "Pay Now" and goes straight to the payment page of the new booking. When online payment
  is off, it stays "Book Now" as before. The "Send Enquiry" button is removed; "Save and Continue" is unchanged.
- The invoice of a package or activity booking has the new layout of the online project, with the footer kept on the page. A custom
  package lists each day with its transfers, activities and prices. A coupon shows as a discount line, and the lines add up to the total.
  All amounts are in rupees, equal to "Total" in the vendor panel. The voucher, the transfer PDF and the messages did not change.
- Customize package page: a half-filled booking is saved by itself and opens again for 7 days, also after logout. Login goes to it,
  unless the vendor was heading to another page. "Start new" deletes it. New table: run `php artisan migrate` (`2026_12_29_110000`)
  together with the new code; without it the login and this page show an error.

## 24/12/2026
- The site is online at https://b2b.holidaykart.online. The logo and package photos were copied to the server's `public/uploads`,
  because git does not include them. All 277 images were checked and open.
- Admin panel: the sidebar background is now white, with navy and dark text.
- Vendor panel: all amounts show in rupees, also for packages priced in baht. The total equals what "Pay now" charges.
- Fixed: on the live server every image in `public/uploads`, also the logo, was blocked (403). Its `.htaccess` now uses
  rewrite rules, which LiteSpeed follows. Upload `public/uploads/.htaccess` to the server.
- The project is in git, on GitHub: `riteshlahabar/holidaykart_b2b`, branch `main`.
- User's decisions: Razorpay only, no wallet or credit. Admin sets the car price, and it is included in the package price.
- Vendors can no longer cancel a booking, until the user decides the rule.
- Customer emails and WhatsApp messages show the vendor's business name instead of Holiday Kart.
- Admin lists: Active/Inactive toggle, export and import in CSV, XLSX and XLS. New package: `phpoffice/phpspreadsheet`.
- Vendor discount: admin sets a % per vendor. The vendor pays less; the PDF shows the full price.
- Package price change: admin sets a from date, a to date and a %. Package prices go up or down for bookings made on
  those days. New admin menu, new table: run `php artisan migrate` (`2026_12_24_120000`) together with the new code.
- The cart page prices packages again each time it opens. The amounts on the package page are rounded like the server's.
- Admin report: the profit is now after the vendor discount.
- Security update: `league/commonmark` 2.11.2. `composer audit` shows no warnings.
- New migrations `2026_12_24_100000` and `2026_12_24_110000`: done on the local database. Run `php artisan migrate` on any other copy.
- Old B2C bookings, inquiries, payment and coupon use records removed from the local database, after a backup in `../db-backups`.

## 19/12/2026 - first build
- Cloned B2C into modules; removed the customer login and the `customers` table.
- Added vendor sign-up, approval, add vendor by admin, and the vendor panel in Cuba design.
- Bookings belong to a vendor. Admin views them only. PDFs carry the vendor's logo.
- Currency: admin can set the rate; the rate is saved with each booking.
- Dates are dd/mm/yyyy everywhere, also in date boxes. Travel dates follow Indian time.
- Security, compared with B2C: no deploy URL, no open file upload, private customer documents, hidden keys,
  login limits, server-side custom package price, one payment for one booking.
- Docs rewritten to match the build.

## 19/12/2026 - docs
- `CLAUDE.md` and the docs updated with the final booking rules, status, pending work and open questions.

## 19/12/2026 - review fixes
- User's decision: payment, then the booking is confirmed, then the PDF. An unpaid or cancelled booking has no PDF.
- Screens after booking speak to the vendor, not to the customer. "Pay now" is in My Bookings.
- Closed: free or cheaper bookings by changing the request, coupon limits, old payment pages, paying a
  cancelled booking.
- A changed password logs out other devices. Approval is refused if documents changed during the review.
- Razorpay keys: admins only. The WhatsApp test sends a sample bill.
- Coupon times are Indian time. Check the times of the coupon copied from online.
- Removed unused views and scripts. Updated third-party packages with known security problems.

## 19/12/2026 - planning
- Confirmed by the user: only vendors and admin use the platform; the vendor books for a customer at
  their office and gives a PDF or other confirmation; the vendor handles bookings; admin only views them.
- Confirmed by the user: B2B is a separate website on a new domain, with its own database copied from
  online; no `customers` table; the vendor adds driver and car details.
- Replaced the shared-database rules in `CLAUDE.md` and `docs/03-database.md`. Dropped planned `b2b_customers`.
- Open questions are listed in `docs/01-overview.md`; the user will answer later.
- Added the user's requirement: all functions like B2C, documents verified before the panel opens,
  admin can add a vendor.
- Added suggested defaults and one open question to the overview, plus a B2C function list.
- Added the custom package builder, package requests, inquiries and coupons to the plan.
- Vendor panel URL is `/agent/...`; `/vendor/...` stays for suppliers.
- Moved wallet and credit to phase 2. Phase 1 uses Razorpay.
- New planned tables: `b2b_coupon_usages`, `b2b_package_saves`, `b2b_inquiry_details`.

## 18/12/2026
- Added project rules, plan, database notes and module docs. No application code yet.
