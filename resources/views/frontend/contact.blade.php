@extends('layouts.frontend')

@section('title', 'Contact Us | ' . \App\Models\Setting::get('site_name', 'HolidayKart') . ' Travel Concierge')
@section('meta_description', 'Get in touch with HolidayKart for premium, personalized travel experiences and high-end concierge services.')

@section('body_class', 'hk-contact-page')

@section('styles')
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&family=Inter:wght@400;500;600&family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script id="tailwind-config">
    tailwind.config = {
        darkMode: "class",
        corePlugins: {
            preflight: false,
        },
        theme: {
            extend: {
                colors: {
                    "tertiary": "#202428",
                    "surface-dim": "#cfdaf2",
                    "surface-container": "#e7eeff",
                    "on-tertiary-container": "#9fa4a7",
                    "inverse-primary": "#b0c6ff",
                    "secondary-container": "#fd761a",
                    "inverse-on-surface": "#ecf1ff",
                    "tertiary-container": "#353a3d",
                    "surface-variant": "#d8e3fb",
                    "error": "#ba1a1a",
                    "inverse-surface": "#263143",
                    "on-surface": "#111c2d",
                    "error-container": "#ffdad6",
                    "secondary-fixed-dim": "#ffb690",
                    "on-surface-variant": "#434651",
                    "tertiary-fixed-dim": "#c3c7cb",
                    "on-tertiary-fixed": "#171c1f",
                    "on-secondary-container": "#5c2400",
                    "surface-container-low": "#f0f3ff",
                    "on-secondary": "#ffffff",
                    "surface-container-lowest": "#ffffff",
                    "on-primary-fixed-variant": "#1a438e",
                    "outline-variant": "#c4c6d3",
                    "outline": "#747782",
                    "surface-tint": "#375ca8",
                    "on-background": "#111c2d",
                    "on-tertiary": "#ffffff",
                    "secondary": "#9d4300",
                    "primary-fixed": "#d9e2ff",
                    "on-error-container": "#93000a",
                    "surface-container-highest": "#d8e3fb",
                    "on-secondary-fixed": "#341100",
                    "surface": "#f9f9ff",
                    "on-primary-fixed": "#001945",
                    "on-tertiary-fixed-variant": "#43474b",
                    "surface-container-high": "#dee8ff",
                    "surface-bright": "#f9f9ff",
                    "on-primary": "#ffffff",
                    "tertiary-fixed": "#dfe3e7",
                    "on-secondary-fixed-variant": "#783200",
                    "primary-fixed-dim": "#b0c6ff",
                    "primary-container": "#003580",
                    "secondary-fixed": "#ffdbca",
                    "on-error": "#ffffff",
                    "background": "#f9f9ff",
                    "primary": "#002155",
                    "on-primary-container": "#7fa1f2"
                },
                borderRadius: {
                    "DEFAULT": "0.25rem",
                    "lg": "0.5rem",
                    "xl": "0.75rem",
                    "full": "9999px"
                },
                spacing: {
                    "gutter": "24px",
                    "stack-md": "24px",
                    "container-max": "1280px",
                    "base": "8px",
                    "section-padding": "80px",
                    "stack-lg": "48px",
                    "stack-sm": "12px"
                },
                fontFamily: {
                    "display-lg": ["Montserrat"],
                    "headline-md": ["Montserrat"],
                    "label-md": ["Inter"],
                    "headline-lg": ["Montserrat"],
                    "headline-lg-mobile": ["Montserrat"],
                    "body-md": ["Inter"],
                    "body-lg": ["Inter"]
                },
                fontSize: {
                    "display-lg": ["48px", {"lineHeight": "1.2", "letterSpacing": "-0.02em", "fontWeight": "700"}],
                    "headline-md": ["20px", {"lineHeight": "1.4", "fontWeight": "600"}],
                    "label-md": ["14px", {"lineHeight": "1.2", "letterSpacing": "0.05em", "fontWeight": "600"}],
                    "headline-lg": ["32px", {"lineHeight": "1.3", "fontWeight": "600"}],
                    "headline-lg-mobile": ["24px", {"lineHeight": "1.3", "fontWeight": "600"}],
                    "body-md": ["16px", {"lineHeight": "1.5", "fontWeight": "400"}],
                    "body-lg": ["18px", {"lineHeight": "1.6", "fontWeight": "400"}]
                }
            },
        },
    }
