# Booking
Status: Built

Vendors book for their customers in the same front-view windows as B2C. Customers have no login.
Code: `Modules/Booking`.

## Front view
Activities, packages, transfers, cart, checkout, custom package builder (save 7 days, PDF, pay or book)
and package requests.

- Checkout refuses items whose travel date has passed.
- Custom package builder: "Pay Now" saves the booking as Pending and opens its payment page (`agent.pay.booking`). When online
  payment is off, the button is "Book Now" and opens the booking page. There is no "Send Enquiry" button.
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
All amounts in the panel are in ₹, and so is the invoice of a package booking. Saved amounts, the transfer PDF, the quotation PDF,
messages and the admin panel keep their own currency.

- Rate, in this order: the rupee rate saved on the booking, the rate of its payment, today's rate. "Total" and "You pay"
  equal what "Pay now" charges. The rule is in `PanelRupeeRates`; `InrRateSql` is the same rule for the Sales card.
- A paid booking keeps the amount that was paid. If neither the booking nor its payment tells the rate, today's rate is used.
- One payment for a cart: rupee bookings are taken off first, the others share the rest at one rate.
- Rounding: total and taxes are rounded to a paisa, the subtotal takes the difference.
- No rate: the booking shows its own currency. The Sales card gives it a separate line, "Rate not available".
- "On the customer's PDF" shows only when the PDF has another currency or amount. That can only be a transfer: the invoice follows the panel.

## PDF
Only for a paid booking that is not cancelled (`TicketAccess`). The custom package draft PDF is a quotation and needs no payment.

Vendor's logo, name, phone, email and address. Links in messages are signed and expire after 7 days.

### Voucher and invoice
A paid package booking, also a custom package, has two buttons: **Download Voucher** and **Download Invoice**.
Activities and transfers keep one PDF button. The buttons are on the page after booking, the page after payment, the booking page
and the My Bookings list.

- Invoice: the booking PDF with prices, see below. Emails and WhatsApp send only this one.
- Voucher: the tour plan for the client, without any price. Same rule as the invoice (`VoucherAccess`, `TicketAccess`).
  The file name is `Voucher-<client name>.pdf`.
- It prints what admin filled in the package: photo, highlights (Sightseeing), day plan with real dates, hotels, transfers, meals,
  included and not included. Empty parts are left out. A custom package prints the days and items that were chosen.
- The text is printed as typed, so do not type a price in the day plan, hotels, transfers, meals, sightseeing or services.
  The coupon line that checkout adds to the notes is left out.
- Code: `Services/Voucher`, `Support/Voucher`, views in `resources/views/pdf/voucher`. The fonts (free OFL licence) are in
  `resources/fonts/voucher`, so the server needs no extra step.

### What the invoice shows
The layout of the online project, also for activities. The footer stays at the bottom of every page.

- Amounts are in rupees, written as "INR 22,500", at the rate of the panel ("Amounts in rupees" above). "Amount Paid" equals "Total"
  in the panel. Without a rate the invoice shows the booking's own currency.
- It is the full price. The vendor's own discount is never on it.
- A custom package lists each day with its date, transfers, activities and their prices.
- Subtotal, taxes, points and coupon discount always add up to the total. The coupon amount is not saved on the booking: it is the
  part of the price lines that the total and the points do not explain. If the total is higher, the line is "Price Adjustment".
- The coupon line in the notes is printed in rupees too. The saved notes do not change.
- Code: `Services/Invoice`, `Support/Invoice`, views `resources/views/pdf/booking-ticket.blade.php` and `resources/views/pdf/invoice`.
