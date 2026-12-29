# Booking
Status: Built

Vendors book for their customers in the same front-view windows as B2C. Customers have no login.
Code: `Modules/Booking`.

## Front view
Activities, packages, transfers, cart, checkout, custom package builder (save 7 days, PDF, book, enquire)
and package requests.

- Checkout refuses items whose travel date has passed.
- Customer documents are private.

### Unfinished booking
The Customize package page saves itself while the vendor fills it. This is not "Save and Continue", which keeps a priced package.

- One per vendor, the last one, for 7 days after the last change. It opens again on the page, with a notice and "Start new".
- After login the vendor goes to it, unless they were heading to another page.
- A passed travel date (Indian time) sends the vendor back to the first step to choose a new one. The rest stays filled.
- It is deleted after Save and Continue, a booking or an enquiry. `custom-packages:prune` removes expired ones every day.
- Only known fields with size limits are saved (`UnfinishedTripRequest`), and only for the logged-in vendor.
- Code: names with `UnfinishedTrip`; the login asks through the contract `UnfinishedWork`.

## Vendor panel (`/agent/...`, Cuba design)
Dashboard, New Booking (opens the front view), My Bookings, Inquiries, Reports, Profile & Documents.

- The vendor edits customer details and adds driver name, phone, car number and pickup point,
  then sends the driver details to the customer on WhatsApp.
- Every query is limited to the logged-in vendor. Another vendor's booking gives 404.
- Bookings are never deleted.

### Cancelling
- The vendor can cancel a booking, paid or unpaid, until 24 hours before travel (Indian time). Exactly 24 hours is still allowed.
- Travel starts at 12:00 AM on the travel date. A transfer starts at its pickup time, if a valid one is saved.
- After that, or when the booking is cancelled or completed, there is no button and the server refuses it.
- Only the booking status changes. Payment status and amounts stay; admin gives the refund by hand. No message is sent.
- A cancelled booking has no PDF and cannot be paid. Money that still arrives is recorded, and the log says a refund is due.
- The rule is only in `CancellationRule`. `CancelBooking` locks the booking, so a payment at the same moment is not lost.

### Amounts in rupees
All amounts in the panel are in ₹. Saved amounts, the PDF, messages and the admin panel keep their own currency.

- Rate, in this order: the rupee rate saved on the booking, the rate of its payment, today's rate. "Total" and "You pay"
  equal what "Pay now" charges. The rule is in `PanelRupeeRates`; `InrRateSql` is the same rule for the Sales card.
- A paid booking keeps the amount that was paid. If neither the booking nor its payment tells the rate, today's rate is used.
- One payment for a cart: rupee bookings are taken off first, the others share the rest at one rate.
- Rounding: total and taxes are rounded to a paisa, the subtotal takes the difference.
- No rate: the booking shows its own currency. The Sales card gives it a separate line, "Rate not available".
- "On the customer's PDF" shows only when the PDF has another currency or amount.

## PDF
Only for a paid booking that is not cancelled (`TicketAccess`). The custom package draft PDF is a quotation and needs no payment.

Vendor's logo, name, phone, email and address. Links in messages are signed and expire after 7 days.

### Voucher and invoice
A paid package booking, also a custom package, has two buttons: **Download Voucher** and **Download Invoice**.
Activities and transfers keep one PDF button. The buttons are on the page after booking, the page after payment, the booking page
and the My Bookings list.

- Invoice: the booking PDF with prices, as before. Emails and WhatsApp send only this one.
- Voucher: the tour plan for the client, without any price. Same rule as the invoice (`VoucherAccess`, `TicketAccess`).
  The file name is `Voucher-<client name>.pdf`.
- It prints what admin filled in the package: photo, highlights (Sightseeing), day plan with real dates, hotels, transfers, meals,
  included and not included. Empty parts are left out. A custom package prints the days and items that were chosen.
- The text is printed as typed, so do not type a price in the day plan, hotels, transfers, meals, sightseeing or services.
  The coupon line that checkout adds to the notes is left out.
- Code: `Services/Voucher`, `Support/Voucher`, views in `resources/views/pdf/voucher`. The fonts (free OFL licence) are in
  `resources/fonts/voucher`, so the server needs no extra step.
