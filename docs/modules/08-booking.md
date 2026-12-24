# Booking
Status: Built

Vendors book for their customers in the same front-view windows as B2C. Customers have no login.
Code: `Modules/Booking`.

## Front view
Activities, packages, transfers, cart, checkout, custom package builder (save 7 days, PDF, book, enquire)
and package requests.

- Checkout refuses items whose travel date has passed.
- Customer documents are private.

## Vendor panel (`/agent/...`, Cuba design)
Dashboard, New Booking (opens the front view), My Bookings, Inquiries, Reports, Profile & Documents.

- The vendor edits customer details and adds driver name, phone, car number and pickup point,
  then sends the driver details to the customer on WhatsApp.
- Every query is limited to the logged-in vendor. Another vendor's booking gives 404.
- The vendor cannot cancel a booking, until the user decides the rule (24/12/2026). Bookings are never deleted.

## PDF
Only for a paid booking that is not cancelled (`TicketAccess`). The custom package draft PDF is a quotation and needs no payment.

Vendor's logo, name, phone, email and address. Links in messages are signed and expire after 7 days.
