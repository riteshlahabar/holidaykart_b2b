/**
 * Cart arithmetic without any page access. The server repeats the same steps in
 * CartCoupon and CheckoutLines, so the total shown here is the amount charged.
 */
(function (global) {
    'use strict';

    /** Two decimals, rounded like PHP: 1.005 becomes 1.01, not 1.00. */
    function round2(amount) {
        var cents = parseFloat(((parseFloat(amount) || 0) * 100).toPrecision(15));
        return (cents < 0 ? -Math.round(-cents) : Math.round(cents)) / 100;
    }

    function sum(amounts) {
        return round2(amounts.reduce(function (total, amount) { return total + amount; }, 0));
    }

    /** Taxes follow the chosen billing state; without one the breakdown from the server is used. */
    function itemTaxes(item, gst) {
        var lines = item.billingState && gst && item.taxesConfig.length
            ? gst.calculateTaxes(item.taxesConfig, item.preTax, item.billingState, item.sellerState).breakdown
            : item.storedBreakdown;
        return { lines: lines, amount: sum(lines.map(function (line) { return round2(line.amount); })) };
    }

    /** A cart with several currencies is always totalled in INR, the currency of the payment. */
    function targetCurrency(codes, activeCode, rate) {
        var mixed = codes.some(function (code) { return code !== codes[0]; });
        if (mixed) return 'INR';
        return activeCode && rate(codes[0], activeCode) ? activeCode : (codes[0] || 'INR');
    }

    function discountOf(coupon, items, rate) {
        if (!coupon) return 0;
        var cartCode = items[0].currency;
        var total = sum(items.map(function (item) { return round2(item.total * rate(item.currency, cartCode)); }));
        var discount = coupon.type === 'flat'
            ? round2(coupon.value * rate('INR', cartCode))
            : round2(total * (coupon.value / 100));
        return Math.min(discount, total);
    }

    /**
     * items: [{ total, currency }], coupon: null or { type: 'flat'|'percent', value }.
     * rate(from, to) gives null when unknown; then no total can be given and the result is null.
     */
    function payable(items, coupon, target, rate) {
        if (!items.length) return { gross: 0, discount: 0, total: 0 };

        var cartCode = items[0].currency;
        var known = items.every(function (item) {
            return rate(item.currency, target) && (!coupon || rate(cartCode, item.currency));
        });
        if (!known || (coupon && coupon.type === 'flat' && !rate('INR', cartCode))) return null;

        var left = discountOf(coupon, items, rate);
        var gross = sum(items.map(function (item) { return round2(round2(item.total) * rate(item.currency, target)); }));
        var total = sum(items.map(function (item) {
            var toItem = rate(cartCode, item.currency);
            var discount = left > 0 ? Math.min(round2(left * toItem), item.total) : 0;
            left -= discount > 0 ? discount / toItem : 0;
            return round2(round2(item.total - discount) * rate(item.currency, target));
        }));

        return { gross: gross, discount: round2(gross - total), total: total };
    }

    global.HkCartTotal = { round2: round2, sum: sum, itemTaxes: itemTaxes, targetCurrency: targetCurrency, payable: payable };
})(window);
