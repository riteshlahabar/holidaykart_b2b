(function () {
    'use strict';

    if (!window.showGygToast) {
        window.showGygToast = function (message, type) {
            type = type || 'info';
            var container = document.querySelector('.gyg-toast-container');
            if (!container) {
                container = document.createElement('div');
                container.className = 'gyg-toast-container';
                document.body.appendChild(container);
            }

            var toast = document.createElement('div');
            toast.className = 'gyg-toast gyg-toast-' + type;

            var iconClass = 'bi-info-circle-fill';
            if (type === 'success') iconClass = 'bi-check-circle-fill';
            else if (type === 'error') iconClass = 'bi-x-circle-fill';
            else if (type === 'warning') iconClass = 'bi-exclamation-circle-fill';

            toast.innerHTML =
                '<div class="gyg-toast-icon"><i class="bi ' + iconClass + '"></i></div>' +
                '<div class="gyg-toast-content">' + message.replace(/\n/g, '<br>') + '</div>' +
                '<button type="button" class="gyg-toast-close" aria-label="Close"><i class="bi bi-x-lg"></i></button>';

            container.appendChild(toast);
            toast.offsetHeight;
            toast.classList.add('show');

            var closeBtn = toast.querySelector('.gyg-toast-close');
            var autoDismissTimer = setTimeout(dismissToast, 4000);

            function dismissToast() {
                clearTimeout(autoDismissTimer);
                toast.classList.remove('show');
                toast.classList.add('hide');
                toast.addEventListener('transitionend', function () {
                    toast.remove();
                    if (container.children.length === 0) container.remove();
                });
            }

            closeBtn.addEventListener('click', function (e) {
                e.preventDefault();
                dismissToast();
            });
        };
    }

    document.addEventListener('DOMContentLoaded', function () {
        var cfg = window.PACKAGE_BOOKING || {};
        var form = document.querySelector('.package-book-form');
        if (!form) return;

        var isTransferLayout = document.body.classList.contains('activity-booking-page');
        var routeIndexInput = document.getElementById('activity_route_index');
        var spotsJsonInput = document.getElementById('activity_spots_json');
        var serviceModeInput = document.getElementById('activity_service_mode');
        var unitPriceEl = document.getElementById('package-unit-price');
        var totalPriceEl = document.getElementById('summary-total-price-val');
        var fromPriceEl = document.getElementById('activity-sidebar-from-price');
        var summaryRouteEl = document.getElementById('summary-route-name');
        var summaryServiceEl = document.getElementById('summary-service-mode');
        var summaryPassengersEl = document.getElementById('summary-passengers');
        var summaryDateEl = document.getElementById('summary-travel-date');
        var personsInput = form.querySelector('.package-persons-input');
        var travelDateInput = form.querySelector('#activity-travel-date') || form.querySelector('[name="travel_date"]');
        var bookingTypeInput = document.getElementById('activity_booking_type');
        var summaryBookingTypeEl = document.getElementById('summary-booking-type');
        var fullOptionsPanel = document.getElementById('activity-full-options-panel');
        var serviceTypePanel = document.getElementById('activity-service-type-panel');
        var sidebarPriceRow = document.getElementById('activity-sidebar-price-row');
        var vehiclesPanel = document.getElementById('activity-pvt-vehicles-panel');
        var vehicleIdInput = document.getElementById('activity_vehicle_id');
        var vehicleSelectionInput = document.getElementById('activity_vehicle_selection');
        var summaryVehicleRow = document.getElementById('summary-vehicle-row');
        var summaryVehicleName = document.getElementById('summary-vehicle-name');
        var lastSyncedServiceMode = null;
        var pricingUpdateLock = false;
        var selectedRouteRadioEl = null;
        var quoteController = null;

        function getCsrfToken() {
            var meta = document.querySelector('meta[name="csrf-token"]');
            return meta ? meta.getAttribute('content') : '';
        }

        function getCapacityPassengers() {
            var adults = parseInt(form.querySelector('#adults-count-input')?.value, 10) || 1;
            var children = parseInt(form.querySelector('#children-count-input')?.value, 10) || 0;
            return adults + children;
        }

        function getActivityVehicleQty() {
            var qtyInput = document.getElementById('activity_vehicle_qty');
            return qtyInput ? Math.max(1, parseInt(qtyInput.value, 10) || 1) : 1;
        }

        function getActivityVehicleSelectionFromCard(card) {
            var sel = {};
            if (!card) return sel;
            card.querySelectorAll('.js-activity-vehicle-card-inline.is-selected').forEach(function (tile) {
                var id = tile.getAttribute('data-vehicle-id');
                var qty = parseInt(tile.getAttribute('data-vehicle-qty'), 10) || 1;
                if (id) sel[id] = qty;
            });
            return sel;
        }

        function getTileLabel(tile) {
            if (!tile) return '';
            var name = tile.getAttribute('data-vehicle-name') || '';
            var typeEl = tile.querySelector('.activity-vehicle-tile__type');
            var nameEl = tile.querySelector('.activity-vehicle-tile__name');
            if (!name && nameEl) name = nameEl.textContent.trim();
            var type = typeEl ? typeEl.textContent.trim() : '';
            return (type ? type + ' ' : '') + name;
        }

        function syncActivityVehicleSelectionToForm(card) {
            var sel = getActivityVehicleSelectionFromCard(card);
            if (vehicleSelectionInput) {
                vehicleSelectionInput.value = JSON.stringify(sel);
            }
            var ids = Object.keys(sel);
            if (vehicleIdInput) {
                vehicleIdInput.value = ids[0] || '';
            }
            var qtyInput = document.getElementById('activity_vehicle_qty');
            if (qtyInput) {
                var total = 0;
                ids.forEach(function (k) { total += sel[k]; });
                qtyInput.value = String(total || 1);
            }
        }

        function getTotalFleetCapacity(card) {
            var total = 0;
            if (!card) return total;
            card.querySelectorAll('.js-activity-vehicle-card-inline.is-selected').forEach(function (tile) {
                var cap = parseInt(tile.getAttribute('data-capacity'), 10) || 0;
                var qty = parseInt(tile.getAttribute('data-vehicle-qty'), 10) || 1;
                total += cap * qty;
            });
            return total;
        }

        function updateFleetSummaryUI(card) {
            if (!card) return;
            var pax = getCapacityPassengers();
            var seated = getTotalFleetCapacity(card);
            var summaryEl = card.querySelector('.js-activity-fleet-summary');
            var listEl = card.querySelector('.js-activity-fleet-list');
            var sel = getActivityVehicleSelectionFromCard(card);

            if (summaryEl) {
                if (!Object.keys(sel).length) {
                    summaryEl.textContent = 'Select one or more vehicles to seat ' + pax + ' guests';
                    summaryEl.className = 'js-activity-fleet-summary small text-muted mb-0';
                } else if (seated < pax) {
                    summaryEl.textContent = seated + ' of ' + pax + ' seats assigned — ' + (pax - seated) + ' more needed';
                    summaryEl.className = 'js-activity-fleet-summary small fw-semibold text-warning mb-0';
                } else {
                    summaryEl.textContent = 'All ' + pax + ' guests seated (' + seated + ' seats)';
                    summaryEl.className = 'js-activity-fleet-summary small fw-semibold text-success mb-0';
                }
            }

            if (!listEl) return;
            listEl.innerHTML = '';
            Object.keys(sel).forEach(function (id) {
                var tile = card.querySelector('.js-activity-vehicle-card-inline[data-vehicle-id="' + id + '"]');
                if (!tile) return;
                var li = document.createElement('li');
                li.className = 'activity-fleet-item';
                li.innerHTML =
                    '<span class="activity-fleet-stepper">' +
                    '<button type="button" class="activity-fleet-btn js-fleet-qty-minus" data-vehicle-id="' + id + '" aria-label="Decrease quantity"><i class="bi bi-dash-lg"></i></button>' +
                    '<span class="activity-fleet-qty js-fleet-qty-val">' + sel[id] + '</span>' +
                    '<button type="button" class="activity-fleet-btn js-fleet-qty-plus" data-vehicle-id="' + id + '" aria-label="Increase quantity"><i class="bi bi-plus-lg"></i></button>' +
                    '</span>' +
                    '<span class="activity-fleet-label">' + getTileLabel(tile) + '</span>';
                listEl.appendChild(li);
            });
        }

        function setFleetVehicleQty(card, vehicleId, qty) {
            if (!card || !vehicleId) return;
            qty = Math.max(1, parseInt(qty, 10) || 1);
            var tile = card.querySelector('.js-activity-vehicle-card-inline[data-vehicle-id="' + vehicleId + '"]');
            if (!tile || !tile.classList.contains('is-selected')) return;
            tile.setAttribute('data-vehicle-qty', String(qty));
            syncActivityVehicleSelectionToForm(card);
            updateFleetSummaryUI(card);
            updateSummaryVehicleFleet(card);
            updateVehicleCardPrices();
            updatePricing();
        }

        function getMinVehicleQtyForCapacity(capacity) {
            var cap = parseInt(capacity, 10) || 1;
            var pax = getCapacityPassengers();
            return Math.max(1, Math.ceil(pax / cap));
        }

        function getExactVehicleQtyForCapacity(capacity) {
            return getMinVehicleQtyForCapacity(capacity);
        }

        function updateVehicleTilesQtyHints() {
            var pax = getCapacityPassengers();
            form.querySelectorAll('.js-activity-vehicle-card-inline, .js-activity-vehicle-card').forEach(function (tile) {
                if (tile.style.display === 'none') return;
                tile.classList.remove('is-disabled');
                tile.disabled = false;
                tile.setAttribute('aria-disabled', 'false');

                var cap = parseInt(tile.getAttribute('data-capacity'), 10) || 1;
                var needed = getMinVehicleQtyForCapacity(cap);
                var hint = tile.querySelector('[data-role="vehicle-cars-needed"], .activity-vehicle-tile__cars-needed');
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

        function syncActivityVehicleQtyUI(card, capacity, val) {
            var minNeeded = getMinVehicleQtyForCapacity(capacity);
            if (val === undefined || val === null) {
                val = getActivityVehicleQty();
            }
            val = parseInt(val, 10) || minNeeded;
            if (val < minNeeded) {
                val = minNeeded;
            }

            var qtyValEl = card ? card.querySelector('.js-activity-vehicle-qty-val') : null;
            if (qtyValEl) {
                qtyValEl.textContent = String(val);
            }

            var qtyInput = document.getElementById('activity_vehicle_qty');
            if (qtyInput) {
                qtyInput.value = String(val);
            }

            var plusBtn = card ? card.querySelector('.js-activity-vehicle-qty-plus') : null;
            var minusBtn = card ? card.querySelector('.js-activity-vehicle-qty-minus') : null;
            if (minusBtn) minusBtn.disabled = (val <= minNeeded);
            if (plusBtn) plusBtn.disabled = (val >= minNeeded);

            var hintEl = card ? card.querySelector('.js-activity-vehicle-qty-hint') : null;
            if (hintEl) {
                var pax = getCapacityPassengers();
                if (val > 1) {
                    hintEl.textContent = val + ' cars for ' + pax + ' passengers (' + capacity + ' pax per car)';
                } else {
                    hintEl.textContent = '1 car fits your group';
                }
            }

            updateVehicleCardPrices();
            updatePricing();
        }

        function syncSelectedVehicleQtyForPassengers() {
            updateVehicleTilesQtyHints();

            var activeCard = getSelectedRouteCard();
            if (activeCard) {
                // A passenger-count change re-runs the suggestion for the new group size.
                if (getServiceMode() === 'pvt'
                    && activeCard.querySelector('.js-activity-vehicle-card-inline')
                    && suggestCheapestFleet(activeCard)) {
                    return;
                }
                updateFleetSummaryUI(activeCard);
                updateSummaryVehicleFleet(activeCard);
                updateVehicleCardPrices();
            }
        }

        function getRouteActivityVehiclesFromRadio(radio) {
            if (!radio) return [];
            var raw = radio.getAttribute('data-activity-vehicles');
            if (!raw) return [];
            try {
                var parsed = JSON.parse(raw);
                return Array.isArray(parsed) ? parsed : [];
            } catch (e) {
                return [];
            }
        }

        function getRouteActivityVehicles() {
            return getRouteActivityVehiclesFromRadio(getSelectedRouteInput());
        }

        function getRouteAllowedVehicleIds() {
            var entries = getRouteActivityVehicles();
            if (entries.length) {
                return entries.map(function (entry) {
                    return parseInt(entry.vehicle_id || entry.id, 10);
                }).filter(function (n) { return !isNaN(n); });
            }

            var radio = getSelectedRouteInput();
            if (!radio) return [];
            var raw = radio.getAttribute('data-allowed-vehicles');
            if (!raw) return [];
            try {
                var parsed = JSON.parse(raw);
                return Array.isArray(parsed)
                    ? parsed.map(function (id) { return parseInt(id, 10); }).filter(function (n) { return !isNaN(n); })
                    : [];
            } catch (e) {
                return [];
            }
        }

        function showRoutesPanelForMode(mode) {
            document.querySelectorAll('.activity-routes-panel').forEach(function (panel) {
                var panelMode = panel.getAttribute('data-service-mode');
                panel.style.display = panelMode === mode ? '' : 'none';
            });
        }

        function ensureServiceModeMatchesCard(card) {
            if (!card || !cfg.offersBoth) return;
            var cardMode = card.getAttribute('data-service-mode');
            if (cardMode !== 'sic' && cardMode !== 'pvt') return;
            var optionRadio = form.querySelector('input[name="activity_option_radio"][value="' + cardMode + '"]');
            if (optionRadio && !optionRadio.checked) {
                optionRadio.checked = true;
                syncBookingType();
            }
            showRoutesPanelForMode(cardMode);
            if (serviceModeInput) serviceModeInput.value = cardMode;
            cfg.serviceMode = cardMode;
            cfg.basePrice = cardMode === 'pvt' ? cfg.basePricePvt : cfg.basePriceSic;
            lastSyncedServiceMode = cardMode;
        }

        function getRouteUnitPrice(radio, mode) {
            if (!radio) return cfg.basePrice;
            mode = radio.getAttribute('data-service-mode') || mode || getServiceMode();
            var price = mode === 'pvt'
                ? parseFloat(radio.getAttribute('data-price-pvt'))
                : parseFloat(radio.getAttribute('data-price-sic'));
            if (!isFinite(price) || isNaN(price)) {
                price = parseFloat(radio.getAttribute('data-price'));
            }
            if (!isFinite(price) || isNaN(price)) {
                price = cfg.basePrice;
            }
            radio.setAttribute('data-price', String(price));
            return price;
        }

        function getSelectedVehicleSurcharge() {
            if (!isPvtMode()) return 0;

            var activeCard = getSelectedRouteCard();
            if (activeCard) {
                var sel = getActivityVehicleSelectionFromCard(activeCard);
                var total = 0;
                Object.keys(sel).forEach(function (id) {
                    var tile = activeCard.querySelector('.js-activity-vehicle-card-inline[data-vehicle-id="' + id + '"]');
                    if (!tile || tile.style.display === 'none') return;
                    var unit = parseFloat(tile.getAttribute('data-vehicle-unit-price')) || 0;
                    if (unit <= 0) {
                        unit = parseFloat(tile.getAttribute('data-vehicle-price')) || 0;
                        var qty = sel[id] || 1;
                        if (qty > 1 && unit > 0) unit = unit / qty;
                    }
                    total += unit * (sel[id] || 1);
                });
                if (total > 0) return total;
            }

            var selectedVehicle = form.querySelector('.js-activity-vehicle-card.is-selected');
            if (!selectedVehicle || selectedVehicle.style.display === 'none') return 0;

            var surcharge = parseFloat(selectedVehicle.getAttribute('data-vehicle-price'));
            if (isFinite(surcharge) && surcharge > 0) return surcharge;

            var priceEl = selectedVehicle.querySelector('[data-role="vehicle-tile-price"]');
            if (priceEl) {
                surcharge = parseFloat(priceEl.getAttribute('data-hk-price'));
                if (isFinite(surcharge) && surcharge > 0) {
                    selectedVehicle.setAttribute('data-vehicle-price', String(surcharge));
                    return surcharge;
                }
            }
            return 0;
        }

        function updateVehicleCardPricesForRadio(radio) {
            var entries = getRouteActivityVehiclesFromRadio(radio);
            var priceById = {};
            entries.forEach(function (entry) {
                var id = parseInt(entry.vehicle_id || entry.id, 10);
                if (!isNaN(id)) {
                    priceById[id] = parseFloat(entry.price) || 0;
                }
            });

            var pax = getCapacityPassengers();
            var activeCard = getSelectedRouteCard();
            var selection = activeCard ? getActivityVehicleSelectionFromCard(activeCard) : {};
            form.querySelectorAll('.js-activity-vehicle-card, .js-activity-vehicle-card-inline').forEach(function (card) {
                var vid = parseInt(card.getAttribute('data-vehicle-id'), 10);
                var cap = parseInt(card.getAttribute('data-capacity'), 10) || 1;
                var basePrice = priceById[vid] || 0;
                var isSelected = card.classList.contains('is-selected');
                var numCars = isSelected ? (selection[vid] || 1) : Math.max(1, Math.ceil(pax / cap));
                var price = basePrice * numCars;

                card.setAttribute('data-vehicle-unit-price', String(basePrice));
                card.setAttribute('data-vehicle-price', String(price));
                var priceEl = card.querySelector('[data-role="vehicle-tile-price"], [data-role="vehicle-tile-price-inline"]');
                if (priceEl) {
                    if (price > 0) {
                        priceEl.classList.remove('d-none');
                        applyPriceEl(priceEl, price);
                        if (numCars > 1) {
                            priceEl.textContent = numCars + " Cars: " + priceEl.textContent;
                        }
                    } else {
                        priceEl.textContent = '';
                        priceEl.classList.add('d-none');
                    }
                }
            });
        }
        function updateVehicleCardPrices() {
            updateVehicleCardPricesForRadio(getSelectedRouteInput());
        }

        function filterActivityVehiclesForRoute() {
            if (!vehiclesPanel) return 0;
            var allowed = getRouteAllowedVehicleIds();
            var hasRestriction = allowed.length > 0;
            var visibleCount = 0;

            form.querySelectorAll('.js-activity-vehicle-card').forEach(function (card) {
                var vid = parseInt(card.getAttribute('data-vehicle-id'), 10);
                var show = !hasRestriction || allowed.indexOf(vid) !== -1;
                card.style.display = show ? '' : 'none';
                if (!show) {
                    card.classList.remove('is-selected');
                    card.setAttribute('aria-pressed', 'false');
                } else {
                    visibleCount++;
                }
            });

            if (vehicleIdInput && vehicleIdInput.value) {
                var selectedId = parseInt(vehicleIdInput.value, 10);
                if (hasRestriction && allowed.indexOf(selectedId) === -1) {
                    vehicleIdInput.value = '';
                    updateSummaryVehicle(null);
                }
            }

            return visibleCount;
        }

        function hasVisibleActivityVehicles() {
            var activeCard = getSelectedRouteCard();
            var inlineCheck = activeCard && Array.from(activeCard.querySelectorAll('.js-activity-vehicle-card-inline')).some(function (card) {
                return card.style.display !== 'none';
            });
            if (inlineCheck) return true;

            return Array.from(form.querySelectorAll('.js-activity-vehicle-card')).some(function (card) {
                return card.style.display !== 'none';
            });
        }

        function clearInlineVehicleSelections() {
            form.querySelectorAll('.js-activity-vehicle-card-inline').forEach(function (tile) {
                tile.classList.remove('is-selected');
                tile.setAttribute('aria-pressed', 'false');
                tile.removeAttribute('data-vehicle-qty');
            });
            form.querySelectorAll('.js-activity-route-card').forEach(function (card) {
                delete card.dataset.vehicleAuto;
                var step1 = card.querySelector('.route-step-1');
                var step2 = card.querySelector('.route-step-2');
                var step3 = card.querySelector('.route-step-3');
                if (step1) step1.classList.remove('d-none');
                if (step2) step2.classList.add('d-none');
                if (step3) step3.classList.add('d-none');
                var fleetList = card.querySelector('.js-activity-fleet-list');
                if (fleetList) fleetList.innerHTML = '';
                var fleetSummary = card.querySelector('.js-activity-fleet-summary');
                if (fleetSummary) {
                    fleetSummary.textContent = '';
                    fleetSummary.className = 'js-activity-fleet-summary small text-muted mb-0';
                }
            });
        }

        function clearActivityVehicleSelection() {
            if (vehicleIdInput) vehicleIdInput.value = '';
            if (vehicleSelectionInput) vehicleSelectionInput.value = '{}';
            var qtyInput = document.getElementById('activity_vehicle_qty');
            if (qtyInput) qtyInput.value = '1';
            form.querySelectorAll('.js-activity-vehicle-card').forEach(function (c) {
                c.classList.remove('is-selected');
                c.setAttribute('aria-pressed', 'false');
            });
            clearInlineVehicleSelections();
            updateSummaryVehicle(null);
            var vehicleSurchargeRow = document.getElementById('summary-vehicle-surcharge-row');
            if (vehicleSurchargeRow) vehicleSurchargeRow.classList.add('d-none');
        }

        function closeVehiclesPanel() {
            if (vehiclesPanel) {
                vehiclesPanel.classList.remove('is-open');
                vehiclesPanel.style.display = 'none';
            }
            clearActivityVehicleSelection();
        }

        function openVehiclesPanel(routeCard) {
            if (!vehiclesPanel) return;
            vehiclesPanel.style.display = '';
            requestAnimationFrame(function () {
                vehiclesPanel.classList.add('is-open');
            });
            var routeLabel = document.getElementById('activity-vehicle-panel-route');
            if (routeLabel) routeLabel.textContent = getRouteTitle(routeCard);
            updateVehicleCardPrices();
        }

        function isPvtRouteSelected() {
            if (!isPvtMode()) return false;
            var card = getSelectedRouteCard();
            return !!(card && card.classList.contains('is-selected'));
        }

        function toggleVehiclesPanel() {
            if (!cfg.hasActivityVehicles) return;
            if (isTicketOnly() || !isPvtMode()) {
                closeVehiclesPanel();
                return;
            }

            if (!vehiclesPanel) return;

            var routeCard = getSelectedRouteCard();
            var visibleCount = filterActivityVehiclesForRoute();
            if (visibleCount === 0) {
                closeVehiclesPanel();
                return;
            }

            openVehiclesPanel(routeCard);
            updateVehicleTilesQtyHints();
            autoSelectActivityVehicle();
        }

        function updateSummaryVehicle(card) {
            if (card && card.classList && card.classList.contains('js-activity-route-card')) {
                updateSummaryVehicleFleet(card);
                return;
            }
            if (!summaryVehicleRow || !summaryVehicleName) return;
            if (!card) {
                summaryVehicleRow.classList.add('d-none');
                summaryVehicleName.textContent = '-';
                return;
            }
            var nameEl = card.querySelector('.activity-vehicle-tile__name');
            var typeEl = card.querySelector('.activity-vehicle-tile__type');
            var label = '';
            if (typeEl && nameEl) {
                label = typeEl.textContent.trim() + ' — ' + nameEl.textContent.trim();
            } else {
                label = card.getAttribute('data-vehicle-id') || '-';
            }
            summaryVehicleName.textContent = label;
            summaryVehicleRow.classList.remove('d-none');
        }

        function updateSummaryVehicleFleet(card) {
            if (!summaryVehicleRow || !summaryVehicleName) return;
            if (!card) {
                summaryVehicleRow.classList.add('d-none');
                summaryVehicleName.textContent = '-';
                return;
            }
            var sel = getActivityVehicleSelectionFromCard(card);
            var keys = Object.keys(sel);
            if (!keys.length) {
                summaryVehicleRow.classList.add('d-none');
                summaryVehicleName.textContent = '-';
                return;
            }
            var parts = [];
            keys.forEach(function (id) {
                var tile = card.querySelector('.js-activity-vehicle-card-inline[data-vehicle-id="' + id + '"]');
                parts.push(sel[id] + ' × ' + (tile ? getTileLabel(tile) : ('Vehicle ' + id)));
            });
            summaryVehicleName.textContent = parts.join(', ');
            summaryVehicleRow.classList.remove('d-none');
        }

        function selectActivityVehicleCard(card) {
            if (!card || card.style.display === 'none') return;
            if (card.classList.contains('is-selected')) return;
            form.querySelectorAll('.js-activity-vehicle-card').forEach(function (c) {
                c.classList.remove('is-selected');
                c.setAttribute('aria-pressed', 'false');
            });
            card.classList.add('is-selected');
            card.setAttribute('aria-pressed', 'true');
            if (vehicleIdInput) {
                vehicleIdInput.value = card.getAttribute('data-vehicle-id') || '';
            }
            updateSummaryVehicle(card);
            updatePricing();
        }

        // Collect selectable inline vehicles for the active route with capacity + per-vehicle price.
        function getInlineVehicleCandidates(card, includeLuxury) {
            var list = [];
            if (!card) return list;
            card.querySelectorAll('.js-activity-vehicle-card-inline').forEach(function (tile) {
                if (tile.style.display === 'none') return;
                if (!includeLuxury && tile.getAttribute('data-is-luxury') === '1') return;
                var cap = parseInt(tile.getAttribute('data-capacity'), 10) || 0;
                if (cap <= 0) return;
                var price = parseFloat(tile.getAttribute('data-vehicle-unit-price'));
                if (!isFinite(price) || price < 0) {
                    price = parseFloat(tile.getAttribute('data-vehicle-price'));
                }
                if (!isFinite(price) || price < 0) price = 0;
                list.push({
                    id: tile.getAttribute('data-vehicle-id'),
                    cap: cap,
                    price: price,
                    tile: tile
                });
            });
            return list;
        }

        // Suggested fleet that seats every guest with the fewest cars.
        // Fills the bulk of the group with the largest-capacity vehicle, then adds
        // one cheapest car that can cover the remaining guests. Examples:
        //   6 pax -> 1 x 6-seat car        (single car that fits, cheapest)
        //   8 pax -> 1 x 8-seat XUV        (single car that fits)
        //   9 pax -> 1 x 8-seat XUV + 1 cheap sedan for the extra guest
        //  13 pax -> 1 x 8-seat XUV + 1 cheap car for the remaining 5
        function computeCheapestFleet(vehicles, pax) {
            if (!vehicles.length || pax <= 0) return null;

            // Largest capacity vehicle (tie broken by cheapest) handles the bulk.
            var largest = vehicles.slice().sort(function (a, b) {
                if (b.cap !== a.cap) return b.cap - a.cap;
                return a.price - b.price;
            })[0];
            if (!largest || largest.cap <= 0) return null;

            var counts = {};
            var fullCount = Math.floor(pax / largest.cap);
            var remainder = pax - fullCount * largest.cap;

            if (fullCount > 0) {
                counts[largest.id] = fullCount;
            }

            if (remainder > 0) {
                // Cheapest car that can seat the remaining guests (tie -> tightest fit).
                var filler = vehicles.filter(function (v) {
                    return v.cap >= remainder;
                }).sort(function (a, b) {
                    if (a.price !== b.price) return a.price - b.price;
                    return a.cap - b.cap;
                })[0] || largest;
                counts[filler.id] = (counts[filler.id] || 0) + 1;
            }

            return Object.keys(counts).length ? counts : null;
        }

        // Apply a {vehicleId: qty} selection to the inline tiles of a route card.
        function applyFleetSelectionInline(card, counts) {
            if (!card) return;
            card.querySelectorAll('.js-activity-vehicle-card-inline').forEach(function (tile) {
                var id = tile.getAttribute('data-vehicle-id');
                if (counts && counts[id] > 0) {
                    tile.classList.add('is-selected');
                    tile.setAttribute('aria-pressed', 'true');
                    tile.setAttribute('data-vehicle-qty', String(counts[id]));
                } else {
                    tile.classList.remove('is-selected');
                    tile.setAttribute('aria-pressed', 'false');
                    tile.removeAttribute('data-vehicle-qty');
                }
            });
            syncActivityVehicleSelectionToForm(card);
            updateFleetSummaryUI(card);
            updateSummaryVehicleFleet(card);
            updateVehicleCardPrices();
            updatePricing();
        }

        // Suggest and apply the cheapest fleet for the current passenger count.
        function suggestCheapestFleet(card) {
            if (!card || getServiceMode() !== 'pvt') return false;
            var pax = getCapacityPassengers();
            var candidates = getInlineVehicleCandidates(card, false);
            if (!candidates.length) {
                candidates = getInlineVehicleCandidates(card, true);
            }
            if (!candidates.length) return false;
            var counts = computeCheapestFleet(candidates, pax);
            if (!counts) return false;
            applyFleetSelectionInline(card, counts);
            card.dataset.vehicleAuto = '1';
            return true;
        }

        function autoSelectActivityVehicle() {
            var activeCard = getSelectedRouteCard();
            if (!activeCard) return;

            var capacityPassengers = getCapacityPassengers();

            var inlineTiles = activeCard.querySelectorAll('.js-activity-vehicle-card-inline');
            if (inlineTiles.length > 0) {
                var alreadySelected = activeCard.querySelector('.js-activity-vehicle-card-inline.is-selected');
                // Respect a manual selection; otherwise (re)apply the cheapest fleet.
                if (alreadySelected && activeCard.dataset.vehicleAuto === '0') {
                    syncActivityVehicleSelectionToForm(activeCard);
                    updateFleetSummaryUI(activeCard);
                    updateSummaryVehicleFleet(activeCard);
                    return;
                }
                suggestCheapestFleet(activeCard);
                return;
            }

            // Fallback for global cards if any
            if (!vehiclesPanel || !cfg.hasActivityVehicles || isTicketOnly()) return;

            var cards = Array.from(form.querySelectorAll('.js-activity-vehicle-card'))
                .filter(function (card) {
                    return card.style.display !== 'none' && card.getAttribute('data-is-luxury') !== '1';
                })
                .sort(function (a, b) {
                    return (parseInt(a.getAttribute('data-capacity'), 10) || 1) - (parseInt(b.getAttribute('data-capacity'), 10) || 1);
                });

            if (cards.length === 0) return;

            var suitableGlobal = cards.find(function (card) {
                return (parseInt(card.getAttribute('data-capacity'), 10) || 1) >= capacityPassengers;
            }) || cards[cards.length - 1];

            selectActivityVehicleCard(suitableGlobal);
        }

        function bindActivityVehicles() {
            if (!vehiclesPanel || !cfg.hasActivityVehicles) return;

            form.querySelectorAll('.js-activity-vehicle-card').forEach(function (card) {
                card.addEventListener('click', function (e) {
                    e.preventDefault();
                    selectActivityVehicleCard(card);
                });
            });
        }

        function validateActivityVehicle(routeCard) {
            var card = routeCard || getSelectedRouteCard();
            if (!cfg.hasActivityVehicles || isTicketOnly() || !isPvtMode()) return true;
            if (!hasVisibleActivityVehicles()) return true;

            var sel = card ? getActivityVehicleSelectionFromCard(card) : {};
            if (!Object.keys(sel).length) {
                window.showGygToast('Please select at least one vehicle for your activity booking.', 'warning');
                return false;
            }
            var pax = getCapacityPassengers();
            var seated = getTotalFleetCapacity(card);
            if (seated < pax) {
                window.showGygToast(
                    'Selected vehicles seat ' + seated + ' passengers. Please add vehicle(s) for ' + (pax - seated) + ' more guest(s).',
                    'warning'
                );
                return false;
            }
            return true;
        }

        function completeRouteAndGoToCart(card, triggerBtn) {
            if (!card) return;
            addPackageToCart(triggerBtn, true, card);
        }

        function formatMoney(amount) {
            var sym = cfg.currency || '';
            return sym + ' ' + amount.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 });
        }

        function getTaxesForQuote() {
            if (isTicketOnly() && cfg.offersTicketOnly && !cfg.ticketApplyTax) {
                return [];
            }
            return cfg.taxes || [];
        }

        function calculateTaxes(subtotal) {
            var taxes = getTaxesForQuote();
            if (window.HkGstTax) {
                return window.HkGstTax.calculateTaxes(
                    taxes,
                    subtotal,
                    window.HkGstTax.getBillingState(form),
                    (cfg.sellerState || window.HkGstTax.getSellerState(form))
                );
            }
            var breakdown = [];
            var taxAmount = 0;
            taxes.forEach(function (t) {
                var amt = Math.round(subtotal * t.percentage / 100 * 100) / 100;
                taxAmount += amt;
                breakdown.push({ name: t.name, percentage: t.percentage, amount: amt });
            });
            return {
                subtotal: subtotal,
                tax_amount: Math.round(taxAmount * 100) / 100,
                total: Math.round((subtotal + taxAmount) * 100) / 100,
                breakdown: breakdown
            };
        }

        function taxDisplayFromQuote(quote) {
            var breakdown = Array.isArray(quote.tax_breakdown) ? quote.tax_breakdown : [];
            if (breakdown.length) {
                return {
                    subtotal: quote.subtotal,
                    breakdown: breakdown
                };
            }

            return calculateTaxes(quote.subtotal);
        }

        function applyAgePricingSidebar(quote) {
            var perPersonRow = document.getElementById('summary-per-person-row');
            // Adult/Child unit rates stay hidden — subtotal already reflects pax mix.
            if (perPersonRow) perPersonRow.classList.remove('d-none');
            if (unitPriceEl && quote) {
                applyPriceEl(unitPriceEl, quote.unit_price);
            }
        }

        function applyQuoteToSidebar(quote, card) {
            if (!quote) return;

            applyAgePricingSidebar(quote);
            var taxResult = taxDisplayFromQuote(quote);
            renderTaxLines(taxResult);
            if (totalPriceEl) {
                var displayTotal = quote.total_price;
                if (window.HkGstTax && window.HkGstTax.quoteTotalNative) {
                    displayTotal = window.HkGstTax.quoteTotalNative(taxResult);
                }
                applyPriceEl(totalPriceEl, displayTotal);
            }

            var vehicleSurchargeRow = document.getElementById('summary-vehicle-surcharge-row');
            var vehicleSurchargeEl = document.getElementById('summary-vehicle-surcharge');
            var vehicleAmount = isPvtMode() ? (parseFloat(quote.vehicle_surcharge) || 0) : 0;
            if (vehicleSurchargeRow && vehicleSurchargeEl) {
                if (vehicleAmount > 0) {
                    vehicleSurchargeRow.classList.remove('d-none');
                    applyPriceEl(vehicleSurchargeEl, vehicleAmount);
                } else {
                    vehicleSurchargeRow.classList.add('d-none');
                }
            }

            if (fromPriceEl && cfg.offersBoth) applyPriceEl(fromPriceEl, cfg.basePrice);
            if (summaryRouteEl) {
                summaryRouteEl.textContent = isTicketOnly() ? 'Entry ticket' : getRouteTitle(card);
            }
            if (!isPvtMode()) {
                updateSummaryVehicle(null);
            }
            if (travelDateInput && summaryDateEl) {
                summaryDateEl.textContent = travelDateInput.value || '-';
            }
        }

        function collectQuotePayload() {
            var spotData = collectSpotAddons();
            var radio = getSelectedRouteInput();
            var adults = parseInt(form.querySelector('#adults-count-input, #pkg-adults-input')?.value, 10) || 1;
            var children = parseInt(form.querySelector('#children-count-input, #pkg-children-input')?.value, 10) || 0;
            var infants = parseInt(form.querySelector('#infants-count-input, #pkg-infants-input')?.value, 10) || 0;
            var payload = {
                package_id: parseInt(cfg.packageId, 10),
                persons: adults + children + infants,
                adults: adults,
                children: children,
                infants: infants,
                activity_booking_type: isTicketOnly() ? 'ticket_only' : 'full',
                activity_service_mode: getServiceMode(),
                activity_route_index: radio ? parseInt(radio.value, 10) || 0 : parseInt(routeIndexInput?.value || '0', 10),
                activity_spots: spotData.selected
            };

            if (window.HkGstTax) {
                var billingState = window.HkGstTax.getBillingState(form);
                if (billingState) {
                    payload.billing_state = billingState;
                }
            }

            if (!isTicketOnly() && isPvtMode() && vehicleSelectionInput) {
                try {
                    var fleetSel = JSON.parse(vehicleSelectionInput.value || '{}');
                    if (Object.keys(fleetSel).length) {
                        payload.activity_vehicle_selection = fleetSel;
                    }
                } catch (e) { /* ignore */ }
            }
            if (!isTicketOnly() && isPvtMode() && vehicleIdInput && vehicleIdInput.value && !payload.activity_vehicle_selection) {
                payload.activity_vehicle_id = parseInt(vehicleIdInput.value, 10);
            }

            return payload;
        }

        function fetchActivityQuote(callback) {
            if (!cfg.packageId) {
                callback(null);
                return;
            }

            if (quoteController) {
                quoteController.abort();
            }
            quoteController = new AbortController();

            fetch(cfg.quoteUrl || '/cart/quote-activity', {
                method: 'POST',
                signal: quoteController.signal,
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': getCsrfToken()
                },
                body: JSON.stringify(collectQuotePayload())
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    quoteController = null;
                    if (data && data.success && data.quote) {
                        callback(data.quote);
                    } else {
                        callback(null);
                    }
                })
                .catch(function (err) {
                    if (err && err.name === 'AbortError') return;
                    quoteController = null;
                    callback(null);
                });
        }

        function renderTaxLines(taxResult) {
            var container = document.getElementById('summary-tax-lines');
            var subtotalRow = document.getElementById('summary-subtotal-row');
            if (!container) return;

            container.innerHTML = '';
            if (!taxResult.breakdown.length) {
                if (subtotalRow) subtotalRow.classList.add('d-none');
                return;
            }

            if (subtotalRow) subtotalRow.classList.remove('d-none');
            var subtotalEl = document.getElementById('summary-subtotal-price');
            if (subtotalEl) applyPriceEl(subtotalEl, taxResult.subtotal);

            taxResult.breakdown.forEach(function (line) {
                var row = document.createElement('div');
                row.className = 'd-flex justify-content-between mb-2';

                var label = document.createElement('span');
                label.className = 'text-muted small';
                label.textContent = line.name + ' (' + line.percentage + '%)';

                var priceEl = document.createElement('span');
                priceEl.className = 'text-dark fw-semibold small hk-price';

                row.appendChild(label);
                row.appendChild(priceEl);
                container.appendChild(row);

                applyPriceEl(priceEl, line.amount);
            });
        }

        function formatExactMoney(amount, sym) {
            var n = Math.round((parseFloat(amount) || 0) * 100) / 100;
            var hasDecimals = Math.abs(n - Math.round(n)) > 0.0005;
            return (sym || '') + ' ' + n.toLocaleString(undefined, {
                minimumFractionDigits: hasDecimals ? 2 : 0,
                maximumFractionDigits: 2
            });
        }

        function applyPriceEl(el, amount) {
            if (!el) return;
            if (!isFinite(amount) || isNaN(amount)) amount = 0;
            var sym = cfg.currency || '₹';
            var code = cfg.currencyCode || 'INR';
            var exact = Math.round(amount * 100) / 100;
            var origText = formatExactMoney(exact, sym);
            el.setAttribute('data-hk-price', String(exact));
            el.setAttribute('data-hk-currency', code);
            el.setAttribute('data-hk-original-display', origText);
            if (window.hkCurrency && window.hkCurrency.refresh) {
                window.hkCurrency.refresh();
            } else {
                el.textContent = origText;
            }
        }

        function getSelectedOption() {
            var checked = form.querySelector('input[name="activity_option_radio"]:checked');
            if (checked) return checked.value;
            if (!cfg.offersTicketOnly) return cfg.serviceMode || 'sic';
            return 'sic';
        }

        function getBookingType() {
            var option = getSelectedOption();
            return option === 'ticket_only' ? 'ticket_only' : 'full';
        }

        function isTicketOnly() {
            return getBookingType() === 'ticket_only';
        }

        function getServiceMode() {
            var option = getSelectedOption();
            if (option === 'sic' || option === 'pvt') return option;
            if (!cfg.offersBoth) return cfg.serviceMode || 'sic';
            return cfg.serviceMode || 'sic';
        }

        function syncBookingType() {
            var option = getSelectedOption();
            var type = getBookingType();
            if (bookingTypeInput) bookingTypeInput.value = type;
            if (serviceModeInput && (option === 'sic' || option === 'pvt')) {
                serviceModeInput.value = option;
            }

            form.querySelectorAll('.activity-option-pick, .activity-booking-type-pick').forEach(function (el) {
                el.classList.toggle('is-active', !!el.querySelector('input')?.checked);
            });

            var optionLabel = 'SIC Shared';
            if (option === 'pvt') optionLabel = 'PVT Private';
            if (option === 'ticket_only') optionLabel = 'Entry Ticket Only';

            if (summaryBookingTypeEl) {
                summaryBookingTypeEl.textContent = optionLabel;
            }
            if (summaryServiceEl) {
                summaryServiceEl.textContent = optionLabel;
            }

            if (fullOptionsPanel) fullOptionsPanel.style.display = type === 'ticket_only' ? 'none' : '';
            if (serviceTypePanel) serviceTypePanel.style.display = 'none';
            if (sidebarPriceRow) sidebarPriceRow.classList.toggle('d-none', type === 'ticket_only');
            toggleVehiclesPanel();
            var spotPanel = document.getElementById('activity-spot-addons-panel');
            if (spotPanel && type === 'ticket_only') {
                spotPanel.classList.remove('is-open');
                spotPanel.style.display = 'none';
            }
        }

        function bindActivityOption() {
            form.querySelectorAll('input[name="activity_option_radio"]').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    syncBookingType();
                    syncServiceMode();
                    if (!isTicketOnly()) {
                        switchRoutesPanel();
                    }
                    updatePricing();
                });
            });
            syncBookingType();
        }

        function bindBookingType() {
            bindActivityOption();
        }

        function isPvtMode() {
            if (!cfg.offersBoth) return cfg.serviceMode === 'pvt';
            return getServiceMode() === 'pvt';
        }

        function getActiveRoutesPanel() {
            var mode = getServiceMode();
            return document.getElementById(mode + '-routes-panel')
                || document.querySelector('.activity-routes-panel[data-service-mode="' + mode + '"]');
        }

        function getSelectedRouteCard() {
            var mode = getServiceMode();
            var panel = getActiveRoutesPanel();
            if (panel) {
                var selected = panel.querySelector('.js-activity-route-card.is-selected');
                if (selected) return selected;
                return panel.querySelector('.js-activity-route-card');
            }

            var visibleSelected = form.querySelector('.js-activity-route-card.is-selected[data-service-mode="' + mode + '"]');
            if (visibleSelected) return visibleSelected;

            return form.querySelector('.js-activity-route-card[data-service-mode="' + mode + '"]');
        }

        function getSelectedRouteInput() {
            var mode = getServiceMode();
            var panel = getActiveRoutesPanel();

            if (selectedRouteRadioEl
                && selectedRouteRadioEl.checked
                && (selectedRouteRadioEl.getAttribute('data-service-mode') || mode) === mode) {
                return selectedRouteRadioEl;
            }

            if (panel) {
                var selectedCard = panel.querySelector('.js-activity-route-card.is-selected');
                if (selectedCard) {
                    var selectedRadio = selectedCard.querySelector('.activity-route-radio');
                    if (selectedRadio) {
                        selectedRouteRadioEl = selectedRadio;
                        return selectedRadio;
                    }
                }
                var panelChecked = panel.querySelector('.activity-route-radio:checked');
                if (panelChecked) {
                    selectedRouteRadioEl = panelChecked;
                    return panelChecked;
                }
            }

            var modeCard = form.querySelector('.js-activity-route-card.is-selected[data-service-mode="' + mode + '"]');
            if (modeCard) {
                var modeRadio = modeCard.querySelector('.activity-route-radio');
                if (modeRadio) {
                    selectedRouteRadioEl = modeRadio;
                    return modeRadio;
                }
            }

            return document.getElementById('single-route-data');
        }

        function switchRoutesPanel() {
            var mode = getServiceMode();
            showRoutesPanelForMode(mode);
            lastSyncedServiceMode = mode;

            // Leaving PVT must drop vehicle UI/state so SIC does not keep showing
            // "1 × Sedan" (or similar) from the previous private selection.
            if (mode !== 'pvt') {
                clearActivityVehicleSelection();
            }

            form.querySelectorAll('.activity-route-radio').forEach(function (radio) {
                radio.checked = false;
            });
            form.querySelectorAll('.js-activity-route-card').forEach(function (card) {
                card.classList.remove('is-selected');
                card.classList.add('is-collapsed');
            });

            var panel = getActiveRoutesPanel();
            var firstCard = panel ? panel.querySelector('.js-activity-route-card') : null;
            if (firstCard) {
                selectRouteCard(firstCard, true);
            } else {
                renderSpotAddonsPanel(null);
                updatePricing();
            }
        }

        function getRouteTitle(card) {
            if (!card) return '-';
            var titleEl = card.querySelector('.gyg-option-title');
            return titleEl ? titleEl.textContent.trim() : '-';
        }

        function sumTotalPassengers() {
            var adults = parseInt(form.querySelector('#adults-count-input')?.value, 10);
            var children = parseInt(form.querySelector('#children-count-input')?.value, 10);
            var infants = parseInt(form.querySelector('#infants-count-input')?.value, 10);
            if (isNaN(adults)) {
                adults = parseInt(form.querySelector('.package-adults-select')?.value, 10) || 1;
                children = parseInt(form.querySelector('.package-children-select')?.value, 10) || 0;
                infants = parseInt(form.querySelector('.package-infants-select')?.value, 10) || 0;
            }
            return (adults || 1) + (children || 0) + (infants || 0);
        }

        function updatePassengerDropdownLabel() {
            var adultsEl = form.querySelector('#adults-count-input');
            if (!adultsEl) return;
            var adults = parseInt(adultsEl.value, 10) || 1;
            var children = parseInt(form.querySelector('#children-count-input').value, 10) || 0;
            var infants = parseInt(form.querySelector('#infants-count-input').value, 10) || 0;
            var parts = [];
            parts.push(adults + ' Adult' + (adults > 1 ? 's' : ''));
            if (children > 0) parts.push(children + ' Child' + (children > 1 ? 'ren' : ''));
            if (infants > 0) parts.push(infants + ' Infant' + (infants > 1 ? 's' : ''));
            var triggerLabel = form.querySelector('#passenger-dropdown-label');
            if (triggerLabel) triggerLabel.textContent = parts.join(', ');
            if (summaryPassengersEl) summaryPassengersEl.textContent = parts.join(', ');
            if (personsInput) personsInput.value = String(adults + children + infants);
        }

        function bindPassengerDropdown() {
            var dropdownTrigger = form.querySelector('#passenger-dropdown-trigger');
            var dropdownMenu = form.querySelector('.passenger-dropdown-menu');
            var dropdownClose = form.querySelector('#passenger-dropdown-close');
            if (!dropdownTrigger || !dropdownMenu) return;

            dropdownTrigger.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropdownMenu.classList.toggle('d-none');
            });
            if (dropdownClose) {
                dropdownClose.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    dropdownMenu.classList.add('d-none');
                    updatePassengerDropdownLabel();
                    updatePricing();
                    if (cfg.hasActivityVehicles) {
                        syncSelectedVehicleQtyForPassengers();
                    }
                });
            }
            document.addEventListener('click', function (e) {
                if (!dropdownTrigger.contains(e.target) && !dropdownMenu.contains(e.target)) {
                    dropdownMenu.classList.add('d-none');
                }
            });

            form.querySelectorAll('.passengers-counter-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var stepper = btn.getAttribute('data-passenger-stepper');
                    var action = btn.getAttribute('data-action');
                    var input = form.querySelector('#' + stepper + '-count-input');
                    var display = form.querySelector('#' + stepper + '-display-value');
                    if (!input || !display) return;
                    var val = parseInt(input.value, 10) || 0;
                    var min = stepper === 'adults' ? 1 : 0;
                    var max = 30;
                    if (action === 'plus' && val < max) val++;
                    if (action === 'minus' && val > min) val--;
                    input.value = String(val);
                    display.textContent = String(val);
                    form.querySelectorAll('.passengers-counter-btn[data-passenger-stepper="' + stepper + '"]').forEach(function (b) {
                        var a = b.getAttribute('data-action');
                        if (a === 'minus') b.disabled = val <= min;
                        if (a === 'plus') b.disabled = val >= max;
                    });
                    updatePassengerDropdownLabel();
                    updatePricing();
                    if (cfg.hasActivityVehicles) {
                        syncSelectedVehicleQtyForPassengers();
                    }
                });
            });

            updatePassengerDropdownLabel();
        }

        function syncServiceMode() {
            var mode = getServiceMode();
            cfg.serviceMode = mode;
            if (serviceModeInput) serviceModeInput.value = mode;
            cfg.basePrice = mode === 'pvt' ? cfg.basePricePvt : cfg.basePriceSic;

            form.querySelectorAll('.activity-service-pick, .activity-option-pick').forEach(function (el) {
                el.classList.toggle('is-active', el.querySelector('input')?.checked);
            });

            if (summaryServiceEl) {
                summaryServiceEl.textContent = mode === 'pvt' ? 'PVT Private' : 'SIC Shared';
            }
            if (summaryBookingTypeEl && !document.getElementById('activity-option-pick')) {
                summaryBookingTypeEl.textContent = mode === 'pvt' ? 'PVT Private' : 'SIC Shared';
            }

            if (mode !== 'pvt') {
                clearActivityVehicleSelection();
            }

            if (cfg.offersBoth && mode !== lastSyncedServiceMode) {
                showRoutesPanelForMode(mode);
                lastSyncedServiceMode = mode;
                var panel = getActiveRoutesPanel();
                var activeCard = panel
                    ? (panel.querySelector('.js-activity-route-card.is-selected') || panel.querySelector('.js-activity-route-card'))
                    : null;
                if (activeCard) {
                    var radio = activeCard.querySelector('.activity-route-radio');
                    if (radio) getRouteUnitPrice(radio, mode);
                }
            }

            form.querySelectorAll('.js-activity-route-card').forEach(function (card) {
                var radio = card.querySelector('.activity-route-radio');
                if (!radio) return;
                var cardMode = card.getAttribute('data-service-mode') || radio.getAttribute('data-service-mode') || mode;
                if (cardMode !== mode && cfg.offersBoth) return;
                var price = getRouteUnitPrice(radio, mode);
                var priceEl = card.querySelector('[data-role="route-card-price"]');
                if (priceEl) applyPriceEl(priceEl, price);
            });

            if (fromPriceEl) {
                applyPriceEl(fromPriceEl, cfg.basePrice);
            }
            toggleVehiclesPanel();
        }

        function escapeAttr(str) {
            return String(str || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
        }

        function escapeHtml(str) {
            return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        }

        function spotImageUrl(path) {
            if (!path) return cfg.fallbackSpotImage || '';
            if (/^https?:\/\//i.test(path)) return path;
            var base = cfg.assetBase || '/';
            return base + String(path).replace(/^\//, '');
        }

        function renderSpotAddonsPanel(card) {
            var panel = document.getElementById('activity-spot-addons-panel');
            var grid = document.getElementById('activity-spot-addons-grid');
            var routeLabel = document.getElementById('activity-spot-panel-route');
            if (!panel || !grid) return;

            var spots = [];
            var radio = card ? card.querySelector('.activity-route-radio') : null;
            if (radio) {
                try { spots = JSON.parse(radio.getAttribute('data-spots') || '[]'); } catch (e) { spots = []; }
            }

            if (!spots.length) {
                panel.classList.remove('is-open');
                panel.style.display = 'none';
                grid.innerHTML = '';
                if (routeLabel) routeLabel.textContent = '—';
                return;
            }

            if (routeLabel) routeLabel.textContent = getRouteTitle(card);
            grid.innerHTML = '';

            spots.forEach(function (spot) {
                var name = spot.name || 'Spot';
                var price = parseFloat(spot.price) || 0;
                var childPrice = (spot.child_price !== undefined && spot.child_price !== null && spot.child_price !== '')
                    ? (parseFloat(spot.child_price) || 0)
                    : price;
                var img = spotImageUrl(spot.image);
                var tile = document.createElement('label');
                tile.className = 'activity-spot-tile';
                tile.setAttribute('role', 'button');
                tile.setAttribute('tabindex', '0');
                tile.innerHTML =
                    '<input type="checkbox" class="spot-addon-cb d-none" value="' + escapeAttr(name) + '" data-price="' + price + '" data-child-price="' + childPrice + '">' +
                    '<div class="activity-spot-tile__check"><i class="bi bi-check-lg"></i></div>' +
                    '<div class="activity-spot-tile__img-wrap">' +
                    '<img src="' + escapeAttr(img) + '" alt="' + escapeAttr(name) + '" class="activity-spot-tile__img" loading="lazy">' +
                    '</div>' +
                    '<div class="activity-spot-tile__body">' +
                    '<strong class="activity-spot-tile__name">' + escapeHtml(name) + '</strong>' +
                    '<span class="activity-spot-tile__price hk-price small fw-semibold text-primary"></span>' +
                    '</div>';

                var priceEl = tile.querySelector('.activity-spot-tile__price');
                if (priceEl && (price > 0 || childPrice > 0)) {
                    if (childPrice !== price) {
                        priceEl.classList.remove('hk-price');
                        priceEl.innerHTML =
                            '<span class="d-block">Adult +' + formatMoney(price) + '</span>' +
                            '<span class="d-block text-muted fw-normal" style="font-size:0.85em;">Child +' + formatMoney(childPrice) + '</span>';
                    } else {
                        applyPriceEl(priceEl, price);
                        var orig = priceEl.getAttribute('data-hk-original-display') || '';
                        if (orig && orig.charAt(0) !== '+') {
                            priceEl.setAttribute('data-hk-original-display', '+' + orig);
                        }
                        var spotTxt = priceEl.textContent || formatMoney(price);
                        if (spotTxt.charAt(0) !== '+') {
                            priceEl.textContent = '+' + spotTxt;
                        }
                    }
                }

                tile.addEventListener('click', function (e) {
                    e.preventDefault();
                    var cb = tile.querySelector('.spot-addon-cb');
                    cb.checked = !cb.checked;
                    tile.classList.toggle('is-selected', cb.checked);
                    updatePricing();
                });

                tile.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        tile.click();
                    }
                });

                grid.appendChild(tile);
            });

            panel.style.display = '';
            requestAnimationFrame(function () {
                panel.classList.add('is-open');
            });

            if (window.hkCurrency && window.hkCurrency.refresh) {
                window.hkCurrency.refresh();
            }
        }

        function collectSpotAddons() {
            var addons = 0;
            var selected = [];

            var activeCard = getSelectedRouteCard();
            if (activeCard) {
                activeCard.querySelectorAll('.spot-addon-cb-inline:checked').forEach(function (cb) {
                    addons += parseFloat(cb.dataset.price || cb.getAttribute('data-price')) || 0;
                    selected.push(cb.value);
                });
                if (selected.length > 0) {
                    return { addons: addons, selected: selected };
                }
            }

            var grid = document.getElementById('activity-spot-addons-grid');
            if (!grid) return { addons: addons, selected: selected };

            grid.querySelectorAll('.spot-addon-cb:checked').forEach(function (cb) {
                addons += parseFloat(cb.dataset.price || cb.getAttribute('data-price')) || 0;
                selected.push(cb.value);
            });
            return { addons: addons, selected: selected };
        }

        function syncQuoteFormFields() {
            if (!isTicketOnly()) {
                syncServiceMode();
            }
            var radio = getSelectedRouteInput();
            if (radio && routeIndexInput) {
                routeIndexInput.value = radio.value || '0';
            }
            var spotData = collectSpotAddons();
            if (spotsJsonInput) {
                spotsJsonInput.value = JSON.stringify(isTicketOnly() ? [] : spotData.selected);
            }
        }

        function ensurePricingFresh() {
            return new Promise(function (resolve) {
                if (!cfg.packageId) {
                    resolve(null);
                    return;
                }
                syncQuoteFormFields();
                var radio = getSelectedRouteInput();
                var card = radio ? radio.closest('.js-activity-route-card') : getSelectedRouteCard();
                fetchActivityQuote(function (quote) {
                    applyQuoteToSidebar(quote, card);
                    resolve(quote);
                });
            });
        }

        function updatePricing() {
            if (pricingUpdateLock) return;
            pricingUpdateLock = true;

            ensurePricingFresh().finally(function () {
                pricingUpdateLock = false;
            });
        }

        function selectRouteCard(card, skipModeSync) {
            if (!card) return;
            if (!skipModeSync) {
                ensureServiceModeMatchesCard(card);
            }
            var panel = card.closest('.activity-routes-panel');
            form.querySelectorAll('.js-activity-route-card').forEach(function (c) {
                c.classList.remove('is-selected');
                if (c !== card) c.classList.add('is-collapsed');
            });
            card.classList.add('is-selected');
            card.classList.remove('is-collapsed');
            var radio = card.querySelector('.activity-route-radio');
            if (radio) {
                form.querySelectorAll('.activity-route-radio').forEach(function (r) {
                    r.checked = false;
                });
                radio.checked = true;
                selectedRouteRadioEl = radio;
                getRouteUnitPrice(radio, getServiceMode());
            }
            renderSpotAddonsPanel(card);
            filterActivityVehiclesForRoute();
            updateVehicleCardPricesForRadio(radio);

            // Auto-suggest the cheapest fleet (in pvt mode) unless the user already picked vehicles
            if (getServiceMode() === 'pvt') {
                var step2 = card.querySelector('.route-step-2');
                var vehicleTiles = step2 ? step2.querySelectorAll('.js-activity-vehicle-card-inline') : [];
                var hasSelection = step2 && step2.querySelector('.js-activity-vehicle-card-inline.is-selected');
                if (vehicleTiles.length > 0 && !(hasSelection && card.dataset.vehicleAuto === '0')) {
                    suggestCheapestFleet(card);
                } else if (hasSelection) {
                    syncActivityVehicleSelectionToForm(card);
                    updateFleetSummaryUI(card);
                    updateSummaryVehicleFleet(card);
                }
            }

            toggleVehiclesPanel();
            updatePricing();
        }

        function bindAccordionToggles() {
            form.querySelectorAll('.js-gyg-toggle').forEach(function (header) {
                header.addEventListener('click', function () {
                    var card = header.closest('.js-activity-route-card');
                    if (!card) return;
                    var wasCollapsed = card.classList.contains('is-collapsed');
                    form.querySelectorAll('.js-activity-route-card').forEach(function (c) {
                        c.classList.add('is-collapsed');
                    });
                    if (wasCollapsed) {
                        card.classList.remove('is-collapsed');
                        selectRouteCard(card);
                    }
                });
            });
        }

        function bindInlineRouteSteps() {
            // Select button on route card
            form.querySelectorAll('.js-activity-select-route').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    var card = btn.closest('.js-activity-route-card');
                    if (!card) return;
                    
                    // Show card as selected and activate route first
                    selectRouteCard(card);

                    // Check for step 2 (vehicles) or step 3 (addons)
                    var step2 = card.querySelector('.route-step-2');
                    var step3 = card.querySelector('.route-step-3');

                    if (step2) {
                        card.querySelector('.route-step-1').classList.add('d-none');
                        step2.classList.remove('d-none');
                        updateVehicleTilesQtyHints();
                        autoSelectActivityVehicle();
                    } else if (step3) {
                        card.querySelector('.route-step-1').classList.add('d-none');
                        step3.classList.remove('d-none');
                    } else {
                        completeRouteAndGoToCart(card, btn);
                    }
                });
            });

            // Back to Step 1 from Step 2
            form.querySelectorAll('.js-route-back-to-step-1').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    var card = btn.closest('.js-activity-route-card');
                    if (!card) return;

                    card.querySelector('.route-step-2')?.classList.add('d-none');
                    card.querySelector('.route-step-1').classList.remove('d-none');
                });
            });

            // Back from Step 3 (to Step 2 if PVT and Step 2 exists, otherwise to Step 1)
            form.querySelectorAll('.js-route-back-to-prev-step').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    var card = btn.closest('.js-activity-route-card');
                    if (!card) return;

                    var step2 = card.querySelector('.route-step-2');
                    card.querySelector('.route-step-3')?.classList.add('d-none');
                    if (step2) {
                        step2.classList.remove('d-none');
                    } else {
                        card.querySelector('.route-step-1').classList.remove('d-none');
                    }
                });
            });

            // Fleet quantity controls (delegated)
            form.addEventListener('click', function (e) {
                var plusBtn = e.target.closest('.js-fleet-qty-plus');
                var minusBtn = e.target.closest('.js-fleet-qty-minus');
                if (!plusBtn && !minusBtn) return;
                e.preventDefault();
                var card = (plusBtn || minusBtn).closest('.js-activity-route-card');
                if (!card) return;
                var vehicleId = (plusBtn || minusBtn).getAttribute('data-vehicle-id');
                var tile = card.querySelector('.js-activity-vehicle-card-inline[data-vehicle-id="' + vehicleId + '"]');
                if (!tile) return;
                // User adjusted quantities manually — stop auto-updating this card.
                card.dataset.vehicleAuto = '0';
                var current = parseInt(tile.getAttribute('data-vehicle-qty'), 10) || 1;
                if (plusBtn) {
                    setFleetVehicleQty(card, vehicleId, current + 1);
                } else if (current > 1) {
                    setFleetVehicleQty(card, vehicleId, current - 1);
                }
            });

            // Vehicle continue buttons
            form.querySelectorAll('.js-activity-route-card').forEach(function (card) {
                var contBtn = card.querySelector('.js-activity-vehicle-continue');
                if (contBtn) {
                    contBtn.addEventListener('click', function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        if (!validateActivityVehicle(card)) {
                            return;
                        }
                        var step3 = card.querySelector('.route-step-3');
                        if (step3) {
                            card.querySelector('.route-step-2').classList.add('d-none');
                            step3.classList.remove('d-none');
                            updatePricing();
                        } else {
                            completeRouteAndGoToCart(card, contBtn);
                        }
                    });
                }

                var spotsContBtn = card.querySelector('.js-activity-spots-continue');
                if (spotsContBtn) {
                    spotsContBtn.addEventListener('click', function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        if (!validateActivityVehicle(card)) {
                            return;
                        }
                        completeRouteAndGoToCart(card, spotsContBtn);
                    });
                }
            });

            // Vehicle Selection inside card — multi-select toggle
            form.querySelectorAll('.js-activity-vehicle-card-inline').forEach(function (tile) {
                tile.addEventListener('click', function (e) {
                    e.preventDefault();
                    var card = tile.closest('.js-activity-route-card');
                    if (!card) return;

                    var isSelected = tile.classList.contains('is-selected');
                    if (isSelected) {
                        tile.classList.remove('is-selected');
                        tile.setAttribute('aria-pressed', 'false');
                        tile.removeAttribute('data-vehicle-qty');
                    } else {
                        tile.classList.add('is-selected');
                        tile.setAttribute('aria-pressed', 'true');
                        tile.setAttribute('data-vehicle-qty', '1');
                    }

                    // User overrode the auto suggestion — stop auto-updating this card.
                    card.dataset.vehicleAuto = '0';

                    syncActivityVehicleSelectionToForm(card);
                    updateFleetSummaryUI(card);
                    updateSummaryVehicleFleet(card);
                    updateVehicleCardPrices();
                    updatePricing();
                });
            });

            // Add-on Spot selection inside card
            form.querySelectorAll('.js-activity-spot-tile-inline').forEach(function (tile) {
                var cb = tile.querySelector('.spot-addon-cb-inline');
                if (!cb) return;

                cb.addEventListener('change', function () {
                    // Toggle selected styling
                    tile.classList.toggle('is-selected', cb.checked);
                    tile.setAttribute('aria-pressed', cb.checked ? 'true' : 'false');

                    // Gather all checked spots in the active route card
                    var activeCard = getSelectedRouteCard();
                    if (activeCard) {
                        var checkedSpots = [];
                        activeCard.querySelectorAll('.spot-addon-cb-inline:checked').forEach(function (checkedCb) {
                            checkedSpots.push(checkedCb.value);
                        });
                        var input = document.getElementById('activity_spots_json');
                        if (input) {
                            input.value = JSON.stringify(checkedSpots);
                        }
                    }

                    updatePricing();
                });
            });
        }

        function bindServiceMode() {
            // Service mode is selected via the unified activity option row (SIC / PVT / Ticket).
        }

        function bindBookingForOther() {
            var cb = form.querySelector('#package-booking-for-other');
            if (!cb) return;
            cb.addEventListener('change', function () {
                var show = cb.checked;
                form.querySelector('.package-contact-fields')?.classList.toggle('d-none', !show);
                form.querySelector('.package-contact-self')?.classList.toggle('d-none', show);
                form.querySelectorAll('.package-contact-input').forEach(function (inp) {
                    if (show) inp.setAttribute('required', 'required');
                    else inp.removeAttribute('required');
                });
            });
        }

        function getDisplayCurrency() {
            if (window.hkCurrency && window.hkCurrency.getActive) {
                return window.hkCurrency.getActive();
            }
            return cfg.currencyCode || 'INR';
        }

        function syncDisplayCurrencyField() {
            var field = form.querySelector('[name="display_currency_code"]');
            if (field) {
                field.value = getDisplayCurrency();
            }
        }

        function addPackageToCart(triggerBtn, redirectAfter, routeCard) {
            updatePassengerDropdownLabel();
            if (!isTicketOnly()) syncServiceMode();
            if (document.getElementById('activity-option-pick') || cfg.offersTicketOnly) syncBookingType();

            if (travelDateInput && !travelDateInput.value) {
                window.showGygToast('Please select a travel date.', 'warning');
                travelDateInput.focus();
                return;
            }

            if (travelDateInput && travelDateInput.value && cfg.weekdayOff && cfg.weekdayOff.length > 0) {
                var parts = travelDateInput.value.split('-');
                var picked = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
                if (cfg.weekdayOff.indexOf(picked.getDay()) !== -1) {
                    window.showGygToast('This activity is not available on the selected day.', 'warning');
                    travelDateInput.value = '';
                    travelDateInput.focus();
                    return;
                }
            }

            if (routeCard) {
                selectRouteCard(routeCard, true);
            }
            syncQuoteFormFields();

            if (!validateActivityVehicle(routeCard || getSelectedRouteCard())) return;

            var cartBtn = document.getElementById('btn-package-add-to-cart');
            var continueBtn = document.getElementById('btn-package-continue');
            triggerBtn = triggerBtn || continueBtn || cartBtn;
            if (!triggerBtn) return;

            triggerBtn.disabled = true;
            if (cartBtn && cartBtn !== triggerBtn) cartBtn.disabled = true;
            if (continueBtn && continueBtn !== triggerBtn) continueBtn.disabled = true;

            ensurePricingFresh().then(function () {
                syncDisplayCurrencyField();
                var formData = new FormData(form);
                formData.append('type', 'package');
                return fetch(form.getAttribute('data-cart-url'), {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        triggerBtn.disabled = false;
                        if (cartBtn) cartBtn.disabled = false;
                        if (continueBtn) continueBtn.disabled = false;
                        if (data.success) {
                            var badge = document.querySelector('.cart-count-badge');
                            if (badge) { badge.textContent = data.cart_count; badge.classList.remove('d-none'); }
                            if (redirectAfter) {
                                window.showGygToast(data.message || 'Added to cart! Redirecting...', 'success');
                                setTimeout(function () { window.location.href = '/cart'; }, 600);
                            } else {
                                window.showGygToast(data.message || 'Added to cart successfully.', 'success');
                            }
                        } else {
                            window.showGygToast(data.message || 'Could not add to cart.', 'error');
                        }
                    });
            }).catch(function () {
                triggerBtn.disabled = false;
                if (cartBtn) cartBtn.disabled = false;
                if (continueBtn) continueBtn.disabled = false;
                window.showGygToast('Error connecting to server. Please try again.', 'error');
            });
        }

        function bindCart() {
            var cartBtn = document.getElementById('btn-package-add-to-cart');
            var continueBtn = document.getElementById('btn-package-continue');

            if (cartBtn) {
                cartBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    addPackageToCart(cartBtn, false);
                });
            }
            if (continueBtn) {
                continueBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    addPackageToCart(continueBtn, true);
                });
            }
        }

        // Package fallback (non-transfer layout)
        function bindSimplePackageForm() {
            var onlineUi = form.querySelectorAll('.package-online-booking-ui');
            var whatsappUi = form.querySelector('.package-whatsapp-group-ui');
            var whatsappCta = form.querySelector('#package-whatsapp-cta');
            var maxOnline = parseInt(cfg.maxOnlinePersons, 10) || 9;
            var personPricing = cfg.personPricing || {};

            function baseSubtotalForPax(adults, children, infants) {
                var persons = adults + children + infants;
                var key = String(persons);
                var rates = personPricing[key];
                if (rates && typeof rates === 'object') {
                    /* Values are group totals (not per-person). 2 adults @ 2184 → total 2184 */
                    var weighted = (adults * (parseFloat(rates.adult) || 0)) +
                                   (children * (parseFloat(rates.child) || 0)) +
                                   (infants * (parseFloat(rates.infant) || 0));
                    return persons > 0 ? weighted / persons : weighted;
                }
                if (personPricing && personPricing[key] != null && personPricing[key] !== '') {
                    var flat = parseFloat(personPricing[key]);
                    if (!isNaN(flat)) return flat;
                }
                return null;
            }

            function unitPriceForPersons(persons) {
                var adults   = parseInt((form.querySelector('#pkg-adults-input') || {}).value, 10) || 1;
                var children = parseInt((form.querySelector('#pkg-children-input') || {}).value, 10) || 0;
                var infants  = parseInt((form.querySelector('#pkg-infants-input') || {}).value, 10) || 0;
                var raw = baseSubtotalForPax(adults, children, infants);
                if (raw === null) return cfg.basePrice;
                return persons > 0 ? raw / persons : raw;
            }

            function applyPackageTaxes(subtotal) {
                var taxes = cfg.taxes || [];
                var breakdown = [];
                var taxAmount = 0;
                taxes.forEach(function (t) {
                    var pct = parseFloat(t.percentage) || 0;
                    var amt = Math.round(subtotal * pct / 100 * 100) / 100;
                    taxAmount += amt;
                    breakdown.push({ name: t.name || 'Tax', percentage: pct, amount: amt });
                });
                return {
                    taxAmount: Math.round(taxAmount * 100) / 100,
                    breakdown: breakdown,
                    total: Math.round((subtotal + taxAmount) * 100) / 100
                };
            }

            function renderPackagePriceLines(adults, children, infants, rates, subtotal) {
                var box = document.getElementById('pkg-summary-price-lines');
                if (!box) return;
                box.innerHTML = '';
                function addRow(label, amount) {
                    var row = document.createElement('div');
                    row.className = 'd-flex justify-content-between';
                    var labelEl = document.createElement('span');
                    labelEl.className = 'text-muted';
                    labelEl.textContent = label;
                    var priceEl = document.createElement('span');
                    priceEl.className = 'text-dark hk-price';
                    row.appendChild(labelEl);
                    row.appendChild(priceEl);
                    box.appendChild(row);
                    applyPriceEl(priceEl, amount);
                }
                if (rates) {
                    if (children === 0 && infants === 0 && adults > 0) {
                        addRow('Adults (' + adults + ')', subtotal);
                    } else if (adults === 0 && infants === 0 && children > 0) {
                        addRow('Children (' + children + ')', subtotal);
                    } else if (adults === 0 && children === 0 && infants > 0) {
                        addRow('Infants (' + infants + ')', subtotal);
                    } else {
                        var persons = adults + children + infants;
                        if (adults > 0) addRow('Adults (' + adults + ')', (adults / persons) * (parseFloat(rates.adult) || 0));
                        if (children > 0) addRow('Children (' + children + ')', (children / persons) * (parseFloat(rates.child) || 0));
                        if (infants > 0) addRow('Infants (' + infants + ')', (infants / persons) * (parseFloat(rates.infant) || 0));
                    }
                } else {
                    var persons = adults + children + infants;
                    addRow('Per person', persons > 0 ? subtotal / persons : subtotal);
                }
            }

            function renderPackageTaxLines(subtotal, taxResult) {
                var subtotalRow = document.getElementById('pkg-summary-subtotal-row');
                var subtotalEl  = document.getElementById('pkg-summary-subtotal');
                var container   = document.getElementById('pkg-summary-tax-lines');
                if (!container) return;
                container.innerHTML = '';
                if (!taxResult.breakdown.length) {
                    if (subtotalRow) subtotalRow.classList.add('d-none');
                    return;
                }
                if (subtotalRow) subtotalRow.classList.remove('d-none');
                if (subtotalEl) applyPriceEl(subtotalEl, subtotal);
                taxResult.breakdown.forEach(function (line) {
                    var row = document.createElement('div');
                    row.className = 'd-flex justify-content-between';
                    var label = document.createElement('span');
                    label.className = 'text-muted';
                    label.textContent = line.name + ' (' + line.percentage + '%)';
                    var priceEl = document.createElement('span');
                    priceEl.className = 'text-dark hk-price';
                    row.appendChild(label);
                    row.appendChild(priceEl);
                    container.appendChild(row);
                    applyPriceEl(priceEl, line.amount);
                });
            }

            function updateWhatsappLink(persons) {
                if (!whatsappCta || !cfg.whatsappUrl) return;
                try {
                    var url = new URL(cfg.whatsappUrl);
                    var msg = 'Hi, I want to book "' + (cfg.packageTitle || 'this package') + '" for ' + persons + ' persons. Please share a custom quote.';
                    url.searchParams.set('text', msg);
                    whatsappCta.href = url.toString();
                } catch (e) { /* keep default */ }
            }

            function toggleGroupBooking(persons) {
                var needsWhatsapp = persons > maxOnline;
                onlineUi.forEach(function (el) { el.classList.toggle('d-none', needsWhatsapp); });
                if (whatsappUi) whatsappUi.classList.toggle('d-none', !needsWhatsapp);
                /* support both old hk-btn-confirm and new gyg-btn-continue */
                var submitBtn = form.querySelector('.gyg-btn-continue, .hk-btn-confirm');
                var cartBtn   = form.querySelector('#btn-package-add-to-cart');
                if (submitBtn) submitBtn.disabled = needsWhatsapp;
                if (cartBtn)   cartBtn.disabled   = needsWhatsapp;
                if (needsWhatsapp) updateWhatsappLink(persons);
            }

            /* expose so the inline passenger-dropdown script can call it */
            window.__pkgToggleGroup = toggleGroupBooking;

            function getPersons() {
                /* new gyg-style hidden inputs */
                var adults   = parseInt((form.querySelector('#pkg-adults-input') || {}).value, 10);
                var children = parseInt((form.querySelector('#pkg-children-input') || {}).value, 10);
                var infants  = parseInt((form.querySelector('#pkg-infants-input') || {}).value, 10);
                if (!isNaN(adults)) {
                    return (adults || 1) + (children || 0) + (infants || 0);
                }
                /* legacy select fallbacks */
                var aS = form.querySelector('.package-adults-select');
                var cS = form.querySelector('.package-children-select');
                var iS = form.querySelector('.package-infants-select');
                return (parseInt(aS ? aS.value : 1, 10) || 1) +
                       (parseInt(cS ? cS.value : 0, 10) || 0) +
                       (parseInt(iS ? iS.value : 0, 10) || 0);
            }

            function fmtAmt(n) {
                return Math.round(n).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 });
            }

            function updatePersons() {
                var persons = getPersons();
                if (personsInput) personsInput.value = persons;
                var adults   = parseInt((form.querySelector('#pkg-adults-input') || {}).value, 10) || 1;
                var children = parseInt((form.querySelector('#pkg-children-input') || {}).value, 10) || 0;
                var infants  = parseInt((form.querySelector('#pkg-infants-input') || {}).value, 10) || 0;

                var raw = baseSubtotalForPax(adults, children, infants);
                var rates = personPricing[String(persons)];
                rates = (rates && typeof rates === 'object') ? rates : null;
                var subtotal = raw === null
                    ? (cfg.basePrice * persons)
                    : Math.round(raw * 100) / 100;
                var unit = persons > 0 ? subtotal / persons : subtotal;
                var taxResult = applyPackageTaxes(subtotal);

                if (unitPriceEl) applyPriceEl(unitPriceEl, unit);
                var summaryTotal = document.getElementById('pkg-summary-total');
                if (summaryTotal) applyPriceEl(summaryTotal, taxResult.total);
                renderPackagePriceLines(adults, children, infants, rates, subtotal);
                renderPackageTaxLines(subtotal, taxResult);
                toggleGroupBooking(persons);
                if (window.hkCurrency && window.hkCurrency.refresh) {
                    window.hkCurrency.refresh();
                }
            }

            /* expose for external callers */
            window.__pkgUpdatePersons = updatePersons;

            /* legacy selects (no-op if not present) */
            ['package-adults-select','package-children-select','package-infants-select'].forEach(function (cls) {
                var el = form.querySelector('.' + cls);
                if (el) el.addEventListener('change', updatePersons);
            });
            updatePersons();
        }

        if (isTransferLayout) {
            bindPassengerDropdown();
            bindAccordionToggles();
            bindInlineRouteSteps();
            bindServiceMode();
            bindBookingForOther();
            bindActivityVehicles();
            if (document.getElementById('activity-option-pick')) bindActivityOption();
            else if (cfg.offersTicketOnly) bindBookingType();
            syncServiceMode();
            lastSyncedServiceMode = getServiceMode();
            if (!isTicketOnly()) {
                switchRoutesPanel();
                if (!cfg.offersBoth) {
                    var initialCard = getSelectedRouteCard() || form.querySelector('.js-activity-route-card');
                    if (initialCard) selectRouteCard(initialCard);
                } else {
                    closeVehiclesPanel();
                }
            }
            if (travelDateInput) {
                travelDateInput.addEventListener('change', updatePricing);
                travelDateInput.addEventListener('input', updatePricing);

                var offDays = cfg.weekdayOff || [];
                if (offDays.length > 0) {
                    var dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                    var offDayNames = offDays.map(function (d) { return dayNames[d]; }).join(', ');

                    travelDateInput.addEventListener('change', function () {
                        if (!travelDateInput.value) return;
                        var parts = travelDateInput.value.split('-');
                        var picked = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
                        var dow = picked.getDay();
                        if (offDays.indexOf(dow) !== -1) {
                            window.showGygToast('This activity is not available on ' + dayNames[dow] + '. Off days: ' + offDayNames + '.', 'warning');
                            travelDateInput.value = '';
                        }
                    });
                }
            }
            updatePricing();
            toggleVehiclesPanel();
        } else {
            bindSimplePackageForm();
        }

        bindCart();
        form.querySelectorAll('.js-billing-state').forEach(function (select) {
            select.addEventListener('change', updatePricing);
        });
        form.addEventListener('submit', function (e) {
            syncDisplayCurrencyField();
            if (document.getElementById('activity-option-pick') || cfg.offersTicketOnly) syncBookingType();
            if (isTransferLayout) {
                updatePassengerDropdownLabel();
                updatePricing();
                if (!validateActivityVehicle()) {
                    e.preventDefault();
                }
            }
        });
    });
})();
