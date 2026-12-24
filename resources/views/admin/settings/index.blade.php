@extends('layouts.admin')

@section('title', 'Site Settings')
@section('page-title', 'Site Settings Configuration')

@section('content')
<div class="row">
    <div class="col-lg-10 mx-auto">
        <form action="{{ route('admin.settings.update') }}" method="POST">
            @csrf
            
            <div class="card card-custom">
                <div class="card-header p-0">
                    <ul class="nav nav-tabs card-header-tabs m-0 border-0" id="settingsTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active py-3 px-4 fw-semibold" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab" aria-controls="general" aria-selected="true">
                                <i class="bi bi-gear me-1"></i> General
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-3 px-4 fw-semibold" id="media-tab" data-bs-toggle="tab" data-bs-target="#media" type="button" role="tab" aria-controls="media" aria-selected="false">
                                <i class="bi bi-images me-1"></i> Logo & Media
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-3 px-4 fw-semibold" id="social-tab" data-bs-toggle="tab" data-bs-target="#social" type="button" role="tab" aria-controls="social" aria-selected="false">
                                <i class="bi bi-share me-1"></i> Social Links
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-3 px-4 fw-semibold" id="homepage-tab" data-bs-toggle="tab" data-bs-target="#homepage" type="button" role="tab" aria-controls="homepage" aria-selected="false">
                                <i class="bi bi-house me-1"></i> Homepage
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-3 px-4 fw-semibold" id="transfer-tab" data-bs-toggle="tab" data-bs-target="#transfer" type="button" role="tab" aria-controls="transfer" aria-selected="false">
                                <i class="bi bi-bus-front me-1"></i> Transfer
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-3 px-4 fw-semibold" id="seo-tab" data-bs-toggle="tab" data-bs-target="#seo" type="button" role="tab" aria-controls="seo" aria-selected="false">
                                <i class="bi bi-search me-1"></i> Default SEO
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-3 px-4 fw-semibold" id="points-tab" data-bs-toggle="tab" data-bs-target="#points-pane" type="button" role="tab" aria-controls="points-pane" aria-selected="false">
                                <i class="bi bi-gift me-1"></i> Points System
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-3 px-4 fw-semibold" id="whatsapp-tab" data-bs-toggle="tab" data-bs-target="#whatsapp-pane" type="button" role="tab" aria-controls="whatsapp-pane" aria-selected="false">
                                <i class="bi bi-whatsapp me-1"></i> WhatsApp API
                            </button>
                        </li>
                        @if(auth('web')->user()->isAdmin())
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-3 px-4 fw-semibold" id="razorpay-tab" data-bs-toggle="tab" data-bs-target="#razorpay-pane" type="button" role="tab" aria-controls="razorpay-pane" aria-selected="false">
                                <i class="bi bi-credit-card me-1"></i> Razorpay
                            </button>
                        </li>
                        @endif
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-3 px-4 fw-semibold" id="cart-terms-tab" data-bs-toggle="tab" data-bs-target="#cart-terms-pane" type="button" role="tab" aria-controls="cart-terms-pane" aria-selected="false">
                                <i class="bi bi-file-earmark-text me-1"></i> Cart Terms
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-3 px-4 fw-semibold" id="currency-tab" data-bs-toggle="tab" data-bs-target="#currency-pane" type="button" role="tab" aria-controls="currency-pane" aria-selected="false">
                                <i class="bi bi-currency-exchange me-1"></i> Currency Rates
                            </button>
                        </li>
                    </ul>
                </div>
                
                <div class="card-body">
                    <div class="tab-content" id="settingsTabContent">
                        
                        <!-- General Settings Tab -->
                        <div class="tab-pane fade show active" id="general" role="tabpanel" aria-labelledby="general-tab">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Site/Agency Name</label>
                                    <input type="text" class="form-control" name="site_name" value="{{ App\Models\Setting::get('site_name') }}" placeholder="e.g. GoFly Travels">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Site Email Address</label>
                                    <input type="email" class="form-control" name="contact_email" value="{{ App\Models\Setting::get('contact_email') }}" placeholder="e.g. info@gofly.com">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Contact Phone Number</label>
                                    <input type="text" class="form-control" name="contact_phone" value="{{ App\Models\Setting::get('contact_phone') }}" placeholder="e.g. +91 9876543210">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Office Address</label>
                                    <input type="text" class="form-control" name="contact_address" value="{{ App\Models\Setting::get('contact_address') }}" placeholder="e.g. 101, Beach Rd, Goa">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Footer Copyright Text</label>
                                <input type="text" class="form-control" name="footer_text" value="{{ App\Models\Setting::get('footer_text') }}" placeholder="e.g. All Rights Reserved &copy; GoFly">
                            </div>

                            @php
                                $currentFrontendTheme = App\Models\Setting::get('frontend_theme', App\Models\Setting::get('admin_theme', 'modern'));
                            @endphp
                            <hr class="my-4">
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Website Theme (Frontend)</label>
                                <p class="text-muted small mb-3">Controls the public website for customers. Classic uses a completely different header, footer, and homepage layout — not just colors. Admin panel is unchanged.</p>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="theme-option-card d-block position-relative {{ $currentFrontendTheme !== 'classic' ? 'is-selected' : '' }}">
                                        <input type="radio" name="frontend_theme" value="modern" {{ $currentFrontendTheme !== 'classic' ? 'checked' : '' }}>
                                        <div class="theme-preview modern-preview">
                                            <div class="tp-sidebar"></div>
                                            <div class="tp-main">
                                                <div class="tp-nav"></div>
                                                <div class="tp-body"><div class="tp-card"></div></div>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-start justify-content-between gap-2">
                                            <div>
                                                <div class="fw-semibold">Modern Theme</div>
                                                <div class="small text-muted">Current look — logo topbar, orange accents, CTA footer</div>
                                            </div>
                                            @if($currentFrontendTheme !== 'classic')
                                                <span class="badge text-bg-primary">Active</span>
                                            @endif
                                        </div>
                                    </label>
                                </div>
                                <div class="col-md-6">
                                    <label class="theme-option-card d-block position-relative {{ $currentFrontendTheme === 'classic' ? 'is-selected' : '' }}">
                                        <input type="radio" name="frontend_theme" value="classic" {{ $currentFrontendTheme === 'classic' ? 'checked' : '' }}>
                                        <div class="theme-preview classic-preview">
                                            <div class="tp-sidebar"></div>
                                            <div class="tp-main">
                                                <div class="tp-nav"></div>
                                                <div class="tp-body"><div class="tp-card"></div></div>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-start justify-content-between gap-2">
                                            <div>
                                                <div class="fw-semibold">Classic Theme</div>
                                                <div class="small text-muted">Centered brand header, full menu, editorial home, traditional footer</div>
                                            </div>
                                            @if($currentFrontendTheme === 'classic')
                                                <span class="badge text-bg-primary">Active</span>
                                            @endif
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Media Settings Tab -->
                        <div class="tab-pane fade" id="media" role="tabpanel" aria-labelledby="media-tab">
                            <!-- Logo Image -->
                            <div class="mb-4">
                                <label class="form-label small fw-semibold">Website Main Logo</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" name="site_logo" id="site_logo_input" value="{{ App\Models\Setting::get('site_logo') }}" placeholder="/uploads/logo.png">
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="openMediaPicker('site_logo_input', 'site_logo_preview')">Browse</button>
                                </div>
                                <div class="bg-dark p-2 mt-2 rounded d-inline-block">
                                    <img id="site_logo_preview" src="{{ App\Models\Setting::get('site_logo') ? asset(App\Models\Setting::get('site_logo')) : '' }}" class="img-fluid {{ App\Models\Setting::get('site_logo') ? '' : 'd-none' }}" style="max-height: 50px;">
                                </div>
                            </div>
                            
                            @include('admin.settings.partials.hero-banner-builder', [
                                'heroSlidesRaw' => $heroSlidesRaw ?? [],
                            ])
                            @php
                                $offerBg = App\Models\Setting::get('home_offer_banner_bg', 'assets/img/home1/home1-offer-banner-bg.jpg');
                                $offerBg = $offerBg ?: 'assets/img/home1/home1-offer-banner-bg.jpg';
                            @endphp
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Offer Banner Background</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" name="home_offer_banner_bg" id="offer_banner_bg_input" value="{{ $offerBg }}" placeholder="assets/img/home1/home1-offer-banner-bg.jpg">
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="openMediaPicker('offer_banner_bg_input', 'offer_banner_bg_preview')">Browse</button>
                                </div>
                                <img id="offer_banner_bg_preview" src="{{ asset($offerBg) }}" class="img-thumbnail mt-2" style="max-height: 80px;" alt="Offer banner preview">
                                <p class="small text-muted mb-0 mt-1">Leave blank to use the default theme image.</p>
                            </div>
                        </div>
                        
                        <!-- Social Settings Tab -->
                        <div class="tab-pane fade" id="social" role="tabpanel" aria-labelledby="social-tab">
                            <p class="small text-muted mb-3">Leave a field blank to hide that icon in the website footer.</p>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold"><i class="bi bi-facebook text-primary me-1"></i> Facebook Link</label>
                                    <input type="url" class="form-control" name="social_facebook" value="{{ App\Models\Setting::get('social_facebook') }}" placeholder="https://facebook.com/yourpage">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold"><i class="bi bi-instagram text-danger me-1"></i> Instagram Link</label>
                                    <input type="url" class="form-control" name="social_instagram" value="{{ App\Models\Setting::get('social_instagram') }}" placeholder="https://instagram.com/yourpage">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold"><i class="bi bi-twitter-x text-dark me-1"></i> Twitter / X Link</label>
                                    <input type="url" class="form-control" name="social_twitter" value="{{ App\Models\Setting::get('social_twitter') }}" placeholder="https://x.com/yourpage">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold"><i class="bi bi-youtube text-danger me-1"></i> YouTube Link</label>
                                    <input type="url" class="form-control" name="social_youtube" value="{{ App\Models\Setting::get('social_youtube') }}" placeholder="https://youtube.com/@yourchannel">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Homepage Tab -->
                        <div class="tab-pane fade" id="homepage" role="tabpanel" aria-labelledby="homepage-tab">
                            @php $homeSections = App\Support\PageSettings::sections(); @endphp
                            <h6 class="fw-semibold mb-3">Homepage Sections (show / hide)</h6>
                            <div class="row g-2 mb-4">
                                @foreach([
                                    'banner' => 'Hero Banner',
                                    'filter' => 'Search Filter',
                                    'transfers' => 'Transfer Cards',
                                    'activities' => 'Activity Cards',
                                    'testimonials' => 'Testimonials',
                                    'offer_banner' => 'Customize Package Banner',
                                    'faq' => 'FAQ',
                                    'services' => 'Services',
                                    'featured_blocks' => 'Curated Featured Sections',
                                    'offer_packages' => 'Last Minute Deals',
                                    'trip_slider' => 'Trip Slider',
                                    'hotels' => 'Featured Hotels',
                                    'blog' => 'Blog Posts',
                                    'counters' => 'Counters',
                                ] as $key => $label)
                                <div class="col-md-4 col-sm-6">
                                    <div class="form-check form-switch">
                                        <input type="hidden" name="home_section_{{ $key }}" value="0">
                                        <input class="form-check-input" type="checkbox" name="home_section_{{ $key }}" value="1" id="home_section_{{ $key }}" {{ ($homeSections[$key] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label small" for="home_section_{{ $key }}">{{ $label }}</label>
                                    </div>
                                </div>
                                @endforeach
                            </div>

                            @include('admin.settings.partials.featured-sections-builder', [
                                'featuredSectionsRaw' => $featuredSectionsRaw ?? [],
                                'packageOptions' => $packageOptions ?? collect(),
                                'hotelOptions' => $hotelOptions ?? collect(),
                            ])

                            <h6 class="fw-semibold mb-3">Offer Banner Text</h6>
                            <div class="row mb-4">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small">Tagline</label>
                                    <input type="text" class="form-control" name="home_offer_banner_tagline" value="{{ App\Models\Setting::get('home_offer_banner_tagline', 'Make Meet Happiness.') }}" placeholder="Make Meet Happiness.">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small">Title</label>
                                    <input type="text" class="form-control" name="home_offer_banner_title" value="{{ App\Models\Setting::get('home_offer_banner_title', 'Customize Your Package') }}" placeholder="Customize Your Package">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small">Button Text</label>
                                    <input type="text" class="form-control" name="home_offer_banner_btn_text" value="{{ App\Models\Setting::get('home_offer_banner_btn_text', 'Grab the Deal Now') }}">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small">Button Link</label>
                                    <input type="text" class="form-control" name="home_offer_banner_btn_link" value="{{ App\Models\Setting::get('home_offer_banner_btn_link', route('packages')) }}" placeholder="{{ route('packages') }}">
                                </div>
                            </div>

                            <h6 class="fw-semibold mb-3">Hero & Section Titles</h6>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label small">Hero Tagline</label>
                                    <input type="text" class="form-control" name="hero_tagline" value="{{ App\Models\Setting::get('hero_tagline') }}">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label small">Hero Title</label>
                                    <input type="text" class="form-control" name="hero_title" value="{{ App\Models\Setting::get('hero_title') }}">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label small">Hero Subtitle</label>
                                    <input type="text" class="form-control" name="hero_subtitle" value="{{ App\Models\Setting::get('hero_subtitle') }}">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small">Destinations Section Title</label>
                                    <input type="text" class="form-control" name="home_destinations_title" value="{{ App\Models\Setting::get('home_destinations_title') }}">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small">Featured Packages Title</label>
                                    <input type="text" class="form-control" name="home_packages_title" value="{{ App\Models\Setting::get('home_packages_title') }}">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small">Featured Hotels Title</label>
                                    <input type="text" class="form-control" name="home_hotels_title" value="{{ App\Models\Setting::get('home_hotels_title') }}">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small">Featured Hotels Subtitle</label>
                                    <input type="text" class="form-control" name="home_hotels_subtitle" value="{{ App\Models\Setting::get('home_hotels_subtitle') }}">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small">FAQ Section Title</label>
                                    <input type="text" class="form-control" name="home_faq_title" value="{{ App\Models\Setting::get('home_faq_title') }}">
                                </div>
                            </div>

                            @include('admin.settings.partials.testimonials-builder')

                            <hr>
                            <h6 class="fw-semibold mb-2">JSON Content Blocks</h6>
                            <p class="small text-muted">Edit as valid JSON arrays. Invalid JSON is ignored on save.</p>
                            @php
                                $jsonEncode = fn($key, $default) => json_encode(App\Models\Setting::get($key, $default), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
                            @endphp
                            <div class="mb-3">
                                <label class="form-label small">Services (title, text)</label>
                                <textarea class="form-control font-monospace small" name="homepage_services_json" rows="6">{{ $jsonEncode('homepage_services', App\Support\PageSettings::services()) }}</textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small">FAQs (question, answer — HTML allowed in answer)</label>
                                <textarea class="form-control font-monospace small" name="homepage_faqs_json" rows="8">{{ $jsonEncode('homepage_faqs', App\Support\PageSettings::faqs()) }}</textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small">Counters (value, suffix, label)</label>
                                <textarea class="form-control font-monospace small" name="homepage_counters_json" rows="5">{{ $jsonEncode('homepage_counters', App\Support\PageSettings::counters()) }}</textarea>
                            </div>
                        </div>

                        <!-- Transfer Settings Tab -->
                        <div class="tab-pane fade" id="transfer" role="tabpanel" aria-labelledby="transfer-tab">
                            <h6 class="fw-semibold mb-3">Transfer booking rules</h6>
                            <div class="card border mb-4">
                                <div class="card-body">
                                    <div class="form-check form-switch mb-2">
                                        <input type="hidden" name="transfer_advance_booking_restriction" value="0">
                                        <input class="form-check-input" type="checkbox" name="transfer_advance_booking_restriction" value="1" id="transfer_advance_booking_restriction"
                                            {{ App\Models\Setting::get('transfer_advance_booking_restriction', true) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="transfer_advance_booking_restriction">
                                            Require 2-day advance booking (website)
                                        </label>
                                    </div>
                                    <p class="small text-muted mb-0">
                                        When <strong>enabled</strong>, customers cannot book for today or tomorrow — earliest date is 2 days from today.
                                        When <strong>disabled</strong>, they can book from today onwards. Admin manual bookings are never restricted.
                                    </p>
                                </div>
                            </div>

                            <h6 class="fw-semibold mb-3 mt-4">Transfer page text & cancellation settings</h6>
                            <div class="card border mb-4">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label small fw-semibold">Booking Page Title</label>
                                            <input type="text" class="form-control" name="transfer_page_title" value="{{ App\Models\Setting::get('transfer_page_title', 'Book Your Transfer') }}" placeholder="Book Your Transfer">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label small fw-semibold">Booking Page Default Subtitle</label>
                                            <input type="text" class="form-control" name="transfer_page_subtitle" value="{{ App\Models\Setting::get('transfer_page_subtitle', 'Select pickup & drop-off spots, upload your air ticket, and we will confirm your transfer.') }}" placeholder="Select pickup & drop-off spots, upload your air ticket, and we will confirm your transfer.">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label small fw-semibold">Choose Options List Heading</label>
                                            <input type="text" class="form-control" name="transfer_options_title" value="{{ App\Models\Setting::get('transfer_options_title', 'Choose from available options') }}" placeholder="Choose from available options">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label small fw-semibold">Traveler Details Section Heading</label>
                                            <input type="text" class="form-control" name="transfer_details_title" value="{{ App\Models\Setting::get('transfer_details_title', 'Traveler & Trip Details') }}" placeholder="Traveler & Trip Details">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label small fw-semibold">Price Original Markup (%)</label>
                                            <input type="number" min="0" max="100" class="form-control" name="transfer_price_markup_percent" value="{{ App\Models\Setting::get('transfer_price_markup_percent', 15) }}" placeholder="15">
                                            <small class="text-muted">Markup percent used to display dynamic 'original' comparison price (e.g. 15 for 15%).</small>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label small fw-semibold">Time Picker Label</label>
                                            <input type="text" class="form-control" name="transfer_time_label" value="{{ App\Models\Setting::get('transfer_time_label', 'Select a starting time') }}" placeholder="Select a starting time">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label small fw-semibold">Option Card Cancellation Policy Line 1</label>
                                            <input type="text" class="form-control" name="transfer_cancel_policy_1" value="{{ App\Models\Setting::get('transfer_cancel_policy_1', 'Free cancellation up to 24 hours in advance for a full refund') }}" placeholder="Free cancellation up to 24 hours in advance for a full refund">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label small fw-semibold">Option Card Cancellation Policy Line 2</label>
                                            <input type="text" class="form-control" name="transfer_cancel_policy_2" value="{{ App\Models\Setting::get('transfer_cancel_policy_2', 'Reserve now & pay later to keep your travel plans flexible') }}" placeholder="Reserve now & pay later to keep your travel plans flexible">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label small fw-semibold">Sidebar Cancellation Badge Title</label>
                                            <input type="text" class="form-control" name="transfer_sidebar_cancel_title" value="{{ App\Models\Setting::get('transfer_sidebar_cancel_title', 'Free cancellation') }}" placeholder="Free cancellation">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label small fw-semibold">Sidebar Cancellation Badge Description</label>
                                            <input type="text" class="form-control" name="transfer_sidebar_cancel_desc" value="{{ App\Models\Setting::get('transfer_sidebar_cancel_desc', 'Cancel up to 24 hours in advance for a full refund') }}" placeholder="Cancel up to 24 hours in advance for a full refund">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label small fw-semibold">Sidebar Reserve Badge Title</label>
                                            <input type="text" class="form-control" name="transfer_sidebar_reserve_title" value="{{ App\Models\Setting::get('transfer_sidebar_reserve_title', 'Reserve now & pay later') }}" placeholder="Reserve now & pay later">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label small fw-semibold">Sidebar Reserve Badge Description</label>
                                            <input type="text" class="form-control" name="transfer_sidebar_reserve_desc" value="{{ App\Models\Setting::get('transfer_sidebar_reserve_desc', 'Keep your travel plans flexible — book your spot and pay nothing today.') }}" placeholder="Keep your travel plans flexible — book your spot and pay nothing today.">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <h6 class="fw-semibold mb-3 mt-4">Transfer default gallery & fallback images</h6>
                            <div class="card border mb-4">
                                <div class="card-body">
                                    <h6 class="small fw-bold text-dark border-bottom pb-2 mb-3">Default Gallery Images (5 Photos)</h6>
                                    <div class="row">
                                        @foreach(range(1, 5) as $num)
                                        @php
                                            $defaultImgPath = "assets/img/transfer/car_gallery_{$num}.png";
                                            $settingVal = App\Models\Setting::get("transfer_default_gallery_{$num}", $defaultImgPath);
                                        @endphp
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label small fw-semibold">Gallery Image {{ $num }}</label>
                                            <div class="input-group">
                                                <input type="text" class="form-control" name="transfer_default_gallery_{$num}" id="transfer_default_gallery_{$num}_input" value="{{ $settingVal }}" placeholder="{{ $defaultImgPath }}">
                                                <button type="button" class="btn btn-secondary btn-sm" onclick="openMediaPicker('transfer_default_gallery_{$num}_input', 'transfer_default_gallery_{$num}_preview')">Browse</button>
                                            </div>
                                            <img id="transfer_default_gallery_{$num}_preview" src="{{ $settingVal ? asset($settingVal) : '' }}" class="img-thumbnail mt-2 {{ $settingVal ? '' : 'd-none' }}" style="max-height: 60px;">
                                        </div>
                                        @endforeach
                                    </div>

                                    <h6 class="small fw-bold text-dark border-bottom pb-2 mt-3 mb-3">Vehicle Type Fallback Images</h6>
                                    <div class="row">
                                        @foreach(['sedan' => 'Sedan', 'muv' => 'MUV', 'van' => 'Van', 'default' => 'Default fallback'] as $type => $label)
                                        @php
                                            $fallbackPath = $type === 'sedan' ? 'assets/img/transfer/car_gallery_1.png' : ($type === 'muv' ? 'assets/img/transfer/car_gallery_2.png' : ($type === 'van' ? 'assets/img/transfer/car_gallery_3.png' : 'assets/img/transfer/car_gallery_1.png'));
                                            $settingKey = "transfer_fallback_image_{$type}";
                                            $settingVal = App\Models\Setting::get($settingKey, $fallbackPath);
                                        @endphp
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label small fw-semibold">{{ $label }} Image</label>
                                            <div class="input-group">
                                                <input type="text" class="form-control" name="{{ $settingKey }}" id="{{ $settingKey }}_input" value="{{ $settingVal }}" placeholder="{{ $fallbackPath }}">
                                                <button type="button" class="btn btn-secondary btn-sm" onclick="openMediaPicker('{{ $settingKey }}_input', '{{ $settingKey }}_preview')">Browse</button>
                                            </div>
                                            <img id="{{ $settingKey }}_preview" src="{{ $settingVal ? asset($settingVal) : '' }}" class="img-thumbnail mt-2 {{ $settingVal ? '' : 'd-none' }}" style="max-height: 60px;">
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <p class="small text-muted mt-2 mb-0">
                                View all requests under <a href="{{ route('admin.transfer-bookings.index') }}">Admin → Transfer → Bookings</a>.
                            </p>
                        </div>

                        <!-- SEO Settings Tab -->
                        <div class="tab-pane fade" id="seo" role="tabpanel" aria-labelledby="seo-tab">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Default SEO Meta Title</label>
                                <input type="text" class="form-control" name="seo_title" value="{{ App\Models\Setting::get('seo_title') }}" placeholder="Default search title">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Default SEO Meta Description</label>
                                <textarea class="form-control" name="seo_description" rows="3" placeholder="Default page description">{{ App\Models\Setting::get('seo_description') }}</textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Default SEO Meta Keywords</label>
                                <input type="text" class="form-control" name="seo_keywords" value="{{ App\Models\Setting::get('seo_keywords') }}" placeholder="goa, tour, travels, flights">
                            </div>
                        </div>

                        <!-- Points Settings Tab -->
                        <div class="tab-pane fade" id="points-pane" role="tabpanel" aria-labelledby="points-tab">
                            <h6 class="fw-semibold mb-3">Loyalty & Reward Points Settings</h6>
                            <div class="row mb-4">
                                <div class="col-md-12 mb-3">
                                    <div class="form-check form-switch">
                                        <input type="hidden" name="points_enabled" value="0">
                                        <input class="form-check-input" type="checkbox" name="points_enabled" value="1" id="points_enabled" {{ App\Models\Setting::get('points_enabled', true) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="points_enabled">Enable Points System (Earning & Redemption)</label>
                                    </div>
                                    <p class="small text-muted mb-0">Allow logged-in customers to earn points on bookings and redeem them at checkout for discounts.</p>
                                </div>
                            </div>

                            <div class="row mb-4 border-top pt-3">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Signup Points Bonus</label>
                                    <input type="number" class="form-control" name="points_signup_bonus" value="{{ App\Models\Setting::get('points_signup_bonus', 100) }}" placeholder="e.g. 100">
                                    <span class="small text-muted">Points automatically awarded to new customers upon registration.</span>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Value of 1 Point (in site currency)</label>
                                    <input type="number" step="0.01" class="form-control" name="points_value" value="{{ App\Models\Setting::get('points_value', 1.00) }}" placeholder="e.g. 1.00">
                                    <span class="small text-muted">E.g., if set to 1.00, 100 points will give ₹100 discount.</span>
                                </div>
                            </div>

                            <h6 class="fw-semibold mb-3 border-top pt-3">Earning Rules per Category</h6>
                            <div class="row mb-4">
                                <div class="col-md-6 mb-3 border-end">
                                    <label class="form-label small fw-semibold">Packages Booking Reward Type</label>
                                    <select class="form-select mb-2" name="points_earn_packages_type">
                                        <option value="percent" {{ App\Models\Setting::get('points_earn_packages_type', 'percent') === 'percent' ? 'selected' : '' }}>Percentage of Booking Amount</option>
                                        <option value="flat" {{ App\Models\Setting::get('points_earn_packages_type') === 'flat' ? 'selected' : '' }}>Flat Points per Booking</option>
                                    </select>
                                    <label class="form-label small fw-semibold">Reward Value</label>
                                    <input type="number" step="0.1" class="form-control" name="points_earn_packages_val" value="{{ App\Models\Setting::get('points_earn_packages_val', 5) }}">
                                    <span class="small text-muted">E.g., 5% points or 50 flat points.</span>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Transfers Booking Reward Type</label>
                                    <select class="form-select mb-2" name="points_earn_transfers_type">
                                        <option value="percent" {{ App\Models\Setting::get('points_earn_transfers_type', 'percent') === 'percent' ? 'selected' : '' }}>Percentage of Booking Amount</option>
                                        <option value="flat" {{ App\Models\Setting::get('points_earn_transfers_type') === 'flat' ? 'selected' : '' }}>Flat Points per Booking</option>
                                    </select>
                                    <label class="form-label small fw-semibold">Reward Value</label>
                                    <input type="number" step="0.1" class="form-control" name="points_earn_transfers_val" value="{{ App\Models\Setting::get('points_earn_transfers_val', 5) }}">
                                    <span class="small text-muted">E.g., 5% points or 50 flat points.</span>
                                </div>
                            </div>

                            <h6 class="fw-semibold mb-3 border-top pt-3">Points Offer Banner (Promotion)</h6>
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <div class="form-check form-switch mb-3">
                                        <input type="hidden" name="points_display_offer" value="0">
                                        <input class="form-check-input" type="checkbox" name="points_display_offer" value="1" id="points_display_offer" {{ App\Models\Setting::get('points_display_offer', true) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="points_display_offer">Display Points Promotion Offer Banner</label>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Offer Banner Display Text</label>
                                    <textarea class="form-control" name="points_offer_banner_text" rows="3">{{ App\Models\Setting::get('points_offer_banner_text', '🎁 Special Promo: Sign up today and get 100 points (worth ₹100) instantly! Earn 5% back in points on every booking.') }}</textarea>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Offer Banner Background Style (CSS Gradient or Color)</label>
                                    <input type="text" class="form-control" name="points_offer_bg" value="{{ App\Models\Setting::get('points_offer_bg', 'linear-gradient(135deg, #11cdef 0%, #1171ef 100%)') }}" placeholder="linear-gradient(...) or solid hex">
                                    <span class="small text-muted">Accepts standard CSS color values. Default is a premium blue gradient.</span>
                                </div>
                            </div>
                        </div>

                        <!-- WhatsApp Settings Tab -->
                        <div class="tab-pane fade" id="whatsapp-pane" role="tabpanel" aria-labelledby="whatsapp-tab">
                            <h6 class="fw-semibold mb-3">WhatsApp API Configuration</h6>
                            <p class="small text-muted mb-4">Configure settings for the OTP & Notification WhatsApp API Service to automatically send WhatsApp notifications on successful bookings.</p>
                            
                            <div class="card border mb-4">
                                <div class="card-body">
                                    <div class="form-check form-switch mb-2">
                                        <input type="hidden" name="whatsapp_enabled" value="0">
                                        <input class="form-check-input" type="checkbox" name="whatsapp_enabled" value="1" id="whatsapp_enabled"
                                            {{ App\Models\Setting::get('whatsapp_enabled', false) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="whatsapp_enabled">
                                            Enable WhatsApp Booking Notification Automation
                                        </label>
                                    </div>
                                    <p class="small text-muted mb-0">
                                        When enabled, customers will receive automated WhatsApp messages on successful package and transfer bookings.
                                    </p>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label class="form-label small fw-semibold">WhatsApp API Base URL</label>
                                    <input type="url" class="form-control" name="whatsapp_base_url" value="{{ App\Models\Setting::get('whatsapp_base_url', 'https://otp.turnkeyinfotech.live') }}" placeholder="https://otp.turnkeyinfotech.live">
                                    <div class="form-text">Must use <strong>https://</strong> (not http). Do not include <code>/send-text</code> at the end.</div>
                                    <span class="small text-muted">The root URL of the WhatsApp API service. If you get HTTP 503, restart the Node.js app in cPanel for this domain.</span>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Client ID</label>
                                    <input type="text" class="form-control" name="whatsapp_client_id" value="{{ App\Models\Setting::get('whatsapp_client_id') }}" placeholder="Enter WhatsApp instance Client ID">
                                    <span class="small text-muted">The unique ID of the WhatsApp instance.</span>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">API Key / Secret Token</label>
                                    <input type="password" class="form-control @error('whatsapp_api_key') is-invalid @enderror" name="whatsapp_api_key" value="" autocomplete="new-password" placeholder="{{ $savedSecrets['whatsapp_api_key'] ? '•••••••• (Leave blank to keep existing)' : 'Enter Secret API Key' }}">
                                    @error('whatsapp_api_key')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <span class="small text-muted">Your secret authorization key.</span>
                                </div>
                            </div>

                            <p class="small text-muted mb-0 mt-2">
                                <i class="bi bi-info-circle me-1"></i>Save your API settings with the button below, then send a test from the panel under this card.
                            </p>
                        </div>

                        <!-- Razorpay Settings Tab -->
                        @if(auth('web')->user()->isAdmin())
                        <div class="tab-pane fade" id="razorpay-pane" role="tabpanel" aria-labelledby="razorpay-tab">
                            <h6 class="fw-semibold mb-3">Razorpay Payment Gateway</h6>
                            <p class="small text-muted mb-4">
                                When enabled, cart checkout requires online payment via Razorpay. Bookings are created only after successful payment (Paid + Confirmed). Customers can also use <strong>Pay now</strong> for unpaid bookings.
                            </p>

                            <div class="card border mb-4">
                                <div class="card-body">
                                    <div class="form-check form-switch mb-2">
                                        <input type="hidden" name="razorpay_enabled" value="0">
                                        <input class="form-check-input" type="checkbox" name="razorpay_enabled" value="1" id="razorpay_enabled"
                                            {{ App\Models\Setting::get('razorpay_enabled', false) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="razorpay_enabled">
                                            Enable Razorpay (required at checkout)
                                        </label>
                                    </div>
                                    <p class="small text-muted mb-0">
                                        Leave disabled to keep the current unpaid checkout flow. Keys are required when enabled.
                                    </p>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Mode</label>
                                    <select class="form-select" name="razorpay_mode">
                                        @php $rzMode = App\Models\Setting::get('razorpay_mode', 'test'); @endphp
                                        <option value="test" {{ $rzMode === 'test' ? 'selected' : '' }}>Test</option>
                                        <option value="live" {{ $rzMode === 'live' ? 'selected' : '' }}>Live</option>
                                    </select>
                                </div>
                            </div>

                            <h6 class="fw-semibold mt-2 mb-3">Test keys</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Test Key ID</label>
                                    <input type="text" class="form-control" name="razorpay_test_key" value="{{ App\Models\Setting::get('razorpay_test_key') }}" placeholder="rzp_test_...">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Test Key Secret</label>
                                    <input type="password" class="form-control @error('razorpay_test_secret') is-invalid @enderror" name="razorpay_test_secret" value="" autocomplete="new-password" placeholder="{{ $savedSecrets['razorpay_test_secret'] ? '•••••••• (Leave blank to keep existing)' : 'Test secret' }}">
                                    @error('razorpay_test_secret')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            <h6 class="fw-semibold mt-2 mb-3">Live keys</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Live Key ID</label>
                                    <input type="text" class="form-control" name="razorpay_live_key" value="{{ App\Models\Setting::get('razorpay_live_key') }}" placeholder="rzp_live_...">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label small fw-semibold">Live Key Secret</label>
                                    <input type="password" class="form-control @error('razorpay_live_secret') is-invalid @enderror" name="razorpay_live_secret" value="" autocomplete="new-password" placeholder="{{ $savedSecrets['razorpay_live_secret'] ? '•••••••• (Leave blank to keep existing)' : 'Live secret' }}">
                                    @error('razorpay_live_secret')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                        @endif

                        <!-- Cart Terms & Conditions Tab -->
                        <div class="tab-pane fade" id="cart-terms-pane" role="tabpanel" aria-labelledby="cart-terms-tab">
                            <h6 class="fw-semibold mb-3">Cart Terms &amp; Conditions</h6>
                            <p class="small text-muted mb-4">
                                Shown as a required checkbox on the cart Order Summary before customers submit a booking. Clicking the link opens the full terms text below.
                            </p>

                            <div class="card border mb-4">
                                <div class="card-body">
                                    <div class="form-check form-switch mb-2">
                                        <input type="hidden" name="cart_terms_enabled" value="0">
                                        <input class="form-check-input" type="checkbox" name="cart_terms_enabled" value="1" id="cart_terms_enabled"
                                            {{ App\Models\Setting::get('cart_terms_enabled', true) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="cart_terms_enabled">
                                            Show Terms &amp; Conditions checkbox on cart
                                        </label>
                                    </div>
                                    <p class="small text-muted mb-0">
                                        When enabled, customers must accept the terms before submitting a booking request.
                                    </p>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold" for="cart_terms_label">Checkbox label</label>
                                @php
                                    $adminCartTermsLabel = trim((string) App\Models\Setting::get('cart_terms_label', 'I agree to the Terms & Conditions and Privacy policy'));
                                    if ($adminCartTermsLabel === '' || $adminCartTermsLabel === 'I agree to the Terms & Conditions') {
                                        $adminCartTermsLabel = 'I agree to the Terms & Conditions and Privacy policy';
                                    }
                                @endphp
                                <input type="text" class="form-control" name="cart_terms_label" id="cart_terms_label"
                                    value="{{ $adminCartTermsLabel }}"
                                    placeholder="I agree to the Terms & Conditions and Privacy policy">
                                <p class="small text-muted mb-0 mt-1">Use the phrase &ldquo;Terms &amp; Conditions&rdquo; in the label so it becomes a clickable link on the cart.</p>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold" for="cart_terms_text">Terms &amp; Conditions content</label>
                                <textarea class="form-control" name="cart_terms_text" id="cart_terms_text" rows="14"
                                    placeholder="Enter the full terms and conditions shown when customers open the link on the cart…">{{ App\Models\Setting::get('cart_terms_text') }}</textarea>
                                <p class="small text-muted mb-0 mt-1">Use the toolbar to bold, italicize, add lists, and format the terms shown on the cart.</p>
                            </div>
                        </div>

                        @include('admin.settings.partials.currency-rates')
                    </div>
                </div>
                
                <div class="card-footer d-flex justify-content-end bg-light border-top" id="settings-save-bar">
                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Save Configuration</button>
                </div>
            </div>
        </form>

        {{-- The rate fields in the Currency Rates tab belong to this form through their form attribute. --}}
        <form action="{{ route('admin.settings.currency-rates') }}" method="POST" id="currency-rates-form">
            @csrf
        </form>

        <div class="card card-custom mt-3" id="whatsapp-test-card">
            <div class="card-body">
                <h6 class="fw-semibold mb-2"><i class="bi bi-send-check me-1"></i> Send Test Bill</h6>
                <p class="small text-muted mb-3">Send a sample transfer confirmation message and PDF bill using the saved WhatsApp API settings.</p>
                <form action="{{ route('admin.settings.whatsapp.test') }}" method="POST" class="row g-3 align-items-end">
                    @csrf
                    <div class="col-md-5">
                        <label for="whatsapp_test_phone" class="form-label small fw-semibold">WhatsApp Number <span class="text-danger">*</span></label>
                        <input type="text"
                            name="test_phone"
                            id="whatsapp_test_phone"
                            class="form-control @error('test_phone') is-invalid @enderror"
                            value="{{ old('test_phone') }}"
                            placeholder="e.g. 9123456789"
                            required>
                        @error('test_phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="include_pdf" value="1" id="whatsapp_include_pdf" {{ old('include_pdf', '1') ? 'checked' : '' }}>
                            <label class="form-check-label small" for="whatsapp_include_pdf">
                                Include PDF bill (a sample, not a real booking)
                            </label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-whatsapp me-1"></i> Send Test
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@php
    $activeTab = session('settings_active_tab') ?? match (true) {
        $errors->has('razorpay_*') => 'razorpay',
        $errors->has('whatsapp_*') => 'whatsapp',
        default => null,
    };
@endphp
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const saveBar = document.getElementById('settings-save-bar');
    document.querySelectorAll('#settingsTab [data-bs-toggle="tab"]').forEach(function (tab) {
        tab.addEventListener('shown.bs.tab', function () {
            saveBar.classList.toggle('d-none', tab.id === 'currency-tab');
        });
    });

    const active = @js($activeTab);
    const tab = active ? document.getElementById(active + '-tab') : null;
    if (tab && window.bootstrap) {
        bootstrap.Tab.getOrCreateInstance(tab).show();
    }
    @if(session('settings_active_tab') === 'whatsapp')
    document.getElementById('whatsapp-test-card').scrollIntoView({ behavior: 'smooth', block: 'start' });
    @endif
});
</script>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tinymce@7.6.1/tinymce.min.js" referrerpolicy="origin"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.theme-option-card input[name="frontend_theme"]').forEach(function (input) {
        input.addEventListener('change', function () {
            document.querySelectorAll('.theme-option-card').forEach(function (card) {
                card.classList.toggle('is-selected', card.querySelector('input')?.checked);
            });
        });
    });

    if (!window.tinymce || !document.getElementById('cart_terms_text')) {
        return;
    }

    tinymce.init({
        selector: '#cart_terms_text',
        license_key: 'gpl',
        height: 420,
        menubar: false,
        branding: false,
        promotion: false,
        plugins: 'lists link autolink code',
        toolbar: 'undo redo | styles | bold italic underline | alignleft aligncenter alignright | bullist numlist | link | removeformat | code',
        content_style: 'body { font-family: Plus Jakarta Sans, system-ui, sans-serif; font-size: 14px; line-height: 1.6; }',
        convert_urls: false,
        relative_urls: false,
        setup: function (editor) {
            editor.on('change input undo redo', function () {
                editor.save();
            });
        }
    });

    var settingsForm = document.querySelector('form[action*="settings"]');
    if (settingsForm) {
        settingsForm.addEventListener('submit', function () {
            if (window.tinymce) {
                tinymce.triggerSave();
            }
        });
    }
});
</script>
@endpush

@include('admin.media.picker-modal')
@endsection
