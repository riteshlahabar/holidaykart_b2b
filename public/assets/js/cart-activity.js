(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var cfg = window.CART_ACTIVITY || { catalogs: {}, hasActivityVehicles: false, quoteUrl: '/cart/quote-activity' };
        var catalogs = cfg.catalogs || {};
        var quoteControllers = {};

        function getMarkupMultiplier() {
            var pct = parseFloat(cfg.markupPercent);
            if (!isFinite(pct)) {
                pct = 4;
            }
            return 1 + Math.max(0, pct) / 100;
        }

        function applyCustomerMarkup(amount) {
            return Math.round(parseFloat(amount) * getMarkupMultiplier() * 100) / 100;
        }

        function formatMoney(amount, sym) {
            var value = Math.round((parseFloat(amount) || 0) * 100) / 100;
            return (sym || '') + ' ' + value.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function applyPriceEl(el, amount, sym, code) {
            if (!el) return;
            var rounded = Math.round((parseFloat(amount) || 0) * 100) / 100;
            el.setAttribute('data-hk-price', String(rounded));
            el.setAttribute('data-hk-currency', code || 'INR');
            el.setAttribute('data-hk-decimals', '2');
            el.setAttribute('data-hk-original-display', formatMoney(rounded, sym));
            if (window.hkCurrency && window.hkCurrency.refresh) {
                window.hkCurrency.refresh();
            } else {
                el.textContent = formatMoney(amount, sym);
            }
        }

        function getCsrfToken() {
            var meta = document.querySelector('meta[name="csrf-token"]');
            return meta ? meta.getAttribute('content') : '';
        }

        function getServiceMode(picker) {
            var itemId = picker.getAttribute('data-item-id');
            var offersBoth = picker.querySelector('input[name="items[' + itemId + '][activity_service_mode]"]');
            if (offersBoth && offersBoth.type === 'hidden') {
                return offersBoth.value;
            }
            var checked = picker.closest('.card')?.querySelector('input[name="items[' + itemId + '][activity_service_mode]"]:checked');
            return checked ? checked.value : (offersBoth ? offersBoth.value : 'sic');
        }

        function getSelectedRouteRadio(picker, mode) {
            var panel = picker.querySelector('.cart-activity-routes-panel[data-mode="' + mode + '"]');
            if (!panel || panel.style.display === 'none') return null;
            return panel.querySelector('.cart-activity-route-radio:checked')
                || panel.querySelector('.cart-activity-route-radio');
        }

        function getRouteFromCatalog(catalog, mode, routeIndex) {
            var routes = catalog[mode] || [];
            return routes.find(function (r) { return r.index === routeIndex; }) || null;
        }

        function getVehiclePriceForRoute(route, vehicleId) {
            var entries = route && Array.isArray(route.activity_vehicles) ? route.activity_vehicles : [];
            for (var i = 0; i < entries.length; i++) {
                var id = parseInt(entries[i].vehicle_id || entries[i].id, 10);
                if (id === vehicleId) {
                    return parseFloat(entries[i].price) || 0;
                }
            }
            return 0;
        }

        function getAllowedVehicleIds(route) {
            return (route && Array.isArray(route.activity_vehicles) ? route.activity_vehicles : []).map(function (entry) {
                return parseInt(entry.vehicle_id || entry.id, 10);
            }).filter(function (n) { return !isNaN(n); });
        }

        function getCapacityPassengers(picker) {
            var persons = parseInt(picker.getAttribute('data-persons'), 10) || 1;
            var infants = parseInt(picker.getAttribute('data-infants'), 10) || 0;
            return Math.max(1, persons - infants);
        }

        function getVehicleQtyInput(picker) {
            return picker.querySelector('.cart-activity-vehicle-qty-input');
        }

        function getVehicleSelectionInput(picker) {
            return picker.querySelector('.cart-activity-vehicle-selection-input');
        }

        function getVehicleSelectionFromPicker(picker) {
            var sel = {};
            picker.querySelectorAll('.cart-activity-vehicle-checkbox:checked').forEach(function (cb) {
                var col = cb.closest('.cart-activity-vehicle-col');
                if (col && col.style.display === 'none') return;
                var id = cb.value;
                var qty = parseInt(cb.getAttribute('data-vehicle-qty'), 10) || 1;
                if (id) sel[id] = qty;
            });
            return sel;
        }

        function syncVehicleSelectionToForm(picker) {
            var sel = getVehicleSelectionFromPicker(picker);
            var selInput = getVehicleSelectionInput(picker);
            if (selInput) {
                selInput.value = JSON.stringify(sel);
            }
            var ids = Object.keys(sel);
            var idInput = picker.querySelector('.cart-activity-vehicle-id-input');
            if (idInput) {
                idInput.value = ids[0] || '';
            }
            var qtyInput = getVehicleQtyInput(picker);
            if (qtyInput) {
                var total = 0;
                ids.forEach(function (k) { total += sel[k]; });
                qtyInput.value = String(total || 1);
            }
            picker.setAttribute('data-stored-vehicle-selection', JSON.stringify(sel));
        }

        function getTotalFleetCapacity(picker) {
            var total = 0;
            picker.querySelectorAll('.cart-activity-vehicle-checkbox:checked').forEach(function (cb) {
                var col = cb.closest('.cart-activity-vehicle-col');
                if (col && col.style.display === 'none') return;
                var cap = parseInt(cb.getAttribute('data-capacity'), 10) || 0;
                var qty = parseInt(cb.getAttribute('data-vehicle-qty'), 10) || 1;
                total += cap * qty;
            });
            return total;
        }

        function getCartVehicleLabel(cb) {
            var name = cb.getAttribute('data-vehicle-name') || '';
            if (!name) {
                var label = cb.closest('.cart-activity-vehicle-option');
                var strong = label ? label.querySelector('strong') : null;
                if (strong) name = strong.textContent.trim();
            }
            return name || ('Vehicle ' + cb.value);
        }

        function updateCartFleetSummaryUI(picker) {
            var pax = getCapacityPassengers(picker);
            var seated = getTotalFleetCapacity(picker);
            var sel = getVehicleSelectionFromPicker(picker);
            var summaryEl = picker.querySelector('.js-cart-fleet-summary');
            var listEl = picker.querySelector('.js-cart-fleet-list');

            if (summaryEl) {
                if (!Object.keys(sel).length) {
                    summaryEl.textContent = 'Select vehicles to seat ' + pax + ' guests';
                    summaryEl.className = 'js-cart-fleet-summary text-muted small';
                } else if (seated < pax) {
                    summaryEl.textContent = seated + ' of ' + pax + ' seats assigned — ' + (pax - seated) + ' more needed';
                    summaryEl.className = 'js-cart-fleet-summary small fw-semibold text-warning';
                } else {
                    summaryEl.textContent = 'All ' + pax + ' guests seated (' + seated + ' seats)';
                    summaryEl.className = 'js-cart-fleet-summary small fw-semibold text-success';
                }
            }

            if (!listEl) return;
            listEl.innerHTML = '';
            Object.keys(sel).forEach(function (id) {
                var cb = picker.querySelector('.cart-activity-vehicle-checkbox[value="' + id + '"]');
                if (!cb) return;
                var li = document.createElement('li');
                li.className = 'cart-fleet-row';
                li.innerHTML =
                    '<span class="cart-fleet-row__label">' + getCartVehicleLabel(cb) + '</span>' +
                    '<span class="cart-fleet-stepper">' +
                    '<button type="button" class="cart-fleet-stepper__btn js-cart-fleet-qty-minus" data-vehicle-id="' + id + '" aria-label="Decrease quantity">−</button>' +
                    '<span class="cart-fleet-stepper__qty">' + sel[id] + '</span>' +
                    '<button type="button" class="cart-fleet-stepper__btn js-cart-fleet-qty-plus" data-vehicle-id="' + id + '" aria-label="Increase quantity">+</button>' +
                    '</span>';
                listEl.appendChild(li);
            });
        }

        function setCartFleetVehicleQty(picker, vehicleId, qty) {
            var cb = picker.querySelector('.cart-activity-vehicle-checkbox[value="' + vehicleId + '"]');
            if (!cb || !cb.checked) return;
            qty = Math.max(1, parseInt(qty, 10) || 1);
            cb.setAttribute('data-vehicle-qty', String(qty));
            syncVehicleSelectionToForm(picker);
            updateCartFleetSummaryUI(picker);
        }

        function restoreStoredVehicleSelection(picker) {
            var raw = picker.getAttribute('data-stored-vehicle-selection');
            if (!raw) return;
            var sel;
            try {
                sel = JSON.parse(raw);
            } catch (e) {
                return;
            }
            if (!sel || typeof sel !== 'object') return;

            picker.querySelectorAll('.cart-activity-vehicle-checkbox').forEach(function (cb) {
                var qty = parseInt(sel[cb.value], 10) || 0;
                cb.checked = qty > 0;
                cb.setAttribute('data-vehicle-qty', String(qty > 0 ? qty : 1));
                highlightVehicleOption(cb);
            });
            syncVehicleSelectionToForm(picker);
            updateCartFleetSummaryUI(picker);
        }

        function updateVehicleQtyHints(picker) {
            var pax = getCapacityPassengers(picker);
            picker.querySelectorAll('.cart-activity-vehicle-col').forEach(function (col) {
                if (col.style.display === 'none') return;
                col.classList.remove('is-disabled');
                var cb = col.querySelector('.cart-activity-vehicle-checkbox');
                if (cb) cb.disabled = false;

                var cap = cb ? (parseInt(cb.getAttribute('data-capacity'), 10) || 1) : 1;
                var needed = Math.max(1, Math.ceil(pax / cap));
                var hint = col.querySelector('.cart-activity-vehicle-cars-needed');
                if (hint) {
                    if (needed > 1) {
                        hint.textContent = needed + ' cars needed for ' + pax + ' guests';
                        hint.classList.remove('d-none');
                    } else {
                        hint.textContent = '';
                        hint.classList.add('d-none');
                    }
                }
            });
        }

        function validateCartVehicleCapacity(picker) {
            var sel = getVehicleSelectionFromPicker(picker);
            if (!Object.keys(sel).length) {
                return false;
            }
            var pax = getCapacityPassengers(picker);
            return getTotalFleetCapacity(picker) >= pax;
        }

        function getVisibleVehicleCheckboxes(picker) {
            return Array.from(picker.querySelectorAll('.cart-activity-vehicle-checkbox')).filter(function (cb) {
                var col = cb.closest('.cart-activity-vehicle-col');
                return col && col.style.display !== 'none' && !cb.disabled;
            });
        }

        function autoSelectActivityVehicle(picker) {
            updateVehicleQtyHints(picker);

            if (Object.keys(getVehicleSelectionFromPicker(picker)).length) {
                syncVehicleSelectionToForm(picker);
                updateCartFleetSummaryUI(picker);
                return;
            }

            var checkboxes = getVisibleVehicleCheckboxes(picker)
                .filter(function (cb) {
                    return cb.getAttribute('data-is-luxury') !== '1';
                })
                .sort(function (a, b) {
                    return (parseInt(a.getAttribute('data-capacity'), 10) || 1) - (parseInt(b.getAttribute('data-capacity'), 10) || 1);
                });

            if (checkboxes.length === 0) {
                checkboxes = getVisibleVehicleCheckboxes(picker).sort(function (a, b) {
                    return (parseInt(a.getAttribute('data-capacity'), 10) || 1) - (parseInt(b.getAttribute('data-capacity'), 10) || 1);
                });
            }

            if (checkboxes.length === 0) {
                return;
            }

            var pax = getCapacityPassengers(picker);
            var suitable = checkboxes.find(function (cb) {
                return (parseInt(cb.getAttribute('data-capacity'), 10) || 1) >= pax;
            }) || checkboxes[checkboxes.length - 1];

            suitable.checked = true;
            suitable.setAttribute('data-vehicle-qty', '1');
            highlightVehicleOption(suitable);
            syncVehicleSelectionToForm(picker);
            updateCartFleetSummaryUI(picker);
        }

        function ensureValidVehicleSelection(picker) {
            updateVehicleQtyHints(picker);
            if (!Object.keys(getVehicleSelectionFromPicker(picker)).length) {
                autoSelectActivityVehicle(picker);
                return;
            }
            syncVehicleSelectionToForm(picker);
            updateCartFleetSummaryUI(picker);
        }

        function updateVehiclePricesForRoute(picker, route, sym, code) {
            var selection = getVehicleSelectionFromPicker(picker);

            picker.querySelectorAll('.cart-activity-vehicle-checkbox').forEach(function (cb) {
                var vehicleId = parseInt(cb.value, 10);
                // Catalog activity_vehicles prices already include customer markup
                // (TravelPackage::routeActivityVehicles). Do not mark up again.
                var markedUnit = route ? getVehiclePriceForRoute(route, vehicleId) : 0;
                cb.setAttribute('data-base-vehicle-price', String(markedUnit));

                var cap = parseInt(cb.getAttribute('data-capacity'), 10) || 1;
                var pax = getCapacityPassengers(picker);
                var numCars = cb.checked ? (selection[cb.value] || 1) : Math.max(1, Math.ceil(pax / cap));
                var price = markedUnit * numCars;
                cb.setAttribute('data-vehicle-price', String(price));

                var label = cb.closest('.cart-activity-vehicle-option');
                var priceEl = label ? label.querySelector('.cart-activity-vehicle-price') : null;
                if (priceEl) {
                    if (price > 0) {
                        priceEl.classList.remove('d-none');
                        applyPriceEl(priceEl, price, sym, code);
                        if (numCars > 1) {
                            priceEl.textContent = numCars + ' Cars: ' + formatMoney(price, sym);
                        }
                    } else {
                        priceEl.classList.add('d-none');
                        priceEl.textContent = '';
                    }
                }
            });
        }

        function highlightVehicleOption(cb) {
            var picker = cb.closest('.cart-activity-picker');
            if (!picker) return;
            var label = cb.closest('.cart-activity-vehicle-option');
            if (label) {
                label.classList.toggle('border-primary', cb.checked);
                label.classList.toggle('bg-primary-subtle', cb.checked);
            }
        }

        function filterVehiclesForRoute(picker, route) {
            var wrap = picker.querySelector('.cart-activity-vehicles-wrap');
            if (!wrap) return 0;

            var allowed = getAllowedVehicleIds(route);
            var hasRestriction = allowed.length > 0;
            var visibleCount = 0;

            picker.querySelectorAll('.cart-activity-vehicle-col').forEach(function (col) {
                var vehicleId = parseInt(col.getAttribute('data-vehicle-id'), 10);
                var show = !hasRestriction || allowed.indexOf(vehicleId) !== -1;
                col.style.display = show ? '' : 'none';
                if (!show) {
                    var cb = col.querySelector('.cart-activity-vehicle-checkbox');
                    if (cb) {
                        cb.checked = false;
                        highlightVehicleOption(cb);
                    }
                } else {
                    visibleCount++;
                }
            });

            var noVehicles = picker.querySelector('.cart-activity-no-vehicles');
            if (noVehicles) {
                noVehicles.classList.toggle('d-none', visibleCount > 0);
            }

            if (!Object.keys(getVehicleSelectionFromPicker(picker)).length) {
                autoSelectActivityVehicle(picker);
            } else {
                ensureValidVehicleSelection(picker);
            }

            return visibleCount;
        }

        function toggleVehiclesPanel(picker, mode, route) {
            var wrap = picker.querySelector('.cart-activity-vehicles-wrap');
            if (!wrap || !cfg.hasActivityVehicles) return;

            if (mode !== 'pvt') {
                wrap.classList.add('d-none');
                picker.querySelector('.cart-activity-fleet-summary')?.classList.add('d-none');
                clearCartVehicleSelection(picker);
                return;
            }

            wrap.classList.remove('d-none');
            picker.querySelector('.cart-activity-fleet-summary')?.classList.remove('d-none');
            var sym = picker.getAttribute('data-currency-symbol') || '₹';
            var code = picker.getAttribute('data-currency-code') || 'INR';
            var visibleCount = filterVehiclesForRoute(picker, route);
            updateVehiclePricesForRoute(picker, route, sym, code);
            updateCartFleetSummaryUI(picker);

            if (visibleCount === 0) {
                wrap.classList.add('d-none');
            }
        }

        function clearCartVehicleSelection(picker) {
            picker.querySelectorAll('.cart-activity-vehicle-checkbox').forEach(function (cb) {
                cb.checked = false;
                cb.setAttribute('data-vehicle-qty', '1');
                highlightVehicleOption(cb);
            });
            var idInput = picker.querySelector('.cart-activity-vehicle-id-input');
            var qtyInput = picker.querySelector('.cart-activity-vehicle-qty-input');
            var selInput = picker.querySelector('.cart-activity-vehicle-selection-input');
            if (idInput) idInput.value = '';
            if (qtyInput) qtyInput.value = '1';
            if (selInput) selInput.value = '{}';
            picker.setAttribute('data-stored-vehicle-selection', '{}');
            picker.setAttribute('data-stored-vehicle-surcharge', '0');
            var fleetList = picker.querySelector('.js-cart-fleet-list');
            if (fleetList) fleetList.innerHTML = '';
            var fleetSummary = picker.querySelector('.js-cart-fleet-summary');
            if (fleetSummary) {
                fleetSummary.textContent = 'Select vehicles to seat all guests';
                fleetSummary.className = 'js-cart-fleet-summary text-muted small';
            }
            var surchargeRow = picker.querySelector('.cart-activity-vehicle-surcharge-row');
            if (surchargeRow) surchargeRow.classList.add('d-none');
        }

        function getSelectedVehicleSurcharge(picker) {
            var total = 0;
            picker.querySelectorAll('.cart-activity-vehicle-checkbox:checked').forEach(function (cb) {
                var col = cb.closest('.cart-activity-vehicle-col');
                if (col && col.style.display === 'none') return;
                var basePrice = parseFloat(cb.getAttribute('data-base-vehicle-price')) || 0;
                var qty = parseInt(cb.getAttribute('data-vehicle-qty'), 10) || 1;
                if (basePrice > 0) {
                    total += basePrice * qty;
                } else {
                    total += parseFloat(cb.getAttribute('data-vehicle-price')) || 0;
                }
            });
            return total;
        }

        function syncCartItemTaxData(picker, quote) {
            var itemId = picker.getAttribute('data-item-id');
            var card = document.getElementById('cart-item-' + itemId);
            if (!card || !quote) return;

            var preTax = parseFloat(quote.subtotal) || 0;
            if (preTax <= 0) {
                var persons = parseInt(picker.getAttribute('data-persons'), 10) || 1;
                preTax = (parseFloat(quote.unit_price) || 0) * persons + (parseFloat(quote.vehicle_surcharge) || 0);
            }
            card.setAttribute('data-cart-pre-tax', String(preTax));
            card.setAttribute('data-cart-tax-json', JSON.stringify(quote.tax_breakdown || []));
        }

        function applyQuoteToPicker(picker, quote) {
            var sym = picker.getAttribute('data-currency-symbol') || '₹';
            var code = picker.getAttribute('data-currency-code') || 'INR';
            var persons = parseInt(picker.getAttribute('data-persons'), 10) || 1;

            applyPriceEl(picker.querySelector('.cart-activity-unit-price'), quote.unit_price, sym, code);

            var subtotalEl = picker.querySelector('.cart-activity-subtotal');
            if (subtotalEl) {
                applyPriceEl(subtotalEl, quote.subtotal || (quote.unit_price * persons + (quote.vehicle_surcharge || 0)), sym, code);
            }

            var surchargeRow = picker.querySelector('.cart-activity-vehicle-surcharge-row');
            var surchargeEl = picker.querySelector('.cart-activity-vehicle-surcharge');
            if (surchargeRow && surchargeEl) {
                if (quote.vehicle_surcharge > 0) {
                    surchargeRow.classList.remove('d-none');
                    applyPriceEl(surchargeEl, quote.vehicle_surcharge, sym, code);
                } else {
                    surchargeRow.classList.add('d-none');
                }
            }

            var displayTotal = window.HkGstTax
                ? window.HkGstTax.quoteTotalNative(quote)
                : quote.total_price;

            applyPriceEl(picker.querySelector('.cart-activity-item-total'), displayTotal, sym, code);

            var itemId = picker.getAttribute('data-item-id');
            var cardTotal = document.getElementById('cart-item-total-' + itemId);
            if (cardTotal) {
                applyPriceEl(cardTotal, displayTotal, sym, code);
            }

            picker.setAttribute('data-quoted-unit-price', String(quote.unit_price || 0));
            picker.setAttribute('data-quoted-vehicle-surcharge', String(quote.vehicle_surcharge || 0));
            picker.setAttribute('data-quoted-subtotal', String(quote.subtotal || 0));

            var mode = getServiceMode(picker);
            var itemId = picker.getAttribute('data-item-id');
            var panel = picker.querySelector('.cart-activity-routes-panel[data-mode="' + mode + '"]');
            var routeRadio = panel ? (panel.querySelector('.cart-activity-route-radio:checked') || panel.querySelector('.cart-activity-route-radio')) : null;
            if (routeRadio && quote.unit_price) {
                var priceLabel = routeRadio.closest('.cart-activity-route-option')?.querySelector('.cart-activity-route-price-label');
                if (priceLabel) {
                    applyPriceEl(priceLabel, quote.unit_price, sym, code);
                }
                routeRadio.setAttribute('data-price', String(quote.unit_price));
            }

            if (routeRadio && catalogs[itemId]) {
                var routeIndex = parseInt(routeRadio.value, 10) || 0;
                var route = getRouteFromCatalog(catalogs[itemId], mode, routeIndex);
                if (route) {
                    updateVehiclePricesForRoute(picker, route, sym, code);
                }
            }

            syncCartItemTaxData(picker, quote);
            updateOrderSummary();
        }

        function syncRoutePriceLabels(picker, sym, code) {
            var quotedUnit = parseFloat(picker.getAttribute('data-quoted-unit-price'));
            var mode = getServiceMode(picker);
            var panel = picker.querySelector('.cart-activity-routes-panel[data-mode="' + mode + '"]');
            var selectedRadio = panel ? panel.querySelector('.cart-activity-route-radio:checked') : null;

            picker.querySelectorAll('.cart-activity-route-radio').forEach(function (radio) {
                if (selectedRadio === radio && isFinite(quotedUnit) && quotedUnit > 0) {
                    var priceLabel = radio.closest('.cart-activity-route-option')?.querySelector('.cart-activity-route-price-label');
                    if (priceLabel) {
                        applyPriceEl(priceLabel, quotedUnit, sym, code);
                    }
                    radio.setAttribute('data-price', String(quotedUnit));
                    return;
                }

                var raw = parseFloat(radio.getAttribute('data-base-price'));
                if (!isFinite(raw)) {
                    raw = parseFloat(radio.getAttribute('data-price')) || 0;
                    radio.setAttribute('data-base-price', String(raw));
                }
                var marked = applyCustomerMarkup(raw);
                radio.setAttribute('data-price', String(marked));
                var priceLabel = radio.closest('.cart-activity-route-option')?.querySelector('.cart-activity-route-price-label');
                if (priceLabel) {
                    applyPriceEl(priceLabel, marked, sym, code);
                }
            });
        }

        function applyStoredPricing(picker) {
            var unit = parseFloat(picker.getAttribute('data-stored-unit-price')) || 0;
            var vehicle = parseFloat(picker.getAttribute('data-stored-vehicle-surcharge')) || 0;
            var total = parseFloat(picker.getAttribute('data-stored-total')) || 0;
            var subtotal = parseFloat(picker.getAttribute('data-stored-subtotal')) || 0;
            var taxBreakdown = [];
            try {
                taxBreakdown = JSON.parse(picker.getAttribute('data-stored-tax') || '[]');
            } catch (e) {
                taxBreakdown = [];
            }

            applyQuoteToPicker(picker, {
                unit_price: unit,
                vehicle_surcharge: vehicle,
                subtotal: subtotal,
                total_price: total,
                tax_breakdown: taxBreakdown
            });
        }

        function renderSpots(picker, catalog, mode, routeIndex, selectedSpots, sym, code) {
            var itemId = picker.getAttribute('data-item-id');
            var list = document.getElementById('cart-spots-list-' + itemId);
            var noSpots = picker.querySelector('.cart-activity-no-spots');
            if (!list) return;

            var route = getRouteFromCatalog(catalog, mode, routeIndex);
            var spots = route ? (route.spots || []) : [];

            list.innerHTML = '';
            if (!spots.length) {
                if (noSpots) noSpots.classList.remove('d-none');
                return;
            }
            if (noSpots) noSpots.classList.add('d-none');

            spots.forEach(function (spot) {
                var col = document.createElement('div');
                col.className = 'col-md-6';
                var isChecked = selectedSpots.indexOf(spot.name) !== -1;
                var adultPrice = parseFloat(spot.price) || 0;
                var childPrice = (spot.child_price !== undefined && spot.child_price !== null && spot.child_price !== '')
                    ? (parseFloat(spot.child_price) || 0)
                    : adultPrice;
                var priceHtml = '+' + formatMoney(adultPrice, sym);
                if (childPrice !== adultPrice) {
                    priceHtml =
                        '<span class="d-block">Adult +' + formatMoney(adultPrice, sym) + '</span>' +
                        '<span class="d-block">Child +' + formatMoney(childPrice, sym) + '</span>';
                }
                col.innerHTML =
                    '<label class="cart-activity-spot-option border rounded p-2 mb-0 d-flex align-items-start gap-2 ' + (isChecked ? 'border-primary bg-primary-subtle' : '') + '" style="cursor:pointer;">' +
                    '<input type="checkbox" class="form-check-input mt-1 cart-activity-spot-cb" name="items[' + itemId + '][activity_spots][]" value="' + spot.name.replace(/"/g, '&quot;') + '" data-price="' + adultPrice + '" data-child-price="' + childPrice + '" ' + (isChecked ? 'checked' : '') + '>' +
                    '<span class="small flex-grow-1">' +
                    '<strong class="d-block">' + spot.name + '</strong>' +
                    '<span class="text-muted cart-activity-spot-price">' + priceHtml + '</span>' +
                    '</span></label>';
                list.appendChild(col);
            });

            list.querySelectorAll('.cart-activity-spot-cb').forEach(function (cb) {
                cb.addEventListener('change', function () {
                    picker.dataset.userTouched = '1';
                    var label = cb.closest('.cart-activity-spot-option');
                    if (label) {
                        label.classList.toggle('border-primary', cb.checked);
                        label.classList.toggle('bg-primary-subtle', cb.checked);
                    }
                    persistSpotSelection(picker);
                    refreshPickerPricing(picker);
                });
            });

            if (window.hkCurrency && window.hkCurrency.refresh) {
                window.hkCurrency.refresh();
            }
        }

        function persistSpotSelection(picker) {
            var spots = [];
            picker.querySelectorAll('.cart-activity-spot-cb:checked').forEach(function (cb) {
                spots.push(cb.value);
            });
            var itemId = picker.getAttribute('data-item-id');
            var hidden = document.getElementById('cart-spots-json-' + itemId);
            if (hidden) hidden.value = JSON.stringify(spots);
            return spots;
        }

        function getStoredSpots(picker, itemId) {
            var hidden = document.getElementById('cart-spots-json-' + itemId);
            if (!hidden) return [];
            try {
                return JSON.parse(hidden.value || '[]');
            } catch (e) {
                return [];
            }
        }

        function refreshPickerPricing(picker) {
            fetchServerQuote(picker, function (quote) {
                if (quote) {
                    applyQuoteToPicker(picker, {
                        unit_price: quote.unit_price,
                        vehicle_surcharge: quote.vehicle_surcharge || 0,
                        subtotal: quote.subtotal || 0,
                        total_price: quote.total_price,
                        tax_breakdown: quote.tax_breakdown || []
                    });
                } else if (picker.dataset.userTouched !== '1') {
                    applyStoredPricing(picker);
                }
            });
        }

        function syncPickerUi(picker) {
            var itemId = picker.getAttribute('data-item-id');
            var catalog = catalogs[itemId];
            if (!catalog) return;

            var mode = getServiceMode(picker);
            var radio = getSelectedRouteRadio(picker, mode);
            if (radio && !radio.checked) {
                radio.checked = true;
            }

            var routeIndex = radio ? parseInt(radio.value, 10) : 0;
            var sym = picker.getAttribute('data-currency-symbol') || '₹';
            var code = picker.getAttribute('data-currency-code') || 'INR';
            var route = getRouteFromCatalog(catalog, mode, routeIndex);

            syncRoutePriceLabels(picker, sym, code);
            toggleVehiclesPanel(picker, mode, route);

            if (picker.querySelector('.cart-activity-spot-cb')) {
                persistSpotSelection(picker);
            }
            var selectedSpots = getStoredSpots(picker, itemId);

            renderSpots(picker, catalog, mode, routeIndex, selectedSpots, sym, code);
        }

        function collectQuotePayload(picker) {
            var mode = getServiceMode(picker);
            var radio = getSelectedRouteRadio(picker, mode);
            var spots = [];
            picker.querySelectorAll('.cart-activity-spot-cb:checked').forEach(function (cb) {
                spots.push(cb.value);
            });
            var payload = {
                package_id: parseInt(picker.getAttribute('data-package-id'), 10),
                persons: parseInt(picker.getAttribute('data-persons'), 10) || 1,
                adults: parseInt(picker.getAttribute('data-adults'), 10) || 0,
                children: parseInt(picker.getAttribute('data-children'), 10) || 0,
                infants: parseInt(picker.getAttribute('data-infants'), 10) || 0,
                activity_booking_type: picker.getAttribute('data-booking-type') || 'full',
                activity_service_mode: mode,
                activity_route_index: radio ? parseInt(radio.value, 10) : 0,
                activity_spots: spots
            };
            syncVehicleSelectionToForm(picker);
            if (mode === 'pvt') {
                var sel = getVehicleSelectionFromPicker(picker);
                if (Object.keys(sel).length) {
                    payload.activity_vehicle_selection = sel;
                }
            }
            if (window.HkGstTax) {
                var card = picker.closest('[data-cart-item-id]');
                var billingState = window.HkGstTax.getBillingState(card || picker);
                if (billingState) {
                    payload.billing_state = billingState;
                }
            }
            return payload;
        }

        function fetchServerQuote(picker, callback) {
            var itemId = picker.getAttribute('data-item-id');
            var payload = collectQuotePayload(picker);
            if (!payload.package_id) {
                callback(null);
                return;
            }

            if (quoteControllers[itemId]) {
                quoteControllers[itemId].abort();
            }
            quoteControllers[itemId] = new AbortController();

            fetch(cfg.quoteUrl || '/cart/quote-activity', {
                method: 'POST',
                signal: quoteControllers[itemId].signal,
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': getCsrfToken()
                },
                body: JSON.stringify(payload)
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    quoteControllers[itemId] = null;
                    if (data && data.success && data.quote) {
                        callback(data.quote);
                    } else {
                        callback(null);
                    }
                })
                .catch(function (err) {
                    if (err && err.name === 'AbortError') return;
                    quoteControllers[itemId] = null;
                    callback(null);
                });
        }

        function updatePicker(picker) {
            syncPickerUi(picker);
            refreshPickerPricing(picker);
        }

        function switchModePanels(picker, mode) {
            picker.querySelectorAll('.cart-activity-routes-panel').forEach(function (panel) {
                var isActive = panel.getAttribute('data-mode') === mode;
                panel.style.display = isActive ? '' : 'none';
                panel.querySelectorAll('.cart-activity-route-radio').forEach(function (radio) {
                    if (isActive) {
                        radio.setAttribute('required', 'required');
                    } else {
                        radio.removeAttribute('required');
                        radio.checked = false;
                    }
                });
            });
            var panel = picker.querySelector('.cart-activity-routes-panel[data-mode="' + mode + '"]');
            var firstRadio = panel ? panel.querySelector('.cart-activity-route-radio') : null;
            if (firstRadio && !panel.querySelector('.cart-activity-route-radio:checked')) {
                firstRadio.checked = true;
            }
            updatePicker(picker);
        }

        function updateOrderSummary() {
            if (window.refreshCartTotals) {
                window.refreshCartTotals();
            }
        }

        document.querySelectorAll('.cart-activity-picker').forEach(function (picker) {
            var itemId = picker.getAttribute('data-item-id');
            var card = picker.closest('.card');

            picker.querySelectorAll('.cart-activity-route-radio').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    picker.dataset.userTouched = '1';
                    picker.querySelectorAll('.cart-activity-route-option').forEach(function (opt) {
                        opt.classList.remove('border-primary', 'bg-primary-subtle');
                    });
                    var label = radio.closest('.cart-activity-route-option');
                    if (label) label.classList.add('border-primary', 'bg-primary-subtle');
                    updatePicker(picker);
                });
            });

            picker.querySelectorAll('.cart-activity-vehicle-checkbox').forEach(function (cb) {
                cb.addEventListener('change', function () {
                    picker.dataset.userTouched = '1';
                    if (cb.checked) {
                        cb.setAttribute('data-vehicle-qty', '1');
                    }
                    highlightVehicleOption(cb);
                    syncVehicleSelectionToForm(picker);
                    updateCartFleetSummaryUI(picker);
                    updatePicker(picker);
                });
            });

            picker.addEventListener('click', function (e) {
                var plusBtn = e.target.closest('.js-cart-fleet-qty-plus');
                var minusBtn = e.target.closest('.js-cart-fleet-qty-minus');
                if (!plusBtn && !minusBtn) return;
                e.preventDefault();
                picker.dataset.userTouched = '1';
                var vehicleId = (plusBtn || minusBtn).getAttribute('data-vehicle-id');
                var cb = picker.querySelector('.cart-activity-vehicle-checkbox[value="' + vehicleId + '"]');
                if (!cb) return;
                var current = parseInt(cb.getAttribute('data-vehicle-qty'), 10) || 1;
                if (plusBtn) {
                    setCartFleetVehicleQty(picker, vehicleId, current + 1);
                } else if (current > 1) {
                    setCartFleetVehicleQty(picker, vehicleId, current - 1);
                }
                updatePicker(picker);
            });

            if (card) {
                card.querySelectorAll('input[name="items[' + itemId + '][activity_service_mode]"]').forEach(function (input) {
                    input.addEventListener('change', function () {
                        picker.dataset.userTouched = '1';
                        card.querySelectorAll('label.activity-service-pick, label.form-check.border').forEach(function (lbl) {
                            if (lbl.querySelector('input[name="items[' + itemId + '][activity_service_mode]"]')) {
                                lbl.classList.remove('border-primary', 'bg-primary-subtle');
                            }
                        });
                        var parent = input.closest('label');
                        if (parent) parent.classList.add('border-primary', 'bg-primary-subtle');
                        switchModePanels(picker, input.value);
                    });
                });
            }

            var mode = getServiceMode(picker);
            restoreStoredVehicleSelection(picker);
            if (mode) {
                switchModePanels(picker, mode);
            } else {
                updatePicker(picker);
            }
        });

        window.refreshAllCartActivityQuotes = function (callback) {
            var pickers = Array.prototype.slice.call(document.querySelectorAll('.cart-activity-picker'));
            if (!pickers.length) {
                if (callback) callback();
                return;
            }

            var pending = pickers.length;
            pickers.forEach(function (picker) {
                fetchServerQuote(picker, function (quote) {
                    if (quote) {
                        applyQuoteToPicker(picker, {
                            unit_price: quote.unit_price,
                            vehicle_surcharge: quote.vehicle_surcharge || 0,
                            subtotal: quote.subtotal || 0,
                            total_price: quote.total_price,
                            tax_breakdown: quote.tax_breakdown || []
                        });
                    }
                    pending -= 1;
                    if (pending <= 0 && callback) {
                        callback();
                    }
                });
            });
        };
    });
})();
