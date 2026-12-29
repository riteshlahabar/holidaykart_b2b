<div id="hk-custom-builder" class="hk-custom-builder hk-bw-builder" aria-live="polite">

    {{-- Flex wrapper is inside: .d-flex would override the hidden attribute. --}}
    <div class="alert alert-info mb-3" id="hkcb-unfinished-notice" hidden>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span id="hkcb-unfinished-notice-text"></span>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="hkcb-unfinished-start-new">Start new</button>
        </div>
    </div>

    {{-- STEP 1: Enquiry (only blue-ticked fields from reference) --}}
    <section id="hkcb-step-enquiry" class="hk-bw-enquiry hk-cb-card">
        <div class="hk-bw-enquiry__head">
            <h2>Create Enquiry</h2>
            <p>Enter guest details and city-wise nights, then build transfers &amp; activities day by day. Save it to your account, book now, or send an inquiry.</p>
        </div>

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="hkcb-contact-name">Name <span class="text-danger">*</span></label>
                <input type="text" id="hkcb-contact-name" class="form-control" placeholder="Guest full name" autocomplete="name" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="hkcb-contact-email">Email <span class="text-danger">*</span></label>
                <input type="email" id="hkcb-contact-email" class="form-control" placeholder="guest@email.com" autocomplete="email" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="hkcb-contact-phone">Number <span class="text-danger">*</span></label>
                <input type="tel" id="hkcb-contact-phone" class="form-control" placeholder="+91 98765 43210" autocomplete="tel" required>
            </div>

            <div class="col-12">
                <div class="hk-bw-cities-head">
                    <h3>Trip Plan City Wise</h3>
                </div>
                <div id="hkcb-city-rows" class="hk-bw-city-rows"></div>
                <button type="button" class="hk-bw-add-city" id="hkcb-add-city">+ Add new city</button>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="hkcb-travel-date">Travel Date <span class="text-danger">*</span></label>
                <input type="date" id="hkcb-travel-date" class="form-control" min="{{ \Modules\Shared\Support\IndianDate::today()->toDateString() }}" value="{{ date('Y-m-d', strtotime('+2 days')) }}" required>
            </div>

            <div class="col-md-6 position-relative">
                <label class="form-label"><i class="bi bi-people me-1"></i> Passengers <span class="text-danger">*</span></label>
                <button type="button" class="form-control rounded-3 text-start bg-white d-flex align-items-center justify-content-between hk-cb-pax-trigger" id="hkcb-passenger-trigger" style="height: 45px; cursor: pointer; border: 1px solid #cbd5e1;">
                    <span id="hkcb-passenger-label" class="text-dark small fw-medium">2 Adults</span>
                    <i class="bi bi-chevron-down text-muted"></i>
                </button>

                <input type="hidden" id="hkcb-adults" value="2">
                <input type="hidden" id="hkcb-children" value="0">
                <input type="hidden" id="hkcb-infants" value="0">

                <div class="passenger-dropdown-menu shadow-lg border rounded-3 p-3 bg-white d-none position-absolute w-100" id="hkcb-passenger-menu" style="z-index: 1060; top: 74px; left: 0; min-width: 260px;">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="d-flex flex-column">
                            <span class="text-dark fw-semibold small" style="line-height: 1.2;">Adults</span>
                            <span class="text-muted" style="font-size: 11px;">Age 12+</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="passengers-counter-btn" data-hkcb-pax="adults" data-action="minus" aria-label="Decrease Adults">−</button>
                            <span class="passengers-counter-value" id="hkcb-adults-display">2</span>
                            <button type="button" class="passengers-counter-btn" data-hkcb-pax="adults" data-action="plus" aria-label="Increase Adults">+</button>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="d-flex flex-column">
                            <span class="text-dark fw-semibold small" style="line-height: 1.2;">Children</span>
                            <span class="text-muted" style="font-size: 11px;">Age 2–11 yrs</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="passengers-counter-btn" data-hkcb-pax="children" data-action="minus" aria-label="Decrease Children">−</button>
                            <span class="passengers-counter-value" id="hkcb-children-display">0</span>
                            <button type="button" class="passengers-counter-btn" data-hkcb-pax="children" data-action="plus" aria-label="Increase Children">+</button>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="d-flex flex-column">
                            <span class="text-dark fw-semibold small" style="line-height: 1.2;">Infants</span>
                            <span class="text-muted" style="font-size: 11px;">Age 0–2 yrs</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="passengers-counter-btn" data-hkcb-pax="infants" data-action="minus" aria-label="Decrease Infants">−</button>
                            <span class="passengers-counter-value" id="hkcb-infants-display">0</span>
                            <button type="button" class="passengers-counter-btn" data-hkcb-pax="infants" data-action="plus" aria-label="Increase Infants">+</button>
                        </div>
                    </div>

                    <div class="text-end border-top pt-2 mt-2">
                        <button type="button" class="btn btn-primary btn-sm rounded-2 px-3 fw-bold" id="hkcb-passenger-apply" style="font-size: 12px; height: auto; padding: 5px 10px;">Apply</button>
                    </div>
                </div>
            </div>
        </div>

        <p class="hk-cb-error mt-3" id="hkcb-enquiry-error" hidden></p>

        <div class="hk-bw-enquiry__actions">
            <button type="button" class="hk-bw-create-btn" id="hkcb-create-enquiry">Create</button>
        </div>

        <input type="hidden" id="hkcb-days" value="1">
        <input type="hidden" id="hkcb-notes" value="">
        <input type="hidden" id="hkcb-destination" value="">
    </section>

    {{-- STEP 2: Day-wise planner (sticky left cart + days) --}}
    <div id="hkcb-step-plan" class="hk-bw-plan" hidden>
        <div class="hk-bw-toolbar">
            <button type="button" class="hk-bw-back" id="hkcb-back-enquiry"><i class="bi bi-arrow-left"></i> Back</button>
        </div>

        <div class="hk-bw-plan-layout">
            <aside class="hk-bw-cart" id="hkcb-cart" aria-label="Inquiry price summary">
                <section class="hk-bw-summary-card" id="hkcb-summary-card">
                    <div class="hk-bw-summary-card__price">
                        <span>Total Price</span>
                        <strong id="hkcb-total" class="hk-price">—</strong>
                        <small id="hkcb-currency-hint"></small>
                    </div>

                    <div class="hk-bw-summary-card__trip">
                        <h2 id="hkcb-trip-title">Your trip</h2>
                        <button type="button" class="hk-bw-link" id="hkcb-edit-enquiry">Update trip details</button>
                        <p class="hk-bw-summary-card__meta" id="hkcb-summary-meta">—</p>
                    </div>

                    <div class="hk-bw-guest-only">
                        <div class="hk-bw-guest-card">
                            <div class="hk-bw-guest-card__avatar" aria-hidden="true"><i class="bi bi-person"></i></div>
                            <div>
                                <span class="hk-bw-guest-card__label">Guest Detail</span>
                                <strong id="hkcb-guest-name">—</strong>
                                <small id="hkcb-guest-email">—</small>
                                <small id="hkcb-guest-phone">—</small>
                            </div>
                        </div>
                    </div>

                    <div class="hk-bw-price-breakdown">
                        <div><span>Subtotal</span><strong id="hkcb-subtotal" class="hk-price">—</strong></div>
                        <div><span>Tax</span><strong id="hkcb-tax" class="hk-price">—</strong></div>
                    </div>
                    <div class="hk-cb-summary__rows" id="hkcb-summary-rows" hidden></div>
                    <p class="hk-cb-error" id="hkcb-error" hidden></p>

                    <div class="hk-bw-validity" id="hkcb-validity" hidden>
                        <strong>Valid for 7 days</strong>
                        <span id="hkcb-validity-until">After 7 days this save is auto-deleted.</span>
                        <a href="#" id="hkcb-pdf-link" hidden target="_blank" rel="noopener">
                            <i class="bi bi-file-earmark-pdf"></i> Download PDF
                        </a>
                    </div>

                    <div class="hk-bw-actions">
                        <button type="button" class="hk-bw-book-btn hk-bw-book-btn--block hk-bw-book-btn--save" id="hkcb-save-continue" disabled>
                            <i class="bi bi-bookmark-check"></i> Save and Continue
                        </button>
                        <button type="button" class="hk-bw-book-btn hk-bw-book-btn--block hk-bw-book-btn--now" id="hkcb-book-now" disabled>
                            <i class="bi bi-calendar-check"></i> Book Now
                        </button>
                        <button type="button" class="hk-bw-book-btn hk-bw-book-btn--block hk-bw-book-btn--enquiry" id="hkcb-add-cart" disabled>
                            <i class="bi bi-send"></i> Send Enquiry
                        </button>
                    </div>
                </section>
            </aside>

            <div id="hkcb-day-panels" class="hk-bw-days"></div>
        </div>
    </div>
