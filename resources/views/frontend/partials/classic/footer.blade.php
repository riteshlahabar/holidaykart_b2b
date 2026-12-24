{{-- Classic theme footer: traditional agency footer (not hk-footer CTA strip) --}}
<footer class="hkc-footer">
    <div class="hkc-footer__inquiry">
        <div class="container">
            <div class="hkc-footer__inquiry-inner">
                <div class="hkc-footer__inquiry-copy">
                    <span class="hkc-footer__eyebrow">Plan with confidence</span>
                    <h2>Book your next journey with {{ $siteName }}</h2>
                    <p>Speak with our desk — transfers, activities, and tailor-made holiday packages.</p>
                </div>
                <div class="hkc-footer__inquiry-actions">
                    <a href="{{ $whatsappLink }}?text={{ urlencode('Hi, I need help with my booking.') }}" class="hkc-footer__action" target="_blank" rel="noopener noreferrer">
                        <i class="bi bi-whatsapp"></i>
                        <span>WhatsApp Desk</span>
                    </a>
                    <a href="mailto:{{ $contactEmail }}" class="hkc-footer__action">
                        <i class="bi bi-envelope-open"></i>
                        <span>Email Concierge</span>
                    </a>
                    <a href="tel:{{ preg_replace('/\s+/', '', $contactPhone) }}" class="hkc-footer__action">
                        <i class="bi bi-telephone-outbound"></i>
                        <span>Call Us</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="hkc-footer__main">
        <div class="container">
            <div class="row gy-5">
                <div class="col-lg-4 col-md-6">
                    <a href="{{ route('home') }}" class="hkc-footer__logo">
                        <img src="{{ $headerLogo }}" alt="{{ $siteName }}">
                    </a>
                    <p class="hkc-footer__about">Trusted travel desk for curated holidays, airport transfers, and local experiences — transparent pricing, personal guidance.</p>
                    @if($contactAddress)
                        <p class="hkc-footer__meta"><i class="bi bi-geo-alt"></i> {{ $contactAddress }}</p>
                    @endif
                    @if($hasSocialLinks)
                        <ul class="hkc-footer__social">
                            @if($facebookUrl)<li><a href="{{ $facebookUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class="bx bxl-facebook"></i></a></li>@endif
                            @if($instagramUrl)<li><a href="{{ $instagramUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><i class="bx bxl-instagram-alt"></i></a></li>@endif
                            @if($twitterUrl)<li><a href="{{ $twitterUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Twitter"><i class="bx bxl-twitter"></i></a></li>@endif
                            @if($youtubeUrl)<li><a href="{{ $youtubeUrl }}" target="_blank" rel="noopener noreferrer" aria-label="YouTube"><i class="bx bxl-youtube"></i></a></li>@endif
                        </ul>
                    @endif
                </div>

                <div class="col-lg-2 col-md-6 col-6">
                    <h3 class="hkc-footer__heading">Destinations</h3>
                    <ul class="hkc-footer__links">
                        @forelse(\App\Models\Destination::where('status', 'published')->take(5)->get() as $dest)
                            <li><a href="{{ route('destinations.details', $dest->slug) }}">{{ $dest->name }}</a></li>
                        @empty
                            <li><a href="{{ route('destinations') }}">Browse all</a></li>
                        @endforelse
                    </ul>
                </div>

                <div class="col-lg-3 col-md-6 col-6">
                    <h3 class="hkc-footer__heading">Explore</h3>
                    <ul class="hkc-footer__links">
                        <li><a href="{{ route('packages') }}">Tour Packages</a></li>
                        <li><a href="{{ route('activities') }}">Activities</a></li>
                        <li><a href="{{ route('transfer') }}">Airport Transfers</a></li>
                        <li><a href="{{ route('hotels') }}">Hotels</a></li>
                        <li><a href="{{ route('packages', ['tab' => 'customize']) }}">Custom Builder</a></li>
                    </ul>
                </div>

                <div class="col-lg-3 col-md-6">
                    <h3 class="hkc-footer__heading">Company</h3>
                    <ul class="hkc-footer__links">
                        <li><a href="{{ route('about') }}">About Us</a></li>
                        <li><a href="{{ route('blog') }}">Travel Diary</a></li>
                        <li><a href="{{ route('contact') }}">Contact Desk</a></li>
                        <li><a href="{{ route('agent.dashboard') }}">Vendor Panel</a></li>
                    </ul>
                    <div class="hkc-footer__hours">
                        <strong>Desk hours</strong>
                        <span>Mon–Sat · 9:00–19:00 IST</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="hkc-footer__bottom">
        <div class="container">
            <div class="hkc-footer__bottom-inner">
                <p>{{ App\Models\Setting::get('footer_text', '© '.date('Y').' '.$siteName.'. All rights reserved.') }}</p>
                <div class="hkc-footer__payments">
                    <span>We accept</span>
                    <img src="{{ asset('assets/img/home1/icon/visa-icon.svg') }}" alt="Visa">
                    <img src="{{ asset('assets/img/home1/icon/mastar-card-icon.svg') }}" alt="Mastercard">
                    <img src="{{ asset('assets/img/home1/icon/paypal-icon.svg') }}" alt="PayPal">
                    <img src="{{ asset('assets/img/home1/icon/gpay-icon.svg') }}" alt="Google Pay">
                </div>
            </div>
        </div>
    </div>
</footer>
