(function () {
    'use strict';

    const cfg = window.ACTIVITY_FORM || {
        currencyMap: {},
        mediaAssetBase: '/',
        existingSicRoutes: [],
        existingPvtRoutes: [],
        existingInclusions: [],
        existingExclusions: [],
        activityVehicles: [],
        transferVehiclesUrl: '',
    };
    let sicRouteCount = 0;
    let pvtRouteCount = 0;
    let spotImageCount = 0;
    let galleryCount = cfg.galleryCounter || 0;

    function spotImagePreviewUrl(path) {
        if (!path) return '';
        if (/^https?:\/\//i.test(path)) return path;
        const base = cfg.mediaAssetBase || window.mediaAssetBase || '/';
        return base + String(path).replace(/^\//, '');
    }

    function updateSpotImagePreview(inputEl, previewId) {
        const preview = document.getElementById(previewId);
        if (!preview || !inputEl) return;
        const path = inputEl.value.trim();
        if (path) {
            preview.src = spotImagePreviewUrl(path);
            preview.classList.remove('d-none');
        } else {
            preview.src = '';
            preview.classList.add('d-none');
        }
    }

    function galleryPreviewUrl(path) {
        return spotImagePreviewUrl(path);
    }

    function updateGalleryPreview(inputEl, previewId) {
        const preview = document.getElementById(previewId);
        if (!preview || !inputEl) return;
        const path = inputEl.value.trim();
        if (path) {
            preview.src = galleryPreviewUrl(path);
            preview.classList.remove('d-none');
        } else {
            preview.src = '';
            preview.classList.add('d-none');
        }
    }

    function removeGalleryRow(id) {
        document.getElementById('gallery_row_' + id)?.remove();
    }

    function addGalleryRow(value) {
        galleryCount++;
        const inputId = 'gallery_input_' + galleryCount;
        const previewId = 'gallery_preview_' + galleryCount;
        const rowId = 'gallery_row_' + galleryCount;
        const safeValue = (value || '').replace(/"/g, '&quot;');
        const previewUrl = galleryPreviewUrl(value || '');
        const previewHidden = previewUrl ? '' : 'd-none';

        const row = document.createElement('div');
        row.className = 'gallery-row-item mb-3';
        row.id = rowId;
        row.innerHTML =
            '<div class="input-group mb-2">' +
            '<input type="text" class="form-control gallery-item" id="' + inputId + '" value="' + safeValue + '" placeholder="assets/img/gallery/photo.jpg">' +
            '<button type="button" class="btn btn-secondary btn-sm" onclick="openMediaPicker(\'' + inputId + '\', \'' + previewId + '\')">Browse</button>' +
            '<button type="button" class="btn btn-danger btn-sm" data-remove-gallery="' + galleryCount + '"><i class="bi bi-trash"></i></button>' +
            '</div>' +
            '<img id="' + previewId + '" src="' + previewUrl + '" class="img-thumbnail ' + previewHidden + '" style="max-height: 80px;">';

        const input = row.querySelector('.gallery-item');
        input.addEventListener('input', function () {
            updateGalleryPreview(input, previewId);
        });

        document.getElementById('galleryContainer').appendChild(row);
    }

    window.removeActivityGalleryRow = removeGalleryRow;

    function getCurrencySymbol() {
        const sel = document.getElementById('trading_country_id');
        if (!sel || !sel.value) return 'Rs.';
        const opt = sel.options[sel.selectedIndex];
        return opt.getAttribute('data-symbol') || cfg.currencyMap[sel.value] || 'Rs.';
    }

    function isSicEnabled() {
        return document.getElementById('offer_sic_cb')?.checked || false;
    }

    function isPvtEnabled() {
        return document.getElementById('offer_pvt_cb')?.checked || false;
    }

    function getMode() {
        const sic = isSicEnabled();
        const pvt = isPvtEnabled();
        if (sic && pvt) return 'both';
        if (pvt) return 'pvt';
        return 'sic';
    }

    function calcSale(base, comm, disc) {
        return (parseFloat(base) || 0) + (parseFloat(comm) || 0) - (parseFloat(disc) || 0);
    }

    function updateCurrencyLabels() {
        const sym = getCurrencySymbol();
        ['sym_adult_base', 'sym_child_base', 'sym_comm', 'sym_disc'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) el.textContent = sym;
        });
        const symTicket = document.getElementById('sym_ticket');
        if (symTicket) symTicket.textContent = sym;
        document.querySelectorAll('.route-currency-tag').forEach(function (el) {
            el.textContent = sym;
        });
    }

    function updateSicPrice() {
        const comm = document.getElementById('admin_commission')?.value;
        const disc = document.getElementById('discount')?.value;
        const adultSale = calcSale(document.getElementById('adult_base_price')?.value, comm, disc);
        const childBase = document.getElementById('children_base_price')?.value;
        const childSale = calcSale(
            childBase !== '' && childBase != null ? childBase : document.getElementById('adult_base_price')?.value,
            comm,
            disc
        );
        const sym = getCurrencySymbol();
        const adultEl = document.getElementById('sic_adult_sale_price');
        const childEl = document.getElementById('sic_child_sale_price');
        if (adultEl) adultEl.textContent = sym + ' ' + adultSale.toFixed(2);
        if (childEl) childEl.textContent = sym + ' ' + childSale.toFixed(2);

        const baseHidden = document.getElementById('base_price');
        const adultBase = document.getElementById('adult_base_price')?.value;
        if (baseHidden && adultBase !== undefined) {
            baseHidden.value = parseFloat(adultBase) || 0;
        }
    }

    function updateRouteSale(card) {
        if (!card) return;
        const comm = card.querySelector('.route-comm')?.value;
        const disc = card.querySelector('.route-disc')?.value;
        const adultSale = calcSale(card.querySelector('.route-adult-base')?.value, comm, disc);
        const childBase = card.querySelector('.route-child-base')?.value;
        const adultBaseVal = card.querySelector('.route-adult-base')?.value;
        const childSale = calcSale(childBase !== '' && childBase != null ? childBase : adultBaseVal, comm, disc);
        const sym = getCurrencySymbol();
        const saleEl = card.querySelector('.route-sale-value');
        const childSaleEl = card.querySelector('.route-child-sale-value');
        if (saleEl) saleEl.textContent = sym + ' ' + adultSale.toFixed(2);
        if (childSaleEl) childSaleEl.textContent = sym + ' ' + childSale.toFixed(2);
    }

    function updateAllRouteSales() {
        document.querySelectorAll('.route-card').forEach(updateRouteSale);
    }

    function hasSicRoutes() {
        const container = document.getElementById('sicRoutesContainer');
        return !!(container && container.querySelector('.route-card'));
    }

    function syncSicPricingPanels() {
        const sic = isSicEnabled();
        const flatPanel = document.getElementById('sic_pricing_panel');
        if (!flatPanel) return;
        flatPanel.style.display = sic && !hasSicRoutes() ? '' : 'none';
    }

    function syncPackagePricingFromFirstSicRoute() {
        const first = document.querySelector('#sicRoutesContainer .route-card');
        if (!first) return;

        const adult = first.querySelector('.route-adult-base')?.value;
        const child = first.querySelector('.route-child-base')?.value;
        const comm = first.querySelector('.route-comm')?.value;
        const disc = first.querySelector('.route-disc')?.value;

        const adultEl = document.getElementById('adult_base_price');
        const childEl = document.getElementById('children_base_price');
        const commEl = document.getElementById('admin_commission');
        const discEl = document.getElementById('discount');

        if (adultEl && adult !== undefined) adultEl.value = adult;
        if (childEl && child !== undefined) childEl.value = child;
        if (commEl && comm !== undefined) commEl.value = comm || 0;
        if (discEl && disc !== undefined) discEl.value = disc || 0;
        updateSicPrice();
    }

    function syncModes() {
        const mode = getMode();
        const sic = isSicEnabled();
        const pvt = isPvtEnabled();

        document.getElementById('activity_mode_input').value = mode;

        document.querySelectorAll('.activity-mode-card').forEach(function (card) {
            const cardMode = card.dataset.mode;
            const on = cardMode === 'sic' ? sic : pvt;
            card.classList.toggle('active', on);
        });

        document.getElementById('sic_routes_panel').style.display = sic ? '' : 'none';
        document.getElementById('pvt_routes_panel').style.display = pvt ? '' : 'none';
        syncSicPricingPanels();

        document.querySelectorAll('#pvtRoutesContainer .route-adult-base, #pvtRoutesContainer .route-comm, #pvtRoutesContainer .route-disc').forEach(function (el) {
            el.required = pvt;
        });
    }

    function toggleOfferCard(mode) {
        const cb = document.getElementById(mode === 'sic' ? 'offer_sic_cb' : 'offer_pvt_cb');
        if (!cb) return;

        const sic = isSicEnabled();
        const pvt = isPvtEnabled();
        if (!sic && !pvt) {
            cb.checked = true;
        } else {
            cb.checked = !cb.checked;
        }
        syncModes();
    }

    function bindRoutePricing(card) {
        card.querySelectorAll('.route-adult-base, .route-child-base, .route-comm, .route-disc').forEach(function (el) {
            el.addEventListener('input', function () { updateRouteSale(card); });
        });
    }

    function escapeHtml(str) {
        return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function normalizeRouteVehicles(data) {
        if (!data) return [];
        if (Array.isArray(data)) {
            if (data.length && (data[0].vehicle_id || data[0].id)) {
                return data.map(function (entry) {
                    return {
                        vehicle_id: parseInt(entry.vehicle_id || entry.id, 10),
                        price: entry.price ?? '',
                    };
                });
            }
            return data.map(function (id) {
                return { vehicle_id: parseInt(id, 10), price: '' };
            });
        }
        if (data.activity_vehicles && data.activity_vehicles.length) {
            return normalizeRouteVehicles(data.activity_vehicles);
        }
        if (data.allowed_vehicle_ids && data.allowed_vehicle_ids.length) {
            return normalizeRouteVehicles(data.allowed_vehicle_ids);
        }
        return [];
    }

    function buildRouteVehiclesHtml(routeData) {
        const routeVehicles = normalizeRouteVehicles(routeData);
        const priceById = {};
        routeVehicles.forEach(function (entry) {
            priceById[parseInt(entry.vehicle_id, 10)] = entry.price ?? '';
        });
        const selectedIds = routeVehicles.map(function (entry) { return parseInt(entry.vehicle_id, 10); });
        const vehicles = cfg.activityVehicles || [];
        const sym = getCurrencySymbol();

        if (!vehicles.length) {
            const link = cfg.transferVehiclesUrl
                ? '<a href="' + escapeHtml(cfg.transferVehiclesUrl) + '" target="_blank" rel="noopener">Transfer → Vehicles</a>'
                : 'Transfer → Vehicles';
            return (
                '<div class="route-vehicles-zone mt-3 border-top pt-3">' +
                '<div class="spots-zone-title"><i class="bi bi-car-front me-1"></i> Available vehicles</div>' +
                '<p class="text-muted small mb-0">No activity vehicles yet. Add cars in ' + link +
                ' and enable <strong>Same car available for activities too</strong>.</p></div>'
            );
        }

        const items = vehicles.map(function (v) {
            const vid = parseInt(v.id, 10);
            const checked = selectedIds.indexOf(vid) !== -1 ? ' checked' : '';
            const priceVal = priceById[vid] ?? '';
            const luxury = v.is_luxury ? ' <span class="badge bg-warning text-dark" style="font-size:9px;">Luxury</span>' : '';
            return (
                '<div class="col-12 col-lg-6">' +
                '<div class="route-vehicle-row border rounded p-3 h-100">' +
                '<label class="d-flex gap-2 align-items-start mb-2" style="cursor:pointer;">' +
                '<input type="checkbox" class="form-check-input mt-1 flex-shrink-0 route-vehicle-cb" value="' + v.id + '"' + checked + '>' +
                '<span class="small">' +
                '<strong>' + escapeHtml(v.name) + '</strong> <span class="text-muted">(' + escapeHtml(v.type_label) + ')</span>' + luxury +
                '<br><span class="text-muted">Activity capacity: ' + (v.activity_capacity || '—') + ' pax</span>' +
                '</span></label>' +
                '<label class="small fw-semibold mb-1">Activity car price <span class="currency-tag route-currency-tag">' + sym + '</span></label>' +
                '<div class="input-group input-group-sm">' +
                '<span class="input-group-text route-currency-tag">' + sym + '</span>' +
                '<input type="number" step="0.01" min="0" class="form-control route-vehicle-price" placeholder="e.g. 1500" value="' + priceVal + '"' + (checked ? '' : ' disabled') + '>' +
                '</div>' +
                '<small class="text-muted d-block mt-1">Flat price for this car on this activity route (per booking).</small>' +
                '</div></div>'
            );
        }).join('');

        return (
            '<div class="route-vehicles-zone mt-3 border-top pt-3">' +
            '<div class="spots-zone-title"><i class="bi bi-car-front me-1"></i> Available vehicles</div>' +
            '<p class="text-muted small mb-2">Select cars and set an activity-only price for each (does not affect transfer pricing).</p>' +
            '<div class="row g-2 route-vehicles-list">' + items + '</div></div>'
        );
    }

    function addSpotRow(routeId, spot) {
        spot = spot || { name: '', price: '', child_price: '', image: '' };
        spotImageCount++;
        const sym = getCurrencySymbol();
        const imgInputId = 'spot_image_' + spotImageCount;
        const imgPreviewId = 'spot_image_preview_' + spotImageCount;
        const imageVal = (spot.image || '').replace(/"/g, '&quot;');
        const previewUrl = spotImagePreviewUrl(spot.image || '');
        const previewHidden = previewUrl ? '' : 'd-none';
        const childPriceVal = (spot.child_price ?? spot.children_price ?? '');

        const block = document.createElement('div');
        block.className = 'spot-addon-block';
        block.innerHTML =
            '<div class="spot-addon-row">' +
            '<div><label class="small fw-semibold text-muted d-block mb-1">Spot name</label>' +
            '<input type="text" class="form-control form-control-sm spot-name" placeholder="e.g. Buddha Temple" value="' + (spot.name || '').replace(/"/g, '&quot;') + '"></div>' +
            '<div><label class="small fw-semibold text-muted d-block mb-1">Adult price</label>' +
            '<div class="input-group input-group-sm">' +
            '<span class="input-group-text route-currency-tag">' + sym + '</span>' +
            '<input type="number" step="0.01" class="form-control spot-price" placeholder="Adult" value="' + (spot.price ?? '') + '">' +
            '</div></div>' +
            '<div><label class="small fw-semibold text-muted d-block mb-1">Child price</label>' +
            '<div class="input-group input-group-sm">' +
            '<span class="input-group-text route-currency-tag">' + sym + '</span>' +
            '<input type="number" step="0.01" class="form-control spot-child-price" placeholder="Same as adult" value="' + childPriceVal + '">' +
            '</div></div>' +
            '<button type="button" class="btn btn-outline-danger btn-sm remove-spot" title="Remove spot"><i class="bi bi-x"></i></button>' +
            '</div>' +
            '<div class="spot-addon-image-row">' +
            '<label class="small fw-semibold text-muted d-block mb-1">Spot image</label>' +
            '<div class="d-flex align-items-start gap-2">' +
            '<div class="flex-grow-1">' +
            '<div class="input-group input-group-sm">' +
            '<input type="text" class="form-control spot-image" id="' + imgInputId + '" placeholder="Select or upload image" value="' + imageVal + '">' +
            '<button type="button" class="btn btn-secondary btn-sm" onclick="openMediaPicker(\'' + imgInputId + '\', \'' + imgPreviewId + '\')"><i class="bi bi-upload me-1"></i>Upload</button>' +
            '</div>' +
            '<div class="form-text">Square image works best on the booking page.</div>' +
            '</div>' +
            '<img id="' + imgPreviewId + '" src="' + previewUrl + '" alt="Spot preview" class="spot-image-preview ' + previewHidden + '">' +
            '</div>' +
            '</div>';

        const imageInput = block.querySelector('.spot-image');
        imageInput.addEventListener('input', function () {
            updateSpotImagePreview(imageInput, imgPreviewId);
        });

        document.querySelector('#' + routeId + ' .spots-list').appendChild(block);
    }

    function addRoute(kind, data) {
        data = data || {};
        const sym = getCurrencySymbol();
        const isPvt = kind === 'pvt';
        let id;
        let badgeLabel;

        if (isPvt) {
            pvtRouteCount++;
            id = 'pvt_route_' + pvtRouteCount;
            badgeLabel = 'PVT ROUTE #' + pvtRouteCount;
        } else {
            sicRouteCount++;
            id = 'sic_route_' + sicRouteCount;
            badgeLabel = 'SIC ROUTE #' + sicRouteCount;
        }

        const containerId = isPvt ? 'pvtRoutesContainer' : 'sicRoutesContainer';
        const card = document.createElement('div');
        card.className = 'route-card';
        card.id = id;
        card.dataset.routeKind = kind;

        let pvtPricingHtml = '';
        const adultBaseVal = data.adult_base_price ?? data.base_price ?? '';
        const childBaseVal = data.children_base_price ?? '';
        const pricingHead = isPvt
            ? '<i class="bi bi-car-front me-1"></i> PVT pricing (per person)'
            : '<i class="bi bi-people-fill me-1"></i> SIC pricing (per person)';
        pvtPricingHtml =
            '<div class="route-pvt-pricing">' +
            '<div class="route-pvt-pricing__head">' + pricingHead + '</div>' +
            '<div class="row g-2 align-items-end">' +
            '<div class="col-md-2"><label class="small fw-semibold">Adult base <span class="currency-tag route-currency-tag">' + sym + '</span></label>' +
            '<input type="number" step="0.01" class="form-control form-control-sm route-adult-base" value="' + adultBaseVal + '" ' + (isPvt ? 'required' : '') + ' placeholder="' + (isPvt ? '' : 'Optional') + '"></div>' +
            '<div class="col-md-2"><label class="small fw-semibold">Child base <span class="currency-tag route-currency-tag">' + sym + '</span></label>' +
            '<input type="number" step="0.01" class="form-control form-control-sm route-child-base" value="' + childBaseVal + '" placeholder="Same as adult"></div>' +
            '<div class="col-md-2"><label class="small fw-semibold">Commission <span class="currency-tag route-currency-tag">' + sym + '</span></label>' +
            '<input type="number" step="0.01" class="form-control form-control-sm route-comm" value="' + (data.admin_commission ?? '') + '"></div>' +
            '<div class="col-md-2"><label class="small fw-semibold">Discount <span class="currency-tag route-currency-tag">' + sym + '</span></label>' +
            '<input type="number" step="0.01" class="form-control form-control-sm route-disc" value="' + (data.discount ?? 0) + '"></div>' +
            '<div class="col-md-4"><div class="route-sale-box">' +
            '<div class="d-flex justify-content-between small"><span class="text-muted">Adult sale:</span><strong class="text-success route-sale-value">—</strong></div>' +
            '<div class="d-flex justify-content-between small mt-1"><span class="text-muted">Child sale:</span><strong class="text-success route-child-sale-value">—</strong></div>' +
            '</div></div>' +
            '</div></div>';

        card.innerHTML =
            '<span class="badge ' + (isPvt ? 'bg-warning text-dark' : 'bg-primary') + ' route-badge">' + badgeLabel + '</span>' +
            '<button type="button" class="btn btn-danger btn-sm position-absolute" style="top:12px;right:90px;" data-remove-route="' + id + '"><i class="bi bi-trash"></i></button>' +
            '<div class="row g-2 mb-2">' +
            '<div class="col-md-4"><label class="small fw-semibold">Route Title</label>' +
            '<input type="text" class="form-control form-control-sm route-title" value="' + (data.title || '') + '" placeholder="e.g. Phi Phi Island"></div>' +
            '<div class="col-md-4"><label class="small fw-semibold">From</label>' +
            '<input type="text" class="form-control form-control-sm route-from" value="' + (data.from || '') + '" placeholder="Pickup point"></div>' +
            '<div class="col-md-4"><label class="small fw-semibold">To</label>' +
            '<input type="text" class="form-control form-control-sm route-to" value="' + (data.to || '') + '" placeholder="Drop point"></div>' +
            '</div>' +
            pvtPricingHtml +
            (isPvt ? buildRouteVehiclesHtml(data) : '') +
            '<div class="spots-zone mt-3">' +
            '<div class="spots-zone-title"><i class="bi bi-geo-alt me-1"></i> Add-ONS (OPTIONAL)</div>' +
            '<p class="text-muted small mb-2 mb-0">Optional extras. Set adult and child prices (child defaults to adult if blank).</p>' +
            '<div class="spots-list mt-2"></div>' +
            '<button type="button" class="btn btn-outline-primary btn-sm mt-2 add-spot-btn" data-route="' + id + '"><i class="bi bi-plus"></i> Add Spot</button>' +
            '</div>';

        document.getElementById(containerId).appendChild(card);
        bindRoutePricing(card);
        updateRouteSale(card);
        syncSicPricingPanels();

        const spots = data.spots || [];
        if (spots.length) {
            spots.forEach(function (s) { addSpotRow(id, s); });
        }
    }

    function serializeRoutes(containerId) {
        const routes = [];
        const container = document.getElementById(containerId);
        if (!container) return routes;

        container.querySelectorAll('.route-card').forEach(function (card) {
            const title = card.querySelector('.route-title')?.value?.trim();
            const from = card.querySelector('.route-from')?.value?.trim();
            const to = card.querySelector('.route-to')?.value?.trim();
            if (!title && !from && !to) return;

            const spots = [];
            card.querySelectorAll('.spot-addon-block').forEach(function (block) {
                const name = block.querySelector('.spot-name')?.value?.trim();
                const price = parseFloat(block.querySelector('.spot-price')?.value) || 0;
                const childPriceRaw = block.querySelector('.spot-child-price')?.value;
                const image = block.querySelector('.spot-image')?.value?.trim() || '';
                if (!name) return;
                const spot = { name: name, price: price, image: image };
                if (childPriceRaw !== undefined && childPriceRaw !== null && String(childPriceRaw).trim() !== '') {
                    spot.child_price = parseFloat(childPriceRaw) || 0;
                }
                spots.push(spot);
            });

            const route = {
                title: title || (from + ' → ' + to),
                from: from || '',
                to: to || '',
                spots: spots,
            };

            const adultBase = parseFloat(card.querySelector('.route-adult-base')?.value) || 0;
            const childBase = parseFloat(card.querySelector('.route-child-base')?.value) || 0;
            const routeComm = parseFloat(card.querySelector('.route-comm')?.value) || 0;
            const routeDisc = parseFloat(card.querySelector('.route-disc')?.value) || 0;

            if (card.dataset.routeKind === 'pvt') {
                route.adult_base_price = adultBase;
                route.base_price = adultBase;
                if (childBase > 0) route.children_base_price = childBase;
                route.admin_commission = routeComm;
                route.discount = routeDisc;

                const activityVehicles = [];
                card.querySelectorAll('.route-vehicle-row').forEach(function (row) {
                    const cb = row.querySelector('.route-vehicle-cb');
                    if (!cb || !cb.checked) return;
                    const id = parseInt(cb.value, 10);
                    if (isNaN(id)) return;
                    activityVehicles.push({
                        vehicle_id: id,
                        price: parseFloat(row.querySelector('.route-vehicle-price')?.value) || 0,
                    });
                });
                route.activity_vehicles = activityVehicles;
                route.allowed_vehicle_ids = activityVehicles.map(function (v) { return v.vehicle_id; });
            }

            if (card.dataset.routeKind === 'sic') {
                if (adultBase > 0 || routeComm > 0) {
                    route.adult_base_price = adultBase;
                    route.base_price = adultBase;
                    if (childBase > 0) route.children_base_price = childBase;
                    route.admin_commission = routeComm;
                    route.discount = routeDisc;
                }
            }

            routes.push(route);
        });

        return routes;
    }

    function populateList(containerId, className, items) {
        const container = document.getElementById(containerId);
        if (!container || !items || !items.length) return;
        container.innerHTML = '';
        items.forEach(function (item) {
            const val = typeof item === 'string' ? item : (item.name || '');
            const row = document.createElement('div');
            row.className = 'list-builder-item d-flex gap-2 mb-2';
            row.innerHTML =
                '<input type="text" class="form-control ' + className + '" value="' + val.replace(/"/g, '&quot;') + '">' +
                '<button type="button" class="btn btn-danger btn-sm remove-list-item"><i class="bi bi-dash"></i></button>';
            container.appendChild(row);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('trading_country_id')?.addEventListener('change', function () {
            updateCurrencyLabels();
            updateSicPrice();
            updateAllRouteSales();
        });

        document.getElementById('offers_ticket_only')?.addEventListener('change', function () {
            var show = this.checked;
            ['ticket_price_panel', 'ticket_tax_panel'].forEach(function (id) {
                var panel = document.getElementById(id);
                if (panel) panel.style.display = show ? '' : 'none';
            });
        });

        ['adult_base_price', 'children_base_price', 'admin_commission', 'discount'].forEach(function (id) {
            document.getElementById(id)?.addEventListener('input', updateSicPrice);
        });

        document.querySelectorAll('.activity-mode-card').forEach(function (card) {
            card.addEventListener('click', function (e) {
                e.preventDefault();
                toggleOfferCard(card.dataset.mode);
            });
        });

        document.getElementById('addSicRouteBtn')?.addEventListener('click', function () {
            addRoute('sic');
        });

        document.getElementById('addPvtRouteBtn')?.addEventListener('click', function () {
            addRoute('pvt');
        });

        document.addEventListener('change', function (e) {
            if (e.target.classList.contains('route-vehicle-cb')) {
                const row = e.target.closest('.route-vehicle-row');
                const priceInp = row ? row.querySelector('.route-vehicle-price') : null;
                if (priceInp) {
                    priceInp.disabled = !e.target.checked;
                    if (!e.target.checked) priceInp.value = '';
                }
            }
        });

        document.addEventListener('click', function (e) {
            const removeRouteBtn = e.target.closest('[data-remove-route]');
            if (removeRouteBtn) {
                document.getElementById(removeRouteBtn.dataset.removeRoute)?.remove();
                syncSicPricingPanels();
            }
            if (e.target.closest('.add-spot-btn')) {
                const routeId = e.target.closest('.add-spot-btn').dataset.route;
                addSpotRow(routeId);
            }
            if (e.target.closest('.remove-spot')) {
                e.target.closest('.spot-addon-block')?.remove();
            }
            if (e.target.closest('.remove-list-item')) {
                e.target.closest('.list-builder-item')?.remove();
            }
            const removeGalleryBtn = e.target.closest('[data-remove-gallery]');
            if (removeGalleryBtn) {
                removeGalleryRow(removeGalleryBtn.getAttribute('data-remove-gallery'));
            }
        });

        document.getElementById('addGalleryImgBtn')?.addEventListener('click', function () {
            addGalleryRow('');
        });

        document.getElementById('addInclusionBtn')?.addEventListener('click', function () {
            const row = document.createElement('div');
            row.className = 'list-builder-item d-flex gap-2 mb-2';
            row.innerHTML = '<input type="text" class="form-control inclusion-item" placeholder="Inclusion"><button type="button" class="btn btn-danger btn-sm remove-list-item"><i class="bi bi-dash"></i></button>';
            document.getElementById('inclusionsContainer').appendChild(row);
        });

        document.getElementById('addExclusionBtn')?.addEventListener('click', function () {
            const row = document.createElement('div');
            row.className = 'list-builder-item d-flex gap-2 mb-2';
            row.innerHTML = '<input type="text" class="form-control exclusion-item" placeholder="Exclusion"><button type="button" class="btn btn-danger btn-sm remove-list-item"><i class="bi bi-dash"></i></button>';
            document.getElementById('exclusionsContainer').appendChild(row);
        });

        if (cfg.existingSicRoutes && cfg.existingSicRoutes.length) {
            cfg.existingSicRoutes.forEach(function (r) { addRoute('sic', r); });
        }
        if (cfg.existingPvtRoutes && cfg.existingPvtRoutes.length) {
            cfg.existingPvtRoutes.forEach(function (r) { addRoute('pvt', r); });
        }

        populateList('inclusionsContainer', 'inclusion-item', cfg.existingInclusions);
        populateList('exclusionsContainer', 'exclusion-item', cfg.existingExclusions);

        syncModes();
        syncSicPricingPanels();
        updateCurrencyLabels();
        updateSicPrice();

        document.getElementById('activityForm')?.addEventListener('submit', function () {
            syncModes();
            if (hasSicRoutes()) {
                syncPackagePricingFromFirstSicRoute();
            } else {
                updateSicPrice();
            }
            document.getElementById('sic_routes_json').value = JSON.stringify(serializeRoutes('sicRoutesContainer'));
            document.getElementById('pvt_routes_json').value = JSON.stringify(serializeRoutes('pvtRoutesContainer'));

            const inclusions = [];
            document.querySelectorAll('.inclusion-item').forEach(function (el) {
                const v = el.value.trim();
                if (v) inclusions.push(v);
            });
            document.getElementById('inclusions_json').value = JSON.stringify(inclusions);

            const exclusions = [];
            document.querySelectorAll('.exclusion-item').forEach(function (el) {
                const v = el.value.trim();
                if (v) exclusions.push(v);
            });
            document.getElementById('exclusions_json').value = JSON.stringify(exclusions);

            const gallery = [];
            document.querySelectorAll('.gallery-item').forEach(function (el) {
                const v = el.value.trim();
                if (v) gallery.push(v);
            });
            document.getElementById('gallery_json').value = JSON.stringify(gallery);
        });
    });
})();
