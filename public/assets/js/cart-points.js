(function () {
    'use strict';

    var SYMBOL_MAP = { THB: '฿', INR: '₹', USD: '$', EUR: '€', GBP: '£', AUD: 'A$', SGD: 'S$', JPY: '¥', CNY: '¥', MYR: 'RM' };

    function formatMoney(amount, sym) {
        var value = Math.round((parseFloat(amount) || 0) * 100) / 100;
        return (sym || '') + ' ' + value.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function isNoConvert(el) {
        return !!(el && el.getAttribute('data-hk-no-convert') === '1');
    }

    function getDisplayCurrency() {
        if (window.hkCurrency && window.hkCurrency.getActive) {
            return window.hkCurrency.getActive() || 'INR';
        }
        return 'INR';
    }

    function convertForDisplay(amount, fromCode, toCode) {
        if (!fromCode || !toCode || fromCode === toCode) {
            return amount;
        }
        return amount * rate(fromCode, toCode);
    }

    function getSymbol(code) {
        return SYMBOL_MAP[code] || code;
    }

    function applyPriceEl(el, amount, sym, code, noConvert) {
        if (!el) return;
        if (!isFinite(amount) || isNaN(amount)) amount = 0;
        var rounded = Math.round((parseFloat(amount) || 0) * 100) / 100;
        el.setAttribute('data-hk-price', String(rounded));
        el.setAttribute('data-hk-currency', code || 'INR');
        el.setAttribute('data-hk-decimals', '2');
        el.setAttribute('data-hk-original-display', formatMoney(rounded, sym));

        if (noConvert) {
            el.setAttribute('data-hk-no-convert', '1');
            el.textContent = formatMoney(amount, sym);
            return;
        }

        el.removeAttribute('data-hk-no-convert');
        if (window.hkCurrency && window.hkCurrency.refresh) {
            window.hkCurrency.refresh();
        } else {
            el.textContent = formatMoney(amount, sym);
        }
    }

    function syncLineFromSource(target, source) {
        if (!target || !source) return;
        target.setAttribute('data-hk-price', source.getAttribute('data-hk-price') || '0');
        target.setAttribute('data-hk-currency', source.getAttribute('data-hk-currency') || 'INR');
        var origDisplay = source.getAttribute('data-hk-original-display');
        if (origDisplay) {
            target.setAttribute('data-hk-original-display', origDisplay);
        }
        if (isNoConvert(source)) {
            target.setAttribute('data-hk-no-convert', '1');
            target.textContent = origDisplay || target.textContent;
        } else {
            target.removeAttribute('data-hk-no-convert');
        }
        target.classList.add('hk-price');
    }

    function parseTaxJson(raw) {
        if (!raw) return [];
        try {
            var parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function roundNative(amount) {
        if (window.HkGstTax && window.HkGstTax.roundNative) {
            return window.HkGstTax.roundNative(amount);
        }
        return Math.round((parseFloat(amount) || 0) * 100) / 100;
    }

    function rate(fromCode, toCode) {
        if (fromCode === toCode) return 1;
        return window.hkCurrency && window.hkCurrency.rate ? window.hkCurrency.rate(fromCode, toCode) : null;
    }

    /** Currency of the order summary. It is fixed when the currency switcher must not convert it again. */
    function summaryCurrency() {
        var codes = Array.prototype.map.call(document.querySelectorAll('[data-cart-item-id]'), itemCurrency);
        var active = getDisplayCurrency();
        var code = window.HkCartTotal.targetCurrency(codes, active === 'ORIGINAL' ? null : active, rate);
        return { code: code, sym: getSymbol(code), fixed: code !== active };
    }

    function itemCurrency(card) {
        return (card.getAttribute('data-cart-item-currency') || 'INR').toUpperCase();
    }

    function parseTaxesConfig(raw) {
        if (!raw) return [];
        try {
            var parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    /** Recalculates every item in its own currency and adds the parts up in the summary currency. */
    function readCart(code) {
        var cart = { items: [], taxMap: {}, preTax: 0, hasTax: false };

        document.querySelectorAll('[data-cart-item-id]').forEach(function (card) {
            var itemCode = itemCurrency(card);
            var totalEl = document.getElementById('cart-item-total-' + card.getAttribute('data-cart-item-id'));
            var preTax = parseFloat(card.getAttribute('data-cart-pre-tax')) || 0;
            var taxes = window.HkCartTotal.itemTaxes({
                preTax: preTax,
                storedBreakdown: parseTaxJson(card.getAttribute('data-cart-tax-json')),
                taxesConfig: parseTaxesConfig(card.getAttribute('data-cart-taxes-config')),
                billingState: window.HkGstTax ? window.HkGstTax.getBillingState(card) : '',
                sellerState: window.HkGstTax ? window.HkGstTax.getSellerState(card) : ''
            }, window.HkGstTax);
            var total = preTax > 0 ? roundNative(preTax + taxes.amount) : parseFloat(totalEl && totalEl.getAttribute('data-hk-price')) || 0;

            card.setAttribute('data-cart-tax-json', JSON.stringify(taxes.lines));
            [totalEl, card.querySelector('.cart-activity-item-total')].forEach(function (el) {
                applyPriceEl(el, total, card.getAttribute('data-cart-item-symbol') || '₹', itemCode, false);
            });

            cart.items.push({ total: total, currency: itemCode });
            cart.preTax += roundNative(convertForDisplay(preTax > 0 ? preTax : total, itemCode, code));
            taxes.lines.forEach(function (line) {
                var amount = parseFloat(line.amount) || 0;
                if (amount <= 0) return;
                var key = (line.name || 'Tax') + ' (' + line.percentage + '%)';
                cart.hasTax = true;
                cart.taxMap[key] = (cart.taxMap[key] || 0) + roundNative(convertForDisplay(amount, itemCode, code));
            });
        });

        return cart;
    }

    function renderTaxBlock(containerId, taxMap, sym, code, nativeOnly) {
        var container = document.getElementById(containerId);
        if (!container) return;

        var keys = Object.keys(taxMap);
        if (!keys.length) {
            container.classList.add('d-none');
            container.innerHTML = '';
            return;
        }

        container.classList.remove('d-none');
        container.innerHTML = '';

        // Compact (MakeMyTrip-style): collapse all taxes into a single line.
        // Hovering the line reveals each tax name and percentage.
        var taxTotal = keys.reduce(function (sum, key) {
            return sum + roundNative(taxMap[key]);
        }, 0);

        var tooltipText = keys.map(function (key) {
            return key + ': ' + formatMoney(taxMap[key], sym);
        }).join('\n');

        var row = document.createElement('div');
        row.className = 'cart-summary-line cart-summary-line--tax';
        row.setAttribute('title', tooltipText);

        var labelEl = document.createElement('span');
        labelEl.className = 'cart-summary-line__label';
        labelEl.textContent = 'Taxes & fees ';
        var infoIcon = document.createElement('i');
        infoIcon.className = 'bi bi-info-circle ms-1 cart-tax-info';
        labelEl.appendChild(infoIcon);

        var valueWrap = document.createElement('span');
        valueWrap.className = 'cart-summary-line__value';
        var priceEl = document.createElement('span');
        priceEl.className = 'hk-price d-inline';
        valueWrap.appendChild(priceEl);
        row.appendChild(labelEl);
        row.appendChild(valueWrap);
        container.appendChild(row);
        applyPriceEl(priceEl, taxTotal, sym, code, nativeOnly);
    }

    function addBreakdownRow(parent, lineClass, label, amount, sym, code, nativeOnly, sourceEl) {
        var row = document.createElement('div');
        row.className = 'cart-summary-line cart-summary-line--' + lineClass;
        var labelEl = document.createElement('span');
        labelEl.className = 'cart-summary-line__label';
        labelEl.textContent = label;
        var valueWrap = document.createElement('span');
        valueWrap.className = 'cart-summary-line__value';
        row.appendChild(labelEl);
        row.appendChild(valueWrap);
        parent.appendChild(row);

        if (sourceEl) {
            var priceEl = document.createElement('span');
            priceEl.className = 'hk-price d-inline';
            valueWrap.appendChild(priceEl);
            var src = document.getElementById(sourceEl);
            if (src) {
                syncLineFromSource(priceEl, src);
            }
            return;
        }

        if (amount !== null && amount !== undefined) {
            var priceEl = document.createElement('span');
            priceEl.className = 'hk-price d-inline';
            valueWrap.appendChild(priceEl);
            applyPriceEl(priceEl, amount, sym, code, nativeOnly);
        }
    }

    function getCardAdminDiscount(card, useNative, displayCode) {
        var amount = parseFloat(card.getAttribute('data-cart-admin-discount')) || 0;
        return useNative ? amount : convertForDisplay(amount, itemCurrency(card), displayCode);
    }

    function getTotalAdminDiscount(displayCode) {
        return Array.prototype.reduce.call(document.querySelectorAll('[data-cart-admin-discount]'), function (total, card) {
            return total + getCardAdminDiscount(card, false, displayCode);
        }, 0);
    }

    function getActivityServiceMode(picker) {
        var itemId = picker.getAttribute('data-item-id');
        var hidden = picker.querySelector('input[name="items[' + itemId + '][activity_service_mode]"]');
        if (hidden && hidden.type === 'hidden') {
            return hidden.value || 'sic';
        }
        var card = picker.closest('.card');
        var checked = card ? card.querySelector('input[name="items[' + itemId + '][activity_service_mode]"]:checked') : null;
        return checked ? checked.value : (hidden ? hidden.value : 'sic');
    }

    function readDomPrice(el, itemCurrency, displayCode, useNative) {
        if (!el) return 0;
        var amount = parseFloat(el.getAttribute('data-hk-price')) || 0;
        var fromCode = (el.getAttribute('data-hk-currency') || itemCurrency || 'INR').toUpperCase();
        if (useNative || isNoConvert(el)) {
            return amount;
        }
        return convertForDisplay(amount, fromCode, displayCode);
    }

    function renderActivityBreakdown(group, card, picker, itemCurrency, displaySym, displayCode, useNative, fixed) {
        var persons = parseInt(picker.getAttribute('data-persons'), 10) || 1;
        var infants = parseInt(picker.getAttribute('data-infants'), 10) || 0;
        persons = Math.max(1, persons - infants);
        var mode = getActivityServiceMode(picker);
        var panel = picker.querySelector('.cart-activity-routes-panel[data-mode="' + mode + '"]');
        var routeRadio = panel ? (panel.querySelector('.cart-activity-route-radio:checked') || panel.querySelector('.cart-activity-route-radio')) : null;

        // Per-person quoted unit price (this already bakes in any selected add-on spots).
        var unitPrice = 0;
        var routeName = 'Route';
        if (routeRadio) {
            var routeOption = routeRadio.closest('.cart-activity-route-option');
            routeName = (routeOption && routeOption.querySelector('strong')) ? routeOption.querySelector('strong').textContent.trim() : 'Route';
            var priceLabel = routeOption ? routeOption.querySelector('.cart-activity-route-price-label') : null;
            unitPrice = readDomPrice(priceLabel, itemCurrency, displayCode, useNative);
            if (!unitPrice) {
                unitPrice = parseFloat(routeRadio.getAttribute('data-price')) || 0;
                if (!useNative) unitPrice = convertForDisplay(unitPrice, itemCurrency, displayCode);
            }
        }

        // Split the unit price into route + add-on portions using their raw ratios,
        // so the displayed rows always sum back to the route subtotal.
        var rawRoute = routeRadio ? (parseFloat(routeRadio.getAttribute('data-base-price')) || 0) : 0;
        var selectedSpots = [];
        picker.querySelectorAll('.cart-activity-spot-cb:checked').forEach(function (cb) {
            var option = cb.closest('.cart-activity-spot-option');
            var name = (option && option.querySelector('strong')) ? option.querySelector('strong').textContent.trim() : (cb.value || 'Add-on');
            selectedSpots.push({ name: name, raw: parseFloat(cb.getAttribute('data-price')) || 0 });
        });
        var rawAddons = selectedSpots.reduce(function (s, sp) { return s + sp.raw; }, 0);
        var rawBase = rawRoute + rawAddons;

        var routePortion = unitPrice;
        if (rawBase > 0 && rawAddons > 0) {
            routePortion = unitPrice * (rawRoute / rawBase);
        }

        // Route + selected cars as one combined line
        var vehicleNames = [];
        var vehicleTotal = 0;
        picker.querySelectorAll('.cart-activity-vehicle-checkbox:checked').forEach(function (cb) {
            var col = cb.closest('.cart-activity-vehicle-col');
            if (col && col.style.display === 'none') return;
            var option = cb.closest('.cart-activity-vehicle-option');
            var name = (option && option.querySelector('strong')) ? option.querySelector('strong').textContent.trim() : 'Car';
            var priceEl = option ? option.querySelector('.cart-activity-vehicle-price') : null;
            var price = (priceEl && !priceEl.classList.contains('d-none')) ? readDomPrice(priceEl, itemCurrency, displayCode, useNative) : 0;
            vehicleNames.push(name);
            vehicleTotal += price > 0 ? price : 0;
        });

        var routeAmount = routePortion * persons;
        // Sale prices already include route HKD; show pre-discount amount here so
        // "item − HKD = subtotal" reads correctly in the order summary.
        var hkd = getCardAdminDiscount(card, useNative, displayCode);
        var combinedLabel = 'Route: ' + routeName;
        if (persons > 1) combinedLabel += ' (× ' + persons + ')';
        if (vehicleNames.length) combinedLabel += ' + ' + vehicleNames.join(', ');
        addBreakdownRow(group, 'detail', combinedLabel, routeAmount + vehicleTotal + hkd, displaySym, displayCode, fixed);

        // Add-on spots
        selectedSpots.forEach(function (sp) {
            var portion = (rawBase > 0) ? unitPrice * (sp.raw / rawBase) * persons : 0;
            addBreakdownRow(group, 'detail', 'Add-on: ' + sp.name, portion > 0 ? portion : null, displaySym, displayCode, fixed);
        });
    }

    /** Each row is printed in the summary currency, or in the item's own when its rate is unknown. */
    function renderSidebarBreakdown(fixed, sym, code) {
        var container = document.getElementById('cart-sidebar-items');
        if (!container) return;

        container.innerHTML = '';

        document.querySelectorAll('[data-cart-item-id]').forEach(function (card) {
            var itemId = card.getAttribute('data-cart-item-id');
            var itemCurrency = (card.getAttribute('data-cart-item-currency') || 'INR').toUpperCase();
            var itemSymbol = card.getAttribute('data-cart-item-symbol') || '₹';
            var title = card.querySelector('h5') ? card.querySelector('h5').textContent.trim() : 'Item';
            var group = document.createElement('div');
            group.className = 'cart-summary-item-group';
            group.setAttribute('data-sidebar-item-id', itemId);

            var useNative = rate(itemCurrency, code) === null;
            var displaySym = useNative ? itemSymbol : sym;
            var displayCode = useNative ? itemCurrency : code;

            function convertAmt(amount) {
                if (!useNative) {
                    return convertForDisplay(amount, itemCurrency, code);
                }
                return amount;
            }

            // Item title heading
            var heading = document.createElement('div');
            heading.className = 'cart-summary-item-title';
            heading.textContent = title;
            group.appendChild(heading);

            var picker = card.querySelector('.cart-activity-picker');
            var itemType = card.getAttribute('data-cart-item-type') || '';

            var cardHkd = getCardAdminDiscount(card, useNative, displayCode);

            if (picker) {
                renderActivityBreakdown(group, card, picker, itemCurrency, displaySym, displayCode, useNative, fixed || useNative);
            } else if (itemType === 'transfer') {
                var transferBase = parseFloat(card.getAttribute('data-transfer-base-price')) || 0;
                var transferHkdApplied = false;
                if (transferBase > 0) {
                    addBreakdownRow(group, 'detail', 'Route cost', convertAmt(transferBase) + cardHkd, displaySym, displayCode, fixed || useNative);
                    transferHkdApplied = true;
                }
                var transferLines = [];
                try {
                    transferLines = JSON.parse(card.getAttribute('data-transfer-price-lines') || '[]');
                } catch (e) { /* ignore */ }
                transferLines.forEach(function (line, idx) {
                    var amt = parseFloat(line.amount) || 0;
                    var showAmt = amt > 0 ? convertAmt(amt) : null;
                    if (showAmt !== null && !transferHkdApplied && idx === 0) {
                        showAmt += cardHkd;
                        transferHkdApplied = true;
                    }
                    addBreakdownRow(group, 'detail', line.label || 'Vehicle', showAmt, displaySym, displayCode, fixed || useNative);
                });
                if (transferBase <= 0 && transferLines.length === 0) {
                    var transferPreTax = parseFloat(card.getAttribute('data-cart-pre-tax')) || 0;
                    if (transferPreTax > 0) {
                        addBreakdownRow(group, 'detail', 'Route cost', convertAmt(transferPreTax) + cardHkd, displaySym, displayCode, fixed || useNative);
                    }
                }
            } else {
                var preTax = parseFloat(card.getAttribute('data-cart-pre-tax')) || 0;
                addBreakdownRow(group, 'detail', 'Package cost', preTax > 0 ? convertAmt(preTax) + cardHkd : null, displaySym, displayCode, fixed || useNative);
            }

            container.appendChild(group);
        });
    }

    function toggleRow(id, show) {
        var el = document.getElementById(id);
        if (!el) return;
        el.classList.toggle('d-none', !show);
    }

    /** The applied coupon as the server returned it: { code, type, value }. Flat values are in INR. */
    var coupon = null;

    function getCsrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function resetCouponState() {
        coupon = null;
    }

    function applyCouponResult(result, msgEl) {
        coupon = { code: result.code || '', type: result.type, value: parseFloat(result.value) || 0 };
        if (!msgEl) return;
        msgEl.className = 'small mt-2 text-success';
        msgEl.textContent = "Coupon '" + coupon.code + "' applied! (" + (coupon.type === 'flat' ? 'Flat ₹ ' + coupon.value : coupon.value + '%') + ' off)';
    }

    /** A cart in several currencies has no total until every rate is known. */
    function showRateUnavailable(show) {
        toggleRow('cart-total-unavailable', show);
        toggleRow('cart-summary-grand-top', !show);
        toggleRow('cart-summary-totals', !show);
    }

    function refreshCartTotals() {
        if (!window.HkCartTotal || !document.querySelector('[data-cart-item-id]')) return;

        var cfg = window.CART_POINTS || {};
        var summary = summaryCurrency();
        var cart = readCart(summary.code);
        var pay = window.HkCartTotal.payable(cart.items, coupon, summary.code, rate);

        renderSidebarBreakdown(summary.fixed, summary.sym, summary.code);
        showRateUnavailable(pay === null);
        if (pay === null) return;

        var show = function (id, amount) {
            applyPriceEl(document.getElementById(id), amount, summary.sym, summary.code, summary.fixed);
        };
        var hkd = getTotalAdminDiscount(summary.code);

        toggleRow('cart-sidebar-hkd-row', hkd > 0);
        show('cart-sidebar-hkd', hkd);
        show('cart-sidebar-subtotal', cart.preTax);
        renderTaxBlock('cart-sidebar-tax-lines', cart.taxMap, summary.sym, summary.code, summary.fixed);
        toggleRow('cart-sidebar-tax-included-note', !!cfg.transfersOnly && !cart.hasTax);
        toggleRow('cart-sidebar-discount-row', pay.discount > 0);
        show('cart-sidebar-discount', pay.discount);
        show('cart-order-total-top', pay.total);
    }

    window.refreshCartTotals = refreshCartTotals;

    document.addEventListener('DOMContentLoaded', function () {
        var applyCouponBtn = document.getElementById('apply-coupon-btn');
        var couponInput = document.getElementById('coupon-code-input');
        var couponMsg = document.getElementById('coupon-message');

        if (applyCouponBtn && couponInput) {
            applyCouponBtn.addEventListener('click', function () {
                var val = couponInput.value.trim().toUpperCase();
                if (!val) {
                    resetCouponState();
                    if (couponMsg) {
                        couponMsg.className = "small mt-2 text-danger";
                        couponMsg.textContent = "Please enter a coupon code.";
                        couponMsg.classList.remove('d-none');
                    }
                    refreshCartTotals();
                    return;
                }

                var cfg = window.CART_POINTS || {};
                var url = cfg.validateCouponUrl || '/cart/validate-coupon';
                applyCouponBtn.disabled = true;

                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': getCsrfToken()
                    },
                    body: JSON.stringify({ code: val })
                })
                    .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
                    .then(function (result) {
                        applyCouponBtn.disabled = false;
                        if (result.ok && result.data && result.data.success && result.data.coupon) {
                            couponInput.value = result.data.coupon.code;
                            applyCouponResult(result.data.coupon, couponMsg);
                        } else {
                            resetCouponState();
                            if (couponMsg) {
                                couponMsg.className = "small mt-2 text-danger";
                                couponMsg.textContent = (result.data && result.data.message) ? result.data.message : 'Invalid coupon code.';
                                couponMsg.classList.remove('d-none');
                            }
                        }
                        refreshCartTotals();
                    })
                    .catch(function () {
                        applyCouponBtn.disabled = false;
                        resetCouponState();
                        if (couponMsg) {
                            couponMsg.className = "small mt-2 text-danger";
                            couponMsg.textContent = 'Could not validate coupon. Please try again.';
                            couponMsg.classList.remove('d-none');
                        }
                        refreshCartTotals();
                    });
            });
        }

        document.querySelectorAll('.js-billing-state').forEach(function (select) {
            select.addEventListener('change', function () {
                if (window.refreshAllCartActivityQuotes) {
                    window.refreshAllCartActivityQuotes(refreshCartTotals);
                } else {
                    refreshCartTotals();
                }
            });
        });

        // Always refresh once so any pre-selected billing state is applied.
        if (window.refreshAllCartActivityQuotes) {
            window.refreshAllCartActivityQuotes(refreshCartTotals);
        } else {
            refreshCartTotals();
        }
    });
})();
