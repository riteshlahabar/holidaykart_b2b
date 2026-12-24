    <!-- Footer Start -->
    <footer class="hk-footer">
        <div class="hk-footer__cta">
            <div class="container">
                <div class="hk-footer__cta-inner">
                    <div class="hk-footer__cta-copy">
                        <span class="hk-footer__cta-eyebrow">Need help planning?</span>
                        <h2 class="hk-footer__cta-title">Talk to our travel experts</h2>
                    </div>
                    <div class="hk-footer__cta-actions">
                        <a href="{{ $whatsappLink }}?text={{ urlencode('Hi, I need help with my booking.') }}"
                           class="hk-footer__cta-btn hk-footer__cta-btn--whatsapp"
                           target="_blank"
                           rel="noopener noreferrer">
                            <i class="bi bi-whatsapp"></i> WhatsApp
                        </a>
                        <a href="mailto:{{ $contactEmail }}" class="hk-footer__cta-btn hk-footer__cta-btn--mail">
                            <i class="bi bi-envelope"></i> Email Us
                        </a>
                        <a href="{{ route('contact') }}" class="hk-footer__cta-btn hk-footer__cta-btn--outline">
                            Contact Us
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="hk-footer__main">
            <div class="container">
                <div class="hk-footer__grid">
                    <div class="hk-footer__brand">
                        <a href="{{ route('home') }}" class="hk-footer__logo">
                            <img src="{{ $headerLogo }}" alt="{{ $siteName }}">
                        </a>
                        <p class="hk-footer__tagline">Curated trips, local experts, and transparent pricing for transfers, activities, and holiday packages.</p>
                        @if($contactAddress)
                        <p class="hk-footer__address">
                            <i class="bi bi-geo-alt"></i> {{ $contactAddress }}
                        </p>
                        @endif
                        @if($hasSocialLinks)
                        <ul class="hk-footer__social">
                            @if($facebookUrl)
                                <li><a href="{{ $facebookUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class="bx bxl-facebook"></i></a></li>
                            @endif
                            @if($instagramUrl)
                                <li><a href="{{ $instagramUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><i class="bx bxl-instagram-alt"></i></a></li>
                            @endif
                            @if($twitterUrl)
                                <li><a href="{{ $twitterUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Twitter"><i class="bx bxl-twitter"></i></a></li>
                            @endif
                            @if($youtubeUrl)
                                <li><a href="{{ $youtubeUrl }}" target="_blank" rel="noopener noreferrer" aria-label="YouTube"><i class="bx bxl-youtube"></i></a></li>
                            @endif
                        </ul>
                        @endif
                    </div>

                    <div class="hk-footer__col">
                        <h3 class="hk-footer__heading">Explore</h3>
                        <ul class="hk-footer__links">
                            <li><a href="{{ route('transfer') }}">Transfers</a></li>
                            <li><a href="{{ route('activities') }}">Activities</a></li>
                            <li><a href="{{ route('packages') }}">Packages</a></li>
                        </ul>
                    </div>

                    <div class="hk-footer__col">
                        <h3 class="hk-footer__heading">Company</h3>
                        <ul class="hk-footer__links">
                            <li><a href="{{ route('about') }}">About Us</a></li>
                            <li><a href="{{ route('contact') }}">Contact Us</a></li>
                            <li><a href="{{ route('blog') }}">Travel Blog</a></li>
                        </ul>
                    </div>

                    <div class="hk-footer__col hk-footer__col--contact">
                        <h3 class="hk-footer__heading">Get in touch</h3>
                        <ul class="hk-footer__contact">
                            <li>
                                <span class="hk-footer__contact-label">Phone</span>
                                <a href="tel:{{ preg_replace('/\s+/', '', $contactPhone) }}">{{ $contactPhone }}</a>
                            </li>
                            <li>
                                <span class="hk-footer__contact-label">Email</span>
                                <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                            </li>
                            <li>
                                <span class="hk-footer__contact-label">WhatsApp</span>
                                <a href="{{ $whatsappLink }}" target="_blank" rel="noopener noreferrer">Chat with us</a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="hk-footer__bottom">
            <div class="container">
                <div class="hk-footer__bottom-inner">
                    <p class="hk-footer__copy">{{ App\Models\Setting::get('footer_text', '© 2026 HolidayKart. All rights reserved.') }}</p>
                    <div class="hk-footer__payments">
                        <span>We accept</span>
                        <ul>
                            <li><img src="{{ asset('assets/img/home1/icon/mastar-card-icon.svg') }}" alt="Mastercard"></li>
                            <li><img src="{{ asset('assets/img/home1/icon/visa-icon.svg') }}" alt="Visa"></li>
                            <li><img src="{{ asset('assets/img/home1/icon/paypal-icon.svg') }}" alt="PayPal"></li>
                            <li><img src="{{ asset('assets/img/home1/icon/gpay-icon.svg') }}" alt="Google Pay"></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <!-- Footer End -->
