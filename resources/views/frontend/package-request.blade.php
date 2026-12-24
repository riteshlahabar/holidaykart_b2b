@extends('layouts.frontend')

@section('title', 'Build Your Package - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))
@section('meta_description', 'Select activities and transfers, share your details, and our team will craft a custom holiday package for you.')

@section('styles')
<link rel="stylesheet" href="{{ asset('assets/css/transfer.css') }}?v=4.4">
<link rel="stylesheet" href="{{ asset('assets/css/hk-package-request.css') }}?v=11">
@endsection

@section('body_class', 'hk-pkg-req-page')

@section('content')
@php
    $contactPhone = \App\Models\Setting::get('contact_phone', '+916289684135');
    $whatsappLink = 'https://wa.me/' . preg_replace('/[^0-9]/', '', $contactPhone);
    $selectedActivityIds = old('activity_ids', []);
    $selectedTransferIds = old('transfer_route_ids', []);
    $submitRoute = request()->routeIs('package-request') ? route('package-request.submit') : route('packages.submit');
    $initAdults = (int) old('adults', 1);
    $initChildren = (int) old('children', 0);
    $initInfants = (int) old('infants', 0);
    $initPassengers = max(1, $initAdults + $initChildren + $initInfants);
@endphp

<div class="breadcrumb-section four">
    <div class="container">
        <div class="banner-content text-center">
            <ul class="breadcrumb-list">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li>Packages</li>
            </ul>
            <h1>Build Your Package</h1>
            <p class="banner-subtitle">
                Pick the activities and transfers you want — we'll put together a custom quote and get back to you shortly.
            </p>
        </div>
    </div>
</div>

<section class="hk-pkg-req-section">
    <div class="container">
        @if(session('success'))
        <div class="hk-pkg-alert hk-pkg-alert--success" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        </div>
        @endif

        @if($errors->any())
        <div class="hk-pkg-alert hk-pkg-alert--danger" role="alert">
            <strong class="d-block mb-2"><i class="bi bi-exclamation-triangle-fill me-1"></i>Please fix the following:</strong>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="row g-4 hk-pkg-req-row">
            <div class="col-lg-8">
                <form action="{{ $submitRoute }}" method="POST" class="hk-pkg-form" id="package-request-form" novalidate>
                    @csrf

                    {{-- Progress stepper --}}
                    <nav class="hk-pkg-wizard" aria-label="Package build steps" id="pkg-wizard-nav">
                        <button type="button" class="hk-pkg-wizard__step is-active" data-goto-step="1" aria-current="step">
                            <span class="hk-pkg-wizard__num">1</span>
                            <span class="hk-pkg-wizard__label">Transfers</span>
                        </button>
                        <span class="hk-pkg-wizard__line" aria-hidden="true"></span>
                        <button type="button" class="hk-pkg-wizard__step" data-goto-step="2">
                            <span class="hk-pkg-wizard__num">2</span>
                            <span class="hk-pkg-wizard__label">Activities</span>
                        </button>
                        <span class="hk-pkg-wizard__line" aria-hidden="true"></span>
                        <button type="button" class="hk-pkg-wizard__step" data-goto-step="3">
                            <span class="hk-pkg-wizard__num">3</span>
                            <span class="hk-pkg-wizard__label">Send inquiry</span>
                        </button>
                    </nav>

                    {{-- Step 1: Transfers --}}
                    <div class="hk-pkg-step is-active" id="pkg-transfers-step" data-step="1">
                        <div class="hk-pkg-step__head">
                            <span class="hk-pkg-step__badge">1</span>
                            <h2 class="hk-pkg-step__title"><i class="bi bi-car-front me-1"></i> Transfers</h2>
                            <span class="hk-pkg-step__count">{{ $transferRoutes->count() }} available</span>
                        </div>

                        @if($transferRoutes->isNotEmpty())
                        <div class="mb-3">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                <input type="search"
                                       class="form-control"
                                       id="transfer-search-input"
                                       placeholder="Search transfers by name…"
                                       autocomplete="off">
                            </div>
                            <p class="small text-muted mb-0 mt-1 d-none" id="transfer-search-empty">No transfers match your search.</p>
                        </div>
                        <div class="hk-pkg-items-list" id="transfer-items-list">
                            @foreach($transferRoutes as $route)
                            <label class="hk-pkg-check-card" data-search-text="{{ strtolower($route->title.' '.($route->duration ?? '')) }}">
                                <input type="checkbox"
                                       name="transfer_route_ids[]"
                                       value="{{ $route->id }}"
                                       data-title="{{ $route->title }}"
                                       data-type="Transfer"
                                       data-meta="{{ $route->duration ?? '' }}"
                                       {{ in_array($route->id, $selectedTransferIds) ? 'checked' : '' }}>
                                <div class="hk-pkg-check-card__inner">
                                    <span class="hk-pkg-check-card__box"></span>
                                    <div class="hk-pkg-check-card__body">
                                        <div class="hk-pkg-check-card__title">{{ $route->title }}</div>
                                        @if($route->duration)
                                        <div class="hk-pkg-check-card__meta">{{ $route->duration }}</div>
                                        @endif
                                    </div>
                                </div>
                            </label>
                            @endforeach
                        </div>
                        @else
                        <div class="hk-pkg-empty-col">
                            <i class="bi bi-car-front d-block mb-2 fs-4"></i>
                            No transfer routes available right now.
                        </div>
                        @endif

                        <div class="hk-pkg-step-nav">
                            <span></span>
                            <button type="button" class="primary-btn1 hk-pkg-next-btn" data-next-step="2">
                                <span>Next: Activities</span>
                                <span>Next: Activities</span>
                            </button>
                        </div>
                    </div>

                    {{-- Step 2: Activities --}}
                    <div class="hk-pkg-step" id="pkg-activities-step" data-step="2" hidden>
                        <div class="hk-pkg-step__head">
                            <span class="hk-pkg-step__badge">2</span>
                            <h2 class="hk-pkg-step__title"><i class="bi bi-compass me-1"></i> Activities</h2>
                            <span class="hk-pkg-step__count">{{ $activities->count() }} available</span>
                        </div>

                        @if($activities->isNotEmpty())
                        <div class="mb-3">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                <input type="search"
                                       class="form-control"
                                       id="activity-search-input"
                                       placeholder="Search activities by name or location…"
                                       autocomplete="off">
                            </div>
                            <p class="small text-muted mb-0 mt-1 d-none" id="activity-search-empty">No activities match your search.</p>
                        </div>
                        <div class="hk-pkg-items-list" id="activity-items-list">
                            @foreach($activities as $activity)
                            <label class="hk-pkg-check-card" data-search-text="{{ strtolower($activity->title.' '.($activity->location ?? '')) }}">
                                <input type="checkbox"
                                       name="activity_ids[]"
                                       value="{{ $activity->id }}"
                                       data-title="{{ $activity->title }}"
                                       data-type="Activity"
                                       data-meta="{{ $activity->location ?? '' }}"
                                       {{ in_array($activity->id, $selectedActivityIds) ? 'checked' : '' }}>
                                <div class="hk-pkg-check-card__inner">
                                    <span class="hk-pkg-check-card__box"></span>
                                    <div class="hk-pkg-check-card__body">
                                        <div class="hk-pkg-check-card__title">{{ $activity->title }}</div>
                                        @if($activity->location)
                                        <div class="hk-pkg-check-card__meta">
                                            <i class="bi bi-geo-alt"></i> {{ $activity->location }}
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </label>
                            @endforeach
                        </div>
                        @else
                        <div class="hk-pkg-empty-col">
                            <i class="bi bi-compass d-block mb-2 fs-4"></i>
                            No activities available right now.
                        </div>
                        @endif

                        <p class="hk-pkg-selection-error {{ $errors->has('selection') ? 'is-visible' : '' }}" id="selection-error">
                            @if($errors->has('selection'))
                                {{ $errors->first('selection') }}
                            @else
                                Please select at least one activity or transfer.
                            @endif
                        </p>

                        <div class="hk-pkg-step-nav">
                            <button type="button" class="hk-pkg-back-btn" data-prev-step="1">
                                <i class="bi bi-arrow-left me-1"></i> Back
                            </button>
                            <button type="button" class="primary-btn1 hk-pkg-next-btn" data-next-step="3">
                                <span>Next: Send inquiry</span>
                                <span>Next: Send inquiry</span>
                            </button>
                        </div>
                    </div>

                    {{-- Step 3: Make a inquiry --}}
                    <div class="hk-pkg-step" id="pkg-inquiry-step" data-step="3" hidden>
                        <div class="hk-pkg-step__head">
                            <span class="hk-pkg-step__badge">3</span>
                            <h2 class="hk-pkg-step__title">Make a inquiry</h2>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="customer_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text"
                                       class="form-control @error('customer_name') is-invalid @enderror"
                                       id="customer_name"
                                       name="customer_name"
                                       value="{{ old('customer_name') }}"
                                       required>
                                @error('customer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email"
                                       class="form-control @error('email') is-invalid @enderror"
                                       id="email"
                                       name="email"
                                       value="{{ old('email') }}"
                                       required>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Phone <span class="text-danger">*</span></label>
                                <input type="text"
                                       class="form-control @error('phone') is-invalid @enderror"
                                       id="phone"
                                       name="phone"
                                       value="{{ old('phone') }}"
                                       required>
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            {{-- Passengers: Adult / Child / Infant (same UI as transfer) --}}
                            <div class="col-md-6">
                                <div class="position-relative hk-pkg-passenger-wrap">
                                    <label class="form-label"><i class="bi bi-people me-1"></i>Passengers <span class="text-danger">*</span></label>
                                    <button type="button"
                                            class="form-control rounded-3 text-start bg-white d-flex align-items-center justify-content-between @error('adults') is-invalid @enderror @error('passengers') is-invalid @enderror"
                                            id="passenger-dropdown-trigger"
                                            style="height: 45px; cursor: pointer; border: 1px solid #cbd5e1;">
                                        <span id="passenger-dropdown-label" class="text-dark small fw-medium">Loading...</span>
                                        <i class="bi bi-chevron-down text-muted"></i>
                                    </button>

                                    <input type="hidden" name="passengers" id="passengers-count-input" value="{{ $initPassengers }}">

                                    <div class="passenger-dropdown-menu shadow-lg border rounded-3 p-3 bg-white d-none position-absolute w-100" style="z-index: 1050; top: 78px; left: 0; min-width: 250px;">
                                        <div class="d-flex align-items-center justify-content-between mb-3">
                                            <div class="d-flex flex-column">
                                                <span class="text-dark fw-semibold small" style="line-height: 1.2;">Adults</span>
                                                <span class="text-muted" style="font-size: 11px;">Age 12+</span>
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                <button type="button" class="passengers-counter-btn" data-passenger-stepper="adults" data-action="minus" aria-label="Decrease Adults" {{ $initAdults <= 1 ? 'disabled' : '' }}>−</button>
                                                <span class="passengers-counter-value" id="adults-display-value">{{ $initAdults }}</span>
                                                <button type="button" class="passengers-counter-btn" data-passenger-stepper="adults" data-action="plus" aria-label="Increase Adults" {{ $initAdults >= 30 ? 'disabled' : '' }}>+</button>
                                                <input type="hidden" name="adults" id="adults-count-input" value="{{ $initAdults }}">
                                            </div>
                                        </div>

                                        <div class="d-flex align-items-center justify-content-between mb-3">
                                            <div class="d-flex flex-column">
                                                <span class="text-dark fw-semibold small" style="line-height: 1.2;">Children</span>
                                                <span class="text-muted" style="font-size: 11px;">Age 2-11 yrs</span>
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                <button type="button" class="passengers-counter-btn" data-passenger-stepper="children" data-action="minus" aria-label="Decrease Children" {{ $initChildren <= 0 ? 'disabled' : '' }}>−</button>
                                                <span class="passengers-counter-value" id="children-display-value">{{ $initChildren }}</span>
                                                <button type="button" class="passengers-counter-btn" data-passenger-stepper="children" data-action="plus" aria-label="Increase Children" {{ $initChildren >= 30 ? 'disabled' : '' }}>+</button>
                                                <input type="hidden" name="children" id="children-count-input" value="{{ $initChildren }}">
                                            </div>
                                        </div>

                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <div class="d-flex flex-column">
                                                <span class="text-dark fw-semibold small" style="line-height: 1.2;">Infants</span>
                                                <span class="text-muted" style="font-size: 11px;">Age 0-2 yrs</span>
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                <button type="button" class="passengers-counter-btn" data-passenger-stepper="infants" data-action="minus" aria-label="Decrease Infants" {{ $initInfants <= 0 ? 'disabled' : '' }}>−</button>
                                                <span class="passengers-counter-value" id="infants-display-value">{{ $initInfants }}</span>
                                                <button type="button" class="passengers-counter-btn" data-passenger-stepper="infants" data-action="plus" aria-label="Increase Infants" {{ $initInfants >= 30 ? 'disabled' : '' }}>+</button>
                                                <input type="hidden" name="infants" id="infants-count-input" value="{{ $initInfants }}">
                                            </div>
                                        </div>

                                        <div class="text-end border-top pt-2 mt-2">
                                            <button type="button" class="btn btn-primary btn-sm rounded-2 px-3 fw-bold" id="passenger-dropdown-close" style="font-size: 12px; height: auto; padding: 5px 10px;">Apply</button>
                                        </div>
                                    </div>
                                    @error('adults')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    @error('passengers')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="notes" class="form-label">Notes <span class="text-muted fw-normal">(optional)</span></label>
                                <textarea class="form-control @error('notes') is-invalid @enderror"
                                          id="notes"
                                          name="notes"
                                          rows="4"
                                          placeholder="Travel dates, special requests, hotel preferences…">{{ old('notes') }}</textarea>
                                @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="hk-pkg-step-nav mt-4">
                            <button type="button" class="hk-pkg-back-btn" data-prev-step="2">
                                <i class="bi bi-arrow-left me-1"></i> Back
                            </button>
                            <button type="submit" class="primary-btn1" aria-label="Request a Personalized Quote">
                                <span>Request a Personalized Quote</span>
                                <span>Request a Personalized Quote</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Sidebar --}}
            <div class="col-lg-4 hk-pkg-sidebar-col">
                <div class="hk-pkg-sidebar">
                    <div class="hk-pkg-sidebar-card hk-pkg-how-card">
                        <h4>How it works</h4>
                        <div class="hk-pkg-how-step is-active" data-how-step="1">
                            <span class="hk-pkg-how-step__num">1</span>
                            <div class="hk-pkg-how-step__text">
                                <strong>Select transfers</strong>
                                <span>Search and pick the transfers you need.</span>
                            </div>
                        </div>
                        <div class="hk-pkg-how-step" data-how-step="2">
                            <span class="hk-pkg-how-step__num">2</span>
                            <div class="hk-pkg-how-step__text">
                                <strong>Select activities</strong>
                                <span>Search and add activities for your trip.</span>
                            </div>
                        </div>
                        <div class="hk-pkg-how-step" data-how-step="3">
                            <span class="hk-pkg-how-step__num">3</span>
                            <div class="hk-pkg-how-step__text">
                                <strong>Send inquiry</strong>
                                <span>Share your details and get a custom quote.</span>
                            </div>
                        </div>
                    </div>

                    <!-- Added Package Items Summary Box -->
                    <div class="hk-pkg-sidebar-card hk-pkg-selected-box" id="selected-items-summary-box">
                        <div class="hk-pkg-selected-box__head">
                            <div class="hk-pkg-selected-box__title">
                                <i class="bi bi-bag-check-fill"></i>
                                <span>Added Package Items</span>
                            </div>
                            <span class="hk-pkg-selected-box__badge" id="selected-items-count-badge">0 items added</span>
                        </div>

                        <div id="selected-items-list" class="hk-pkg-selected-list">
                            <!-- Dynamically rendered via JS -->
                        </div>

                        <div id="selected-items-empty" class="hk-pkg-selected-empty">
                            <i class="bi bi-plus-circle me-1"></i> No items added yet. Select transfers or activities to build your package.
                        </div>
                    </div>

                    <div class="hk-pkg-sidebar-card d-none">
                        <a href="{{ $whatsappLink }}" target="_blank" rel="noopener" class="hk-pkg-sidebar-btn hk-pkg-sidebar-btn--whatsapp">
                            <i class="bi bi-whatsapp"></i> Chat on WhatsApp
                        </a>
                        <a href="{{ route('contact') }}" class="hk-pkg-sidebar-btn hk-pkg-sidebar-btn--contact">
                            <i class="bi bi-envelope"></i> Contact Us
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
(function () {
    var form = document.getElementById('package-request-form');
    if (!form) return;

    var selectionError = document.getElementById('selection-error');
    var currentStep = 1;
    var maxReachedStep = 1;
    var stepPanels = form.querySelectorAll('.hk-pkg-step[data-step]');
    var wizardBtns = form.querySelectorAll('.hk-pkg-wizard__step');
    var howSteps = document.querySelectorAll('.hk-pkg-how-step[data-how-step]');

    function goToStep(step, options) {
        options = options || {};
        step = parseInt(step, 10) || 1;
        if (step < 1) step = 1;
        if (step > 3) step = 3;

        // Only allow jumping ahead to steps already reached, unless forced
        if (!options.force && step > maxReachedStep) {
            step = maxReachedStep;
        }

        currentStep = step;
        if (step > maxReachedStep) {
            maxReachedStep = step;
        }

        stepPanels.forEach(function (panel) {
            var panelStep = parseInt(panel.getAttribute('data-step'), 10);
            var active = panelStep === currentStep;
            panel.classList.toggle('is-active', active);
            if (active) {
                panel.removeAttribute('hidden');
            } else {
                panel.setAttribute('hidden', '');
            }
        });

        wizardBtns.forEach(function (btn) {
            var btnStep = parseInt(btn.getAttribute('data-goto-step'), 10);
            var isActive = btnStep === currentStep;
            var isDone = btnStep < currentStep;
            btn.classList.toggle('is-active', isActive);
            btn.classList.toggle('is-done', isDone);
            if (isActive) {
                btn.setAttribute('aria-current', 'step');
            } else {
                btn.removeAttribute('aria-current');
            }
            btn.disabled = btnStep > maxReachedStep;
        });

        howSteps.forEach(function (el) {
            var howStep = parseInt(el.getAttribute('data-how-step'), 10);
            el.classList.toggle('is-active', howStep === currentStep);
            el.classList.toggle('is-done', howStep < currentStep);
        });

        if (!options.silent) {
            var activePanel = form.querySelector('.hk-pkg-step[data-step="' + currentStep + '"]');
            if (activePanel) {
                activePanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
    }

    function hasAnySelection() {
        return form.querySelectorAll('input[name="activity_ids[]"]:checked, input[name="transfer_route_ids[]"]:checked').length > 0;
    }

    form.querySelectorAll('[data-next-step]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var next = parseInt(btn.getAttribute('data-next-step'), 10);
            if (next === 3 && !hasAnySelection()) {
                if (selectionError) {
                    selectionError.textContent = 'Please select at least one activity or transfer.';
                    selectionError.classList.add('is-visible');
                }
                // If on transfers with no selection, still allow going to activities;
                // only block entering inquiry without any selection.
                if (currentStep === 2) {
                    goToStep(2, { force: true, silent: true });
                    var actStep = document.getElementById('pkg-activities-step');
                    if (actStep) actStep.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    return;
                }
            }
            if (selectionError && hasAnySelection()) {
                selectionError.classList.remove('is-visible');
            }
            maxReachedStep = Math.max(maxReachedStep, next);
            goToStep(next, { force: true });
        });
    });

    form.querySelectorAll('[data-prev-step]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            goToStep(btn.getAttribute('data-prev-step'), { force: true });
        });
    });

    wizardBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = parseInt(btn.getAttribute('data-goto-step'), 10);
            if (target <= maxReachedStep) {
                goToStep(target, { force: true });
            }
        });
    });

    // Selection validation
    form.addEventListener('submit', function (e) {
        if (!hasAnySelection()) {
            e.preventDefault();
            if (selectionError) {
                selectionError.textContent = 'Please select at least one activity or transfer.';
                selectionError.classList.add('is-visible');
            }
            maxReachedStep = Math.max(maxReachedStep, 2);
            goToStep(2, { force: true });
            return;
        }
    });

    // Added Package Items summary update logic
    function escapeHtml(str) {
        var div = document.createElement('div');
        div.textContent = str || '';
        return div.innerHTML;
    }

    function updateSelectedItemsSummary() {
        var listContainer = document.getElementById('selected-items-list');
        var emptyMsg = document.getElementById('selected-items-empty');
        var countBadge = document.getElementById('selected-items-count-badge');
        if (!listContainer || !emptyMsg || !countBadge) return;

        var checkedCbs = form.querySelectorAll('input[name="activity_ids[]"]:checked, input[name="transfer_route_ids[]"]:checked');

        listContainer.innerHTML = '';
        countBadge.textContent = checkedCbs.length + ' item' + (checkedCbs.length === 1 ? '' : 's') + ' added';

        if (checkedCbs.length === 0) {
            emptyMsg.style.display = 'block';
        } else {
            emptyMsg.style.display = 'none';
            checkedCbs.forEach(function (cb) {
                var title = cb.getAttribute('data-title') || 'Selected Item';
                var type = cb.getAttribute('data-type') || 'Item';
                var meta = cb.getAttribute('data-meta') || '';
                var val = cb.value;
                var name = cb.name;

                var chip = document.createElement('div');
                chip.className = 'hk-selected-item-chip';
                chip.innerHTML = '<div class="hk-selected-item-content">' +
                    '<span class="hk-badge ' + (type === 'Transfer' ? 'hk-badge-transfer' : 'hk-badge-activity') + '">' + escapeHtml(type) + '</span>' +
                    '<div class="hk-selected-item-text">' +
                        '<span class="hk-selected-item-title">' + escapeHtml(title) + '</span>' +
                        (meta ? ' <small class="hk-selected-item-meta ms-1">(' + escapeHtml(meta) + ')</small>' : '') +
                    '</div>' +
                '</div>' +
                '<button type="button" class="hk-selected-item-remove" title="Remove ' + escapeHtml(title) + '" data-cb-name="' + escapeHtml(name) + '" data-cb-val="' + escapeHtml(val) + '">' +
                    '<i class="bi bi-x-circle-fill"></i>' +
                '</button>';
                listContainer.appendChild(chip);
            });
        }
    }

    var listContainer = document.getElementById('selected-items-list');
    if (listContainer) {
        listContainer.addEventListener('click', function (e) {
            var removeBtn = e.target.closest('.hk-selected-item-remove');
            if (removeBtn) {
                var name = removeBtn.getAttribute('data-cb-name');
                var val = removeBtn.getAttribute('data-cb-val');
                var cb = form.querySelector('input[name="' + name + '"][value="' + val + '"]');
                if (cb) {
                    cb.checked = false;
                    cb.dispatchEvent(new Event('change'));
                }
            }
        });
    }

    form.querySelectorAll('input[name="activity_ids[]"], input[name="transfer_route_ids[]"]').forEach(function (cb) {
        cb.addEventListener('change', function () {
            if (hasAnySelection() && selectionError) {
                selectionError.classList.remove('is-visible');
            }
            updateSelectedItemsSummary();
        });
    });

    updateSelectedItemsSummary();

    // Passenger dropdown (same behavior as transfer page)
    var dropdownTrigger = form.querySelector('#passenger-dropdown-trigger');
    var dropdownMenu = form.querySelector('.passenger-dropdown-menu');
    var dropdownClose = form.querySelector('#passenger-dropdown-close');

    function updatePassengerDropdownLabel() {
        var adults = parseInt(form.querySelector('#adults-count-input').value, 10) || 1;
        var children = parseInt(form.querySelector('#children-count-input').value, 10) || 0;
        var infants = parseInt(form.querySelector('#infants-count-input').value, 10) || 0;
        var total = adults + children + infants;

        var passengersInput = form.querySelector('#passengers-count-input');
        if (passengersInput) passengersInput.value = String(total);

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
        });
    });

    updatePassengerDropdownLabel();

    function bindListSearch(inputId, listId, emptyId) {
        var input = document.getElementById(inputId);
        var emptyEl = document.getElementById(emptyId);
        if (!input) return;
        input.addEventListener('input', function () {
            var query = (input.value || '').trim().toLowerCase();
            var cards = form.querySelectorAll('#' + listId + ' .hk-pkg-check-card');
            var visible = 0;
            cards.forEach(function (card) {
                var haystack = card.getAttribute('data-search-text') || '';
                var show = !query || haystack.indexOf(query) !== -1;
                card.style.display = show ? '' : 'none';
                if (show) visible += 1;
            });
            if (emptyEl) {
                emptyEl.classList.toggle('d-none', visible > 0 || !query);
            }
        });
    }

    bindListSearch('transfer-search-input', 'transfer-items-list', 'transfer-search-empty');
    bindListSearch('activity-search-input', 'activity-items-list', 'activity-search-empty');

    // Open inquiry step if returning with validation errors
    var hasFieldErrors = {{ ($errors->any() && !$errors->has('selection')) ? 'true' : 'false' }};
    var hasSelectionError = {{ $errors->has('selection') ? 'true' : 'false' }};
    if (hasFieldErrors) {
        maxReachedStep = 3;
        goToStep(3, { force: true, silent: true });
    } else if (hasSelectionError) {
        maxReachedStep = 2;
        goToStep(2, { force: true, silent: true });
    } else {
        goToStep(1, { force: true, silent: true });
    }
})();
</script>
@endsection
