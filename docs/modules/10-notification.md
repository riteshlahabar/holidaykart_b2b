# Notification
Status: Built. Not yet tested with real email and WhatsApp accounts.

| Event | To | By |
|---|---|---|
| New sign-up | Admin | Email |
| Approved or rejected | Vendor | Email |
| Vendor added by admin (set-password link, 60 minutes) | Vendor | Email |
| Booking saved, not paid | As in B2C | Email, WhatsApp, without PDF |
| Booking paid | As in B2C | Email, WhatsApp, with PDF |
| Driver details | Customer | WhatsApp |
| Package request or inquiry | Admin | Email |

- Messages to the customer (booking email and WhatsApp, driver details, inquiry reply) show the vendor's business name,
  also as the email sender name. The sender address stays ours. An old B2C booking keeps the site name. Code: `SellerName`.
- A failed message never stops a booking. Logs hold no passwords, keys or full phone numbers.
- The command `bookings:send-driver-details` sends driver details automatically, as in B2C.
