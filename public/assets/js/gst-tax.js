(function (global) {
    'use strict';

    var DEFAULT_SELLER_STATE = 'Rajasthan';

    function normalizeState(state) {
        if (!state || typeof state !== 'string') {
            return '';
        }
        return state.trim();
    }

    function statesMatch(customerState, sellerState) {
        var customer = normalizeState(customerState).toLowerCase();
        var seller = normalizeState(sellerState || DEFAULT_SELLER_STATE).toLowerCase();
        if (!customer || !seller) {
            return false;
        }
        if (customer === 'rajasthan' || customer === 'rj') {
            customer = 'rajasthan';
        }
        if (seller === 'rajasthan' || seller === 'rj') {
            seller = 'rajasthan';
        }
        return customer === seller;
    }

    function isCombinedGstTax(name) {
        var label = String(name || '');
        if (!/gst/i.test(label)) {
            return false;
        }
        return !isComponentTax(label);
    }

    function isComponentTax(name) {
        var label = String(name || '').trim();
        return label.indexOf('/') === -1 && /^(cgst|sgst|igst)\b/i.test(label);
    }

    /** Rounds halves as the server does: 1.005 is 1.00499... in the browser, but must give 1.01. */
    function roundMoney(amount) {
        return Math.round(parseFloat(((parseFloat(amount) || 0) * 100).toFixed(6))) / 100;
    }

    /** The server rounds the price of one person first, so the browser has to do the same. */
    function groupSubtotal(groupPrice, persons) {
        return persons > 0 ? roundMoney(roundMoney(groupPrice / persons) * persons) : roundMoney(groupPrice);
    }

    function splitCombinedGstTax(tax, subtotal, customerState, sellerState) {
        var totalPct = parseFloat(tax.percentage) || 0;
        var totalAmount = roundMoney(subtotal * totalPct / 100);
        var intraState = statesMatch(customerState, sellerState);
        var breakdown = [];

        if (intraState) {
            var halfPct = roundMoney(totalPct / 2);
            var cgstAmount = roundMoney(totalAmount / 2);
            var sgstAmount = roundMoney(totalAmount - cgstAmount);
            breakdown.push({
                tax_id: tax.id || null,
                name: 'CGST',
                percentage: halfPct,
                amount: cgstAmount,
            });
            breakdown.push({
                tax_id: tax.id || null,
                name: 'SGST',
                percentage: halfPct,
                amount: sgstAmount,
            });
        } else {
            breakdown.push({
                tax_id: tax.id || null,
                name: 'IGST',
                percentage: totalPct,
                amount: totalAmount,
            });
        }

        return breakdown;
    }

    function prepareTaxesForCalculation(taxes) {
        taxes = Array.isArray(taxes) ? taxes.slice() : [];
        var hasCombinedGst = taxes.some(function (tax) {
            return isCombinedGstTax(tax.name);
        });

        if (!hasCombinedGst) {
            return taxes;
        }

        return taxes.filter(function (tax) {
            return !isComponentTax(tax.name);
        });
    }

    function calculateTaxes(taxes, subtotal, customerState, sellerState) {
        taxes = prepareTaxesForCalculation(Array.isArray(taxes) ? taxes : []);
        subtotal = parseFloat(subtotal) || 0;
        customerState = normalizeState(customerState);
        sellerState = normalizeState(sellerState || DEFAULT_SELLER_STATE);

        var breakdown = [];
        var taxAmount = 0;

        taxes.forEach(function (tax) {
            if (customerState && isCombinedGstTax(tax.name)) {
                var splitLines = splitCombinedGstTax(tax, subtotal, customerState, sellerState);
                splitLines.forEach(function (line) {
                    taxAmount += line.amount;
                    breakdown.push(line);
                });
                return;
            }

            if (customerState && isComponentTax(tax.name)) {
                var componentName = String(tax.name || '').trim().toUpperCase();
                var intraState = statesMatch(customerState, sellerState);
                if (intraState && componentName.indexOf('IGST') === 0) {
                    return;
                }
                if (!intraState && (componentName.indexOf('CGST') === 0 || componentName.indexOf('SGST') === 0)) {
                    return;
                }
            }

            var pct = parseFloat(tax.percentage) || 0;
            var amount = roundMoney(subtotal * pct / 100);
            taxAmount += amount;
            breakdown.push({
                tax_id: tax.id || null,
                name: tax.name || 'Tax',
                percentage: pct,
                amount: amount,
            });
        });

        taxAmount = roundMoney(taxAmount);

        return {
            subtotal: roundMoney(subtotal),
            tax_amount: taxAmount,
            breakdown: breakdown,
            total: roundMoney(subtotal + taxAmount),
        };
    }

    function readSelectValue(select) {
        if (!select) {
            return '';
        }

        var value = normalizeState(select.value);
        if (value) {
            return value;
        }

        var nice = select.nextElementSibling;
        if (nice && nice.classList && nice.classList.contains('nice-select')) {
            var selected = nice.querySelector('.option.selected:not(.disabled)');
            if (selected) {
                value = normalizeState(selected.getAttribute('data-value') || '');
                if (value) {
                    return value;
                }
            }
        }

        return '';
    }

    function billingStateSelector() {
        return '.js-billing-state, [name="billing_state"], [name*="[billing_state]"]';
    }

    function getBillingState(root) {
        var selects = [];

        if (root && root.querySelectorAll) {
            selects = Array.prototype.slice.call(
                root.querySelectorAll(billingStateSelector())
            );
        }

        if (!selects.length && !root) {
            selects = Array.prototype.slice.call(
                document.querySelectorAll(billingStateSelector())
            );
        }

        for (var i = 0; i < selects.length; i++) {
            var value = readSelectValue(selects[i]);
            if (value) {
                return value;
            }
        }

        return '';
    }

    function getSellerState(root) {
        var selects = [];

        if (root && root.querySelectorAll) {
            selects = Array.prototype.slice.call(
                root.querySelectorAll(billingStateSelector())
            );
        }

        if (!selects.length) {
            selects = Array.prototype.slice.call(
                document.querySelectorAll(billingStateSelector())
            );
        }

        for (var j = 0; j < selects.length; j++) {
            if (selects[j].getAttribute('data-seller-state')) {
                return selects[j].getAttribute('data-seller-state');
            }
        }

        if (global.HK_GST && global.HK_GST.sellerState) {
            return global.HK_GST.sellerState;
        }

        return DEFAULT_SELLER_STATE;
    }

    function roundNative(amount) {
        return Math.round((parseFloat(amount) || 0) * 100) / 100;
    }

    function toDisplayAmount(amount, fromCode, toCode) {
        var nativeRounded = roundNative(amount);
        if (!fromCode || !toCode || fromCode === toCode) {
            return nativeRounded;
        }
        if (global.hkCurrency && global.hkCurrency.convert) {
            var converted = global.hkCurrency.convert(nativeRounded, fromCode, toCode);
            return isFinite(converted) ? roundNative(converted) : nativeRounded;
        }
        return nativeRounded;
    }

    function taxTotalNative(breakdown) {
        return (Array.isArray(breakdown) ? breakdown : []).reduce(function (sum, line) {
            return sum + roundNative(line && line.amount);
        }, 0);
    }

    function quoteTotalNative(quote) {
        var subtotal = roundNative(quote && quote.subtotal);
        var breakdown = (quote && quote.breakdown) || (quote && quote.tax_breakdown) || [];
        return subtotal + taxTotalNative(breakdown);
    }

    global.HkGstTax = {
        calculateTaxes: calculateTaxes,
        groupSubtotal: groupSubtotal,
        getBillingState: getBillingState,
        getSellerState: getSellerState,
        isRajasthan: function (state, sellerState) {
            return statesMatch(state, sellerState || DEFAULT_SELLER_STATE);
        },
        roundNative: roundNative,
        toDisplayAmount: toDisplayAmount,
        taxTotalNative: taxTotalNative,
        quoteTotalNative: quoteTotalNative,
    };
})(window);
