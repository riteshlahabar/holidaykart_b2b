{{-- Buttons after a booking. Needs $result (Modules\Booking\Support\Panel\PanelBooking). --}}
<div class="d-flex gap-3 justify-content-center flex-wrap">
    @if($result->voucherUrl())
        <a href="{{ $result->voucherUrl() }}" class="primary-btn1">
            <span><i class="bi bi-suitcase-lg me-1"></i>Download Voucher</span>
            <span><i class="bi bi-suitcase-lg me-1"></i>Download Voucher</span>
        </a>
        <a href="{{ $result->pdfUrl() }}" target="_blank" rel="noopener" class="primary-btn1">
            <span><i class="bi bi-file-earmark-pdf me-1"></i>Download Invoice</span>
            <span><i class="bi bi-file-earmark-pdf me-1"></i>Download Invoice</span>
        </a>
    @elseif($result->hasPdf())
        <a href="{{ $result->pdfUrl() }}" target="_blank" rel="noopener" class="primary-btn1">
            <span><i class="bi bi-file-earmark-pdf me-1"></i>Download PDF</span>
            <span><i class="bi bi-file-earmark-pdf me-1"></i>Download PDF</span>
        </a>
    @elseif($result->canBePaid())
        <a href="{{ $result->payUrl() }}" class="primary-btn1"><span>Pay now</span><span>Pay now</span></a>
    @endif
    <a href="{{ route('agent.bookings.index') }}" class="primary-btn1 black-bg"><span>My Bookings</span><span>My Bookings</span></a>
</div>
