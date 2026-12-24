@php
    $routeTaxesJson = isset($routeTaxes)
        ? $routeTaxes->values()->all()
        : [];
@endphp
<script>
window.TRANSFER_BOOKING = {
    taxes: @json($routeTaxesJson),
    currencyCode: @json($selectedRoute?->currencyCode() ?? 'THB'),
    currencySymbol: @json($selectedRoute?->currencySymbol() ?? '฿'),
    sellerState: @json(\App\Support\IndianStates::sellerState()),
};
</script>
<script src="{{ asset('assets/js/gst-tax.js') }}?v=7"></script>
<script src="{{ asset('assets/js/transfer-book-form.js') }}?v=43"></script>
<script>
window.triggerGygGallery = function(e) {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }
    var firstImg = document.querySelector('.gyg-grid-main');
    if (firstImg) {
        firstImg.click();
    }
};

if (document.readyState !== 'loading') {
    if (window.initTransferBookingForm) {
        window.initTransferBookingForm(document);
    }
} else {
    document.addEventListener('DOMContentLoaded', function() {
        if (window.initTransferBookingForm) {
            window.initTransferBookingForm(document);
        }
    });
}
</script>
