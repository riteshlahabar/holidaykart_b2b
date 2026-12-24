# Pricing
Status: Built with B2C prices and a discount % per vendor

- Prices, taxes, coupons and discounts work as in B2C. The server calculates them; a price from the
  browser is never used.

## Vendor discount
- Admin sets a discount % (0 to 99) on each vendor. A new vendor starts at 0. Vendors cannot change it.
- The vendor pays the price after coupon, minus this %. Example: price 10,000 at 10%, the vendor pays 9,000.
- The booking, the customer's PDF and messages keep the full price. The discount shows only on the payment
  page and on the vendor's booking page.
- Each booking keeps its % (`b2b_discount_percent`), so a later change does not touch it.
- The calculation is only in `Modules/Payment/Support/VendorCharge`.
- The admin report subtracts the vendor discount from the profit. Total sales stay at the full price.

## Currency
- Admin can type a rate in Settings > Currency Rates. Empty means the online rate.
- Online rates are fetched once a day. If the service is down, the last good rates are used for up to 72 hours.
- With no rate, checkout stops with a message. An amount is never charged in the wrong currency.
- Each booking saves its `exchange_rate`, so its PDF and later payment do not change.
- A cart with more than one currency has one total in INR.
- The server's PHP must trust HTTPS certificates (`curl.cainfo`), or no online rate arrives.
