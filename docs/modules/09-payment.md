# Payment
Status: Built. Not yet tested with a real Razorpay account.

- Order: payment, then the booking is Confirmed and Paid, then the PDF.
- The vendor is charged the price minus the vendor discount, see [Pricing](06-pricing.md).
- If Razorpay is off in settings, the booking is saved as Pending and no PDF can be made. Keep it on when live.
- Keys come from settings, never from code.
- The server checks the signature and the amount. One payment is used for one booking only.
- A payment page works for 30 minutes. A coupon is held for 45 minutes while a payment is open.
- A cancelled booking stays cancelled if it is paid anyway. The log then says a refund is needed.
- Check the log for double payments: an old payment page and "Pay now" can both be paid.