</script>
<link rel="stylesheet" href="{{ asset('assets/css/hk-contact.css') }}?v=1">
@endsection

@section('content')
@php
    $whatsappLink = 'https://wa.me/' . preg_replace('/[^0-9]/', '', $contactPhone);
    $facebookUrl = \App\Models\Setting::get('social_facebook') ?: \App\Models\Setting::get('facebook_url');
    $instagramUrl = \App\Models\Setting::get('social_instagram') ?: \App\Models\Setting::get('instagram_url');
    $youtubeUrl = \App\Models\Setting::get('social_youtube') ?: \App\Models\Setting::get('youtube_url');
@endphp

<div class="hk-contact bg-surface font-body-md text-on-surface">
    {{-- Hero --}}
    <header class="relative w-full h-[320px] md:h-[400px] flex flex-col items-center justify-center text-center px-gutter overflow-hidden">
        <div class="absolute inset-0 z-0">
            <div class="w-full h-full bg-cover bg-center transition-transform duration-1000 hover:scale-105" style="background-image: url('https://lh3.googleusercontent.com/aida-public/AB6AXuBUcZQr2YldhnxsEKRZ8-0yL5IB6T05yAGnrVUHlJav5j6lnLHToStNJ8JLtny_PIzthXTMmSQszXoZQvpPi5jvXUBiYchPHRNHhoR_9gsboMgjwXp-k-ZH0Ka2A9p5fi6fOpmIerP2iI5NjvYRrsIqNRJo3k_DrSsefo9gxwQo1bG0bipnJcsi_XyB-3RVnstUbvIZXWEKCfgyVEu7RWyUzqCRYlXnj4HKx73dDnm6ut9p7fSpZJkZD0W0E3B6Oxv4GvQstlJBtQ')" role="img" aria-label="Aerial view of a serene turquoise beach at sunset"></div>
            <div class="absolute inset-0 bg-primary/40 backdrop-blur-[2px]"></div>
        </div>
        <div class="relative z-10 text-white">
            <h1 class="font-display-lg text-[32px] md:text-display-lg mb-4">Contact Us</h1>
            <nav class="flex items-center justify-center gap-2 font-label-md text-label-md opacity-90" aria-label="Breadcrumb">
                <a class="hover:underline text-white no-underline" href="{{ route('home') }}">Home</a>
                <span class="material-symbols-outlined hk-contact-icon-sm">chevron_right</span>
                <span class="font-bold">Contact</span>
            </nav>
        </div>
    </header>

    {{-- Contact Info Cards --}}
    <section class="max-w-container-max mx-auto -mt-16 md:-mt-20 relative z-20 px-gutter">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-gutter">
            <div class="hk-contact-glass p-8 rounded-xl hk-contact-shadow flex flex-col items-center text-center transition-transform hover:-translate-y-2">
                <div class="w-16 h-16 bg-primary-fixed rounded-full flex items-center justify-center mb-6">
                    <span class="material-symbols-outlined text-primary hk-contact-icon-lg">location_on</span>
                </div>
                <h3 class="font-headline-md text-headline-md text-primary mb-2">Our Address</h3>
                <p class="font-body-md text-on-surface-variant mb-0">{{ $contactAddress }}</p>
            </div>

            <div class="hk-contact-glass p-8 rounded-xl hk-contact-shadow flex flex-col items-center text-center transition-transform hover:-translate-y-2 border-b-4 border-secondary">
                <div class="w-16 h-16 bg-secondary-fixed rounded-full flex items-center justify-center mb-6">
                    <span class="material-symbols-outlined text-secondary hk-contact-icon-lg">phone_iphone</span>
                </div>
                <h3 class="font-headline-md text-headline-md text-primary mb-2">Phone / WhatsApp</h3>
                <a href="tel:{{ $contactPhone }}" class="font-body-md text-on-surface-variant mb-4 no-underline hover:text-primary">{{ $contactPhone }}</a>
                <a class="flex items-center gap-2 font-label-md text-label-md text-secondary hover:underline no-underline" href="{{ $whatsappLink }}" target="_blank" rel="noopener noreferrer">
                    <span class="material-symbols-outlined hk-contact-icon-md">chat</span>
                    Chat on WhatsApp
                </a>
            </div>

            <div class="hk-contact-glass p-8 rounded-xl hk-contact-shadow flex flex-col items-center text-center transition-transform hover:-translate-y-2 md:col-span-2 lg:col-span-1">
                <div class="w-16 h-16 bg-primary-fixed rounded-full flex items-center justify-center mb-6">
                    <span class="material-symbols-outlined text-primary hk-contact-icon-lg">mail</span>
                </div>
                <h3 class="font-headline-md text-headline-md text-primary mb-2">Email Us</h3>
                <a href="mailto:{{ $contactEmail }}" class="font-body-md text-on-surface-variant no-underline hover:text-primary">{{ $contactEmail }}</a>
                <p class="font-label-md text-[12px] text-outline mt-2 italic mb-0">We respond within 24 hours</p>
            </div>
        </div>
    </section>

    {{-- Form + Sidebar --}}
    <section class="max-w-container-max mx-auto py-section-padding px-gutter">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-16 items-start">
            <div class="lg:col-span-8 bg-white p-6 md:p-10 rounded-2xl hk-contact-shadow">
                <div class="mb-10">
                    <h2 class="font-headline-lg text-headline-lg-mobile md:text-headline-lg text-primary mb-2">Send Us a Message</h2>
                    <div class="h-1 w-20 bg-secondary rounded-full"></div>
                </div>

                @if(session('success'))
                <div class="hk-contact-alert hk-contact-alert--success mb-8" role="alert">
                    <span class="material-symbols-outlined">check_circle</span>
                    <span>{{ session('success') }}</span>
                </div>
                @endif

                @if($errors->any())
                <div class="hk-contact-alert hk-contact-alert--error mb-8" role="alert">
                    <span class="material-symbols-outlined">error</span>
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <form action="{{ route('contact.submit') }}" method="POST" class="space-y-8" id="hk-contact-form">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div class="space-y-2">
                            <label class="font-label-md text-label-md text-on-surface-variant block" for="contact-name">Full Name <span class="text-error">*</span></label>
                            <input id="contact-name" name="name" value="{{ old('name') }}" required class="w-full px-4 py-3 bg-white border border-outline-variant rounded-lg font-body-md hk-contact-focus outline-none transition-all @error('name') is-invalid border-error @enderror" placeholder="John Doe" type="text"/>
                            @error('name')<p class="text-error mb-0 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div class="space-y-2">
                            <label class="font-label-md text-label-md text-on-surface-variant block" for="contact-email">Email Address <span class="text-error">*</span></label>
                            <input id="contact-email" name="email" value="{{ old('email') }}" required class="w-full px-4 py-3 bg-white border border-outline-variant rounded-lg font-body-md hk-contact-focus outline-none transition-all @error('email') is-invalid border-error @enderror" placeholder="john@example.com" type="email"/>
                            @error('email')<p class="text-error mb-0 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div class="space-y-2">
                            <label class="font-label-md text-label-md text-on-surface-variant block" for="contact-phone">Phone Number</label>
                            <input id="contact-phone" name="phone" value="{{ old('phone') }}" class="w-full px-4 py-3 bg-white border border-outline-variant rounded-lg font-body-md hk-contact-focus outline-none transition-all @error('phone') is-invalid border-error @enderror" placeholder="+91 99999 99999" type="tel"/>
                            @error('phone')<p class="text-error mb-0 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div class="space-y-2">
                            <label class="font-label-md text-label-md text-on-surface-variant block" for="contact-subject">Subject</label>
                            <input id="contact-subject" name="subject" value="{{ old('subject') }}" class="w-full px-4 py-3 bg-white border border-outline-variant rounded-lg font-body-md hk-contact-focus outline-none transition-all @error('subject') is-invalid border-error @enderror" placeholder="e.g. Thailand Tour Inquiry" type="text"/>
                            @error('subject')<p class="text-error mb-0 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="font-label-md text-label-md text-on-surface-variant block" for="contact-message">Your Message <span class="text-error">*</span></label>
                        <textarea id="contact-message" name="message" required class="w-full px-4 py-3 bg-white border border-outline-variant rounded-lg font-body-md hk-contact-focus outline-none transition-all resize-none @error('message') is-invalid border-error @enderror" placeholder="Tell us about your travel requirements, preferred destinations, dates, group size..." rows="6">{{ old('message') }}</textarea>
                        @error('message')<p class="text-error mb-0 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <button class="w-full md:w-auto px-10 py-4 bg-secondary text-white font-label-md text-label-md rounded-lg hover:shadow-lg hover:opacity-90 active:scale-95 transition-all flex items-center justify-center gap-3 border-0 cursor-pointer" type="submit" id="hk-contact-submit">
                        Send Message
                        <span class="material-symbols-outlined hk-contact-icon-md">send</span>
                    </button>
                </form>
            </div>

            <aside class="lg:col-span-4 space-y-gutter">
                <div class="bg-surface-container-low p-8 rounded-2xl">
                    <h2 class="font-headline-md text-headline-md text-primary mb-8">Why Choose Us?</h2>
                    <div class="space-y-6">
                        <div class="flex gap-4">
                            <div class="flex-shrink-0">
                                <span class="material-symbols-outlined text-primary bg-primary-fixed p-2 rounded-lg">verified_user</span>
                            </div>
                            <div>
                                <h4 class="font-label-md text-label-md text-primary mb-1">Trusted &amp; Verified</h4>
                                <p class="text-sm text-on-surface-variant mb-0">All our packages are verified by experienced travel experts.</p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="flex-shrink-0">
                                <span class="material-symbols-outlined text-primary bg-primary-fixed p-2 rounded-lg">support_agent</span>
                            </div>
                            <div>
                                <h4 class="font-label-md text-label-md text-primary mb-1">24/7 Support</h4>
                                <p class="text-sm text-on-surface-variant mb-0">Our team is available round the clock for any assistance.</p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="flex-shrink-0">
                                <span class="material-symbols-outlined text-primary bg-primary-fixed p-2 rounded-lg">payments</span>
                            </div>
                            <div>
                                <h4 class="font-label-md text-label-md text-primary mb-1">Best Price Guarantee</h4>
                                <p class="text-sm text-on-surface-variant mb-0">We offer the best prices with no hidden charges or fees.</p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="flex-shrink-0">
                                <span class="material-symbols-outlined text-primary bg-primary-fixed p-2 rounded-lg">travel_explore</span>
                            </div>
                            <div>
                                <h4 class="font-label-md text-label-md text-primary mb-1">Personalized Itineraries</h4>
                                <p class="text-sm text-on-surface-variant mb-0">Custom travel plans tailored exactly to your preferences.</p>
                            </div>
                        </div>
                    </div>
                </div>

                @if($facebookUrl || $instagramUrl || $youtubeUrl)
                <div class="bg-white p-8 rounded-2xl border border-outline-variant">
                    <h2 class="font-label-md text-label-md text-primary mb-6">Follow Us</h2>
                    <div class="flex gap-4">
                        @if($facebookUrl)
                        <a class="w-12 h-12 flex items-center justify-center rounded-full border border-outline-variant text-primary hover:bg-primary hover:text-white transition-all no-underline" href="{{ $facebookUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook">
                            <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M18.77 7.46H14.5v-1.9c0-.9.6-1.1 1-1.1h3V.5h-4.33C10.24.5 9.5 3.44 9.5 5.32v2.14H7v4.2h2.5V23h5V11.66h3.4l.87-4.2z"></path></svg>
                        </a>
                        @endif
                        @if($youtubeUrl)
                        <a class="w-12 h-12 flex items-center justify-center rounded-full border border-outline-variant text-primary hover:bg-primary hover:text-white transition-all no-underline" href="{{ $youtubeUrl }}" target="_blank" rel="noopener noreferrer" aria-label="YouTube">
                            <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"></path></svg>
                        </a>
                        @endif
                        @if($instagramUrl)
                        <a class="w-12 h-12 flex items-center justify-center rounded-full border border-outline-variant text-primary hover:bg-primary hover:text-white transition-all no-underline" href="{{ $instagramUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
                            <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"></path></svg>
                        </a>
                        @endif
                    </div>
                </div>
                @endif
            </aside>
        </div>
    </section>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        const form = document.getElementById('hk-contact-form');
        const btn = document.getElementById('hk-contact-submit');
        if (form && btn) {
            form.addEventListener('submit', function () {
                btn.disabled = true;
                btn.innerHTML = '<span class="material-symbols-outlined hk-contact-spin">sync</span> Sending...';
            });
        }

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('opacity-100', 'translate-y-0');
                    entry.target.classList.remove('opacity-0', 'translate-y-10');
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.hk-contact .hk-contact-shadow').forEach(el => {
            el.classList.add('transition-all', 'duration-700', 'opacity-0', 'translate-y-10');
            observer.observe(el);
        });
    })();
</script>
@endsection
