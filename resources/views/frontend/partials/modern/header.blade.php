    <div class="header-topbar-wrap" id="site-header">
    <div class="topbar-area d-lg-block d-none">
        <div class="container">
            <div class="topbar-wrap topbar-wrap--dashboard">
                <div class="topbar-col topbar-col--logo">
                    <a href="{{ route('home') }}" class="header-logo header-logo--large">
                        <img src="{{ $headerLogo }}" alt="{{ $siteName }}">
                    </a>
                </div>
                <div class="topbar-col topbar-col--search"></div>
                <div class="topbar-col topbar-col--actions topbar-right">
                    <div class="support-and-language-area">
                        <span class="me-3 fw-semibold text-dark" style="font-size: 0.9rem;"><i class="bi bi-shop me-1"></i> {{ $vendorName }}</span>
                        <a href="{{ route('agent.dashboard') }}" class="topbar-need-help fw-semibold me-3" style="text-decoration: none; color: #F47B20;">
                            <i class="bi bi-speedometer2 me-1"></i> Vendor Panel
                        </a>
                        <div class="language-area">
                            <div class="language-btn">
                                <svg width="14" height="14" viewBox="0 0 14 14" xmlns="http://www.w3.org/2000/svg">
                                    <g>
                                        <path d="M7 14C5.13023 14 3.37239 13.2719 2.05023 11.9498C0.728137 10.6276 0 8.86977 0 7C0 5.13023 0.728137 3.37239 2.05023 2.05023C3.37239 0.728137 5.13023 0 7 0C8.86977 0 10.6276 0.728137 11.9498 2.05023C13.2719 3.37239 14 5.13023 14 7C14 8.86977 13.2719 10.6276 11.9498 11.9498C10.6276 13.2719 8.86977 14 7 14ZM7 0.583324C3.46183 0.583324 0.583324 3.46183 0.583324 7C0.583324 10.5382 3.46183 13.4166 7 13.4166C10.5382 13.4166 13.4166 10.5382 13.4166 7C13.4166 3.46183 10.5382 0.583324 7 0.583324Z" />
                                        <path d="M7 14C5.90297 14 4.8854 13.2486 4.13468 11.8841C3.41431 10.5747 3.01758 8.84018 3.01758 7C3.01758 5.15982 3.41431 3.42527 4.13468 2.11589C4.8854 0.751433 5.90297 0 7 0C8.09704 0 9.11461 0.751433 9.8653 2.11589C10.5857 3.42527 10.9824 5.15982 10.9824 7C10.9824 8.84018 10.5857 10.5747 9.8653 11.8841C9.11461 13.2486 8.09704 14 7 14ZM7 0.583324C6.12536 0.583324 5.2893 1.22746 4.64579 2.39709C3.97198 3.62179 3.6009 5.25645 3.6009 7C3.6009 8.74355 3.97198 10.3782 4.64576 11.6029C5.28927 12.7725 6.12533 13.4166 6.99998 13.4166C7.87462 13.4166 8.71068 12.7725 9.35419 11.6029C10.028 10.3782 10.3991 8.74355 10.3991 7C10.3991 5.25645 10.028 3.62179 9.35419 2.39709C8.71071 1.22746 7.87462 0.583324 7 0.583324Z" />
                                        <path d="M6.99968 13.9573C6.8386 13.9573 6.70801 13.8267 6.70801 13.6657V0.334156C6.70801 0.173074 6.83857 0.0424805 6.99968 0.0424805C7.16077 0.0424805 7.29136 0.173074 7.29136 0.334156V13.6657C7.29136 13.8267 7.16077 13.9573 6.99968 13.9573Z" />
                                        <path d="M13.6661 7.29147H0.334644C0.173562 7.29147 0.0429688 7.16088 0.0429688 6.99979C0.0429688 6.83871 0.173562 6.70812 0.334644 6.70812H13.6661C13.8272 6.70812 13.9578 6.83868 13.9578 6.99979C13.9578 7.16088 13.8272 7.29147 13.6661 7.29147ZM12.7022 3.81187H1.29862C1.13754 3.81187 1.00695 3.6813 1.00695 3.52019C1.00695 3.35908 1.13751 3.22852 1.29862 3.22852H12.7022C12.8633 3.22852 12.9939 3.35908 12.9939 3.52019C12.9939 3.6813 12.8632 3.81187 12.7022 3.81187ZM12.7022 10.771H1.29862C1.13754 10.771 1.00695 10.6404 1.00695 10.4794C1.00695 10.3183 1.13751 10.1877 1.29862 10.1877H12.7022C12.8633 10.1877 12.9939 10.3183 12.9939 10.4794C12.9939 10.6404 12.8632 10.771 12.7022 10.771Z" />
                                    </g>
                                </svg>
                                <span>EN</span>
                                <i class="bi bi-caret-down-fill"></i>
                            </div>
                            <ul class="language-list">
                                <li><a href="#"><img src="{{ asset('assets/img/home1/england-flag.png') }}" alt="">English</a></li>
                            </ul>
                        </div>
                        <div class="hk-currency-area" id="hk-currency-dropdown">
                            <div class="hk-currency-btn" id="hk-currency-btn">
                                <i class="bi bi-currency-exchange"></i>
                                <span id="hk-currency-active-label">INR</span>
                                <i class="bi bi-caret-down-fill"></i>
                            </div>
                            <ul class="hk-currency-menu">
                                <li><a href="#" class="hk-currency-option active" data-currency="INR"><span class="hk-cur-symbol">₹</span> INR — Indian Rupee</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="ORIGINAL">Original Currency</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="THB"><span class="hk-cur-symbol">฿</span> THB — Thai Baht</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="USD"><span class="hk-cur-symbol">$</span> USD — US Dollar</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="EUR"><span class="hk-cur-symbol">€</span> EUR — Euro</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="GBP"><span class="hk-cur-symbol">£</span> GBP — British Pound</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="AUD"><span class="hk-cur-symbol">A$</span> AUD — Australian Dollar</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="SGD"><span class="hk-cur-symbol">S$</span> SGD — Singapore Dollar</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="JPY"><span class="hk-cur-symbol">¥</span> JPY — Japanese Yen</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="CNY"><span class="hk-cur-symbol">¥</span> CNY — Chinese Yuan</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="MYR"><span class="hk-cur-symbol">RM</span> MYR — Malaysian Ringgit</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="topbar-auth-block d-flex align-items-center gap-3">
                        <a href="{{ route('cart') }}" class="position-relative text-dark me-2" style="font-size: 1.5rem;" title="View Cart">
                            <i class="bi bi-cart3 text-dark"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger cart-count-badge {{ count(session('cart', [])) === 0 ? 'd-none' : '' }}" style="font-size: 0.65rem; padding: 0.25em 0.5em;">
                                {{ count(session('cart', [])) }}
                            </span>
                        </a>
                        <a href="{{ route('agent.bookings.index') }}" class="primary-btn1 black-bg topbar-user-login">
                            <span>
                                <svg width="15" height="15" viewBox="0 0 15 15" xmlns="http://www.w3.org/2000/svg">
                                    <g>
                                        <path d="M7.50105 7.78913C9.64392 7.78913 11.3956 6.03744 11.3956 3.89456C11.3956 1.75169 9.64392 0 7.50105 0C5.35818 0 3.60652 1.75169 3.60652 3.89456C3.60652 6.03744 5.35821 7.78913 7.50105 7.78913ZM14.1847 10.9014C14.0827 10.6463 13.9467 10.4082 13.7936 10.1871C13.0113 9.0306 11.8038 8.2653 10.4433 8.07822C10.2732 8.06123 10.0861 8.09522 9.95007 8.19727C9.23578 8.72448 8.38546 8.99658 7.50108 8.99658C6.61671 8.99658 5.76638 8.72448 5.05209 8.19727C4.91603 8.09522 4.72895 8.04421 4.5589 8.07822C3.19835 8.2653 1.97387 9.0306 1.20857 10.1871C1.05551 10.4082 0.919443 10.6633 0.817424 10.9014C0.766415 11.0034 0.783407 11.1225 0.834416 11.2245C0.970484 11.4626 1.14054 11.7007 1.2936 11.9048C1.53168 12.2279 1.78679 12.517 2.07592 12.7891C2.31401 13.0272 2.58611 13.2483 2.85824 13.4694C4.20177 14.4728 5.81742 15 7.48409 15C9.15076 15 10.7664 14.4728 12.1099 13.4694C12.382 13.2653 12.6541 13.0272 12.8923 12.7891C13.1644 12.517 13.4365 12.2279 13.6746 11.9048C13.8446 11.6837 13.9977 11.4626 14.1338 11.2245C14.2188 11.1225 14.2358 11.0034 14.1847 10.9014Z" />
                                    </g>
                                </svg>
                                My Bookings
                            </span>
                            <span>
                                <svg width="15" height="15" viewBox="0 0 15 15" xmlns="http://www.w3.org/2000/svg">
                                    <g>
                                        <path d="M7.50105 7.78913C9.64392 7.78913 11.3956 6.03744 11.3956 3.89456C11.3956 1.75169 9.64392 0 7.50105 0C5.35818 0 3.60652 1.75169 3.60652 3.89456C3.60652 6.03744 5.35821 7.78913 7.50105 7.78913ZM14.1847 10.9014C14.0827 10.6463 13.9467 10.4082 13.7936 10.1871C13.0113 9.0306 11.8038 8.2653 10.4433 8.07822C10.2732 8.06123 10.0861 8.09522 9.95007 8.19727C9.23578 8.72448 8.38546 8.99658 7.50108 8.99658C6.61671 8.99658 5.76638 8.72448 5.05209 8.19727C4.91603 8.09522 4.72895 8.04421 4.5589 8.07822C3.19835 8.2653 1.97387 9.0306 1.20857 10.1871C1.05551 10.4082 0.919443 10.6633 0.817424 10.9014C0.766415 11.0034 0.783407 11.1225 0.834416 11.2245C0.970484 11.4626 1.14054 11.7007 1.2936 11.9048C1.53168 12.2279 1.78679 12.517 2.07592 12.7891C2.31401 13.0272 2.58611 13.2483 2.85824 13.4694C4.20177 14.4728 5.81742 15 7.48409 15C9.15076 15 10.7664 14.4728 12.1099 13.4694C12.382 13.2653 12.6541 13.0272 12.8923 12.7891C13.1644 12.517 13.4365 12.2279 13.6746 11.9048C13.8446 11.6837 13.9977 11.4626 14.1338 11.2245C14.2188 11.1225 14.2358 11.0034 14.1847 10.9014Z" />
                                    </g>
                                </svg>
                                My Bookings
                            </span>
                        </a>
                        <form action="{{ route('agent.logout') }}" method="POST" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-link p-0 fw-semibold text-dark text-decoration-none"><i class="bi bi-box-arrow-right me-1"></i>Log out</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <header class="style-1">
        <div class="container d-flex flex-nowrap align-items-center justify-content-between">
            <a href="{{ route('home') }}" class="header-logo d-lg-none d-block">
                <img src="{{ $headerLogo }}" alt="{{ $siteName }}">
            </a>
            <div class="main-menu">
                <div class="mobile-logo-area d-lg-none d-flex align-items-center justify-content-between">
                    <a href="{{ route('home') }}" class="mobile-logo-wrap">
                        <img src="{{ $headerLogo }}" alt="{{ $siteName }}">
                    </a>
                    <div class="menu-close-btn">
                        <i class="bi bi-x"></i>
                    </div>
                </div>
                <ul class="menu-list">
                    <li><a href="{{ route('transfer') }}">Transfer</a></li>
                    <li><a href="{{ route('activities') }}">Activities</a></li>
                    <li class="menu-item-has-children">
                        <a href="{{ route('packages') }}">Packages <i class="bi bi-chevron-down"></i></a>
                        <i class="bi bi-plus dropdown-icon"></i>
                        <ul class="sub-menu">
                            <li>
                                <a href="{{ route('packages', ['tab' => 'ready']) }}">
                                    Prebuild Package
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('packages', ['tab' => 'customize']) }}">
                                    Customize Package
                                </a>
                            </li>
                            @if($menuPlaces->isNotEmpty())
                                <li class="menu-item-has-children">
                                    <a role="button" tabindex="0" class="sub-menu-toggle">
                                        Destination <i class="bi bi-chevron-right text-reset d-none d-lg-block"></i>
                                    </a>
                                    <i class="bi bi-plus dropdown-icon d-lg-none"></i>
                                    <ul class="sub-menu">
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
                </ul>
                <div class="contact-area d-lg-none d-flex">
                    <div class="single-contact">
                        <div class="icon">
                            <img src="{{ asset('assets/img/home1/icon/whatsapp-icon.svg') }}" alt="">
                        </div>
                        <div class="content">
                            <span>WhatsApp</span>
                            <a href="{{ $whatsappLink }}">{{ $contactPhone }}</a>
                        </div>
                    </div>
                    <i class="bi bi-caret-down-fill contact-dropdown-btn"></i>
                    <ul class="contact-list">
                        <li class="single-contact">
                            <div class="icon">
                                <img src="{{ asset('assets/img/home1/icon/mail-icon.svg') }}" alt="">
                            </div>
                            <div class="content">
                                <span>Mail Support</span>
                                <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                            </div>
                        </li>
                        <li class="single-contact">
                            <div class="icon">
                                <img src="{{ asset('assets/img/home1/icon/live-chat.svg') }}" alt="">
                            </div>
                            <div class="content">
                                <span>More Inquiry</span>
                                <a href="{{ $whatsappLink }}">{{ $contactPhone }}</a>
                            </div>
                        </li>
                    </ul>
                </div>
                <div class="d-lg-none mt-3">
                    <p class="fw-semibold mb-2"><i class="bi bi-shop me-1"></i> {{ $vendorName }}</p>
                    <a href="{{ route('agent.bookings.index') }}" class="primary-btn1 black-bg d-flex mb-2">
                        <span><i class="bi bi-calendar-check"></i> My Bookings</span>
                        <span><i class="bi bi-calendar-check"></i> My Bookings</span>
                    </a>
                    <a href="{{ route('agent.dashboard') }}" class="primary-btn1 black-bg d-flex mb-2">
                        <span><i class="bi bi-speedometer2"></i> Vendor Panel</span>
                        <span><i class="bi bi-speedometer2"></i> Vendor Panel</span>
                    </a>
                    <form action="{{ route('agent.logout') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-link p-0 fw-semibold text-dark text-decoration-none"><i class="bi bi-box-arrow-right me-1"></i>Log out</button>
                    </form>
                </div>
            </div>
            <div class="nav-right d-flex align-items-center gap-3">
                <a href="{{ route('cart') }}" class="position-relative d-lg-none hk-mobile-cart-btn" title="View Cart">
                    <i class="bi bi-cart3"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger cart-count-badge {{ count(session('cart', [])) === 0 ? 'd-none' : '' }}" style="font-size: 0.65rem; padding: 0.25em 0.5em;">
                        {{ count(session('cart', [])) }}
                    </span>
                </a>
                <a href="{{ $whatsappLink }}?text={{ urlencode('Hi, I need help with my booking.') }}" class="header-whatsapp-contact header-whatsapp-contact--nav d-none d-lg-inline-flex" target="_blank" rel="noopener noreferrer" title="Lets Connect on WhatsApp">
                    <span class="header-whatsapp-contact__icon">
                        <img src="{{ asset('assets/img/home1/icon/whatsapp-icon.svg') }}" alt="">
                    </span>
                    <span class="header-whatsapp-contact__label">Lets Connect</span>
                </a>
                <div class="sidebar-button mobile-menu-btn">
                    <svg width="20" height="18" viewBox="0 0 20 18" xmlns="http://www.w3.org/2000/svg">
                        <path d="M1.29445 2.8421H10.5237C11.2389 2.8421 11.8182 2.2062 11.8182 1.42105C11.8182 0.635903 11.2389 0 10.5237 0H1.29445C0.579249 0 0 0.635903 0 1.42105C0 2.2062 0.579249 2.8421 1.29445 2.8421Z"></path>
                        <path d="M1.23002 10.421H18.77C19.4496 10.421 20 9.78506 20 8.99991C20 8.21476 19.4496 7.57886 18.77 7.57886H1.23002C0.550421 7.57886 0 8.21476 0 8.99991C0 9.78506 0.550421 10.421 1.23002 10.421Z"></path>
                        <path d="M18.8052 15.1579H10.2858C9.62563 15.1579 9.09094 15.7938 9.09094 16.5789C9.09094 17.3641 9.62563 18 10.2858 18H18.8052C19.4653 18 20 17.3641 20 16.5789C20 15.7938 19.4653 15.1579 18.8052 15.1579Z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </header>
    </div>
    <!-- Header End -->
