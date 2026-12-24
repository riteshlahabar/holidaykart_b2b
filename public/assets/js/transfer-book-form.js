/**
 * Transfer booking form — redesign flow (GetYourGuide option cards, collapsible triggers, time sync, details reveal)
 */
(function () {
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

    // Force layout reflow to trigger transition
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
        if (container.children.length === 0) {
          container.remove();
        }
      });
    }

    closeBtn.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      dismissToast();
    });
  };

  function parseYmd(str) {
    if (!str) return null;
    var parts = str.split('-');
    if (parts.length !== 3) return null;
    var d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
    d.setHours(0, 0, 0, 0);
    return isNaN(d.getTime()) ? null : d;
  }

  var HK_SYMBOL_MAP = { THB: '฿', INR: '₹', USD: '$', EUR: '€', GBP: '£', AUD: 'A$', SGD: 'S$', JPY: '¥', CNY: '¥', MYR: 'RM' };

  function sourceCurrencyCode() {
    return String((window.TRANSFER_BOOKING && window.TRANSFER_BOOKING.currencyCode) || 'THB').toUpperCase();
  }

  /** Sets a price element's text/data attributes so the currency switcher can convert it live. */
  function setHkPrice(el, amount, currencyCode) {
    if (!el) return;
    currencyCode = (currencyCode || sourceCurrencyCode()).toUpperCase();
    if (!isFinite(amount) || isNaN(amount)) amount = 0;
    var configuredSymbol = window.TRANSFER_BOOKING && window.TRANSFER_BOOKING.currencySymbol;
    var symbol = currencyCode === sourceCurrencyCode() && configuredSymbol
      ? configuredSymbol
      : (HK_SYMBOL_MAP[currencyCode] || currencyCode);
    var display = symbol + ' ' + Math.round(amount).toLocaleString('en-US');

    el.classList.add('hk-price');
    el.setAttribute('data-hk-price', String(amount));
    el.setAttribute('data-hk-currency', currencyCode);
    el.setAttribute('data-hk-original-display', display);
    el.removeAttribute('data-hk-no-convert');

    if (window.hkCurrency && window.hkCurrency.getActive && window.hkCurrency.getActive()) {
      refreshHkPrices();
      return;
    }
    el.textContent = display;
  }

  function refreshHkPrices() {
    if (window.hkCurrency && window.hkCurrency.refresh) {
      window.hkCurrency.refresh();
    }
  }

  function advanceRestrictionEnabled(form) {
    if (!form) return true;
    return form.getAttribute('data-advance-restriction') !== '0';
  }

  function isClosedTravelDate(dateStr, form) {
    var selected = parseYmd(dateStr);
    if (!selected) return false;
    var today = new Date();
    today.setHours(0, 0, 0, 0);
    if (!advanceRestrictionEnabled(form)) {
      return selected < today;
    }
    var tomorrow = new Date(today);
    tomorrow.setDate(tomorrow.getDate() + 1);
    return selected <= tomorrow;
  }

  window.bindTransferTravelDateValidation = function (root) {
    var scope = root && root.querySelector ? root : document;
    var form = scope.tagName === 'FORM' ? scope : scope.querySelector('form');
    if (!form) return;

    var dateInput = form.querySelector('input[name="travel_date"]');
    if (!dateInput || dateInput.dataset.dateValidationBound === '1') return;
    dateInput.dataset.dateValidationBound = '1';

    var closedMsg = dateInput.getAttribute('data-closed-message') || 'Booking closed for today.';
    var minLabel = dateInput.getAttribute('data-min-date-label') || '';
    var inlineError = form.querySelector('.transfer-date-inline-error');

    function showInlineError() {
      var text = closedMsg + (minLabel ? ' Please select a date from ' + minLabel + ' onwards.' : '');
      if (inlineError) {
        inlineError.textContent = text;
        inlineError.classList.remove('d-none');
      } else {
        window.showGygToast(text, 'error');
      }
    }

    function clearInlineError() {
      if (inlineError) {
        inlineError.textContent = '';
        inlineError.classList.add('d-none');
      }
    }

    function rejectClosedDate() {
      showInlineError();
      dateInput.value = '';
      dateInput.focus();
    }

    if (!advanceRestrictionEnabled(form)) {
      return;
    }

    dateInput.addEventListener('change', function () {
      if (isClosedTravelDate(dateInput.value, form)) {
        rejectClosedDate();
        return;
      }
      clearInlineError();
    });

    form.addEventListener(
      'submit',
      function (e) {
        var currencyField = form.querySelector('[name="display_currency_code"]');
        if (currencyField && window.hkCurrency && window.hkCurrency.getActive) {
          currencyField.value = window.hkCurrency.getActive() || currencyField.value || sourceCurrencyCode();
        }
        if (!dateInput.value) return;
        if (isClosedTravelDate(dateInput.value, form)) {
          e.preventDefault();
          e.stopImmediatePropagation();
          rejectClosedDate();
        }
      },
      true
    );
  };

  window.initTransferBookingForm = function (root) {
    var scope = root && root.querySelector ? root : document;
    var form = scope.querySelector('#transfer-booking-form');
    if (!form) return;

    if (form.dataset.transferFormBound === '1') return;
    form.dataset.transferFormBound = '1';

    var transferCfg = window.TRANSFER_BOOKING || {};
    var transferTaxes = Array.isArray(transferCfg.taxes) ? transferCfg.taxes : [];

    function readBillingState() {
      if (!window.HkGstTax) {
        return '';
      }
      return window.HkGstTax.getBillingState(form) || window.HkGstTax.getBillingState(document);
    }

    function readSellerState() {
      if (!window.HkGstTax) {
        return 'Rajasthan';
      }
      return transferCfg.sellerState
        || window.HkGstTax.getSellerState(form)
        || window.HkGstTax.getSellerState(document);
    }

    function calculateTransferTaxes(subtotal) {
      if (window.HkGstTax) {
        return window.HkGstTax.calculateTaxes(
          transferTaxes,
          subtotal,
          readBillingState(),
          readSellerState()
        );
      }
      var breakdown = [];
      var taxAmount = 0;
      transferTaxes.forEach(function (tax) {
        var amt = Math.round(subtotal * tax.percentage / 100 * 100) / 100;
        taxAmount += amt;
        breakdown.push({ name: tax.name, percentage: tax.percentage, amount: amt });
      });
      return {
        subtotal: subtotal,
        tax_amount: Math.round(taxAmount * 100) / 100,
        total: Math.round((subtotal + taxAmount) * 100) / 100,
        breakdown: breakdown,
      };
    }

    function renderTransferTaxLines(taxResult) {
      var container = form.querySelector('#summary-tax-lines');
      var subtotalRow = form.querySelector('#summary-subtotal-row');
      if (!container) return;

      container.innerHTML = '';
      if (!taxResult.breakdown.length) {
        if (subtotalRow) subtotalRow.classList.add('d-none');
        return;
      }

      if (subtotalRow) subtotalRow.classList.remove('d-none');
      var subtotalEl = form.querySelector('#summary-subtotal-price');
      if (subtotalEl) setHkPrice(subtotalEl, taxResult.subtotal, sourceCurrencyCode());

      taxResult.breakdown.forEach(function (line) {
        var row = document.createElement('div');
        row.className = 'd-flex justify-content-between mb-2';

        var label = document.createElement('span');
        label.className = 'text-muted small';
        label.textContent = line.name + ' (' + line.percentage + '%):';

        var priceEl = document.createElement('span');
        priceEl.className = 'text-dark fw-semibold small hk-price';
        setHkPrice(priceEl, line.amount, sourceCurrencyCode());

        row.appendChild(label);
        row.appendChild(priceEl);
        container.appendChild(row);
      });
    }

    // Sidebar search elements
    var passengersInput = form.querySelector('#passengers-count-input');
    var detailsSection = form.querySelector('#traveler-details-section-wrap');
    var dateInput = form.querySelector('input[name="travel_date"]');

    // Create a hidden input for pickup_time to submit it correctly
    var hiddenTimeInp = form.querySelector('#hidden-pickup-time');
    if (!hiddenTimeInp) {
      hiddenTimeInp = document.createElement('input');
      hiddenTimeInp.type = 'hidden';
      hiddenTimeInp.name = 'pickup_time';
      hiddenTimeInp.id = 'hidden-pickup-time';
      form.appendChild(hiddenTimeInp);
    }

    // Strip name attribute from card time fields to prevent multiple pickups from submitting
    form.querySelectorAll('.js-gyg-time-field').forEach(function (inp) {
      inp.removeAttribute('name');
    });

    function applyCategoryRules() {
      var routeCategory = form.getAttribute('data-route-category') || 'arrival';
      
      var flightNumberWrapper = form.querySelector('[data-field-wrapper="flight_number"]');
      var airTicketWrapper = form.querySelector('[data-field-wrapper="air_ticket"]');
      var hotelNameWrapper = form.querySelector('[data-field-wrapper="hotel_name"]');
      var timePickerWraps = form.querySelectorAll('.gyg-time-picker-wrap');

      // Unconditionally hide starting time picker since it is collected in the cart
      timePickerWraps.forEach(function (el) {
        el.classList.add('d-none');
        var timeInp = el.querySelector('input');
        if (timeInp) {
          timeInp.removeAttribute('required');
        }
      });

      if (routeCategory === 'intercity') {
        if (flightNumberWrapper) {
          flightNumberWrapper.classList.add('d-none');
          var flightInp = flightNumberWrapper.querySelector('input');
          if (flightInp) {
            flightInp.removeAttribute('required');
            flightInp.value = '';
          }
        }
        if (airTicketWrapper) {
          airTicketWrapper.classList.add('d-none');
          var ticketInp = airTicketWrapper.querySelector('input');
          if (ticketInp) {
            ticketInp.removeAttribute('required');
            ticketInp.value = '';
          }
        }
        if (hotelNameWrapper) {
          var indicator = hotelNameWrapper.querySelector('.required-indicator');
          if (indicator) indicator.classList.add('d-none');
          var hotelInp = hotelNameWrapper.querySelector('input');
          if (hotelInp) {
            hotelInp.removeAttribute('required');
          }
        }
        if (hiddenTimeInp) {
          hiddenTimeInp.value = '';
        }
      } else {
        if (flightNumberWrapper) {
          flightNumberWrapper.classList.remove('d-none');
          var flightInp = flightNumberWrapper.querySelector('input');
          if (flightInp) {
            flightInp.setAttribute('required', 'required');
          }
        }
        if (airTicketWrapper) {
          airTicketWrapper.classList.remove('d-none');
          var ticketInp = airTicketWrapper.querySelector('input');
          if (ticketInp) {
            ticketInp.setAttribute('required', 'required');
          }
        }
        if (hotelNameWrapper) {
          var indicator = hotelNameWrapper.querySelector('.required-indicator');
          if (indicator) indicator.classList.remove('d-none');
          var hotelInp = hotelNameWrapper.querySelector('input');
          if (hotelInp) {
            hotelInp.setAttribute('required', 'required');
          }
        }
      }
    }

    applyCategoryRules();

    // Date Validation
    window.bindTransferTravelDateValidation(form);

    // Passengers dropdown toggle logic
    var dropdownTrigger = form.querySelector('#passenger-dropdown-trigger');
    var dropdownMenu = form.querySelector('.passenger-dropdown-menu');
    var dropdownClose = form.querySelector('#passenger-dropdown-close');

    if (dropdownTrigger && dropdownMenu) {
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
        });
      }

      document.addEventListener('click', function (e) {
        if (!dropdownTrigger.contains(e.target) && !dropdownMenu.contains(e.target)) {
          dropdownMenu.classList.add('d-none');
        }
      });
    }

    // Initial date subheading sync
    if (dateInput && dateInput.value) {
      updateGygDateDisplays(dateInput.value);
    }

    dateInput.addEventListener('change', function () {
      updateGygDateDisplays(dateInput.value);
      updateCardPricesAndQuantities();
    });
    dateInput.addEventListener('input', function () {
      updateGygDateDisplays(dateInput.value);
      updateCardPricesAndQuantities();
    });

    function updateGygDateDisplays(dateVal) {
      var d = parseYmd(dateVal);
      if (!d) return;
      var options = { day: '2-digit', month: '2-digit', year: 'numeric' };
      var dateStr = d.toLocaleDateString('en-GB', options);
      form.querySelectorAll('.gyg-time-date-sub').forEach(function (el) {
        el.textContent = dateStr;
      });
    }

    function getTransportTypeOptions() {
      var el = document.getElementById('transfer-transport-types');
      if (!el) return [];
      try {
        var parsed = JSON.parse(el.textContent || '[]');
        return Array.isArray(parsed) ? parsed : [];
      } catch (e) {
        return [];
      }
    }

    function getMixFromCards() {
      var mix = {};
      form.querySelectorAll('.js-car-card').forEach(function (card) {
        var type = card.getAttribute('data-vehicle-type');
        var qty = parseInt(card.getAttribute('data-user-qty'), 10) || 0;
        if (!type || qty < 1) return;
        mix[type] = (mix[type] || 0) + qty;
      });
      return mix;
    }

    function suggestMixForPassengers(passengers) {
      var options = getTransportTypeOptions();
      if (!options.length) return {};

      var mix = {};
      options.forEach(function (opt) {
        mix[opt.type] = 0;
      });

      var remaining = Math.max(1, passengers);
      var autoOptions = options.filter(function (t) { return !t.is_luxury; });
      if (!autoOptions.length) autoOptions = options.slice();

      autoOptions.sort(function (a, b) { return a.capacity - b.capacity; });
      var byCapacityDesc = autoOptions.slice().sort(function (a, b) { return b.capacity - a.capacity; });

      var guard = 0;
      while (remaining > 0 && guard < 50) {
        guard++;
        var fit = null;
        for (var i = 0; i < autoOptions.length; i++) {
          if (autoOptions[i].capacity >= remaining) {
            fit = autoOptions[i];
            break;
          }
        }
        if (fit) {
          mix[fit.type] = (mix[fit.type] || 0) + 1;
          remaining = 0;
          break;
        }
        var largest = byCapacityDesc[0];
        if (!largest) break;
        mix[largest.type] = (mix[largest.type] || 0) + 1;
        remaining -= largest.capacity;
      }

      return mix;
    }

    function totalCapacityForMix(mix) {
      var options = {};
      getTransportTypeOptions().forEach(function (opt) {
        options[opt.type] = opt;
      });
      return Object.keys(mix).reduce(function (sum, type) {
        var cap = options[type] ? options[type].capacity : 0;
        return sum + Math.max(0, parseInt(mix[type], 10) || 0) * cap;
      }, 0);
    }

    function maxAllowedCapacity(passengers, mix) {
      var options = {};
      getTransportTypeOptions().forEach(function (opt) {
        options[opt.type] = opt;
      });
      var selectedCaps = Object.keys(mix)
        .filter(function (type) { return (parseInt(mix[type], 10) || 0) > 0; })
        .map(function (type) { return options[type] ? options[type].capacity : 0; });

      var largestSelected = selectedCaps.length
        ? Math.max.apply(null, selectedCaps)
        : Math.max.apply(null, getTransportTypeOptions().map(function (o) { return o.capacity; }).concat([0]));

      return Math.max(1, passengers) + Math.max(1, largestSelected) - 1;
    }

    function syncVehicleQtyInputs() {
      var mix = getMixFromCards();
      form.querySelectorAll('.qty-input').forEach(function (inp) {
        inp.value = '0';
      });
      form.querySelectorAll('.qty-input-id').forEach(function (inp) {
        inp.value = '0';
      });
      Object.keys(mix).forEach(function (type) {
        var inp = form.querySelector('#vehicle-qty-' + type);
        if (inp) inp.value = String(mix[type]);
      });

      // Also sync per-vehicle quantities (so backend can price exact selected card)
      form.querySelectorAll('.js-car-card').forEach(function (card) {
        var vehicleId = card.getAttribute('data-id');
        if (!vehicleId) return;
        var qty = parseInt(card.getAttribute('data-user-qty'), 10) || 0;
        var inp = form.querySelector('#vehicle-id-qty-' + vehicleId);
        if (inp) inp.value = String(Math.max(0, qty));
      });
      return mix;
    }

    function applyMixToCards(mix) {
      form.querySelectorAll('.js-car-card').forEach(function (card) {
        card.setAttribute('data-user-qty', '0');
        card.classList.remove('is-in-mix', 'is-selected');
        card.classList.add('is-collapsed');
      });

      Object.keys(mix).forEach(function (type) {
        var qty = parseInt(mix[type], 10) || 0;
        if (qty < 1) return;

        var cards = Array.from(form.querySelectorAll('.js-car-card[data-vehicle-type="' + type + '"]'))
          .filter(function (card) { return card.getAttribute('data-is-luxury') !== '1'; });
        if (!cards.length) {
          cards = Array.from(form.querySelectorAll('.js-car-card[data-vehicle-type="' + type + '"]'));
        }
        if (!cards.length) return;

        cards[0].setAttribute('data-user-qty', String(qty));
        cards[0].classList.add('is-in-mix');
        cards[0].classList.remove('is-collapsed');
      });
    }

    function updateCapacityBar() {
      var bar = document.getElementById('transfer-capacity-bar');
      var label = document.getElementById('transfer-capacity-label');
      var status = document.getElementById('transfer-capacity-status');
      if (!bar || !label || !status) return;

      var passengers = getCapacityPassengers();
      var mix = getMixFromCards();
      var seats = totalCapacityForMix(mix);
      var hasVehicles = Object.keys(mix).length > 0;

      bar.classList.remove('d-none');
      label.textContent = 'Passengers: ' + passengers + ' · Seats selected: ' + seats;

      if (!hasVehicles) {
        status.textContent = 'Add vehicles';
        status.className = 'capacity-status small fw-semibold warn';
      } else if (seats < passengers) {
        status.textContent = 'Need ' + (passengers - seats) + ' more seat' + (passengers - seats > 1 ? 's' : '');
        status.className = 'capacity-status small fw-semibold warn';
      } else {
        status.textContent = 'Capacity OK';
        status.className = 'capacity-status small fw-semibold ok';
      }
    }

    function validateVehicleMix(showToast) {
      var mix = syncVehicleQtyInputs();
      var passengers = getCapacityPassengers();
      var seats = totalCapacityForMix(mix);

      if (!Object.keys(mix).length) {
        if (showToast) window.showGygToast('Please select at least one vehicle.', 'warning');
        return false;
      }
      if (seats < passengers) {
        if (showToast) {
          window.showGygToast('Selected vehicles provide ' + seats + ' seats but you have ' + passengers + ' passengers. Add another vehicle type or increase quantity.', 'warning');
        }
        return false;
      }
      if (seats > maxAllowedCapacity(passengers, mix)) {
        if (showToast) window.showGygToast('Too many vehicle seats selected. Reduce quantities to match your group size.', 'warning');
        return false;
      }
      return true;
    }

    function getCapacityPassengers() {
      var adults = parseInt(form.querySelector('#adults-count-input').value, 10) || 1;
      var children = parseInt(form.querySelector('#children-count-input').value, 10) || 0;
      return adults + children;
    }

    function sumTotalPassengers() {
      var adults = parseInt(form.querySelector('#adults-count-input').value, 10) || 1;
      var children = parseInt(form.querySelector('#children-count-input').value, 10) || 0;
      var infants = parseInt(form.querySelector('#infants-count-input').value, 10) || 0;
      return adults + children + infants;
    }

    function updatePassengerDropdownLabel() {
      var adults = parseInt(form.querySelector('#adults-count-input').value, 10) || 1;
      var children = parseInt(form.querySelector('#children-count-input').value, 10) || 0;
      var infants = parseInt(form.querySelector('#infants-count-input').value, 10) || 0;
      
      var parts = [];
      parts.push(adults + ' Adult' + (adults > 1 ? 's' : ''));
      if (children > 0) {
        parts.push(children + ' Child' + (children > 1 ? 'ren' : ''));
      }
      if (infants > 0) {
        parts.push(infants + ' Infant' + (infants > 1 ? 's' : ''));
      }
      
      var triggerLabel = form.querySelector('#passenger-dropdown-label');
      if (triggerLabel) {
        triggerLabel.textContent = parts.join(', ');
      }
    }

    function autoSuggestVehicleMix() {
      var passengers = getCapacityPassengers();
      var mix = suggestMixForPassengers(passengers);
      applyMixToCards(mix);
      updateCardPricesAndQuantities(false);
    }

    function updateCardPricesAndQuantities(resetToSuggestedMix) {
      var capacityPassengers = getCapacityPassengers();

      if (resetToSuggestedMix) {
        autoSuggestVehicleMix();
        return;
      }

      var carCards = form.querySelectorAll('.js-car-card');
      carCards.forEach(function (card) {
        var capacity = parseInt(card.getAttribute('data-capacity'), 10) || 1;
        var unitPrice = parseFloat(card.getAttribute('data-price')) || 0.0;
        var userQty = parseInt(card.getAttribute('data-user-qty'), 10);
        if (isNaN(userQty) || userQty < 0) userQty = 0;
        card.setAttribute('data-user-qty', String(userQty));

        if (userQty > 0) {
          card.classList.add('is-in-mix');
        } else {
          card.classList.remove('is-in-mix');
        }

        var valEl = card.querySelector('.js-gyg-qty-val');
        if (valEl) valEl.textContent = String(userQty);

        var minusBtn = card.querySelector('.js-gyg-qty-minus');
        if (minusBtn) minusBtn.disabled = userQty <= 0;

        var qtyLabel = card.querySelector('.gyg-qty-label');
        if (qtyLabel) {
          if (userQty > 0) {
            qtyLabel.textContent = '(x' + userQty + ' vehicle' + (userQty > 1 ? 's' : '') + ')';
            qtyLabel.classList.remove('d-none');
          } else {
            qtyLabel.textContent = '';
            qtyLabel.classList.add('d-none');
          }
        }

        var activePriceSpan = card.querySelector('.gyg-price-active');
        if (activePriceSpan) {
          setHkPrice(activePriceSpan, unitPrice * Math.max(userQty, 1), sourceCurrencyCode());
        }
      });

      syncVehicleQtyInputs();
      updateCapacityBar();

      var mix = getMixFromCards();
      var summaryBox = form.querySelector('#gyg-sidebar-summary-box');
      var summaryPlaceholder = form.querySelector('#gyg-sidebar-summary-placeholder');
      var breakdownEl = form.querySelector('#summary-vehicle-breakdown');

      if (summaryBox && summaryPlaceholder) {
        if (Object.keys(mix).length > 0) {
          var subtotal = 0;
          if (breakdownEl) {
            breakdownEl.innerHTML = '';
            form.querySelectorAll('.js-car-card').forEach(function (card) {
              var qty = parseInt(card.getAttribute('data-user-qty'), 10) || 0;
              if (qty < 1) return;
              var titleEl = card.querySelector('.gyg-option-title');
              var carName = titleEl ? titleEl.textContent.trim().split('(')[0].trim() : 'Vehicle';
              var unitPrice = parseFloat(card.getAttribute('data-price')) || 0;
              var lineTotal = unitPrice * qty;
              subtotal += lineTotal;

              var row = document.createElement('div');
              row.className = 'd-flex justify-content-between mb-2';
              var label = document.createElement('span');
              label.className = 'text-muted small';
              label.textContent = carName + (qty > 1 ? ' x' + qty : '');
              var priceEl = document.createElement('span');
              priceEl.className = 'text-dark fw-semibold small hk-price';
              setHkPrice(priceEl, lineTotal, sourceCurrencyCode());
              row.appendChild(label);
              row.appendChild(priceEl);
              breakdownEl.appendChild(row);
            });
          }

          var taxResult = calculateTransferTaxes(subtotal);
          var totalPrice = taxResult.total;

          var dateInput = form.querySelector('input[name="travel_date"]');
          var dateVal = dateInput ? dateInput.value : '';
          var formattedDate = '-';
          if (dateVal) {
            var d = parseYmd(dateVal);
            if (d) {
              formattedDate = d.toLocaleDateString('en-GB', { day: '2-digit', month: '2-digit', year: 'numeric' });
            }
          }

          var dateEl = summaryBox.querySelector('#summary-travel-date');
          var priceEl = summaryBox.querySelector('#summary-total-price-val');
          if (dateEl) dateEl.textContent = formattedDate;
          if (priceEl) setHkPrice(priceEl, totalPrice, sourceCurrencyCode());
          renderTransferTaxLines(taxResult);

          summaryBox.classList.remove('d-none');
          summaryPlaceholder.classList.add('d-none');
        } else {
          summaryBox.classList.add('d-none');
          summaryPlaceholder.classList.remove('d-none');
        }
      }

      refreshHkPrices();
    }

    // Initial load sync for passengers
    if (passengersInput) {
      var total = sumTotalPassengers();
      passengersInput.value = String(total);
      form.querySelectorAll('.js-car-card').forEach(function (card) {
        if (!card.getAttribute('data-user-qty')) {
          card.setAttribute('data-user-qty', '0');
        }
      });
      updateCardPricesAndQuantities(true);
      updatePassengerDropdownLabel();
    }

    // Passengers breakdown stepper handlers
    var steppers = form.querySelectorAll('[data-passenger-stepper]');
    steppers.forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();

        var type = btn.getAttribute('data-passenger-stepper');
        var action = btn.getAttribute('data-action');

        var countInp = form.querySelector('#' + type + '-count-input');
        var displayEl = form.querySelector('#' + type + '-display-value');
        if (!countInp || !displayEl) return;

        var currentVal = parseInt(countInp.value, 10) || 0;
        var min = type === 'adults' ? 1 : 0;
        var max = 30;

        if (action === 'plus') {
          if (currentVal < max) currentVal++;
        } else {
          if (currentVal > min) currentVal--;
        }

        countInp.value = String(currentVal);
        displayEl.textContent = String(currentVal);

        var minusBtn = btn.parentNode.querySelector('[data-action="minus"]');
        var plusBtn = btn.parentNode.querySelector('[data-action="plus"]');
        if (minusBtn) minusBtn.disabled = currentVal <= min;
        if (plusBtn) plusBtn.disabled = currentVal >= max;

        var newTotal = sumTotalPassengers();
        passengersInput.value = String(newTotal);
        updateCardPricesAndQuantities(true);
        updatePassengerDropdownLabel();
      });
    });

    // Inline car quantity adjustments
    form.querySelectorAll('.js-car-card').forEach(function (card) {
      var minusBtn = card.querySelector('.js-gyg-qty-minus');
      var plusBtn = card.querySelector('.js-gyg-qty-plus');

      if (minusBtn) {
        minusBtn.addEventListener('click', function (e) {
          e.preventDefault();
          e.stopPropagation();

          var currentQty = parseInt(card.getAttribute('data-user-qty'), 10) || 0;
          if (currentQty > 0) {
            currentQty--;
            card.setAttribute('data-user-qty', String(currentQty));
            updateCardPricesAndQuantities(false);
          }
        });
      }

      if (plusBtn) {
        plusBtn.addEventListener('click', function (e) {
          e.preventDefault();
          e.stopPropagation();

          var currentQty = parseInt(card.getAttribute('data-user-qty'), 10) || 0;
          var passengers = getCapacityPassengers();
          var nextMix = getMixFromCards();
          var type = card.getAttribute('data-vehicle-type');
          nextMix[type] = currentQty + 1;
          var nextSeats = totalCapacityForMix(nextMix);

          if (nextSeats > maxAllowedCapacity(passengers, nextMix)) {
            window.showGygToast('Too many seats for your group size. Add a different vehicle type instead.', 'warning');
            return;
          }

          if (currentQty < 10) {
            card.setAttribute('data-user-qty', String(currentQty + 1));
            card.classList.remove('is-collapsed');
            updateCardPricesAndQuantities(false);
          }
        });
      }
    });

    // Collapsible option cards trigger
    var collapseToggles = form.querySelectorAll('.js-gyg-toggle');
    collapseToggles.forEach(function (toggle) {
      toggle.addEventListener('click', function (e) {
        e.preventDefault();
        var card = toggle.closest('.js-car-card');
        if (card) {
          card.classList.toggle('is-collapsed');
        }
      });
    });

    // Time picker input sync
    var timeFields = form.querySelectorAll('.js-gyg-time-field');
    timeFields.forEach(function (tf) {
      tf.addEventListener('change', function () {
        var card = tf.closest('.js-car-card');
        if (card && parseInt(card.getAttribute('data-user-qty'), 10) > 0) {
          hiddenTimeInp.value = tf.value;
        }
      });
      tf.addEventListener('input', function () {
        var card = tf.closest('.js-car-card');
        if (card && parseInt(card.getAttribute('data-user-qty'), 10) > 0) {
          hiddenTimeInp.value = tf.value;
        }
      });
    });

    function ensureCardInMix(card) {
      var qty = parseInt(card.getAttribute('data-user-qty'), 10) || 0;
      if (qty < 1) {
        card.setAttribute('data-user-qty', '1');
        card.classList.add('is-in-mix');
        card.classList.remove('is-collapsed');
        updateCardPricesAndQuantities(false);
      }
    }

    function addTransferToCart(card, type, button, redirectAfterSuccess) {
      if (dateInput && !dateInput.value) {
        window.showGygToast('Please select a travel date.', 'warning');
        dateInput.focus();
        return;
      }

      ensureCardInMix(card);

      if (!validateVehicleMix(true)) {
        return;
      }

      var cardTime = card.querySelector('.js-gyg-time-field');
      var timeWrap = cardTime ? cardTime.closest('.gyg-time-picker-wrap') : null;
      if (cardTime && timeWrap && !timeWrap.classList.contains('d-none') && !cardTime.value) {
        window.showGygToast('Please select starting time.', 'warning');
        cardTime.focus();
        return;
      }

      if (cardTime && cardTime.value) {
        hiddenTimeInp.value = cardTime.value;
      }

      syncVehicleQtyInputs();

      var currencyField = form.querySelector('[name="display_currency_code"]');
      if (currencyField && window.hkCurrency && window.hkCurrency.getActive) {
        currencyField.value = window.hkCurrency.getActive() || currencyField.value || sourceCurrencyCode();
      }

      button.disabled = true;
      var fd = new FormData(form);
      fd.append('type', 'transfer');

      fetch('/cart/add', {
        method: 'POST',
        body: fd,
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          button.disabled = false;
          if (data.success) {
            if (redirectAfterSuccess) {
              window.location.href = '/cart';
            } else {
              window.showGygToast(data.message, 'success');
              var badge = document.querySelectorAll('.cart-count-badge');
              badge.forEach(function (b) {
                b.textContent = data.cart_count;
                b.classList.remove('d-none');
              });
            }
          } else {
            window.showGygToast(data.message || 'Failed to add item to cart.', 'error');
          }
        })
        .catch(function () {
          button.disabled = false;
          window.showGygToast('Error connecting to server. Please try again.', 'error');
        });
    }

    // Continue action inside card (Book Now)
    var continueBtns = form.querySelectorAll('.js-gyg-continue-btn');
    continueBtns.forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();

        var card = btn.closest('.js-car-card');
        var type = btn.getAttribute('data-type');
        if (!card) return;

        addTransferToCart(card, type, btn, true);
      });
    });

    // Add to Cart action inside card
    var addToCartBtns = form.querySelectorAll('.js-gyg-add-to-cart-btn');
    addToCartBtns.forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();

        var card = btn.closest('.js-car-card');
        var type = btn.getAttribute('data-type');
        if (!card) return;

        addTransferToCart(card, type, btn, false);
      });
    });

    function refreshSummaryForBillingState() {
      updateCardPricesAndQuantities(false);
    }

    form.querySelectorAll('.js-billing-state').forEach(function (select) {
      select.addEventListener('change', refreshSummaryForBillingState);
    });

    document.addEventListener('change', function (event) {
      if (!event.target || !event.target.matches('.js-billing-state')) {
        return;
      }
      if (!form.contains(event.target)) {
        return;
      }
      refreshSummaryForBillingState();
    });

    document.addEventListener('click', function (event) {
      var option = event.target && event.target.closest
        ? event.target.closest('.nice-select .option:not(.disabled)')
        : null;
      if (!option) {
        return;
      }
      var nice = option.closest('.nice-select');
      var select = nice && nice.previousElementSibling;
      if (!select || !select.matches('.js-billing-state') || !form.contains(select)) {
        return;
      }
      window.setTimeout(refreshSummaryForBillingState, 0);
    });
  };

  if (document.readyState !== 'loading') {
    var form = document.querySelector('#transfer-booking-form');
    if (form) {
      window.initTransferBookingForm(document);
    }
  } else {
    document.addEventListener('DOMContentLoaded', function () {
      var form = document.querySelector('#transfer-booking-form');
      if (form) {
        window.initTransferBookingForm(document);
      }
    });
  }
})();
