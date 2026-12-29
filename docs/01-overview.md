# Overview

## Confirmed by the user
- Brand: Holiday Kart, for B2B.
- Clone of the online project with B2B features added. The online folder is not changed.
- All functions work like B2C.
- Same admin panel, with a separate menu for vendors.
- Separate website with a new domain, not connected to the old one. Own database, started from a copy of the online data.
- The `customers` table is removed. The vendor types the customer's details in the booking.
- Vendor who signs up = travel agent.
- First page is login, with a sign-up link below it.
- Sign-up includes documents. The vendor panel opens only after the documents are verified.
- Admin can also add a vendor.
- Vendor panel uses the Cuba design.
- CRUD everywhere. Standard address format.
- Only vendors and admin use the platform. The end customer has no login, sign-up or pages.
- The customer visits the vendor's office; the vendor books for them and gives a PDF or other confirmation.
- The vendor handles the booking. Admin only sees which bookings came in.
- The vendor adds the driver's name, phone and car number (in B2C, admin does this).
- The vendor enters an email at sign-up; messages go to it.
- The vendor books in the front view; the panel shows the entries.
- Screens, steps, texts and prices stay as in B2C. No extra features.
- The booking PDF carries the vendor's own logo.
- Photos are PNG or JPEG, uploaded to the public folder. ID documents stay private.
- The currency rate is the online rate as in B2C, and admin can set it.
- Dates are always dd/mm/yyyy.
- Order: payment, then the booking is confirmed automatically, then the PDF. There is no confirm button.
- The booking PDF is available only after payment.

## Suggested defaults
Built this way. The user has not confirmed each one.

| # | Topic | Default |
|---|---|---|
| 1 | Pending vendor | Can log in, but sees only the status page and can re-upload documents |
| 2 | Vendor added by admin | Approved directly, documents optional, sets own password by email link |
| 3 | Price | Same as B2C. The vendor pays it minus the % admin sets for that vendor |
| 4 | Payment | Razorpay. No wallet or credit |
| 5 | Public pages | None. Packages, hotels and all other catalog pages are behind login |
| 6 | Vendor panel URL | `/agent/...`, because `/vendor/...` is the supplier panel |
| 7 | Blog, about, contact | Kept, behind login |

## Open questions
Asked on 19/12/2026, and again after the build.

| # | Question | Suggested | Needed before | Answer |
|---|---|---|---|---|
| 1 | Delete the old B2C bookings and inquiries from the B2B copy of the data? | Yes | Go-live | Yes (24/12/2026) |
| 2 | Does the vendor pay Holiday Kart online by Razorpay, then collect from their customer themselves? | Yes | Go-live | Yes. The vendor pays by Razorpay and collects from their customer (24/12/2026) |
| 3 | Who gives the refund for a cancelled booking, admin or vendor? | Admin, if the money comes to Holiday Kart | Go-live | Admin (24/12/2026) |
| 4 | How does the vendor earn: a lower price from Holiday Kart, or their own amount on top? | - | Go-live | A discount % per vendor, set by admin (24/12/2026). Built |
| 5 | Which price does the customer's PDF show? | Vendor's selling price | Go-live | The full price, without the vendor's discount (24/12/2026). Built |
| 6 | Can the vendor give the PDF before paying Holiday Kart? | Only after payment | - | No. The PDF is made after payment (19/12/2026) |
| 7 | Who arranges and pays for the car: vendor or Holiday Kart's supplier? | - | Go-live | Admin sets the car price; the customer pays it as part of the package (24/12/2026) |
| 8 | Until what time can the vendor cancel? | - | Go-live | Until 24 hours before travel; refunds are given by hand (29/12/2026). Built |

Until answered, behaviour stays as in B2C.

Also asked, answered (24/12/2026):
- Should customer messages show the vendor's name instead of Holiday Kart? Yes. Built.
- Import/export and Active/Inactive toggles on every admin list? Yes. Built.

## Users
| User | Login | Data |
|---|---|---|
| Admin, staff | `/admin/login` | Existing `users` table |
| Vendor (travel agent) | `/` | New `b2b_vendors` table |
| Supplier | Created by admin, as in online | Existing `vendors` table |

## Main flow
1. Vendor signs up with documents; status is Pending. Or admin adds the vendor; status is Approved.
2. Admin checks the documents of a sign-up, then approves or rejects with a reason.
3. Approved vendor logs in and sees all functions with B2C prices. The vendor's discount % comes off at payment.
4. Customer visits the vendor's office. Vendor enters the customer's details and books, same flow as B2C.
5. Vendor pays by Razorpay. The booking is then Confirmed and Paid automatically.
6. The PDF with the vendor's logo is ready. Vendor gives it to the customer.
7. The booking appears in the admin panel, view only.
8. Vendor handles the rest: changes, driver and vehicle details, and cancelling until 24 hours before travel.

## B2C functions in B2B
| B2C function | B2B | Module |
|---|---|---|
| Destinations, hotels, packages, activities | Yes, behind login | Catalog |
| Custom package builder: quote, save draft, PDF, inquiry, book | Yes | Booking |
| Package request | Yes | Booking |
| Transfer search and booking | Yes | Transfer, Booking |
| Cart and checkout | Yes | Booking |
| Coupons | Yes | Pricing |
| Razorpay payment | Yes | Payment |
| Booking list and ticket PDF | Yes, as vendor bookings and voucher | Booking |
| Customer login and register | Replaced by vendor login and sign-up | Vendor |
| Blog, about, contact | Yes, behind login | Catalog |
