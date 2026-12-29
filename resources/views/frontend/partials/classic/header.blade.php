{{-- Classic theme: traditional travel-agency chrome (not the modern topbar+nav split) --}}
<header class="hkc-site-header" id="site-header">
    <div class="hkc-utility">
        <div class="container">
            <div class="hkc-utility__inner">
                <div class="hkc-utility__left">
                    <a href="tel:{{ preg_replace('/\s+/', '', $contactPhone) }}"><i class="bi bi-telephone"></i> {{ $contactPhone }}</a>
                    <a href="mailto:{{ $contactEmail }}"><i class="bi bi-envelope"></i> {{ $contactEmail }}</a>
                    @if($contactAddress)
                        <span class="hkc-utility__addr d-none d-md-inline"><i class="bi bi-geo-alt"></i> {{ $contactAddress }}</span>
                    @endif
                </div>
                <div class="hkc-utility__right">
                    <span class="hkc-utility__addr d-none d-md-inline"><i class="bi bi-shop"></i> {{ $vendorName }}</span>
                    <div class="hk-currency-area" id="hk-currency-dropdown">
                        <div class="hk-currency-btn" id="hk-currency-btn">
                            <i class="bi bi-currency-exchange"></i>
                            <span id="hk-currency-active-label">INR</span>
                            <i class="bi bi-caret-down-fill"></i>
                        </div>
                        <ul class="hk-currency-menu">
                            <li><a href="#" class="hk-currency-option active" data-currency="INR"><span class="hk-cur-symbol">₹</span> INR</a></li>
                            <li><a href="#" class="hk-currency-option" data-currency="ORIGINAL">Original</a></li>
                            <li><a href="#" class="hk-currency-option" data-currency="THB"><span class="hk-cur-symbol">฿</span> THB</a></li>
                            <li><a href="#" class="hk-currency-option" data-currency="USD"><span class="hk-cur-symbol">$</span> USD</a></li>
                            <li><a href="#" class="hk-currency-option" data-currency="EUR"><span class="hk-cur-symbol">€</span> EUR</a></li>
                            <li><a href="#" class="hk-currency-option" data-currency="GBP"><span class="hk-cur-symbol">£</span> GBP</a></li>
                            <li><a href="#" class="hk-currency-option" data-currency="AUD"><span class="hk-cur-symbol">A$</span> AUD</a></li>
                            <li><a href="#" class="hk-currency-option" data-currency="SGD"><span class="hk-cur-symbol">S$</span> SGD</a></li>
                        </ul>
                    </div>
                    <a href="{{ route('cart') }}" class="hkc-utility__cart" title="Cart">
                        <i class="bi bi-bag"></i>
                        <span class="cart-count-badge {{ count(session('cart', [])) === 0 ? 'd-none' : '' }}">{{ count(session('cart', [])) }}</span>
                    </a>
                    <a href="{{ route('agent.dashboard') }}" class="hkc-utility__auth">Vendor Panel</a>
                    <a href="{{ route('agent.bookings.index') }}" class="hkc-utility__auth">My Bookings</a>
                    <form action="{{ route('agent.logout') }}" method="POST" class="m-0 d-inline">
                        @csrf
                        <button type="submit" class="hkc-utility__auth border-0 bg-transparent">Log out</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="hkc-brandbar">
        <div class="container">
            <div class="hkc-brandbar__inner">
                <div class="hkc-brandbar__ornament hkc-brandbar__ornament--left" aria-hidden="true"></div>
                <a href="{{ route('home') }}" class="hkc-brand">
                    <img src="{{ $headerLogo }}" alt="{{ $siteName }}" class="hkc-brand__logo">
                    <span class="hkc-brand__text">
                        <span class="hkc-brand__name">{{ $siteName }}</span>
                        <span class="hkc-brand__tag">Curated Trips · Local Experts · Since Forever</span>
                    </span>
                </a>
                <div class="hkc-brandbar__ornament hkc-brandbar__ornament--right" aria-hidden="true"></div>
            </div>
        </div>
    </div>

    <nav class="hkc-nav" aria-label="Primary">
        <div class="container">
            <div class="hkc-nav__inner">
                <button type="button" class="hkc-nav__toggle d-lg-none" id="hkc-menu-toggle" aria-expanded="false" aria-controls="hkc-menu">
                    <i class="bi bi-list"></i> Menu
                </button>
                <ul class="hkc-menu" id="hkc-menu">
                    <li><a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'is-active' : '' }}">Home</a></li>
                    <li><a href="{{ route('destinations') }}" class="{{ request()->routeIs('destinations*') ? 'is-active' : '' }}">Destinations</a></li>
                    <li class="hkc-has-dropdown {{ request()->routeIs('packages*') ? 'is-active' : '' }}">
                        <a href="{{ route('packages') }}" class="{{ request()->routeIs('packages*') ? 'is-active' : '' }}">
                            Tour Packages <i class="bi bi-chevron-down"></i>
                        </a>
                        <ul class="hkc-submenu">
                            <li>
                                <a href="{{ route('packages', ['tab' => 'ready']) }}">Prebuild Package</a>
                            </li>
                            <li>
                                <a href="{{ route('packages', ['tab' => 'customize']) }}">Customize Package</a>
                            </li>
                            @if($menuPlaces->isNotEmpty())
                                <li class="hkc-has-dropdown">
                                    <a role="button" tabindex="0" class="hkc-submenu__toggle">
                                        Destination <i class="bi bi-chevron-right d-none d-lg-inline"></i><i class="bi bi-chevron-down d-lg-none"></i>
                                    </a>
                                    <ul class="hkc-submenu">
                                        @foreach($menuPlaces as $place)
                                            <li>
                                                <a href="{{ route('packages', ['tab' => 'ready', 'location' => $place]) }}">{{ $place }}</a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </li>
                            @endif
                        </ul>
                    </li>
                    <li><a href="{{ route('activities') }}" class="{{ request()->routeIs('activities*') ? 'is-active' : '' }}">Activities</a></li>
                    <li><a href="{{ route('transfer') }}" class="{{ request()->routeIs('transfer*') ? 'is-active' : '' }}">Transfers</a></li>
                    <li><a href="{{ route('hotels') }}" class="{{ request()->routeIs('hotels*') ? 'is-active' : '' }}">Hotels</a></li>
                    <li><a href="{{ route('blog') }}" class="{{ request()->routeIs('blog*') ? 'is-active' : '' }}">Travel Diary</a></li>
                    <li><a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'is-active' : '' }}">About</a></li>
                    <li><a href="{{ route('contact') }}" class="{{ request()->routeIs('contact') ? 'is-active' : '' }}">Contact</a></li>
                </ul>
                <form class="hkc-search d-none d-lg-flex" action="{{ route('packages') }}" method="GET" role="search">
                    <input type="search" name="keyword" placeholder="Search tours…" value="{{ request('keyword') }}" aria-label="Search packages">
                    <button type="submit" aria-label="Search"><i class="bi bi-search"></i></button>
                </form>
            </div>
        </div>
    </nav>
</header>
