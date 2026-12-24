# Pricing
Status: Built with B2C prices

- Prices, taxes, coupons and discounts work as in B2C. The server calculates them; a price from the
  browser is never used.
- Vendor levels and markups are **not built**. They depend on open question 4 in the
  [overview](../01-overview.md).

## Currency
- Admin can type a rate in Settings > Currency Rates. Empty means the online rate.
- Online rates are fetched once a day. If the service is down, the last good rates are used for up to 72 hours.
- With no rate, checkout stops with a message. An amount is never charged in the wrong currency.
- Each booking saves its `exchange_rate`, so its PDF and later payment do not change.
- A cart with more than one currency has one total in INR.
- The server's PHP must trust HTTPS certificates (`curl.cainfo`), or no online rate arrives.
