# Pricing
Status: Built with B2C prices, a price change % by booking date, and a discount % per vendor

- Prices, taxes, coupons and discounts work as in B2C. The server calculates them; a price from the
  browser is never used.

## Package price change
- Admin sets a from date, a to date and a %. On those days all package prices go up (10) or down (-10).
  Example: 10,000 at +10% is 11,000; at -10% it is 9,000.
- The dates are booking dates in Indian time, both days included. The travel date does not matter.
- Packages only. Activities, transfers and custom packages keep their price.
- Active periods may not share a day. The form, the toggle and the import all check this (`SavePricePeriod`).
- Saved package prices never change. Order: package price, hidden markup, this %, tax, coupon, vendor discount.
- Group prices and the Rates table on the package page change too. A typed rate with several numbers,
  such as "30,000 for 2 pax", stays as typed.
- Cart: the cart page and the checkout price each package again, so the price of the booking day is charged.
  A payment page that is already open keeps its price for 30 minutes, as before.
- Existing bookings keep their price, also an unpaid one that is paid later.
- The admin profit includes what this % added or took away. Example: 2 persons at 10,000 with +10% adds 2,000.
  It is before tax and coupon, in the booking's currency.
- Each booking keeps that amount (`b2b_price_change`), so a later change of the period does not touch it. Bookings
  made before this column (29/12/2026) have no amount and count as 0. Only `PriceChangeAmount` in the Booking module
  works it out. It is never sent to the browser.
- Today's % comes only from `Modules/Pricing/Services/CurrentPackagePriceChange`. Screens use the package's
  `customerDisplayPrice()`, `currentPersonPricing()` or `withPriceChange()`; never add the % anywhere else.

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
