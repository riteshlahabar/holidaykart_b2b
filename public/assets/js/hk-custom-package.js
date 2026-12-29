/**
 * HolidayKart — enquiry → day-wise Transfers + Activities builder
 */
(function () {
  'use strict';

  var cfg = window.HK_CUSTOM_PACKAGE;
  if (!cfg || (!Array.isArray(cfg.activities) && !Array.isArray(cfg.transfers))) {
    return;
  }
  if (!Array.isArray(cfg.activities)) cfg.activities = [];
  if (!Array.isArray(cfg.transfers)) cfg.transfers = [];

  var state = {
    step: 'enquiry',
    contactName: '',
    contactEmail: '',
    contactPhone: '',
    cities: [{ city: '', transfer_city: '', nights: 1 }],
    travelDate: '',
    days: 1,
    dayCities: {},
    dayTransferCities: {},
    adults: 2,
    children: 0,
    infants: 0,
    notes: '',
    destination: '',
    dayItems: {},
    quotes: {},
    transferFilter: {},
    pickerQuery: {},
    currencySymbol: '',
    currencyCode: '',
    openPicker: {},
  };

  var els = {
    stepEnquiry: document.getElementById('hkcb-step-enquiry'),
    stepPlan: document.getElementById('hkcb-step-plan'),
    cityRows: document.getElementById('hkcb-city-rows'),
    cityTpl: document.getElementById('hkcb-city-row-tpl'),
    addCity: document.getElementById('hkcb-add-city'),
    contactName: document.getElementById('hkcb-contact-name'),
    contactEmail: document.getElementById('hkcb-contact-email'),
    contactPhone: document.getElementById('hkcb-contact-phone'),
    travelDate: document.getElementById('hkcb-travel-date'),
    createEnquiry: document.getElementById('hkcb-create-enquiry'),
    enquiryError: document.getElementById('hkcb-enquiry-error'),
    backEnquiry: document.getElementById('hkcb-back-enquiry'),
    editEnquiry: document.getElementById('hkcb-edit-enquiry'),
    days: document.getElementById('hkcb-days'),
    adults: document.getElementById('hkcb-adults'),
    children: document.getElementById('hkcb-children'),
    infants: document.getElementById('hkcb-infants'),
    adultsDisplay: document.getElementById('hkcb-adults-display'),
    childrenDisplay: document.getElementById('hkcb-children-display'),
    infantsDisplay: document.getElementById('hkcb-infants-display'),
    paxTrigger: document.getElementById('hkcb-passenger-trigger'),
    paxLabel: document.getElementById('hkcb-passenger-label'),
    paxMenu: document.getElementById('hkcb-passenger-menu'),
    paxApply: document.getElementById('hkcb-passenger-apply'),
    notes: document.getElementById('hkcb-notes'),
    destination: document.getElementById('hkcb-destination'),
    dayPanels: document.getElementById('hkcb-day-panels'),
    tpl: document.getElementById('hkcb-day-panel-tpl'),
    tripTitle: document.getElementById('hkcb-trip-title'),
    summaryMeta: document.getElementById('hkcb-summary-meta'),
    summaryRows: document.getElementById('hkcb-summary-rows'),
    guestName: document.getElementById('hkcb-guest-name'),
    guestEmail: document.getElementById('hkcb-guest-email'),
    guestPhone: document.getElementById('hkcb-guest-phone'),
    subtotal: document.getElementById('hkcb-subtotal'),
    tax: document.getElementById('hkcb-tax'),
    total: document.getElementById('hkcb-total'),
    currencyHint: document.getElementById('hkcb-currency-hint'),
    addCart: document.getElementById('hkcb-add-cart'),
    saveContinue: document.getElementById('hkcb-save-continue'),
    bookNow: document.getElementById('hkcb-book-now'),
    validity: document.getElementById('hkcb-validity'),
    validityUntil: document.getElementById('hkcb-validity-until'),
    pdfLink: document.getElementById('hkcb-pdf-link'),
    error: document.getElementById('hkcb-error'),
    cart: document.getElementById('hkcb-cart'),
    summaryCard: document.getElementById('hkcb-summary-card'),
    unfinishedNotice: document.getElementById('hkcb-unfinished-notice'),
    unfinishedNoticeText: document.getElementById('hkcb-unfinished-notice-text'),
    unfinishedStartNew: document.getElementById('hkcb-unfinished-start-new'),
  };

  if (!els.stepEnquiry || !els.cityTpl || !els.tpl || !els.createEnquiry || !els.paxTrigger) return;

  var PAX_LIMITS = {
    adults: { min: 1, max: 30 },
    children: { min: 0, max: 30 },
    infants: { min: 0, max: 30 },
  };
  var PENDING_SAVE_KEY = 'hk_custom_pending_save';

  function passengerLabel(adults, children, infants) {
    var parts = [];
    parts.push(adults + ' Adult' + (adults > 1 ? 's' : ''));
    if (children > 0) parts.push(children + ' Child' + (children > 1 ? 'ren' : ''));
    if (infants > 0) parts.push(infants + ' Infant' + (infants > 1 ? 's' : ''));
    return parts.join(', ');
  }

  function refreshPaxButtons() {
    if (!els.paxMenu) return;
    ['adults', 'children', 'infants'].forEach(function (key) {
      var val = parseInt(els[key].value, 10) || 0;
      var minus = els.paxMenu.querySelector('[data-hkcb-pax="' + key + '"][data-action="minus"]');
      var plus = els.paxMenu.querySelector('[data-hkcb-pax="' + key + '"][data-action="plus"]');
      if (minus) minus.disabled = val <= PAX_LIMITS[key].min;
      if (plus) plus.disabled = val >= PAX_LIMITS[key].max;
    });
  }

  function syncPassengerLabel() {
    var a = parseInt(els.adults.value, 10) || 1;
    var c = parseInt(els.children.value, 10) || 0;
    var i = parseInt(els.infants.value, 10) || 0;
    state.adults = a;
    state.children = c;
    state.infants = i;
    if (els.paxLabel) els.paxLabel.textContent = passengerLabel(a, c, i);
    refreshPaxButtons();
  }

  function escapeHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function money(amount, symbol) {
    var n = Number(amount || 0);
    var sym = symbol || state.currencySymbol || '';
    return sym + ' ' + n.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 });
  }

  function formatExactMoney(amount, sym) {
    var n = Math.round((parseFloat(amount) || 0) * 100) / 100;
    var hasDecimals = Math.abs(n - Math.round(n)) > 0.0005;
    return (sym || '') + ' ' + n.toLocaleString(undefined, {
      minimumFractionDigits: hasDecimals ? 2 : 0,
      maximumFractionDigits: 2,
    });
  }

  /** Convert native amount to active header currency for plain-text labels (selects, etc.). */
  function displayMoney(amount, fromCode, fromSymbol) {
    var code = (fromCode || state.currencyCode || 'THB').toUpperCase();
    var sym = fromSymbol || state.currencySymbol || '';
    var n = Number(amount || 0);
    if (window.hkCurrency && window.hkCurrency.getActive && window.hkCurrency.convert) {
      var active = window.hkCurrency.getActive();
      if (active && active !== 'ORIGINAL' && active !== code) {
        n = window.hkCurrency.convert(n, code, active);
        sym = ({
          INR: '₹', THB: '฿', USD: '$', EUR: '€', GBP: '£', AUD: 'A$', SGD: 'S$', JPY: '¥', CNY: '¥', MYR: 'RM',
        })[active] || active;
      } else if (active === code) {
        sym = ({
          INR: '₹', THB: '฿', USD: '$', EUR: '€', GBP: '£', AUD: 'A$', SGD: 'S$', JPY: '¥', CNY: '¥', MYR: 'RM',
        })[code] || sym;
      }
    }
    return formatExactMoney(n, sym);
  }

  function applyPriceEl(el, amount, currencyCode, currencySymbol, prefix) {
    if (!el) return;
    var code = (currencyCode || state.currencyCode || 'THB').toUpperCase();
    var sym = currencySymbol || state.currencySymbol || '';
    var exact = Math.round((parseFloat(amount) || 0) * 100) / 100;
    var origText = (prefix || '') + formatExactMoney(exact, sym);
    el.classList.add('hk-price');
    el.setAttribute('data-hk-price', String(exact));
    el.setAttribute('data-hk-currency', code);
    el.setAttribute('data-hk-original-display', origText);
    el.setAttribute('data-hk-decimals', '2');
    if (window.hkCurrency && window.hkCurrency.refresh) {
      window.hkCurrency.refresh();
    } else {
      el.textContent = origText;
    }
  }

  function refreshCurrency() {
    if (window.hkCurrency && window.hkCurrency.refresh) {
      window.hkCurrency.refresh();
    }
  }

  function showEnquiryError(msg) {
    if (!els.enquiryError) return;
    if (!msg) {
      els.enquiryError.hidden = true;
      els.enquiryError.textContent = '';
      return;
    }
    els.enquiryError.hidden = false;
    els.enquiryError.textContent = msg;
  }

  function showError(msg) {
    if (!els.error) return;
    if (!msg) {
      els.error.hidden = true;
      els.error.textContent = '';
      return;
    }
    els.error.hidden = false;
    els.error.textContent = msg;
  }

  function formatDateLabel(dateObj) {
    var dd = String(dateObj.getDate()).padStart(2, '0');
    var mm = String(dateObj.getMonth() + 1).padStart(2, '0');
    var yyyy = dateObj.getFullYear();
    var days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    return dd + '/' + mm + '/' + yyyy + ' - ' + days[dateObj.getDay()];
  }

  function dayCityHeading(day) {
    var city = (state.dayCities[day] || '').trim();
    var prev = day > 1 ? (state.dayCities[day - 1] || '').trim() : '';
    if (city && prev && cityNeedle(city) !== cityNeedle(prev)) {
      return prev + ' to ' + city;
    }
    return city;
  }

  function formatRange(startStr, dayCount) {
    if (!startStr) return '—';
    var start = new Date(startStr + 'T00:00:00');
    var end = new Date(start.getTime());
    end.setDate(end.getDate() + Math.max(0, dayCount - 1));
    var opts = { day: '2-digit', month: '2-digit', year: 'numeric' };
    return start.toLocaleDateString('en-GB', opts) + ' - ' + end.toLocaleDateString('en-GB', opts);
  }

  function activityById(id) {
    id = Number(id);
    return cfg.activities.find(function (a) {
      return Number(a.id) === id;
    });
  }

  function transferById(id) {
    id = Number(id);
    return cfg.transfers.find(function (t) {
      return Number(t.id) === id;
    });
  }

  function isTransferItem(item) {
    return item && item.type === 'transfer';
  }

  function itemTitle(item) {
    if (isTransferItem(item)) {
      var t = transferById(item.transfer_route_id);
      return (t && t.title) || 'Transfer';
    }
    var a = activityById(item.package_id);
    return (a && a.title) || 'Activity';
  }

  function itemSymbol(item) {
    if (isTransferItem(item)) {
      var t = transferById(item.transfer_route_id);
      return (t && t.currency_symbol) || state.currencySymbol;
    }
    var a = activityById(item.package_id);
    return (a && a.currency_symbol) || state.currencySymbol;
  }

  function itemCurrencyCode(item) {
    if (isTransferItem(item)) {
      var t = transferById(item.transfer_route_id);
      return (t && t.currency_code) || state.currencyCode || 'THB';
    }
    var a = activityById(item.package_id);
    return (a && a.currency_code) || state.currencyCode || 'THB';
  }

  function setLineTotalEl(el, amount, currencyCode, currencySymbol) {
    if (!el) return;
    el.classList.remove('is-error');
    el.textContent = '';
    el.appendChild(document.createTextNode('Line: '));
    var amountSpan = document.createElement('span');
    amountSpan.className = 'hk-price';
    el.appendChild(amountSpan);
    applyPriceEl(amountSpan, amount, currencyCode, currencySymbol);
  }

  function cityNeedle(city) {
    return (city || '').trim().toLowerCase();
  }

  function textHasCity(text, city) {
    var q = cityNeedle(city);
    var hay = (text || '').toLowerCase();
    if (!q || !hay) return false;
    return hay === q || hay.indexOf(q) !== -1;
  }

  function filteredActivities(city) {
    var q = cityNeedle(city || state.destination);
    if (!q) return cfg.activities.slice();
    return cfg.activities.filter(function (a) {
      return textHasCity(a.location, q);
    });
  }

  /**
   * Default transfer type for a day: the final day is the trip departure,
   * every other day starts on arrivals.
   */
  function defaultTransferFilter(day) {
    return day > 1 && day === state.days ? 'departure' : 'arrival';
  }

  function currentTransferFilter(day) {
    return state.transferFilter[day] || defaultTransferFilter(day);
  }

  /**
   * City the guest is leaving on this day. On a travel day (city changes
   * from the previous day) this is the previous day's city; otherwise it is
   * the day's own city.
   */
  function dayFromCity(day, city) {
    var prev = day > 1 ? (state.dayCities[day - 1] || '').trim() : '';
    if (prev && cityNeedle(prev) !== cityNeedle(city)) return prev;
    return city;
  }

  /**
   * Does one end of a route belong to the given city? Uses the transfer
   * spot's city when it is set, and only falls back to the spot label when
   * the spot has no city.
   */
  function routeEndInCity(spotCity, spotLabel, city) {
    var q = cityNeedle(city);
    if (!q) return true;
    var c = cityNeedle(spotCity);
    if (c) return c === q;
    return textHasCity(spotLabel, q);
  }

  function pickupInCity(t, city) {
    return routeEndInCity(t.pickup_city, t.pickup_label, city);
  }

  function dropoffInCity(t, city) {
    return routeEndInCity(t.dropoff_city, t.dropoff_label, city);
  }

  function filteredTransfers(day, city) {
    var filter = currentTransferFilter(day);
    var toCity = (city || '').trim();
    var fromCity = dayFromCity(day, toCity);
    var isTravelDay = cityNeedle(fromCity) !== cityNeedle(toCity);

    function matchesDeparture(t) {
      // Leaving a city: pickup must be in the city being left.
      return t.category === 'departure' && pickupInCity(t, fromCity);
    }
    function matchesArrival(t) {
      // Arriving in a city: drop-off must be in the new city.
      return t.category === 'arrival' && dropoffInCity(t, toCity);
    }
    function matchesIntercity(t) {
      if (t.category !== 'intercity') return false;
      if (isTravelDay) return pickupInCity(t, fromCity) && dropoffInCity(t, toCity);
      return pickupInCity(t, toCity) || dropoffInCity(t, toCity);
    }

    if (!cityNeedle(toCity)) {
      return cfg.transfers.filter(function (t) {
        return filter === 'all' || t.category === filter;
      });
    }

    return cfg.transfers.filter(function (t) {
      if (filter === 'departure') return matchesDeparture(t);
      if (filter === 'arrival') return matchesArrival(t);
      if (filter === 'intercity') return matchesIntercity(t);
      return matchesDeparture(t) || matchesArrival(t) || matchesIntercity(t);
    });
  }

  function defaultMode(activity) {
    if (activity.offers_sic) return 'sic';
    if (activity.offers_pvt) return 'pvt';
    return 'sic';
  }

  function routesFor(activity, mode) {
    return mode === 'pvt' ? activity.pvt_routes || [] : activity.sic_routes || [];
  }

  function firstActivityVehicleId(route) {
    if (!route || !route.vehicles || !route.vehicles.length) return null;
    var id = parseInt(route.vehicles[0].vehicle_id, 10);
    return id > 0 ? id : null;
  }

  function createItem(activityId) {
    var activity = activityById(activityId);
    if (!activity) return null;
    var mode = defaultMode(activity);
    var routes = routesFor(activity, mode);
    var routeIndex = routes.length ? routes[0].index : 0;
    return {
      uid: 'i_' + Date.now() + '_' + Math.random().toString(16).slice(2),
      type: 'activity',
      package_id: activity.id,
      activity_service_mode: mode,
      activity_route_index: routeIndex,
      activity_spots: [],
      activity_vehicle_id: mode === 'pvt' ? firstActivityVehicleId(routes[0]) : null,
      activity_vehicle_qty: 1,
    };
  }

  function createTransferItem(routeId) {
    var route = transferById(routeId);
    if (!route || !route.vehicles || !route.vehicles.length) return null;
    var first = route.vehicles[0];
    return {
      uid: 't_' + Date.now() + '_' + Math.random().toString(16).slice(2),
      type: 'transfer',
      transfer_route_id: route.id,
      vehicle_type: first.type,
      vehicle_qty: 1,
    };
  }

  function removeItem(day, uid) {
    state.dayItems[day] = (state.dayItems[day] || []).filter(function (x) {
      return x.uid !== uid;
    });
    delete state.quotes[uid];
    renderPlan();
    queueQuotes();
  }

  /* ---------- Enquiry city rows ---------- */
  function renderCityRows() {
    els.cityRows.innerHTML = '';
    state.cities.forEach(function (row, index) {
      var node = els.cityTpl.content.firstElementChild.cloneNode(true);
      var select = node.querySelector('.hkcb-city-select');
      var nights = node.querySelector('.hkcb-city-nights');
      var removeBtn = node.querySelector('.hkcb-remove-city');
      select.value = row.city || '';
      nights.value = String(row.nights || 1);
      select.addEventListener('change', function () {
        state.cities[index].city = select.value;
        state.cities[index].transfer_city = select.value;
      });
      nights.addEventListener('change', function () {
        state.cities[index].nights = Math.max(1, Math.min(14, parseInt(nights.value, 10) || 1));
        nights.value = String(state.cities[index].nights);
      });
      removeBtn.disabled = state.cities.length <= 1;
      removeBtn.addEventListener('click', function () {
        if (state.cities.length <= 1) return;
        state.cities.splice(index, 1);
        renderCityRows();
      });
      els.cityRows.appendChild(node);
    });
  }

  function buildDayPlanFromCities() {
    var dayCities = {};
    var dayTransferCities = {};
    var day = 1;
    state.cities.forEach(function (row) {
      var nights = Math.max(1, parseInt(row.nights, 10) || 1);
      for (var i = 0; i < nights; i++) {
        dayCities[day] = row.city;
        dayTransferCities[day] = row.city;
        day += 1;
      }
    });
    // Departure / last planning day on final city
    if (day > 1) {
      dayCities[day] = state.cities[state.cities.length - 1].city;
      dayTransferCities[day] = state.cities[state.cities.length - 1].city;
      day += 1;
    }
    var totalDays = Math.min(14, Math.max(1, day - 1));
    state.days = totalDays;
    state.dayCities = {};
    state.dayTransferCities = {};
    for (var d = 1; d <= totalDays; d++) {
      state.dayCities[d] = dayCities[d] || state.cities[0].city;
      state.dayTransferCities[d] = dayTransferCities[d] || state.cities[0].city;
      if (!state.dayItems[d]) state.dayItems[d] = [];
    }
    Object.keys(state.dayItems).forEach(function (key) {
      if (parseInt(key, 10) > totalDays) {
        (state.dayItems[key] || []).forEach(function (item) {
          delete state.quotes[item.uid];
        });
        delete state.dayItems[key];
      }
    });
    if (els.days) els.days.value = String(totalDays);
  }

  function validateEnquiry() {
    var name = (els.contactName.value || '').trim();
    var email = (els.contactEmail.value || '').trim();
    var phone = (els.contactPhone && els.contactPhone.value ? els.contactPhone.value : '').trim();
    var date = els.travelDate.value;
    if (!name) return 'Please enter guest name.';
    if (!email || email.indexOf('@') === -1) return 'Please enter a valid email.';
    if (!phone || phone.replace(/[^0-9]/g, '').length < 7) return 'Please enter a valid phone number.';
    if (!date) return 'Please choose travel date.';
    for (var i = 0; i < state.cities.length; i++) {
      if (!state.cities[i].city) return 'Please select city for row ' + (i + 1) + '.';
      state.cities[i].transfer_city = state.cities[i].city;
      if (!state.cities[i].nights || state.cities[i].nights < 1) return 'Please set nights for each city.';
    }
    return '';
  }

  function saveEnquiryState() {
    state.contactName = (els.contactName.value || '').trim();
    state.contactEmail = (els.contactEmail.value || '').trim();
    state.contactPhone = (els.contactPhone && els.contactPhone.value ? els.contactPhone.value : '').trim();
    state.travelDate = els.travelDate.value;
    syncPassengerLabel();
    buildDayPlanFromCities();
  }

  function headerOffsetPx() {
    var raw = getComputedStyle(document.documentElement).getPropertyValue('--hk-header-offset').trim();
    var n = parseFloat(raw);
    return isNaN(n) ? 132 : n;
  }

  function clearSummaryDock() {
    var card = els.summaryCard;
    if (!card) return;
    card.classList.remove('is-docked');
    card.style.left = '';
    card.style.width = '';
    card.style.top = '';
    card.style.bottom = '';
    card.style.maxHeight = '';
    if (els.cart) {
      els.cart.style.minHeight = '';
    }
  }

  function syncSummaryDock() {
    var card = els.summaryCard;
    var col = els.cart;
    if (!card || !col) return;

    if (state.step !== 'plan' || window.matchMedia('(max-width: 991.98px)').matches) {
      clearSummaryDock();
      return;
    }

    var layout = col.closest('.hk-bw-plan-layout') || col;
    var days = els.dayPanels;
    var header = headerOffsetPx();
    var gap = 16;
    var minTop = header + gap;
    var footer = document.querySelector('.hk-footer') || document.querySelector('footer');
    var footerTop = footer ? footer.getBoundingClientRect().top : window.innerHeight;
    var layoutRect = layout.getBoundingClientRect();
    var colRect = col.getBoundingClientRect();
    var daysH = days ? days.offsetHeight : 0;
    var naturalCardH = card.scrollHeight;

    // Short itinerary: keep the card in normal flow so it stretches the page
    // and pushes the footer down instead of overlapping the hero or footer.
    if (daysH <= naturalCardH + 8) {
      clearSummaryDock();
      return;
    }

    var bottomLimit = Math.min(footerTop, layoutRect.bottom) - gap;
    var room = Math.max(160, bottomLimit - Math.max(minTop, layoutRect.top));
    var cardH = Math.min(naturalCardH, Math.max(160, Math.min(window.innerHeight - minTop - gap, room)));
    var topFloor = Math.max(minTop, layoutRect.top);
    var maxTop = bottomLimit - cardH;

    if (maxTop < topFloor) {
      clearSummaryDock();
      return;
    }

    var top = topFloor;
    if (top > maxTop) {
      top = maxTop;
    }

    col.style.minHeight = naturalCardH + 'px';
    card.classList.add('is-docked');
    card.style.left = Math.round(colRect.left) + 'px';
    card.style.width = Math.round(colRect.width) + 'px';
    card.style.top = Math.round(top) + 'px';
    card.style.bottom = 'auto';
    card.style.maxHeight = Math.round(cardH) + 'px';
  }

  function showPlan() {
    state.step = 'plan';
    els.stepEnquiry.hidden = true;
    els.stepPlan.hidden = false;
    renderPlan();
    queueQuotes();
    window.scrollTo({ top: 0, behavior: 'smooth' });
    syncSummaryDock();
    scheduleAutosave();
  }

  function resetCreateButton() {
    if (!els.createEnquiry) return;
    els.createEnquiry.disabled = false;
    els.createEnquiry.textContent = 'Create';
  }

  /** Identifies the enquiry the team was already emailed about, so it is not sent twice. */
  function currentLeadKey() {
    return [state.contactName, state.contactEmail, state.contactPhone]
      .concat(
        state.cities.map(function (row) {
          return row.city + ':' + row.nights;
        })
      )
      .join('|');
  }

  function goToPlan() {
    showEnquiryError('');
    var err = validateEnquiry();
    if (err) {
      showEnquiryError(err);
      return;
    }
    saveEnquiryState();

    var leadKey = currentLeadKey();
    if (state.leadKey === leadKey) {
      showPlan();
      return;
    }

    var startUrl = cfg.startInquiryUrl;
    if (!startUrl) {
      showPlan();
      return;
    }

    els.createEnquiry.disabled = true;
    els.createEnquiry.textContent = 'Creating…';

    fetch(startUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': cfg.csrf,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({
        travel_date: state.travelDate,
        adults: parseInt(els.adults.value, 10) || 2,
        children: parseInt(els.children.value, 10) || 0,
        infants: parseInt(els.infants.value, 10) || 0,
        contact_name: state.contactName,
        contact_email: state.contactEmail,
        contact_phone: state.contactPhone,
        cities: state.cities,
      }),
    })
      .then(function (res) {
        return res.json().then(function (data) {
          return { ok: res.ok, data: data };
        });
      })
      .then(function (result) {
        if (result.ok && result.data && result.data.success) {
          state.leadKey = leadKey;
          resetCreateButton();
          showPlan();
          return;
        }
        var msg =
          (result.data && (result.data.message || (result.data.errors && Object.values(result.data.errors).flat()[0]))) ||
          'Could not start enquiry.';
        showEnquiryError(msg);
        resetCreateButton();
      })
      .catch(function () {
        // Don't block the guest if the lead email fails.
        state.leadKey = leadKey;
        resetCreateButton();
        showPlan();
      });
  }

  function goToEnquiry() {
    state.step = 'enquiry';
    els.stepPlan.hidden = true;
    els.stepEnquiry.hidden = false;
    clearSummaryDock();
    renderCityRows();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function updateTripHeader() {
    var cities = state.cities.map(function (c) { return c.city; }).filter(Boolean);
    var unique = [];
    cities.forEach(function (c) {
      if (unique.indexOf(c) === -1) unique.push(c);
    });
    if (els.tripTitle) {
      els.tripTitle.textContent = unique.length ? unique.join(', ') : 'Your trip';
    }
    if (els.summaryMeta) {
      els.summaryMeta.textContent =
        formatRange(state.travelDate, state.days) +
        ' · ' +
        passengerLabel(state.adults || 2, state.children || 0, state.infants || 0);
    }
    if (els.guestName) els.guestName.textContent = state.contactName || '—';
    if (els.guestEmail) els.guestEmail.textContent = state.contactEmail || '—';
    if (els.guestPhone) els.guestPhone.textContent = state.contactPhone || '—';
  }

  function pickerQueryKey(day, kind) {
    return String(day) + ':' + kind;
  }

  function getPickerQuery(day, kind) {
    return state.pickerQuery[pickerQueryKey(day, kind)] || '';
  }

  function matchesCatalogQuery(fields, query) {
    var q = (query || '').trim().toLowerCase();
    if (!q) return true;
    return fields.some(function (field) {
      return (field || '').toLowerCase().indexOf(q) !== -1;
    });
  }

  function bindPickerSearch(input, day, kind, rerender) {
    if (!input) return;
    input.value = getPickerQuery(day, kind);
    input.addEventListener('input', function () {
      state.pickerQuery[pickerQueryKey(day, kind)] = input.value;
      rerender();
    });
  }

  function appendCatalogCard(container, opts, onAdd) {
    var card = document.createElement('article');
    card.className = 'hk-cb-catalog-card' + (opts.extraClass ? ' ' + opts.extraClass : '');
    var priceHtml;
    if (opts.price != null) {
      priceHtml =
        '<span class="hk-cb-catalog-card__price hk-price" data-hk-price="' +
        String(opts.price) +
        '" data-hk-currency="' +
        escapeHtml(opts.currencyCode || 'THB') +
        '" data-hk-original-display="From ' +
        escapeHtml(money(opts.price, opts.currencySymbol)) +
        '" data-hk-decimals="2"><small>From</small> ' +
        displayMoney(opts.price, opts.currencyCode, opts.currencySymbol) +
        '</span>';
    } else {
      priceHtml = '<span class="hk-cb-catalog-card__price"><small>From</small> —</span>';
    }

    card.innerHTML =
      '<div class="hk-cb-catalog-card__media">' +
      '<img src="' +
      escapeHtml(opts.image || '') +
      '" alt="' +
      escapeHtml(opts.title || '') +
      '" loading="lazy">' +
      (opts.badge ? '<span class="hk-cb-catalog-card__badge">' + escapeHtml(opts.badge) + '</span>' : '') +
      '</div>' +
      '<div class="hk-cb-catalog-card__body">' +
      '<h3 class="hk-cb-catalog-card__title">' +
      escapeHtml(opts.title || '') +
      '</h3>' +
      (opts.meta
        ? '<p class="hk-cb-catalog-card__meta"><i class="bi bi-geo-alt"></i> ' + escapeHtml(opts.meta) + '</p>'
        : '') +
      (opts.meta2
        ? '<p class="hk-cb-catalog-card__meta"><i class="bi ' +
          (opts.meta2Icon || 'bi-clock') +
          '"></i> ' +
          escapeHtml(opts.meta2) +
          '</p>'
        : '') +
      '<div class="hk-cb-catalog-card__foot">' +
      priceHtml +
      '<button type="button" class="hk-cb-catalog-card__btn">Add</button></div></div>';

    card.querySelector('.hk-cb-catalog-card__btn').addEventListener('click', onAdd);
    container.appendChild(card);
  }

  function setCatalogEmpty(emptyEl, hasItems, query, emptyLabel) {
    if (!emptyEl) return;
    emptyEl.hidden = hasItems;
    if (hasItems) return;
    emptyEl.textContent = query
      ? 'No matches for “' + query + '”.'
      : emptyLabel;
  }

  function renderTransferBoxes(day, city, container, emptyEl) {
    if (!container) return;
    var filter = currentTransferFilter(day);
    var emptyLabels = {
      all: 'No transfers for this city.',
      arrival: 'No arrival transfers for this city.',
      departure: 'No departure transfers for this city.',
      intercity: 'No hotel-to-hotel transfers for this city.',
    };
    var query = getPickerQuery(day, 'transfers');
    var list = filteredTransfers(day, city).filter(function (route) {
      return matchesCatalogQuery(
        [route.title, route.path, route.pickup_label, route.dropoff_label, route.category_label, route.pickup_city, route.dropoff_city],
        query
      );
    });
    container.innerHTML = '';
    setCatalogEmpty(emptyEl, list.length > 0, query, emptyLabels[filter] || emptyLabels.all);
    if (!list.length) return;

    list.forEach(function (route) {
      appendCatalogCard(
        container,
        {
          image: route.image,
          badge: route.category_label || 'Transfer',
          title: route.title,
          meta: route.path || '',
          meta2: route.duration || '',
          price: route.from_price,
          currencyCode: route.currency_code,
          currencySymbol: route.currency_symbol,
          extraClass: route.category === 'arrival' ? 'is-arrival' : '',
        },
        function () {
          var item = createTransferItem(route.id);
          if (!item) {
            showError('This transfer has no vehicles configured.');
            return;
          }
          state.dayItems[day] = state.dayItems[day] || [];
          state.dayItems[day].push(item);
          state.openPicker[day] = null;
          renderPlan();
          queueQuotes();
        }
      );
    });
  }

  function renderActivityBoxes(day, city, container, emptyEl) {
    if (!container) return;
    var query = getPickerQuery(day, 'activities');
    var list = filteredActivities(city).filter(function (activity) {
      return matchesCatalogQuery([activity.title, activity.location, activity.country], query);
    });
    container.innerHTML = '';
    setCatalogEmpty(emptyEl, list.length > 0, query, 'No activities for this city.');
    if (!list.length) return;

    list.forEach(function (activity) {
      var modes = [];
      if (activity.offers_sic) modes.push('SIC');
      if (activity.offers_pvt) modes.push('PVT');
      appendCatalogCard(
        container,
        {
          image: activity.image,
          badge: modes.length ? modes.join(' / ') : 'Activity',
          title: activity.title,
          meta: activity.location || activity.country || '',
          price: activity.from_price,
          currencyCode: activity.currency_code,
          currencySymbol: activity.currency_symbol,
        },
        function () {
          var item = createItem(activity.id);
          if (!item) return;
          state.dayItems[day] = state.dayItems[day] || [];
          state.dayItems[day].push(item);
          state.openPicker[day] = null;
          renderPlan();
          queueQuotes();
        }
      );
    });
  }

  function renderTransferItemCard(day, item, container) {
    var route = transferById(item.transfer_route_id);
    if (!route) return;

    var card = document.createElement('div');
    card.className = 'hk-cb-item hk-cb-item--transfer';
    card.dataset.uid = item.uid;

    var header = document.createElement('div');
    header.className = 'hk-cb-item__head';
    header.innerHTML =
      '<div class="hk-cb-item__title"><img src="' + escapeHtml(route.image) + '" alt=""><div>' +
      '<span class="hk-cb-item__type">Transfer</span><strong>' + escapeHtml(route.title) + '</strong>' +
      '<small>' + escapeHtml(route.path || route.category_label || '') + '</small></div></div>';
    var removeBtn = document.createElement('button');
    removeBtn.type = 'button';
    removeBtn.className = 'hk-cb-item__remove';
    removeBtn.innerHTML = '<i class="bi bi-trash"></i>';
    removeBtn.addEventListener('click', function () {
      removeItem(day, item.uid);
    });
    header.appendChild(removeBtn);
    card.appendChild(header);

    var body = document.createElement('div');
    body.className = 'hk-cb-item__body';

    var vehWrap = document.createElement('div');
    vehWrap.className = 'hk-cb-field';
    vehWrap.innerHTML = '<label>Vehicle</label>';
    var vehSelect = document.createElement('select');
    vehSelect.className = 'form-select form-select-sm';
    (route.vehicles || []).forEach(function (v) {
      var opt = document.createElement('option');
      opt.value = String(v.type);
      opt.textContent =
        (v.label || v.type) +
        (v.capacity ? ' (' + v.capacity + ' pax)' : '') +
        ' · ' +
        displayMoney(v.price, route.currency_code, route.currency_symbol);
      vehSelect.appendChild(opt);
    });
    vehSelect.value = item.vehicle_type || (route.vehicles[0] && route.vehicles[0].type) || '';
    vehSelect.addEventListener('change', function () {
      item.vehicle_type = vehSelect.value;
      queueQuotes();
    });
    vehWrap.appendChild(vehSelect);
    body.appendChild(vehWrap);

    var qtyWrap = document.createElement('div');
    qtyWrap.className = 'hk-cb-field';
    qtyWrap.innerHTML = '<label>Vehicles</label>';
    var qtyInput = document.createElement('input');
    qtyInput.type = 'number';
    qtyInput.min = '1';
    qtyInput.max = '20';
    qtyInput.className = 'form-control form-control-sm';
    qtyInput.value = String(item.vehicle_qty || 1);
    qtyInput.addEventListener('change', function () {
      item.vehicle_qty = Math.max(1, Math.min(20, parseInt(qtyInput.value, 10) || 1));
      qtyInput.value = String(item.vehicle_qty);
      queueQuotes();
    });
    qtyWrap.appendChild(qtyInput);
    body.appendChild(qtyWrap);

    var priceLine = document.createElement('div');
    priceLine.className = 'hk-cb-item__price';
    priceLine.id = 'price_' + item.uid;
    if (state.quotes[item.uid]) {
      setLineTotalEl(
        priceLine,
        Number(state.quotes[item.uid].subtotal != null ? state.quotes[item.uid].subtotal : state.quotes[item.uid].total_price || 0),
        route.currency_code,
        route.currency_symbol
      );
    } else {
      priceLine.textContent = 'Calculating…';
    }
    body.appendChild(priceLine);

    card.appendChild(body);
    container.appendChild(card);
  }

  function renderItemCard(day, item, container) {
    if (isTransferItem(item)) {
      renderTransferItemCard(day, item, container);
      return;
    }

    var activity = activityById(item.package_id);
    if (!activity) return;

    var card = document.createElement('div');
    card.className = 'hk-cb-item';
    card.dataset.uid = item.uid;

    var header = document.createElement('div');
    header.className = 'hk-cb-item__head';
    header.innerHTML =
      '<div class="hk-cb-item__title"><img src="' + activity.image + '" alt=""><div>' +
      '<span class="hk-cb-item__type">Activity</span><strong>' + escapeHtml(activity.title) + '</strong>' +
      '<small>' + escapeHtml(activity.location || activity.country || '') + '</small></div></div>';
    var removeBtn = document.createElement('button');
    removeBtn.type = 'button';
    removeBtn.className = 'hk-cb-item__remove';
    removeBtn.innerHTML = '<i class="bi bi-trash"></i>';
    removeBtn.addEventListener('click', function () {
      removeItem(day, item.uid);
    });
    header.appendChild(removeBtn);
    card.appendChild(header);

    var body = document.createElement('div');
    body.className = 'hk-cb-item__body';

    var modeWrap = document.createElement('div');
    modeWrap.className = 'hk-cb-field';
    modeWrap.innerHTML = '<label>Service</label>';
    var modeSelect = document.createElement('select');
    modeSelect.className = 'form-select form-select-sm';
    if (activity.offers_sic) {
      var o1 = document.createElement('option');
      o1.value = 'sic';
      o1.textContent = 'SIC — Shared';
      modeSelect.appendChild(o1);
    }
    if (activity.offers_pvt) {
      var o2 = document.createElement('option');
      o2.value = 'pvt';
      o2.textContent = 'PVT — Private';
      modeSelect.appendChild(o2);
    }
    modeSelect.value = item.activity_service_mode;
    modeSelect.addEventListener('change', function () {
      item.activity_service_mode = modeSelect.value;
      var routes = routesFor(activity, item.activity_service_mode);
      item.activity_route_index = routes.length ? routes[0].index : 0;
      item.activity_spots = [];
      item.activity_vehicle_id =
        item.activity_service_mode === 'pvt' ? firstActivityVehicleId(routes[0]) : null;
      renderPlan();
      queueQuotes();
    });
    modeWrap.appendChild(modeSelect);
    body.appendChild(modeWrap);

    var routes = routesFor(activity, item.activity_service_mode);
    var routeWrap = document.createElement('div');
    routeWrap.className = 'hk-cb-field';
    routeWrap.innerHTML = '<label>Route / option</label>';
    var routeSelect = document.createElement('select');
    routeSelect.className = 'form-select form-select-sm';
    if (!routes.length) {
      var empty = document.createElement('option');
      empty.value = '0';
      empty.textContent = 'No routes configured';
      routeSelect.appendChild(empty);
    } else {
      routes.forEach(function (r) {
        var opt = document.createElement('option');
        opt.value = String(r.index);
        opt.textContent = r.title + ' · Adult ' + displayMoney(r.adult_price, activity.currency_code, activity.currency_symbol);
        routeSelect.appendChild(opt);
      });
      routeSelect.value = String(item.activity_route_index);
    }
    routeSelect.addEventListener('change', function () {
      item.activity_route_index = parseInt(routeSelect.value, 10) || 0;
      item.activity_spots = [];
      var nextRoute =
        routes.find(function (r) {
          return Number(r.index) === Number(item.activity_route_index);
        }) || routes[0];
      item.activity_vehicle_id =
        item.activity_service_mode === 'pvt' ? firstActivityVehicleId(nextRoute) : null;
      renderPlan();
      queueQuotes();
    });
    routeWrap.appendChild(routeSelect);
    body.appendChild(routeWrap);

    var selectedRoute =
      routes.find(function (r) {
        return Number(r.index) === Number(item.activity_route_index);
      }) || routes[0];

    if (selectedRoute && selectedRoute.spots && selectedRoute.spots.length) {
      var spotsWrap = document.createElement('div');
      spotsWrap.className = 'hk-cb-spots';
      spotsWrap.innerHTML = '<label>Spot add-ons</label>';
      var spotsList = document.createElement('div');
      spotsList.className = 'hk-cb-spots__list';
      selectedRoute.spots.forEach(function (spot, spotIndex) {
        var id = 'spot_' + item.uid + '_' + spotIndex;
        var label = document.createElement('label');
        label.className = 'hk-cb-spot';
        label.setAttribute('for', id);
        var cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.id = id;
        cb.checked = item.activity_spots.indexOf(spot.name) !== -1;
        cb.addEventListener('change', function () {
          if (cb.checked) {
            if (item.activity_spots.indexOf(spot.name) === -1) item.activity_spots.push(spot.name);
          } else {
            item.activity_spots = item.activity_spots.filter(function (name) {
              return name !== spot.name;
            });
          }
          queueQuotes();
          updateSummary();
        });
        label.appendChild(cb);
        var text = document.createElement('span');
        text.innerHTML = escapeHtml(spot.name) + ' <em>+' + displayMoney(spot.price, activity.currency_code, activity.currency_symbol) + '</em>';
        label.appendChild(text);
        spotsList.appendChild(label);
      });
      spotsWrap.appendChild(spotsList);
      body.appendChild(spotsWrap);
    }

    if (
      item.activity_service_mode === 'pvt' &&
      selectedRoute &&
      selectedRoute.vehicles &&
      selectedRoute.vehicles.length
    ) {
      var vehWrap = document.createElement('div');
      vehWrap.className = 'hk-cb-field';
      vehWrap.innerHTML = '<label>Private vehicle</label>';
      var vehSelect = document.createElement('select');
      vehSelect.className = 'form-select form-select-sm';
      selectedRoute.vehicles.forEach(function (v) {
        var opt = document.createElement('option');
        opt.value = String(v.vehicle_id);
        opt.textContent =
          v.name +
          (v.capacity ? ' (' + v.capacity + ' pax)' : '') +
          ' · +' +
          displayMoney(v.price, activity.currency_code, activity.currency_symbol);
        vehSelect.appendChild(opt);
      });
      if (!item.activity_vehicle_id) {
        item.activity_vehicle_id = firstActivityVehicleId(selectedRoute);
      }
      vehSelect.value = String(item.activity_vehicle_id || selectedRoute.vehicles[0].vehicle_id);
      vehSelect.addEventListener('change', function () {
        item.activity_vehicle_id = vehSelect.value ? parseInt(vehSelect.value, 10) : firstActivityVehicleId(selectedRoute);
        queueQuotes();
      });
      vehWrap.appendChild(vehSelect);
      body.appendChild(vehWrap);
    }

    var priceLine = document.createElement('div');
    priceLine.className = 'hk-cb-item__price';
    priceLine.id = 'price_' + item.uid;
    if (state.quotes[item.uid]) {
      setLineTotalEl(
        priceLine,
        Number(state.quotes[item.uid].subtotal != null ? state.quotes[item.uid].subtotal : state.quotes[item.uid].total_price || 0),
        activity.currency_code,
        activity.currency_symbol
      );
    } else {
      priceLine.textContent = 'Calculating…';
    }
    body.appendChild(priceLine);

    card.appendChild(body);
    container.appendChild(card);
  }

  function closeMenus() {
    document.querySelectorAll('.hkcb-transfer-menu').forEach(function (el) {
      el.hidden = true;
    });
  }

  function renderPlan() {
    updateTripHeader();
    els.dayPanels.innerHTML = '';
    var start = state.travelDate ? new Date(state.travelDate + 'T00:00:00') : null;

    for (var d = 1; d <= state.days; d++) {
      (function (d) {
      var node = els.tpl.content.firstElementChild.cloneNode(true);
      node.dataset.day = String(d);
      var city = state.dayCities[d] || '';
      var cityHeading = dayCityHeading(d);
      var dateObj = start ? new Date(start.getTime()) : null;
      if (dateObj) dateObj.setDate(dateObj.getDate() + (d - 1));

      var label = node.querySelector('.hkcb-day-label');
      var dateEl = node.querySelector('.hkcb-day-date');
      var cityEl = node.querySelector('.hkcb-day-city');
      label.textContent = 'Day ' + d;
      dateEl.textContent = dateObj ? ' | ' + formatDateLabel(dateObj) : '';
      cityEl.textContent = cityHeading ? ' | ' + cityHeading : '';

      var transferPicker = node.querySelector('.hkcb-transfer-picker');
      var activityPicker = node.querySelector('.hkcb-activity-picker');
      var openTransfers = node.querySelector('.hkcb-open-transfers');
      var openActivities = node.querySelector('.hkcb-open-activities');

      var transferType = node.querySelector('.hkcb-transfer-type');
      var transferMenu = node.querySelector('.hkcb-transfer-menu');
      if (transferMenu) {
        transferMenu.addEventListener('click', function (e) {
          e.stopPropagation();
        });
      }
      var open = state.openPicker[d];
      if (open === 'transfers') {
        transferPicker.hidden = false;
        openTransfers.classList.add('is-active');
        openTransfers.setAttribute('aria-expanded', 'false');
      }
      if (open === 'activities') {
        activityPicker.hidden = false;
        openActivities.classList.add('is-active');
      }

      openTransfers.addEventListener('click', function (e) {
        e.stopPropagation();
        var wasHidden = !transferMenu || transferMenu.hidden;
        closeMenus();
        document.querySelectorAll('.hkcb-open-transfers').forEach(function (btn) {
          var dayCard = btn.closest('[data-day]');
          var dayNum = dayCard ? Number(dayCard.getAttribute('data-day')) : 0;
          btn.setAttribute('aria-expanded', 'false');
          if (state.openPicker[dayNum] !== 'transfers') {
            btn.classList.remove('is-active');
          }
        });
        if (transferMenu && wasHidden) {
          transferMenu.hidden = false;
          openTransfers.setAttribute('aria-expanded', 'true');
          openTransfers.classList.add('is-active');
        }
      });

      openActivities.addEventListener('click', function (day) {
        return function () {
          state.openPicker[day] = state.openPicker[day] === 'activities' ? null : 'activities';
          closeMenus();
          renderPlan();
        };
      }(d));

      node.querySelectorAll('.hkcb-close-picker').forEach(function (btn) {
        btn.addEventListener('click', function (day) {
          return function () {
            state.openPicker[day] = null;
            renderPlan();
          };
        }(d));
      });

      var boxes = node.querySelector('.hkcb-transfer-boxes');
      var emptyTransfers = node.querySelector('.hkcb-transfer-empty');
      var transferSearch = node.querySelector('.hkcb-transfer-search');
      var currentFilter = currentTransferFilter(d);
      if (transferType) {
        transferType.value = currentFilter;
      }
      node.querySelectorAll('.hkcb-filter-transfer').forEach(function (btn) {
        btn.classList.toggle('is-active', btn.getAttribute('data-filter') === currentFilter);
        btn.addEventListener('click', function (day, filter) {
          return function (e) {
            e.stopPropagation();
            state.transferFilter[day] = filter;
            state.openPicker[day] = 'transfers';
            closeMenus();
            renderPlan();
          };
        }(d, btn.getAttribute('data-filter')));
      });
      if (transferType) {
        transferType.addEventListener('change', function (day) {
          return function () {
            state.transferFilter[day] = transferType.value || 'all';
            state.openPicker[day] = 'transfers';
            renderTransferBoxes(day, city, boxes, emptyTransfers);
          };
        }(d));
      }
      if (open === 'transfers') {
        bindPickerSearch(transferSearch, d, 'transfers', function () {
          renderTransferBoxes(d, city, boxes, emptyTransfers);
        });
        renderTransferBoxes(d, city, boxes, emptyTransfers);
      }

      var activityBoxes = node.querySelector('.hkcb-activity-boxes');
      var emptyActivities = node.querySelector('.hkcb-activity-empty');
      var activitySearch = node.querySelector('.hkcb-activity-search');
      if (open === 'activities') {
        bindPickerSearch(activitySearch, d, 'activities', function () {
          renderActivityBoxes(d, city, activityBoxes, emptyActivities);
        });
        renderActivityBoxes(d, city, activityBoxes, emptyActivities);
      }

      var itemsWrap = node.querySelector('.hk-cb-items');
      var empty = node.querySelector('.hk-cb-empty');
      var items = state.dayItems[d] || [];
      empty.hidden = items.length > 0;
      items.forEach(function (item) {
        renderItemCard(d, item, itemsWrap);
      });

      els.dayPanels.appendChild(node);
      }(d));
    }

    updateSummary();
    refreshCurrency();
    syncSummaryDock();
  }

  function allItems() {
    var list = [];
    for (var d = 1; d <= state.days; d++) {
      (state.dayItems[d] || []).forEach(function (item) {
        list.push({ day: d, item: item });
      });
    }
    return list;
  }

  var quoteTimer = null;
  function queueQuotes() {
    clearTimeout(quoteTimer);
    quoteTimer = setTimeout(fetchAllQuotes, 250);
  }

  function fetchAllQuotes() {
    var rows = allItems();
    if (!rows.length) {
      state.quotes = {};
      updateSummary();
      return;
    }
    var adults = parseInt(els.adults.value, 10) || 2;
    var children = parseInt(els.children.value, 10) || 0;
    var infants = parseInt(els.infants.value, 10) || 0;
    var persons = Math.max(1, adults + children + infants);

    Promise.all(
      rows.map(function (row) {
        return quoteItem(row.item, persons, adults, children, infants);
      })
    ).then(function () {
      updateSummary();
      rows.forEach(function (row) {
        var el = document.getElementById('price_' + row.item.uid);
        var q = state.quotes[row.item.uid];
        if (el && q) {
          var lineAmount = Number(q.subtotal != null ? q.subtotal : q.total_price || 0);
          setLineTotalEl(el, lineAmount, itemCurrencyCode(row.item), itemSymbol(row.item));
        } else if (el && q === false) {
          el.textContent = 'Unable to quote — check selection';
          el.classList.add('is-error');
        }
      });
    });
  }

  function quoteItem(item, persons, adults, children, infants) {
    if (isTransferItem(item)) return quoteTransferItem(item);

    var payload = {
      package_id: item.package_id,
      persons: persons,
      adults: adults,
      children: children,
      infants: infants,
      activity_booking_type: 'full',
      activity_service_mode: item.activity_service_mode,
      activity_route_index: item.activity_route_index,
      activity_spots: item.activity_spots || [],
    };
    if (item.activity_vehicle_id) {
      payload.activity_vehicle_id = item.activity_vehicle_id;
      payload.activity_vehicle_qty = item.activity_vehicle_qty || 1;
    }

    return fetch(cfg.quoteUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': cfg.csrf,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify(payload),
    })
      .then(function (res) {
        return res.json().then(function (data) {
          return { ok: res.ok, data: data };
        });
      })
      .then(function (result) {
        if (result.ok && result.data && result.data.success && result.data.quote) {
          state.quotes[item.uid] = result.data.quote;
          var activity = activityById(item.package_id);
          if (activity) {
            state.currencyCode = activity.currency_code;
            state.currencySymbol = activity.currency_symbol;
          }
        } else {
          state.quotes[item.uid] = false;
        }
      })
      .catch(function () {
        state.quotes[item.uid] = false;
      });
  }

  function quoteTransferItem(item) {
    if (!cfg.quoteTransferUrl || !item.vehicle_type) {
      state.quotes[item.uid] = false;
      return Promise.resolve();
    }
    return fetch(cfg.quoteTransferUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': cfg.csrf,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({
        transfer_route_id: item.transfer_route_id,
        vehicle_type: item.vehicle_type,
        vehicle_qty: item.vehicle_qty || 1,
      }),
    })
      .then(function (res) {
        return res.json().then(function (data) {
          return { ok: res.ok, data: data };
        });
      })
      .then(function (result) {
        if (result.ok && result.data && result.data.success && result.data.quote) {
          state.quotes[item.uid] = result.data.quote;
          if (result.data.currency_code) state.currencyCode = result.data.currency_code;
          if (result.data.currency_symbol) state.currencySymbol = result.data.currency_symbol;
        } else {
          state.quotes[item.uid] = false;
        }
      })
      .catch(function () {
        state.quotes[item.uid] = false;
      });
  }

  function applyCustomPackageTax(subtotal) {
    var taxes = Array.isArray(cfg.customPackageTaxes) ? cfg.customPackageTaxes : [];
    var tax = 0;
    var lines = [];
    taxes.forEach(function (t) {
      var pct = Number(t.percentage || 0);
      var amount = Math.round(subtotal * (pct / 100) * 100) / 100;
      tax += amount;
      lines.push({ name: t.name || 'Tax', percentage: pct, amount: amount });
    });
    tax = Math.round(tax * 100) / 100;
    return {
      tax: tax,
      total: Math.round((subtotal + tax) * 100) / 100,
      lines: lines,
    };
  }

  function updateSummary() {
    var rows = allItems();
    var subtotal = 0;
    var html = '';
    var ready = true;
    var nativeCode = state.currencyCode || 'THB';
    var nativeSym = state.currencySymbol || '';

    if (!rows.length) {
      if (els.summaryRows) els.summaryRows.innerHTML = '';
      els.subtotal.removeAttribute('data-hk-price');
      els.tax.removeAttribute('data-hk-price');
      els.total.removeAttribute('data-hk-price');
      els.subtotal.textContent = '—';
      els.tax.textContent = '—';
      els.total.textContent = '—';
      setPlanActionsDisabled(true);
      if (els.currencyHint) els.currencyHint.textContent = '';
      return;
    }

    rows.forEach(function (row) {
      var q = state.quotes[row.item.uid];
      var label = isTransferItem(row.item) ? 'Transfer' : 'Activity';
      var code = itemCurrencyCode(row.item);
      var sym = itemSymbol(row.item);
      if (!nativeCode && code) {
        nativeCode = code;
        nativeSym = sym;
      }
      html +=
        '<div class="hk-cb-summary__item"><div class="hk-cb-summary__item-top"><span class="hk-cb-summary__day">Day ' +
        row.day +
        '</span><span class="hk-cb-summary__kind">' +
        label +
        '</span>';
      if (q && q !== false) {
        var lineAmount = Number(q.subtotal != null ? q.subtotal : q.total_price || 0);
        subtotal += lineAmount;
        html +=
          '<strong class="hk-cb-summary__amt hk-price" data-hk-price="' +
          String(Math.round(lineAmount * 100) / 100) +
          '" data-hk-currency="' +
          escapeHtml(code) +
          '" data-hk-original-display="' +
          escapeHtml(formatExactMoney(lineAmount, sym)) +
          '" data-hk-decimals="2">' +
          escapeHtml(formatExactMoney(lineAmount, sym)) +
          '</strong></div><p class="hk-cb-summary__title">' +
          escapeHtml(itemTitle(row.item)) +
          '</p></div>';
      } else if (q === false) {
        ready = false;
        html +=
          '<strong class="hk-cb-summary__amt text-danger">Error</strong></div><p class="hk-cb-summary__title">' +
          escapeHtml(itemTitle(row.item)) +
          '</p></div>';
      } else {
        ready = false;
        html +=
          '<strong class="hk-cb-summary__amt">…</strong></div><p class="hk-cb-summary__title">' +
          escapeHtml(itemTitle(row.item)) +
          '</p></div>';
      }
    });

    subtotal = Math.round(subtotal * 100) / 100;
    var taxResult = applyCustomPackageTax(subtotal);
    if (taxResult.lines.length) {
      taxResult.lines.forEach(function (line) {
        html +=
          '<div class="hk-cb-summary__tax"><span>' +
          escapeHtml(line.name) +
          ' (' +
          line.percentage +
          '%)</span><strong class="hk-price" data-hk-price="' +
          String(line.amount) +
          '" data-hk-currency="' +
          escapeHtml(nativeCode) +
          '" data-hk-original-display="' +
          escapeHtml(formatExactMoney(line.amount, nativeSym)) +
          '" data-hk-decimals="2">' +
          escapeHtml(formatExactMoney(line.amount, nativeSym)) +
          '</strong></div>';
      });
    }

    if (els.summaryRows) {
      els.summaryRows.hidden = false;
      els.summaryRows.innerHTML = html;
    }
    applyPriceEl(els.subtotal, subtotal, nativeCode, nativeSym);
    applyPriceEl(els.tax, taxResult.tax, nativeCode, nativeSym);
    applyPriceEl(els.total, taxResult.total, nativeCode, nativeSym);
    if (els.currencyHint) {
      var active =
        window.hkCurrency && window.hkCurrency.getActive ? window.hkCurrency.getActive() : nativeCode;
      els.currencyHint.textContent = active && active !== 'ORIGINAL' ? active : nativeCode;
    }
    setPlanActionsDisabled(!ready || taxResult.total <= 0);
    refreshCurrency();
    syncSummaryDock();
  }

  function quotedSubtotalFor(item) {
    var q = state.quotes[item.uid];
    if (!q || q === false) return null;
    return Math.round(Number(q.subtotal != null ? q.subtotal : q.total_price || 0) * 100) / 100;
  }

  function buildDaysData() {
    var daysData = [];
    for (var d = 1; d <= state.days; d++) {
      var items = state.dayItems[d] || [];
      if (!items.length) continue;
      daysData.push({
        day: d,
        city: state.dayCities[d] || null,
        transfer_city: state.dayTransferCities[d] || null,
        items: items.map(function (item) {
          var quoted = quotedSubtotalFor(item);
          if (isTransferItem(item)) {
            return {
              type: 'transfer',
              transfer_route_id: item.transfer_route_id,
              vehicle_type: item.vehicle_type,
              vehicle_qty: item.vehicle_qty || 1,
              quoted_subtotal: quoted,
            };
          }
          var row = {
            type: 'activity',
            package_id: item.package_id,
            activity_service_mode: item.activity_service_mode,
            activity_route_index: item.activity_route_index,
            activity_spots: item.activity_spots || [],
            quoted_subtotal: quoted,
          };
          if (item.activity_vehicle_id) {
            row.activity_vehicle_id = item.activity_vehicle_id;
            row.activity_vehicle_qty = item.activity_vehicle_qty || 1;
          }
          return row;
        }),
      });
    }
    return daysData;
  }

  els.addCity.addEventListener('click', function () {
    if (state.cities.length >= 8) return;
    state.cities.push({ city: '', transfer_city: '', nights: 1 });
    renderCityRows();
  });

  els.createEnquiry.addEventListener('click', goToPlan);
  els.backEnquiry.addEventListener('click', goToEnquiry);
  els.editEnquiry.addEventListener('click', goToEnquiry);

  // Passengers dropdown (same pattern as transfer)
  els.paxTrigger.addEventListener('click', function (e) {
    e.preventDefault();
    e.stopPropagation();
    els.paxMenu.classList.toggle('d-none');
  });
  if (els.paxApply) {
    els.paxApply.addEventListener('click', function (e) {
      e.stopPropagation();
      els.paxMenu.classList.add('d-none');
      syncPassengerLabel();
      if (state.step === 'plan') {
        updateTripHeader();
        queueQuotes();
      }
    });
  }
  els.paxMenu.querySelectorAll('.passengers-counter-btn').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var key = btn.getAttribute('data-hkcb-pax');
      var action = btn.getAttribute('data-action');
      var input = els[key];
      var display = els[key + 'Display'];
      var val = parseInt(input.value, 10) || 0;
      if (action === 'plus') val = Math.min(val + 1, PAX_LIMITS[key].max);
      else val = Math.max(val - 1, PAX_LIMITS[key].min);
      input.value = String(val);
      if (display) display.textContent = String(val);
      syncPassengerLabel();
    });
  });

  document.addEventListener('click', function (e) {
    closeMenus();
    if (!els.paxMenu || els.paxMenu.classList.contains('d-none')) return;
    if (e.target.closest('#hkcb-passenger-menu') || e.target.closest('#hkcb-passenger-trigger')) return;
    els.paxMenu.classList.add('d-none');
  });

  function setPlanActionsDisabled(disabled) {
    [els.addCart, els.saveContinue, els.bookNow].forEach(function (btn) {
      if (btn) btn.disabled = !!disabled;
    });
  }

  function resetInquiryButton() {
    if (els.addCart) els.addCart.innerHTML = '<i class="bi bi-send"></i> Send Enquiry';
    if (els.saveContinue) els.saveContinue.innerHTML = '<i class="bi bi-bookmark-check"></i> Save and Continue';
    if (els.bookNow) els.bookNow.innerHTML = '<i class="bi bi-calendar-check"></i> Book Now';
    updateSummary();
    autosavePaused = false;
    scheduleAutosave();
  }

  function captureBuilderState() {
    // Read the inputs: state only picks these up when "Create" is pressed.
    return {
      step: state.step,
      leadKey: state.leadKey || '',
      contactName: (els.contactName.value || '').trim(),
      contactEmail: (els.contactEmail.value || '').trim(),
      contactPhone: (els.contactPhone ? els.contactPhone.value || '' : '').trim(),
      cities: state.cities,
      travelDate: els.travelDate.value,
      days: state.days,
      dayCities: state.dayCities,
      dayTransferCities: state.dayTransferCities,
      dayItems: state.dayItems,
      adults: parseInt(els.adults.value, 10) || 2,
      children: parseInt(els.children.value, 10) || 0,
      infants: parseInt(els.infants.value, 10) || 0,
      notes: els.notes ? els.notes.value || '' : '',
    };
  }

  function isAvailableItem(item) {
    if (!item) return false;
    if (!isTransferItem(item)) return !!activityById(item.package_id);
    var route = transferById(item.transfer_route_id);
    return !!(route && route.vehicles && route.vehicles.length);
  }

  function countItems(dayItems) {
    return Object.keys(dayItems || {}).reduce(function (sum, key) {
      return sum + (dayItems[key] || []).length;
    }, 0);
  }

  function applyBuilderState(saved) {
    if (!saved || typeof saved !== 'object') return false;
    state.contactName = saved.contactName || '';
    state.contactEmail = saved.contactEmail || '';
    state.contactPhone = saved.contactPhone || '';
    if (Array.isArray(saved.cities) && saved.cities.length) {
      state.cities = saved.cities.map(function (row) {
        return {
          city: row.city || '',
          transfer_city: row.transfer_city || row.city || '',
          nights: parseInt(row.nights, 10) || 1,
        };
      });
    }
    state.travelDate = saved.travelDate || state.travelDate;
    state.days = saved.days || state.days;
    state.dayCities = saved.dayCities || {};
    state.dayTransferCities = saved.dayTransferCities || {};
    state.dayItems = {};
    var items = saved.dayItems || {};
    Object.keys(items).forEach(function (key) {
      var dayNum = parseInt(key, 10);
      state.dayItems[dayNum > 0 ? dayNum : key] = (items[key] || []).filter(isAvailableItem).map(function (item) {
        item.activity_spots = item.activity_spots || [];
        return item;
      });
    });
    if (els.contactName) els.contactName.value = state.contactName;
    if (els.contactEmail) els.contactEmail.value = state.contactEmail;
    if (els.contactPhone) els.contactPhone.value = state.contactPhone;
    if (els.travelDate && state.travelDate) els.travelDate.value = state.travelDate;
    if (els.adults) els.adults.value = String(saved.adults || 2);
    if (els.children) els.children.value = String(saved.children || 0);
    if (els.infants) els.infants.value = String(saved.infants || 0);
    if (els.adultsDisplay) els.adultsDisplay.textContent = String(saved.adults || 2);
    if (els.childrenDisplay) els.childrenDisplay.textContent = String(saved.children || 0);
    if (els.infantsDisplay) els.infantsDisplay.textContent = String(saved.infants || 0);
    if (els.notes && saved.notes) els.notes.value = saved.notes;
    renderCityRows();
    syncPassengerLabel();
    // Saves made before the step was recorded were always made from the plan, after the lead was sent.
    state.leadKey = typeof saved.leadKey === 'undefined' ? currentLeadKey() : saved.leadKey || '';
    if (saved.step === 'enquiry') {
      els.travelDate.value = saved.travelDate || '';
      return true;
    }
    if (saved.step && validateEnquiry()) return true;
    saveEnquiryState();
    showPlan();
    return true;
  }

  function showSavedNotice(info) {
    if (!els.validity) return;
    els.validity.hidden = false;
    if (els.validityUntil) {
      els.validityUntil.textContent = info && info.valid_until
        ? 'Valid until ' + info.valid_until + '. After 7 days this save is auto-deleted.'
        : 'After 7 days this save is auto-deleted.';
    }
    if (els.pdfLink) {
      if (info && info.pdf_url) {
        els.pdfLink.hidden = false;
        els.pdfLink.href = info.pdf_url;
      } else {
        els.pdfLink.hidden = true;
      }
    }
  }

  function packagePayload() {
    return {
      travel_date: state.travelDate,
      days: state.days,
      adults: parseInt(els.adults.value, 10) || 2,
      children: parseInt(els.children.value, 10) || 0,
      infants: parseInt(els.infants.value, 10) || 0,
      contact_name: state.contactName,
      contact_email: state.contactEmail,
      contact_phone: state.contactPhone,
      cities: state.cities,
      notes: els.notes ? els.notes.value || '' : '',
      days_data: buildDaysData(),
      builder_state: captureBuilderState(),
    };
  }

  function planReadyError() {
    var daysData = buildDaysData();
    if (!daysData.length) return 'Add at least one transfer or activity to your package.';
    if (!state.travelDate) return 'Please choose a travel date.';
    if (!state.contactName || !state.contactEmail || !state.contactPhone) {
      return 'Please enter your name, email and phone in the enquiry step.';
    }
    return '';
  }

  function showAuthToast(message, loginUrl, registerUrl) {
    var container = document.querySelector('.hk-cb-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.className = 'hk-cb-toast-container';
      document.body.appendChild(container);
    }
    var toast = document.createElement('div');
    toast.className = 'hk-cb-toast hk-cb-toast--warning';
    toast.innerHTML =
      '<div class="hk-cb-toast__icon"><i class="bi bi-exclamation-circle"></i></div>' +
      '<div class="hk-cb-toast__body"><p>' +
      escapeHtml(message || 'Unable to save without login or signup.') +
      '</p><div class="hk-cb-toast__actions">' +
      '<a class="hk-cb-toast__login" href="' +
      escapeHtml(loginUrl || cfg.loginUrl || '/account/login') +
      '">Login</a>' +
      '<a class="hk-cb-toast__signup" href="' +
      escapeHtml(registerUrl || cfg.registerUrl || '/account/register') +
      '">Sign up</a></div></div>' +
      '<button type="button" class="hk-cb-toast__close" aria-label="Close">&times;</button>';
    toast.querySelector('.hk-cb-toast__close').addEventListener('click', function () {
      toast.remove();
    });
    container.appendChild(toast);
  }

  function showSaveToast(message) {
    var container = document.querySelector('.hk-cb-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.className = 'hk-cb-toast-container';
      document.body.appendChild(container);
    }
    var toast = document.createElement('div');
    toast.className = 'hk-cb-toast hk-cb-toast--success';
    toast.innerHTML =
      '<div class="hk-cb-toast__icon"><i class="bi bi-check-circle"></i></div>' +
      '<div class="hk-cb-toast__body"><p>' +
      escapeHtml(message) +
      '</p></div>' +
      '<button type="button" class="hk-cb-toast__close" aria-label="Close">&times;</button>';
    toast.querySelector('.hk-cb-toast__close').addEventListener('click', function () {
      toast.remove();
    });
    container.appendChild(toast);
    setTimeout(function () {
      if (toast.parentNode) toast.remove();
    }, 5000);
  }

  function storePendingSave(payload) {
    try {
      window.sessionStorage.setItem(PENDING_SAVE_KEY, JSON.stringify(payload));
    } catch (e) {}
  }

  function readPendingSave() {
    try {
      var raw = window.sessionStorage.getItem(PENDING_SAVE_KEY);
      return raw ? JSON.parse(raw) : null;
    } catch (e) {
      return null;
    }
  }

  function clearPendingSave() {
    try {
      window.sessionStorage.removeItem(PENDING_SAVE_KEY);
    } catch (e) {}
  }

  /* ---------- Autosave of an unfinished booking (logged-in vendors) ---------- */
  var AUTOSAVE_DELAY = 1000;
  var autosaveTimer = null;
  var autosaveRequest = null;
  var autosavePaused = false;
  var savedSnapshot = '';

  function builderSnapshot() {
    return JSON.stringify(captureBuilderState());
  }

  function sendUnfinishedRequest(method, body, keepalive) {
    return fetch(cfg.unfinishedUrl, {
      method: method,
      keepalive: !!keepalive,
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': cfg.csrf,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: body,
    });
  }

  function scheduleAutosave() {
    if (!cfg.loggedIn || !cfg.unfinishedUrl || autosavePaused) return;
    clearTimeout(autosaveTimer);
    autosaveTimer = setTimeout(autosave, AUTOSAVE_DELAY);
  }

  function autosave(leaving) {
    if (!cfg.loggedIn || !cfg.unfinishedUrl || autosavePaused) return;
    var snapshot = builderSnapshot();
    if (snapshot === savedSnapshot) return;
    if (autosaveRequest && leaving !== true) {
      scheduleAutosave();
      return;
    }
    clearTimeout(autosaveTimer);
    autosaveRequest = sendUnfinishedRequest('POST', '{"builder_state":' + snapshot + '}', leaving === true)
      .then(function (res) {
        if (res.ok) savedSnapshot = snapshot;
      })
      .catch(function () {})
      .then(function () {
        autosaveRequest = null;
      });
  }

  /** Stop autosaving and wait for a running one, so it cannot recreate what the server is about to delete. */
  function pauseAutosave() {
    autosavePaused = true;
    clearTimeout(autosaveTimer);
    return autosaveRequest || Promise.resolve();
  }

  function showUnfinishedNotice(unfinished, removedItems) {
    if (!els.unfinishedNotice) return;
    var text = 'We restored your unfinished booking. Continue where you left off.';
    if (unfinished.date_expired) text += ' Your travel date has passed, so please choose a new one.';
    if (removedItems > 0) text += ' Some items are no longer available and were removed.';
    els.unfinishedNoticeText.textContent = text;
    els.unfinishedNotice.hidden = false;
  }

  function startNew() {
    els.unfinishedStartNew.disabled = true;
    pauseAutosave()
      .then(function () {
        return sendUnfinishedRequest('DELETE');
      })
      .then(function (res) {
        if (!res.ok) throw new Error('Unfinished booking not deleted');
        clearPendingSave();
        window.location.href = cfg.builderUrl;
      })
      .catch(function () {
        autosavePaused = false;
        els.unfinishedStartNew.disabled = false;
        els.unfinishedNoticeText.textContent = 'Could not start a new booking. Please try again.';
      });
  }

  function postPackageAction(url, payload, busyBtn, busyLabel) {
    setPlanActionsDisabled(true);
    if (busyBtn) busyBtn.textContent = busyLabel;
    return pauseAutosave()
      .then(function () {
        return fetch(url, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': cfg.csrf,
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: JSON.stringify(payload),
        });
      })
      .then(function (res) {
        return res.json().then(function (data) {
          return { ok: res.ok, status: res.status, data: data };
        });
      });
  }

  function submitEnquiry() {
    showError('');
    var err = planReadyError();
    if (err) {
      showError(err);
      return;
    }
    var submitUrl = cfg.submitInquiryUrl;
    if (!submitUrl) {
      showError('Inquiry form is not configured. Please refresh the page.');
      return;
    }
    postPackageAction(submitUrl, packagePayload(), els.addCart, 'Sending…')
      .then(function (result) {
        if (result.ok && result.data && result.data.success) {
          window.location.href = result.data.redirect || '/packages?tab=customize';
          return;
        }
        var msg =
          (result.data && (result.data.message || (result.data.errors && Object.values(result.data.errors).flat()[0]))) ||
          'Could not submit inquiry.';
        showError(msg);
        resetInquiryButton();
      })
      .catch(function () {
        showError('Network error. Please try again.');
        resetInquiryButton();
      });
  }

  function saveAndContinue(payload) {
    showError('');
    var err = planReadyError();
    if (err) {
      showError(err);
      return;
    }
    payload = payload || packagePayload();
    if (!cfg.loggedIn) {
      storePendingSave(payload);
      showAuthToast(
        'Unable to save without login or signup.',
        cfg.loginUrl,
        cfg.registerUrl
      );
      return;
    }
    var saveUrl = cfg.saveUrl;
    if (!saveUrl) {
      showError('Save is not configured. Please refresh the page.');
      return;
    }
    var sentSnapshot = builderSnapshot();
    postPackageAction(saveUrl, payload, els.saveContinue, 'Saving…')
      .then(function (result) {
        if (result.status === 401 || (result.data && result.data.auth_required)) {
          storePendingSave(payload);
          showAuthToast(
            (result.data && result.data.message) || 'Unable to save without login or signup.',
            (result.data && result.data.login_url) || cfg.loginUrl,
            (result.data && result.data.register_url) || cfg.registerUrl
          );
          resetInquiryButton();
          return;
        }
        if (result.ok && result.data && result.data.success) {
          clearPendingSave();
          cfg.loggedIn = true;
          savedSnapshot = sentSnapshot;
          if (els.unfinishedNotice) els.unfinishedNotice.hidden = true;
          showSavedNotice(result.data);
          showSaveToast(result.data.message || 'Saved to your account. Valid for 7 days.');
          resetInquiryButton();
          return;
        }
        var msg =
          (result.data && (result.data.message || (result.data.errors && Object.values(result.data.errors).flat()[0]))) ||
          'Could not save this package.';
        showError(msg);
        resetInquiryButton();
      })
      .catch(function () {
        showError('Network error. Please try again.');
        resetInquiryButton();
      });
  }

  function bookNow() {
    showError('');
    var err = planReadyError();
    if (err) {
      showError(err);
      return;
    }
    var bookUrl = cfg.bookNowUrl;
    if (!bookUrl) {
      showError('Booking is not configured. Please refresh the page.');
      return;
    }
    postPackageAction(bookUrl, packagePayload(), els.bookNow, 'Booking…')
      .then(function (result) {
        if (result.ok && result.data && result.data.success && result.data.redirect) {
          window.location.href = result.data.redirect;
          return;
        }
        var msg =
          (result.data && (result.data.message || (result.data.errors && Object.values(result.data.errors).flat()[0]))) ||
          'Could not create booking.';
        showError(msg);
        resetInquiryButton();
      })
      .catch(function () {
        showError('Network error. Please try again.');
        resetInquiryButton();
      });
  }

  if (els.addCart) els.addCart.addEventListener('click', submitEnquiry);
  if (els.saveContinue) els.saveContinue.addEventListener('click', function () { saveAndContinue(); });
  if (els.bookNow) els.bookNow.addEventListener('click', bookNow);

  // Untouched blank form: nothing to save until something differs from this.
  savedSnapshot = builderSnapshot();

  if (cfg.restoreSave && cfg.restoreSave.builder_state) {
    applyBuilderState(cfg.restoreSave.builder_state);
    showSavedNotice(cfg.restoreSave);
    savedSnapshot = builderSnapshot();
  } else if (cfg.loggedIn) {
    // A save interrupted by login is newer than the unfinished booking, so it wins.
    var pending = readPendingSave();
    if (pending) {
      if (pending.builder_state) applyBuilderState(pending.builder_state);
      saveAndContinue(pending);
    } else if (cfg.restoreUnfinished && cfg.restoreUnfinished.builder_state) {
      var unfinishedState = cfg.restoreUnfinished.builder_state;
      var unfinishedItemCount = countItems(unfinishedState.dayItems);
      applyBuilderState(unfinishedState);
      showUnfinishedNotice(cfg.restoreUnfinished, unfinishedItemCount - countItems(state.dayItems));
      savedSnapshot = builderSnapshot();
    }
  }

  if (els.unfinishedStartNew) els.unfinishedStartNew.addEventListener('click', startNew);

  // Capture phase, because some builder buttons stop propagation.
  var builderRoot = document.getElementById('hk-custom-builder');
  ['input', 'change', 'click'].forEach(function (type) {
    builderRoot.addEventListener(type, scheduleAutosave, true);
  });
  window.addEventListener('pagehide', function () {
    autosave(true);
  });

  renderCityRows();
  syncPassengerLabel();
  window.addEventListener('scroll', syncSummaryDock, { passive: true });
  window.addEventListener('resize', syncSummaryDock, { passive: true });
})();
