@php
    use App\Support\TransferFilterOptions;

    $filterData = TransferFilterOptions::forHomeFilter();
    $pickupOptions = $filterData['pickupOptions'];
    $dropoffOptions = $filterData['dropoffOptions'];
    $transferRoutePairs = $filterData['routePairs'];
    $transferRouteIds = $filterData['routeIds'];

    $requestedPickupId = (int) request('pickup_spot_id');
    $requestedDropoffId = (int) request('dropoff_spot_id');
    $requestedPickupCustom = trim((string) request('pickup_custom', ''));
    $requestedDropoffCustom = trim((string) request('dropoff_custom', ''));

    $selectedPickup = TransferFilterOptions::findSelectedOption(
        $pickupOptions,
        $requestedPickupId ?: null,
        $requestedPickupCustom
    );
    $allowedDropoffKeys = $selectedPickup
        ? ($transferRoutePairs[$selectedPickup['key']] ?? [])
        : $dropoffOptions->pluck('key')->all();

    $selectedDropoff = TransferFilterOptions::findSelectedOption(
        $dropoffOptions->filter(fn ($opt) => in_array($opt['key'], $allowedDropoffKeys, true)),
        $requestedDropoffId ?: null,
        $requestedDropoffCustom
    );

    $selectedRouteId = null;
    if ($selectedPickup && $selectedDropoff) {
        $selectedRouteId = $transferRouteIds[$selectedPickup['key'].'|'.$selectedDropoff['key']] ?? null;
    }

    $transferAdvanceRestriction = \App\Support\TransferBookingRules::advanceRestrictionEnabled();
    $minTravelDate = \App\Support\TransferBookingRules::minTravelDateString();
    $minTravelDateLabel = \Carbon\Carbon::parse($minTravelDate)->format('d/m/Y');
    $travelDateClosedMessage = \App\Support\TransferBookingRules::dateClosedMessage();
    $travelDate = request('travel_date');
    if ($travelDate && $transferAdvanceRestriction && !\App\Support\TransferBookingRules::isAllowedDate($travelDate)) {
        $travelDate = null;
    }
    $passengers = max(1, (int) request('passengers', 1));
    $contactPhone = \App\Models\Setting::get('contact_phone', '+916289684135');
    $whatsappLink = 'https://wa.me/' . preg_replace('/[^0-9]/', '', $contactPhone);
    $waText = urlencode('Hi, I need a custom transfer booking.');
    $activityLocations = collect();
    if (\Illuminate\Support\Facades\Schema::hasTable('travel_packages')) {
        $activityLocations = \App\Models\TravelPackage::query()
            ->where('type', 'activity')
            ->where('status', 'published')
            ->whereNotNull('location')
            ->where('location', '!=', '')
            ->distinct()
            ->orderBy('location')
            ->pluck('location');
    }
    $activityKeyword = request('keyword');
    $activityLocation = request('location');