</div>

<template id="hkcb-city-row-tpl">
    <div class="hk-bw-city-row row g-2 align-items-end">
        <div class="col-md-7">
            <label class="form-label">City <span class="text-danger">*</span></label>
            <select class="form-select hkcb-city-select">
                <option value="">Select city</option>
                @foreach(($builderData['cities'] ?? []) as $cityName)
                    <option value="{{ $cityName }}">{{ $cityName }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Night <span class="text-danger">*</span></label>
            <input type="number" class="form-control hkcb-city-nights" min="1" max="14" value="1">
        </div>
        <div class="col-md-2">
            <button type="button" class="btn btn-outline-secondary w-100 hkcb-remove-city" title="Remove city" aria-label="Remove city">
                <i class="bi bi-trash"></i>
            </button>
        </div>
    </div>
</template>

<template id="hkcb-day-panel-tpl">
    <article class="hk-bw-day-card" data-day="">
        <header class="hk-bw-day-card__head">
            <div class="hk-bw-day-card__title">
                <strong class="hkcb-day-label">Day 1</strong>
                <span class="hkcb-day-date"></span>
                <span class="hkcb-day-city"></span>
            </div>
            <div class="hk-bw-day-actions">
                <div class="hk-bw-action-wrap">
                    <button type="button" class="hk-bw-pill hkcb-open-transfers" aria-haspopup="listbox" aria-expanded="false">
                        <i class="bi bi-car-front"></i> Transfers
                    </button>
                    <div class="hk-bw-dropdown hkcb-transfer-menu" hidden>
                        <button type="button" class="hk-bw-dropdown__item hkcb-filter-transfer" data-filter="arrival">Arrival</button>
                        <button type="button" class="hk-bw-dropdown__item hkcb-filter-transfer" data-filter="departure">Departure</button>
                        <button type="button" class="hk-bw-dropdown__item hkcb-filter-transfer" data-filter="intercity">Hotel to Hotel</button>
                        <button type="button" class="hk-bw-dropdown__item hkcb-filter-transfer" data-filter="all">All transfers</button>
                    </div>
                </div>
                <button type="button" class="hk-bw-pill hkcb-open-activities">
                    <i class="bi bi-person"></i> Activities
                </button>
            </div>
        </header>

        <div class="hk-bw-picker hkcb-transfer-picker" hidden>
            <div class="hk-bw-picker__head">
                <strong>Select transfer</strong>
                <button type="button" class="hk-bw-picker__close hkcb-close-picker" aria-label="Close">&times;</button>
            </div>
            <div class="hk-bw-picker__tools">
                <select class="form-select form-select-sm hkcb-transfer-type" aria-label="Transfer type">
                    <option value="arrival">Arrival</option>
                    <option value="departure">Departure</option>
                    <option value="intercity">Hotel to Hotel</option>
                    <option value="all">All transfers</option>
                </select>
                <input type="search" class="form-control form-control-sm hkcb-transfer-search" placeholder="Search transfers…" autocomplete="off">
            </div>
            <div class="hk-cb-catalog hkcb-transfer-boxes"></div>
            <p class="hk-cb-catalog-empty text-muted small hkcb-transfer-empty" hidden>No transfers for this city.</p>
        </div>

        <div class="hk-bw-picker hkcb-activity-picker" hidden>
            <div class="hk-bw-picker__head">
                <strong>Select activity</strong>
                <button type="button" class="hk-bw-picker__close hkcb-close-picker" aria-label="Close">&times;</button>
            </div>
            <div class="hk-bw-picker__tools">
                <input type="search" class="form-control form-control-sm hkcb-activity-search" placeholder="Search activities…" autocomplete="off">
            </div>
            <div class="hk-cb-catalog hkcb-activity-boxes"></div>
            <p class="hk-cb-catalog-empty text-muted small hkcb-activity-empty" hidden>No activities for this city.</p>
        </div>

        <div class="hk-cb-items"></div>
        <p class="hk-cb-empty hk-bw-leisure">Day at Leisure — No activities planned. Free day to explore on your own.</p>
    </article>
</template>
