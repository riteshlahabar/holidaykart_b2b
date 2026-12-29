<?php

namespace Modules\Booking\Support\Panel;

use App\Models\Booking;
use App\Models\TransferBooking;
use App\Services\RazorpayService;
use App\Support\CurrencyFormatter;
use App\Support\ExchangeRateService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Modules\Booking\Support\TicketAccess;
use Modules\Payment\Support\BookingPaymentState;
use Modules\Payment\Support\VendorCharge;

/**
 * One view of a booking for the vendor panel, whichever table it lives in.
 * Supplier cost, commission and supplier identity are deliberately not exposed here.
 */
abstract class PanelBooking
{
    public const DOCUMENTS = [
        'air_ticket' => 'Air ticket',
        'hotel_booking' => 'Hotel booking',
        'passport_front' => 'Passport front',
        'passport_back' => 'Passport back',
        'pan_card_registration' => 'PAN card registration',
    ];

    public const DRIVER_FIELDS = ['driver_name', 'driver_phone', 'vehicle_number', 'vehicle_details', 'pickup_address'];

    /** Rupees per unit of the booking's own currency. Null shows amounts in that currency. */
    private ?float $inrRate = null;

    public function __construct(protected readonly Booking|TransferBooking $record) {}

    abstract public function type(): string;

    abstract public function typeLabel(): string;

    abstract public function reference(): string;

    abstract public function title(): string;

    abstract public function email(): ?string;

    abstract public function phone(): ?string;

    /** Number that receives WhatsApp messages. */
    abstract public function whatsappPhone(): string;

    abstract public function guestsLabel(): string;

    abstract public function rawStatus(): ?string;

    /** @return array<string, string> column values that mark this booking as cancelled */
    abstract public function cancelledAttributes(): array;

    abstract public function total(): float;

    abstract public function currencyCode(): string;

    /** Total as printed on the customer's PDF. */
    abstract public function customerTotal(): string;

    /** @return array<string, ?string> label => value, trip facts for the detail page */
    abstract public function tripDetails(): array;

    abstract public function pdfUrl(): string;

    /** Tour voucher without prices. Only a paid package booking has one. */
    public function voucherUrl(): ?string
    {
        return null;
    }

    abstract public function payUrl(): string;

    /** Whether travel date and notes can be changed, as on the B2C admin page. */
    abstract public function travelIsEditable(): bool;

    /**
     * Maps validated form fields to columns. Anything not listed here can never be saved.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    abstract public function detailAttributes(array $input): array;

    abstract public function driverMessageSubject(): string;

    abstract public function driverMessageSchedule(): string;

    public function record(): Booking|TransferBooking
    {
        return $this->record;
    }

    public function id(): int
    {
        return (int) $this->record->getKey();
    }

    /** @return array{type: string, id: int} */
    public function routeParameters(): array
    {
        return ['type' => $this->type(), 'id' => $this->id()];
    }

    public function customerName(): string
    {
        return (string) $this->record->customer_name;
    }

    public function notes(): ?string
    {
        return $this->record->notes;
    }

    public function travelDate(): ?CarbonInterface
    {
        return $this->record->travel_date;
    }

    /** 12:00 AM in India on the travel date, unless this kind of booking has a start time. */
    public function travelStartsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->travelDate()->format('Y-m-d'), BookingFilters::TIMEZONE);
    }

    public function bookedAt(): ?CarbonInterface
    {
        return $this->record->created_at?->copy()->timezone(BookingFilters::TIMEZONE);
    }

    public function updatedAt(): ?CarbonInterface
    {
        return $this->record->updated_at?->copy()->timezone(BookingFilters::TIMEZONE);
    }

    public function paymentStatus(): string
    {
        return ucfirst((string) ($this->record->payment_status ?: 'Pending'));
    }

    /** The vendor's own discount on this booking, in the currency of price(). Never shown on the customer's PDF or messages. */
    public function charge(): VendorCharge
    {
        return VendorCharge::of($this->price()->of($this->total()), $this->record->b2b_discount_percent);
    }

    public function canBePaid(): bool
    {
        return RazorpayService::isEnabled() && ! $this->isClosed() && ! BookingPaymentState::isPaid($this->record) && $this->total() > 0;
    }

    public function hasPdf(): bool
    {
        return TicketAccess::isReady($this->record);
    }

    /** Shown to the vendor right after booking. */
    public function resultHeading(): string
    {
        return match (true) {
            $this->isCancelled() => 'Booking cancelled for '.$this->customerName(),
            $this->hasPdf() => 'Booking confirmed for '.$this->customerName(),
            default => 'Booking saved for '.$this->customerName(),
        };
    }

    public function resultNote(): string
    {
        return match (true) {
            $this->isCancelled() => 'This booking has no PDF.',
            $this->hasPdf() => 'The payment is received. Download the PDF and share it with your customer.',
            $this->total() > 0 => 'Pay to confirm it and get the PDF.',
            default => 'This trip has no price yet. Please contact us for the price.',
        };
    }

    public function isCancelled(): bool
    {
        return BookingStatusLabel::key($this->rawStatus()) === 'cancelled';
    }

    /** A cancelled or completed trip is history: no edits, driver changes or cancellation. */
    public function isClosed(): bool
    {
        return in_array(BookingStatusLabel::key($this->rawStatus()), ['cancelled', 'completed'], true);
    }

    public function canBeCancelled(): bool
    {
        return CancellationRule::isAllowed($this);
    }

    /** The rate comes from PanelRupeeRates. */
    public function withInrRate(?float $rate): static
    {
        $booking = clone $this;
        $booking->inrRate = $rate;

        return $booking;
    }

    /** The payment that settled this booking, alone or as part of a cart. */
    public function paidSessionId(): ?int
    {
        return BookingPaymentState::isPaid($this->record) ? ((int) $this->record->payment_session_id ?: null) : null;
    }

    public function price(): PanelPrice
    {
        return new PanelPrice($this->currencyCode(), $this->inrRate);
    }

    /** @param  float|string|null  $amount  in the booking's own currency */
    public function money(float|string|null $amount): string
    {
        return $this->price()->format($this->price()->of($amount));
    }

    /** Whether the customer's PDF has another currency or amount than the total in the panel. */
    public function hasOtherTotalOnPdf(): bool
    {
        [$amount, $code] = $this->totalOnPdf();

        return $code !== $this->price()->code() || abs($amount - $this->price()->of($this->total())) >= 0.005;
    }

    /** @return array{0: float, 1: string} amount and currency: the one the customer chose, at the rate saved on the booking */
    protected function totalOnPdf(): array
    {
        return ExchangeRateService::inDisplayCurrency(
            $this->total(),
            $this->currencyCode(),
            $this->record->display_currency_code,
            CurrencyFormatter::storedRate($this->record),
        );
    }

    /** @return array<string, string> field => label, only the documents this booking has */
    public function documents(): array
    {
        return array_filter(
            self::DOCUMENTS,
            fn (string $field): bool => filled($this->record->getAttribute($field)),
            ARRAY_FILTER_USE_KEY,
        );
    }
}