@endphp
<div class="filter-wrapper filter-transfer-only mb-100">
    <div class="container filter-hero-container">
        <ul class="filter-item-list filter-item-list--transfer-tab">
            <li class="single-item active" data-filter-tab="transfer" role="button" tabindex="0" aria-label="Transfer search">
                <svg width="24" height="24" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M15.0698 22.0465V23.1628C15.0698 23.3848 15.158 23.5978 15.315 23.7548C15.472 23.9118 15.6849 24 15.907 24C16.129 24 16.342 23.9118 16.499 23.7548C16.656 23.5978 16.7442 23.3848 16.7442 23.1628V22.0465C16.7442 21.8245 16.656 21.6115 16.499 21.4545C16.342 21.2975 16.129 21.2093 15.907 21.2093C15.6849 21.2093 15.472 21.2975 15.315 21.4545C15.158 21.6115 15.0698 21.8245 15.0698 22.0465ZM13.3953 0.837209V6.4186C13.3953 6.64065 13.4835 6.85359 13.6405 7.0106C13.7976 7.16761 14.0105 7.25581 14.2325 7.25581C14.4546 7.25581 14.6675 7.16761 14.8245 7.0106C14.9815 6.85359 15.0698 6.64065 15.0698 6.4186V0.837209C15.0698 0.615168 14.9815 0.40222 14.8245 0.245213C14.6675 0.0882058 14.4546 0 14.2325 0C14.0105 0 13.7976 0.0882058 13.6405 0.245213C13.4835 0.40222 13.3953 0.615168 13.3953 0.837209ZM7.2558 22.0465V23.1628C7.2558 23.3848 7.344 23.5978 7.50101 23.7548C7.65802 23.9118 7.87097 24 8.09301 24C8.31505 24 8.528 23.9118 8.685 23.7548C8.84201 23.5978 8.93022 23.3848 8.93022 23.1628V22.0465C8.93022 21.8245 8.84201 21.6115 8.685 21.4545C8.528 21.2975 8.31505 21.2093 8.09301 21.2093C7.87097 21.2093 7.65802 21.2975 7.50101 21.4545C7.344 21.6115 7.2558 21.8245 7.2558 22.0465ZM8.93022 0.837209V6.4186C8.93022 6.64065 9.01842 6.85359 9.17543 7.0106C9.33244 7.16761 9.54538 7.25581 9.76743 7.25581C9.98947 7.25581 10.2024 7.16761 10.3594 7.0106C10.5164 6.85359 10.6046 6.64065 10.6046 6.4186V0.837209C10.6046 0.615168 10.5164 0.40222 10.3594 0.245213C10.2024 0.0882058 9.98947 0 9.76743 0C9.54538 0 9.33244 0.0882058 9.17543 0.245213C9.01842 0.40222 8.93022 0.615168 8.93022 0.837209Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M8.65113 1.67442H15.3488C15.5709 1.67442 15.7838 1.58621 15.9408 1.42921C16.0978 1.2722 16.186 1.05925 16.186 0.837209C16.186 0.615168 16.0978 0.40222 15.9408 0.245213C15.7838 0.0882057 15.5709 0 15.3488 0H8.65113C8.42909 0 8.21615 0.0882057 8.05914 0.245213C7.90213 0.40222 7.81392 0.615168 7.81392 0.837209C7.81392 1.05925 7.90213 1.2722 8.05914 1.42921C8.21615 1.58621 8.42909 1.67442 8.65113 1.67442ZM19.5349 8.65116C19.5349 7.83701 19.2114 7.0562 18.6357 6.48051C18.06 5.90482 17.2792 5.5814 16.4651 5.5814H7.53486C6.7207 5.5814 5.93989 5.90482 5.3642 6.48051C4.78851 7.0562 4.46509 7.83701 4.46509 8.65116V19.814C4.46509 20.6281 4.78851 21.4089 5.3642 21.9846C5.93989 22.5603 6.7207 22.8837 7.53486 22.8837H16.4651C17.2792 22.8837 18.06 22.5603 18.6357 21.9846C19.2114 21.4089 19.5349 20.6281 19.5349 19.814V8.65116ZM11.1628 9.76744V18.6977C11.1628 18.9197 11.251 19.1327 11.408 19.2897C11.565 19.4467 11.7779 19.5349 12 19.5349C12.222 19.5349 12.435 19.4467 12.592 19.2897C12.749 19.1327 12.8372 18.9197 12.8372 18.6977V9.76744C12.8372 9.5454 12.749 9.33245 12.592 9.17545C12.435 9.01844 12.222 8.93023 12 8.93023C11.7779 8.93023 11.565 9.01844 11.408 9.17545C11.251 9.33245 11.1628 9.5454 11.1628 9.76744ZM7.81392 9.76744V18.6977C7.81392 18.9197 7.90213 19.1327 8.05914 19.2897C8.21615 19.4467 8.42909 19.5349 8.65113 19.5349C8.87318 19.5349 9.08612 19.4467 9.24313 19.2897C9.40014 19.1327 9.48834 18.9197 9.48834 18.6977V9.76744C9.48834 9.5454 9.40014 9.33245 9.24313 9.17545C9.08612 9.01844 8.87318 8.93023 8.65113 8.93023C8.42909 8.93023 8.21615 9.01844 8.05914 9.17545C7.90213 9.33245 7.81392 9.5454 7.81392 9.76744ZM14.5116 9.76744V18.6977C14.5116 18.9197 14.5998 19.1327 14.7568 19.2897C14.9138 19.4467 15.1268 19.5349 15.3488 19.5349C15.5709 19.5349 15.7838 19.4467 15.9408 19.2897C16.0978 19.1327 16.186 18.9197 16.186 18.6977V9.76744C16.186 9.5454 16.0978 9.33245 15.9408 9.17545C15.7838 9.01844 15.5709 8.93023 15.3488 8.93023C15.1268 8.93023 14.9138 9.01844 14.7568 9.17545C14.5998 9.33245 14.5116 9.5454 14.5116 9.76744Z"/>
                </svg>
                <span>Transfer</span>
            </li>
            <li class="single-item" data-filter-tab="activity" role="button" tabindex="0" aria-label="Activity search">
                <svg width="24" height="24" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M3.75 6.75C2.92157 6.75 2.25 7.42157 2.25 8.25V9.75C3.07843 9.75 3.75 10.4216 3.75 11.25C3.75 12.0784 3.07843 12.75 2.25 12.75V15.75C2.25 16.5784 2.92157 17.25 3.75 17.25H20.25C21.0784 17.25 21.75 16.5784 21.75 15.75V12.75C20.9216 12.75 20.25 12.0784 20.25 11.25C20.25 10.4216 20.9216 9.75 21.75 9.75V8.25C21.75 7.42157 21.0784 6.75 20.25 6.75H3.75ZM3.75 8.25H20.25V9.10288C18.9951 9.42766 18.075 10.5503 18.075 11.25C18.075 11.9497 18.9951 13.0723 20.25 13.3971V15.75H3.75V13.3971C5.00491 13.0723 5.925 11.9497 5.925 11.25C5.925 10.5503 5.00491 9.42766 3.75 9.10288V8.25Z"/>
                    <path d="M9 9.75C9 9.33579 9.33579 9 9.75 9H14.25C14.6642 9 15 9.33579 15 9.75C15 10.1642 14.6642 10.5 14.25 10.5H9.75C9.33579 10.5 9 10.1642 9 9.75ZM9 12.75C9 12.3358 9.33579 12 9.75 12H14.25C14.6642 12 15 12.3358 15 12.75C15 13.1642 14.6642 13.5 14.25 13.5H9.75C9.33579 13.5 9 13.1642 9 12.75Z"/>
                </svg>
                <span>Activity</span>
            </li>
        </ul>

        <div class="filter-input-wrap">
            @include('frontend.partials.home.thailand-clock')
            <form class="filter-input show filter-input--transfer" id="filter-transfer" action="{{ route('transfer.book') }}" method="GET"
                  data-advance-restriction="{{ $transferAdvanceRestriction ? '1' : '0' }}"
                  data-route-pairs='@json($transferRoutePairs)'
                  data-route-ids='@json($transferRouteIds)'>
                <input type="hidden" name="route" id="home-transfer-route-id" value="{{ $selectedRouteId ?? '' }}">
                <div class="single-search-box transfer-spot-box" data-spot-field="pickup">
                    <svg width="18" height="18" viewBox="0 0 18 18" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M12.5944 8.99987C12.5944 10.988 10.9826 12.5998 8.99443 12.5998C7.00627 12.5998 5.39465 10.988 5.39465 8.99987C5.39465 7.0117 7.00627 5.40009 8.99443 5.40009C10.9826 5.40009 12.5944 7.0117 12.5944 8.99987Z"/>
                        <path d="M17.4601 8.4599H16.2564C15.9858 4.86535 13.1291 2.00812 9.53458 1.7372V0.539976C9.53458 0.241723 9.29268 0 8.9946 0C8.69635 0 8.45462 0.241723 8.45462 0.539976V1.7372C4.85986 2.00812 2.00297 4.86535 1.73235 8.4599H0.540018C0.241723 8.4599 0 8.7017 0 8.99987C0 9.29813 0.241723 9.53985 0.539976 9.53985H1.73239C2.00297 13.1344 4.85991 15.9916 8.45441 16.2625V17.4601C8.45441 17.7583 8.69614 18 8.99439 18C9.29251 18 9.53428 17.7583 9.53428 17.4601V16.2625C13.1289 15.9918 15.9858 13.1346 16.2564 9.53985H17.4601C17.7583 9.53985 18 9.29813 18 8.99987C18 8.70175 17.7583 8.4599 17.4601 8.4599ZM8.99443 15.2096C5.56504 15.2094 2.78509 12.4291 2.78509 8.9997C2.78522 5.57014 5.56554 2.7902 8.99494 2.7902C12.4245 2.7902 15.2046 5.57048 15.2046 8.99987C15.2005 12.428 12.4225 15.2058 8.99443 15.2096Z"/>
                    </svg>
                    <input type="hidden" name="pickup_spot_id" value="{{ $selectedPickup['spot_id'] ?? '' }}">
                    <input type="hidden" name="pickup_custom" value="{{ $selectedPickup['custom'] ?? '' }}">
                    <div class="custom-select-dropdown">
                        <input type="text" readonly class="transfer-field-fallback" value="Pickup location" tabindex="-1" aria-hidden="true">
                        <div class="input-field-value">
                            <div class="destination">
                                <h6>{{ $selectedPickup['name'] ?? 'Pickup location' }}</h6>
                                <span>{{ $selectedPickup ? $selectedPickup['sublabel'] : 'Select pickup' }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="custom-select-wrap">
                        <ul class="option-list">
                            @forelse($pickupOptions as $option)
                            <li class="single-item"
                                data-value="{{ $option['key'] }}"
                                data-spot-id="{{ $option['spot_id'] ?? '' }}"
                                data-custom="{{ $option['custom'] ?? '' }}">
                                <div class="destination">
                                    <h6>{{ $option['name'] }}</h6>
                                    <span>{{ $option['sublabel'] }}</span>
                                </div>
                            </li>
                            @empty
                            <li class="single-item" data-value=""><div class="destination"><h6>No transfers</h6><span>Add active routes in Admin</span></div></li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <div class="single-search-box transfer-spot-box" data-spot-field="dropoff">
                    <svg width="18" height="18" viewBox="0 0 18 18" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M12.5944 8.99987C12.5944 10.988 10.9826 12.5998 8.99443 12.5998C7.00627 12.5998 5.39465 10.988 5.39465 8.99987C5.39465 7.0117 7.00627 5.40009 8.99443 5.40009C10.9826 5.40009 12.5944 7.0117 12.5944 8.99987Z"/>
                        <path d="M17.4601 8.4599H16.2564C15.9858 4.86535 13.1291 2.00812 9.53458 1.7372V0.539976C9.53458 0.241723 9.29268 0 8.9946 0C8.69635 0 8.45462 0.241723 8.45462 0.539976V1.7372C4.85986 2.00812 2.00297 4.86535 1.73235 8.4599H0.540018C0.241723 8.4599 0 8.7017 0 8.99987C0 9.29813 0.241723 9.53985 0.539976 9.53985H1.73239C2.00297 13.1344 4.85991 15.9916 8.45441 16.2625V17.4601C8.45441 17.7583 8.69614 18 8.99439 18C9.29251 18 9.53428 17.7583 9.53428 17.4601V16.2625C13.1289 15.9918 15.9858 13.1346 16.2564 9.53985H17.4601C17.7583 9.53985 18 9.29813 18 8.99987C18 8.70175 17.7583 8.4599 17.4601 8.4599ZM8.99443 15.2096C5.56504 15.2094 2.78509 12.4291 2.78509 8.9997C2.78522 5.57014 5.56554 2.7902 8.99494 2.7902C12.4245 2.7902 15.2046 5.57048 15.2046 8.99987C15.2005 12.428 12.4225 15.2058 8.99443 15.2096Z"/>
                    </svg>
                    <input type="hidden" name="dropoff_spot_id" value="{{ $selectedDropoff['spot_id'] ?? '' }}">
                    <input type="hidden" name="dropoff_custom" value="{{ $selectedDropoff['custom'] ?? '' }}">
                    <div class="custom-select-dropdown">
                        <input type="text" readonly class="transfer-field-fallback" value="Drop-off location" tabindex="-1" aria-hidden="true">
                        <div class="input-field-value">
                            <div class="destination">
                                <h6>{{ $selectedDropoff['name'] ?? 'Drop-off location' }}</h6>
                                <span>{{ $selectedDropoff ? $selectedDropoff['sublabel'] : 'Select drop-off' }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="custom-select-wrap">
                        <ul class="option-list">
                            @forelse($dropoffOptions as $option)
                            <li class="single-item{{ $selectedPickup && ! in_array($option['key'], $allowedDropoffKeys, true) ? ' d-none' : '' }}"
                                data-value="{{ $option['key'] }}"
                                data-spot-id="{{ $option['spot_id'] ?? '' }}"
                                data-custom="{{ $option['custom'] ?? '' }}">
                                <div class="destination">
                                    <h6>{{ $option['name'] }}</h6>
                                    <span>{{ $option['sublabel'] }}</span>
                                </div>
                            </li>
                            @empty
                            <li class="single-item" data-value=""><div class="destination"><h6>No transfers</h6><span>Add active routes in Admin</span></div></li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <div class="single-search-box date-field transfer-date-box hk-filter-field-btn">
                    <svg width="18" height="18" viewBox="0 0 18 18" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <g>
                            <path d="M16.125 1.28394H14.8913V2.43609C14.9509 2.57307 14.9755 2.72275 14.9629 2.87163C14.9502 3.0205 14.9007 3.16388 14.8188 3.28883C14.7368 3.41379 14.6251 3.51638 14.4936 3.58736C14.3622 3.65834 14.2151 3.69547 14.0657 3.6954C13.9163 3.69533 13.7692 3.65807 13.6378 3.58697C13.5064 3.51587 13.3948 3.41318 13.313 3.28815C13.2312 3.16312 13.1818 3.0197 13.1693 2.87081C13.1567 2.72193 13.1815 2.57227 13.2413 2.43534V1.28409H11.5136V2.43609C11.5733 2.57304 11.598 2.72272 11.5854 2.87159C11.5728 3.02047 11.5234 3.16388 11.4415 3.28887C11.3597 3.41386 11.248 3.5165 11.1165 3.58754C10.9851 3.65858 10.838 3.69577 10.6886 3.69577C10.5392 3.69577 10.3922 3.65858 10.2607 3.58754C10.1293 3.5165 10.0176 3.41386 9.93572 3.28887C9.85387 3.16388 9.80441 3.02047 9.79183 2.87159C9.77924 2.72272 9.80391 2.57304 9.86363 2.43609V1.28394H8.13638V2.43609C8.19609 2.57304 8.22076 2.72272 8.20818 2.87159C8.19559 3.02047 8.14613 3.16388 8.06428 3.28887C7.98242 3.41386 7.87073 3.5165 7.73929 3.58754C7.60784 3.65858 7.46079 3.69577 7.31138 3.69577C7.16197 3.69577 7.01491 3.65858 6.88346 3.58754C6.75202 3.5165 6.64033 3.41386 6.55848 3.28887C6.47662 3.16388 6.42716 3.02047 6.41457 2.87159C6.40199 2.72272 6.42666 2.57304 6.48638 2.43609V1.28394H4.75875V2.43519C4.81852 2.57212 4.84327 2.72178 4.83075 2.87066C4.81823 3.01955 4.76884 3.16297 4.68704 3.288C4.60524 3.41303 4.49359 3.51572 4.36219 3.58682C4.23078 3.65792 4.08373 3.69518 3.93432 3.69525C3.78491 3.69532 3.63784 3.65819 3.50636 3.58721C3.37489 3.51623 3.26315 3.41364 3.18124 3.28868C3.09932 3.16373 3.0498 3.02035 3.03715 2.87148C3.02449 2.7226 3.0491 2.57292 3.10875 2.43594V1.28394H1.875C1.37772 1.28394 0.900806 1.48148 0.549175 1.83311C0.197544 2.18474 0 2.66165 0 3.15894L0 16.0964C4.97191e-05 16.5937 0.19761 17.0706 0.54923 17.4222C0.90085 17.7738 1.37773 17.9714 1.875 17.9714H16.125C16.6223 17.9714 17.0992 17.7738 17.4508 17.4222C17.8024 17.0706 18 16.5937 18 16.0964V3.15894C18 2.66165 17.8025 2.18474 17.4508 1.83311C17.0992 1.48148 16.6223 1.28394 16.125 1.28394ZM17.25 15.9089C17.25 16.257 17.1117 16.5909 16.8656 16.837C16.6194 17.0832 16.2856 17.2214 15.9375 17.2214H2.0625C1.7144 17.2214 1.38056 17.0832 1.13442 16.837C0.888281 16.5909 0.75 16.257 0.75 15.9089V6.34644C0.75 5.99834 0.888281 5.6645 1.13442 5.41836C1.38056 5.17222 1.7144 5.03394 2.0625 5.03394H15.9375C16.2856 5.03394 16.6194 5.17222 16.8656 5.41836C17.1117 5.6645 17.25 5.99834 17.25 6.34644V15.9089Z"/>
                            <path d="M14.6287 0.591064C14.6287 0.280404 14.3769 0.0285645 14.0662 0.0285645C13.7556 0.0285645 13.5037 0.280404 13.5037 0.591064V2.84106C13.5037 3.15172 13.7556 3.40356 14.0662 3.40356C14.3769 3.40356 14.6287 3.15172 14.6287 2.84106V0.591064Z"/>
                            <path d="M11.2512 0.591064C11.2512 0.280404 10.9994 0.0285645 10.6887 0.0285645C10.3781 0.0285645 10.1262 0.280404 10.1262 0.591064V2.84106C10.1262 3.15172 10.3781 3.40356 10.6887 3.40356C10.9994 3.40356 11.2512 3.15172 11.2512 2.84106V0.591064Z"/>
                            <path d="M7.87378 0.591064C7.87378 0.280404 7.62194 0.0285645 7.31128 0.0285645C7.00062 0.0285645 6.74878 0.280404 6.74878 0.591064V2.84106C6.74878 3.15172 7.00062 3.40356 7.31128 3.40356C7.62194 3.40356 7.87378 3.15172 7.87378 2.84106V0.591064Z"/>
                            <path d="M4.49628 0.591064C4.49628 0.280404 4.24444 0.0285645 3.93378 0.0285645C3.62312 0.0285645 3.37128 0.280404 3.37128 0.591064V2.84106C3.37128 3.15172 3.62312 3.40356 3.93378 3.40356C4.24444 3.40356 4.49628 3.15172C4.49628 2.84106V0.591064Z"/>
                            <path d="M5.57379 12.859C5.57379 11.841 6.19393 11.266 6.94745 10.9237C6.31772 10.5738 5.93327 9.97518 5.93327 9.23362C5.93327 7.84346 7.14253 6.93768 9.03335 6.93768C10.665 6.93768 12.0754 7.71146 12.0754 9.2562C12.0754 10.0578 11.5991 10.5852 11.0117 10.8392C11.8151 11.133 12.4262 11.8054 12.4262 12.8442C12.4262 14.553 10.7024 15.3177 8.95704 15.3177C7.14785 15.3177 5.57379 14.5132 5.57379 12.859ZM10.4611 12.8062C10.4611 12.1583 10.0752 11.6429 8.99162 11.6429C7.89793 11.6429 7.50868 12.1281 7.50868 12.7625C7.50868 13.578 8.28429 13.9316 8.9993 13.9316C9.72377 13.9316 10.4611 13.636 10.4611 12.8062ZM7.83377 9.24273C7.83377 9.7755 8.13992 10.2237 9.04127 10.2237C9.88592 10.2237 10.171 9.82871 10.171 9.25623C10.171 8.62605 9.6497 8.29207 8.99612 8.29203C8.39034 8.29203 7.83377 8.57565 7.83377 9.24273Z"/>
                        </g>
                    </svg>
                    <div class="custom-select-dropdown transfer-date-trigger">
                        <div class="selected-date" id="home-transfer-date-display">
                            @if($travelDate)
                            @php $td = \Carbon\Carbon::parse($travelDate); @endphp
                            <h6>{{ $td->format('d/m/Y') }}</h6>
                            <span>{{ $td->format('l') }}</span>
                            @else
                            <h6>Travel date</h6>
                            <span>Select date</span>
                            @endif
                        </div>
                    </div>
                    <input type="date"
                           name="travel_date"
                           id="home-transfer-date"
                           class="transfer-date-native transfer-travel-date-input transfer-date-overlay"
                           min="{{ $minTravelDate }}"
                           value="{{ $travelDate }}"
                           data-closed-message="{{ $travelDateClosedMessage }}"
                           data-min-date-label="{{ $minTravelDateLabel }}"
                           aria-label="Travel date">
                </div>

                <div class="single-search-box transfer-passengers-box hk-filter-field-btn">
                    <svg width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M19.3024 4.186H10C9.81501 4.186 9.63755 4.1125 9.50671 3.98166C9.37587 3.85082 9.30237 3.67336 9.30237 3.48833C9.30237 3.30329 9.37587 3.12583 9.50671 2.99499C9.63755 2.86415 9.81501 2.79065 10 2.79065H19.3024C19.4874 2.79065 19.6649 2.86415 19.7957 2.99499C19.9266 3.12583 20.0001 3.30329 20.0001 3.48833C20.0001 3.67336 19.9266 3.85082 19.7957 3.98166C19.6649 4.1125 19.4874 4.186 19.3024 4.186ZM17.4419 7.90695H10C9.81501 7.90695 9.63755 7.83344 9.50671 7.7026C9.37587 7.57176 9.30237 7.39431 9.30237 7.20927C9.30237 7.02424 9.37587 6.84678 9.50671 6.71594C9.63755 6.5851 9.81501 6.5116 10 6.5116H17.4419C17.627 6.5116 17.8044 6.5851 17.9353 6.71594C18.0661 6.84678 18.1396 7.02424 18.1396 7.20927C18.1396 7.39431 18.0661 7.57176 17.9353 7.7026C17.8044 7.83344 17.627 7.90695 17.4419 7.90695ZM19.3024 13.4884H10C9.81501 13.4884 9.63755 13.4149 9.50671 13.284C9.37587 13.1532 9.30237 12.9757 9.30237 12.7907C9.30237 12.6057 9.37587 12.4282 9.50671 12.2974C9.63755 12.1665 9.81501 12.093 10 12.093H19.3024C19.4874 12.093 19.6649 12.1665 19.7957 12.2974C19.9266 12.4282 20.0001 12.6057 20.0001 12.7907C20.0001 12.9757 19.9266 13.1532 19.7957 13.284C19.6649 13.4149 19.4874 13.4884 19.3024 13.4884ZM17.4419 17.2093H10C9.81501 17.2093 9.63755 17.1358 9.50671 17.005C9.37587 16.8741 9.30237 16.6967 9.30237 16.5116C9.30237 16.3266 9.37587 16.1491 9.50671 16.0183C9.63755 15.8875 9.81501 15.814 10 15.814H17.4419C17.627 15.814 17.8044 15.8875 17.9353 16.0183C18.0661 16.1491 18.1396 16.3266 18.1396 16.5116C18.1396 16.6967 18.0661 16.8741 17.9353 17.005C17.8044 17.1358 17.627 17.2093 17.4419 17.2093Z"/>
                        <path d="M3.48826 8.83719C5.41485 8.83719 6.97665 7.27538 6.97665 5.3488C6.97665 3.42222 5.41485 1.86041 3.48826 1.86041C1.56168 1.86041 0 3.42222 0 5.3488C0 7.27538 1.56168 8.83719 3.48826 8.83719Z"/>
                        <path d="M3.48826 18.1396C5.41485 18.1396 6.97665 16.5778 6.97665 14.6512C6.97665 12.7246 5.41485 11.1628 3.48826 11.1628C1.56168 11.1628 0 12.7246 0 14.6512C0 16.5778 1.56168 18.1396 3.48826 18.1396Z"/>
                    </svg>
                    <input type="hidden" name="passengers" id="home-transfer-passengers" value="{{ $passengers }}">
                    <div class="hk-pax-stepper">
                        <div class="hk-pax-stepper__info">
                            <h6 class="transfer-pax-display">{{ $passengers }}</h6>
                            <span>Passengers</span>
                        </div>
                        <div class="hk-pax-stepper__controls">
                            <button type="button" class="hk-pax-stepper__btn" data-pax-step="-1" aria-label="Decrease passengers">−</button>
                            <button type="button" class="hk-pax-stepper__btn" data-pax-step="1" aria-label="Increase passengers">+</button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="primary-btn1 transfer-search-btn">
                    <span>
                        <i class="bi bi-search transfer-search-icon" aria-hidden="true"></i>
                        SEARCH
                    </span>
                    <span>
                        <i class="bi bi-search transfer-search-icon" aria-hidden="true"></i>
                        SEARCH
                    </span>
                </button>
            </form>

            <form class="filter-input filter-input--activity" id="filter-activity" action="{{ route('activities') }}" method="GET">
                <div class="single-search-box activity-keyword-box">
                    <svg width="18" height="18" viewBox="0 0 18 18" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M17.7799 16.746L14.6861 13.7226L14.6137 13.6126C14.4774 13.4781 14.2936 13.4028 14.1022 13.4028C13.9107 13.4028 13.7269 13.4781 13.5906 13.6126C10.9613 16.0246 6.91095 16.1554 4.12376 13.9188C1.33658 11.6821 0.680209 7.7696 2.58814 4.77921C4.49607 1.78882 8.37732 0.64519 11.6585 2.10734C14.9396 3.56949 16.5993 7.18566 15.539 10.555C15.5016 10.675 15.4972 10.8029 15.5262 10.9251C15.5552 11.0474 15.6166 11.1597 15.7039 11.2501C15.7921 11.3421 15.9027 11.4097 16.0248 11.4463C16.1469 11.4829 16.2764 11.4872 16.4007 11.4589C16.5243 11.4317 16.6387 11.3725 16.7323 11.2872C16.8258 11.202 16.8954 11.0936 16.934 10.973C18.1996 6.97472 16.2878 2.6716 12.434 0.848041C8.58017 -0.975514 3.94271 0.225775 1.52009 3.67706C-0.902526 7.12835 -0.382565 11.7918 2.74388 14.6518C5.87033 17.5118 10.6646 17.7083 14.0273 15.1173L16.7667 17.7955C16.9042 17.9276 17.0875 18.0014 17.2782 18.0014C17.4689 18.0014 17.6522 17.9276 17.7897 17.7955C17.8568 17.7298 17.9101 17.6513 17.9465 17.5648C17.9829 17.4782 18.0016 17.3852 18.0016 17.2913C18.0016 17.1974 17.9829 17.1045 17.9465 17.0179C17.9101 16.9313 17.8568 16.8529 17.7897 16.7872L17.7799 16.746Z"/>
                    </svg>
                    <div class="custom-select-dropdown">
                        <div class="input-field-value">
                            <div class="destination">
                                <h6>Activity</h6>
                                <input type="text"
                                       name="keyword"
                                       class="activity-keyword-input"
                                       value="{{ $activityKeyword }}"
                                       placeholder="Search by name or place"
                                       aria-label="Search activities">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="single-search-box activity-location-box" data-spot-field="activity-location">
                    <svg width="18" height="18" viewBox="0 0 18 18" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M12.5944 8.99987C12.5944 10.988 10.9826 12.5998 8.99443 12.5998C7.00627 12.5998 5.39465 10.988 5.39465 8.99987C5.39465 7.0117 7.00627 5.40009 8.99443 5.40009C10.9826 5.40009 12.5944 7.0117 12.5944 8.99987Z"/>
                        <path d="M17.4601 8.4599H16.2564C15.9858 4.86535 13.1291 2.00812 9.53458 1.7372V0.539976C9.53458 0.241723 9.29268 0 8.9946 0C8.69635 0 8.45462 0.241723 8.45462 0.539976V1.7372C4.85986 2.00812 2.00297 4.86535 1.73235 8.4599H0.540018C0.241723 8.4599 0 8.7017 0 8.99987C0 9.29813 0.241723 9.53985 0.539976 9.53985H1.73239C2.00297 13.1344 4.85991 15.9916 8.45441 16.2625V17.4601C8.45441 17.7583 8.69614 18 8.99439 18C9.29251 18 9.53428 17.7583 9.53428 17.4601V16.2625C13.1289 15.9918 15.9858 13.1346 16.2564 9.53985H17.4601C17.7583 9.53985 18 9.29813 18 8.99987C18 8.70175 17.7583 8.4599 17.4601 8.4599ZM8.99443 15.2096C5.56504 15.2094 2.78509 12.4291 2.78509 8.9997C2.78522 5.57014 5.56554 2.7902 8.99494 2.7902C12.4245 2.7902 15.2046 5.57048 15.2046 8.99987C15.2005 12.428 12.4225 15.2058 8.99443 15.2096Z"/>
                    </svg>
                    <input type="hidden" name="location" id="home-activity-location" value="{{ $activityLocation }}">
                    <div class="custom-select-dropdown">
                        <input type="text" readonly class="transfer-field-fallback" value="Location" tabindex="-1" aria-hidden="true">
                        <div class="input-field-value">
                            <div class="destination">
                                <h6 id="home-activity-location-label">{{ $activityLocation ?: 'Location' }}</h6>
                                <span>{{ $activityLocation ? 'Selected location' : 'Any location' }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="custom-select-wrap">
                        <ul class="option-list">
                            <li class="single-item" data-value="">
                                <div class="destination">
                                    <h6>Any location</h6>
                                    <span>Show all</span>
                                </div>
                            </li>
                            @forelse($activityLocations as $loc)
                            <li class="single-item" data-value="{{ $loc }}">
                                <div class="destination">
                                    <h6>{{ $loc }}</h6>
                                    <span>Thailand</span>
                                </div>
                            </li>
                            @empty
                            <li class="single-item" data-value=""><div class="destination"><h6>No locations</h6><span>Add activities in Admin</span></div></li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <button type="submit" class="primary-btn1 transfer-search-btn">
                    <span>
                        <i class="bi bi-search transfer-search-icon" aria-hidden="true"></i>
                        SEARCH
                    </span>
                    <span>
                        <i class="bi bi-search transfer-search-icon" aria-hidden="true"></i>
                        SEARCH
                    </span>
                </button>
            </form>
        </div>

        <p class="filter-transfer-footer text-center mt-3 mb-0" data-footer-tab="transfer">
            Can't find what you're looking for? create your
            <a href="{{ $whatsappLink }}?text={{ $waText }}" target="_blank" rel="noopener noreferrer" class="filter-transfer-footer__link">Custom Transfer</a>
        </p>
        <p class="filter-transfer-footer filter-transfer-footer--activity text-center mt-3 mb-0 d-none" data-footer-tab="activity">
            Looking for more experiences?
            <a href="{{ route('activities') }}" class="filter-transfer-footer__link">Browse all Activities</a>
        </p>
    </div>
</div>

<script src="{{ asset('assets/js/transfer-book-form.js') }}?v=43"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var filterRoot = document.querySelector('.filter-wrapper.filter-transfer-only');
    var transferForm = document.getElementById('filter-transfer');
    var dateInput = document.getElementById('home-transfer-date');
    var dateDisplay = document.getElementById('home-transfer-date-display');
    var dateBox = document.querySelector('.transfer-date-box');
    var paxHidden = transferForm ? transferForm.querySelector('#home-transfer-passengers') : null;
    var paxDisplay = transferForm ? transferForm.querySelector('.transfer-pax-display') : null;
    var minPax = 1;
    var maxPax = 12;

    function openTravelDatePicker() {
        if (!dateInput) return;
        try {
            if (typeof dateInput.showPicker === 'function') {
                dateInput.showPicker();
                return;
            }
        } catch (err) {}
        dateInput.focus();
    }

    function setPassengerCount(count) {
        var value = Math.max(minPax, Math.min(maxPax, parseInt(count, 10) || minPax));
        if (paxHidden) paxHidden.value = String(value);
        if (paxDisplay) paxDisplay.textContent = String(value);
        if (!transferForm) return;
        transferForm.querySelectorAll('.transfer-passengers-box [data-pax-step="-1"]').forEach(function(btn) {
            btn.disabled = value <= minPax;
        });
        transferForm.querySelectorAll('.transfer-passengers-box [data-pax-step="1"]').forEach(function(btn) {
            btn.disabled = value >= maxPax;
        });
    }

    function formatDateParts(iso) {
        if (!iso) return { main: 'Travel date', sub: 'Select date' };
        var p = iso.split('-');
        var d = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
        var days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
        return {
            main: p[2] + '/' + p[1] + '/' + p[0],
            sub: days[d.getDay()]
        };
    }

    function updateDateDisplay() {
        if (!dateDisplay) return;
        var parts = formatDateParts(dateInput.value);
        dateDisplay.innerHTML = '<h6>' + parts.main + '</h6><span>' + parts.sub + '</span>';
    }

    function syncFooter(tab) {
        if (!filterRoot) return;
        filterRoot.querySelectorAll('[data-footer-tab]').forEach(function(el) {
            el.classList.toggle('d-none', el.getAttribute('data-footer-tab') !== tab);
        });
    }

    function parseRoutePairs() {
        if (!transferForm) return {};
        try {
            return JSON.parse(transferForm.getAttribute('data-route-pairs') || '{}') || {};
        } catch (err) {
            return {};
        }
    }

    function parseRouteIds() {
        if (!transferForm) return {};
        try {
            return JSON.parse(transferForm.getAttribute('data-route-ids') || '{}') || {};
        } catch (err) {
            return {};
        }
    }

    function getSelectedEndpointKey(field) {
        if (!transferForm) return '';
        var box = transferForm.querySelector('.transfer-spot-box[data-spot-field="' + field + '"]');
        if (!box) return '';
        var customInput = box.querySelector('input[name="' + field + '_custom"]');
        var spotInput = box.querySelector('input[name="' + field + '_spot_id"]');
        if (customInput && customInput.value) {
            return 'label:' + String(customInput.value).trim().toLowerCase();
        }
        if (spotInput && spotInput.value) {
            return String(spotInput.value);
        }
        return '';
    }

    window.syncHomeTransferRouteId = function() {
        if (!transferForm) return;
        var routeInput = transferForm.querySelector('#home-transfer-route-id, input[name="route"]');
        if (!routeInput) return;
        var pickupKey = getSelectedEndpointKey('pickup');
        var dropoffKey = getSelectedEndpointKey('dropoff');
        var routeIds = parseRouteIds();
        var routeId = (pickupKey && dropoffKey) ? (routeIds[pickupKey + '|' + dropoffKey] || '') : '';
        routeInput.value = routeId ? String(routeId) : '';
    };

    window.filterTransferDropoffsByPickup = function(pickupKey) {
        if (!transferForm) return;
        var pairs = parseRoutePairs();
        var hasPairs = Object.keys(pairs).length > 0;
        pickupKey = String(pickupKey || '');
        var allowed = null;
        if (hasPairs) {
            allowed = (pickupKey && pairs[pickupKey]) ? pairs[pickupKey].map(String) : [];
        }

        var dropoffBox = transferForm.querySelector('.transfer-spot-box[data-spot-field="dropoff"]');
        if (!dropoffBox) return;

        var spotHidden = dropoffBox.querySelector('input[name="dropoff_spot_id"]');
        var customHidden = dropoffBox.querySelector('input[name="dropoff_custom"]');
        var currentDropoffKey = getSelectedEndpointKey('dropoff');
        var stillValid = false;
        var visibleCount = 0;

        dropoffBox.querySelectorAll('.option-list .single-item').forEach(function(item) {
            var value = String(item.getAttribute('data-value') || '');
            var show;
            if (!pickupKey) {
                show = true;
            } else if (allowed !== null) {
                show = allowed.indexOf(value) !== -1;
            } else {
                show = value !== pickupKey;
            }
            if (pickupKey && value && value === pickupKey) {
                show = false;
            }
            item.classList.toggle('d-none', !show);
            if (show) visibleCount += 1;
            if (show && value && value === currentDropoffKey) stillValid = true;
        });

        if (!stillValid) {
            if (spotHidden) spotHidden.value = '';
            if (customHidden) customHidden.value = '';
            var valueWrap = dropoffBox.querySelector('.input-field-value');
            if (valueWrap) {
                valueWrap.innerHTML = '<div class="destination"><h6>Drop-off location</h6><span>' +
                    (pickupKey && visibleCount === 0 ? 'No route for this pickup' : 'Select drop-off') +
                    '</span></div>';
            }
        }

        if (typeof window.syncHomeTransferRouteId === 'function') {
            window.syncHomeTransferRouteId();
        }
    };

    function getSelectedPickupKey() {
        return getSelectedEndpointKey('pickup');
    }

    if (filterRoot) {
        filterRoot.querySelectorAll('.filter-item-list .single-item').forEach(function(tab) {
            tab.addEventListener('click', function() {
                syncFooter(tab.getAttribute('data-filter-tab') || 'transfer');
            });
        });
    }

    if (transferForm) {
        window.filterTransferDropoffsByPickup(getSelectedPickupKey());
        if (typeof window.syncHomeTransferRouteId === 'function') {
            window.syncHomeTransferRouteId();
        }
    }

    if (dateInput && dateBox) {
        dateBox.addEventListener('click', function() {
            openTravelDatePicker();
        });
        dateInput.addEventListener('click', function(e) {
            e.stopPropagation();
            openTravelDatePicker();
        });
        dateInput.addEventListener('change', updateDateDisplay);
        dateInput.addEventListener('input', updateDateDisplay);
    }

    if (transferForm) {
        transferForm.querySelectorAll('.transfer-passengers-box [data-pax-step]').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var step = parseInt(btn.getAttribute('data-pax-step'), 10) || 0;
                var current = parseInt(paxHidden && paxHidden.value, 10) || minPax;
                setPassengerCount(current + step);
            });
        });
        setPassengerCount(paxHidden ? paxHidden.value : minPax);
    }
});
</script>
