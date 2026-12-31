# Payment
Status: Built. Not yet tested with a real Razorpay account.

- Order: payment, then the booking is Confirmed and Paid, then the PDF.
- The vendor is charged the price minus the vendor discount, see [Pricing](06-pricing.md).
- If Razorpay is off in settings, the booking is saved as Pending and no PDF can be made. Keep it on when live.
- Keys come from settings, never from code.
- `USE_RAZORPAY_PAYMENT` in `.env`: `true`, or no such line, uses Razorpay. `false` skips the payment for testing: the booking is
  Confirmed and Paid at once, with its PDF, also when Razorpay is off in settings. `false` works everywhere, also on the live
  site, for all vendors. While it is `false` nobody pays, so set it back to `true` after testing. After a change on the live
  site, run `php artisan config:cache`. The rule lives only in `PaymentBypass`.
- The server checks the signature and the amount. One payment is used for one booking only.
- A payment page works for 30 minutes. A coupon is held for 45 minutes while a payment is open.
- A cancelled booking stays cancelled if it is paid anyway. The log then says a refund is needed.
- Check the log for double payments: an old payment page and "Pay now" can both be paid.
