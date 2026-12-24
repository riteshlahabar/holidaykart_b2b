<?php

namespace App\Services;

use App\Models\TransferBooking;
use App\Models\TransferRoute;
use Illuminate\Http\UploadedFile;
use Modules\Booking\Services\Creation\TransferBookingCreator;
use Modules\Booking\Services\Notifications\TransferBookingNotifier;
use Modules\Booking\Services\Pricing\TransferQuoter;
use Modules\Booking\Support\CustomerDocuments;

/** Entry point used by the cloned screens. Pricing, creation and messages live in Modules\Booking\Services. */
class TransferBookingService
{
    /** @return array{subtotal: float, tax_amount: float, tax_breakdown: array<int, array<string, mixed>>, total_price: float} */
    public static function quoteFromSubtotal(?TransferRoute $route, float $subtotal, ?string $customerState = null): array
    {
        return app(TransferQuoter::class)->fromSubtotal($route, $subtotal, $customerState);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, ?UploadedFile $airTicket = null, string $defaultStatus = 'pending'): TransferBooking
    {
        return app(TransferBookingCreator::class)->create($data, $airTicket, $defaultStatus);
    }

    /** @return array{text_sent: bool, pdf_sent: bool, phone: string, error?: string} */
    public static function deliverBookingNotifications(TransferBooking $booking, ?string $routeName = null, bool $sendEmail = true): array
    {
        return app(TransferBookingNotifier::class)->send($booking, $routeName, $sendEmail);
    }

    public static function storeAirTicket(UploadedFile $file): string
    {
        return self::storeCustomerDocument($file, 'transfer-tickets');
    }

    public static function storeCustomerDocument(UploadedFile $file, string $folder = 'customer-documents'): string
    {
        return app(CustomerDocuments::class)->store($file, $folder);
    }

    public static function resolveStoredDocumentPath(?string $storedPath): ?string
    {
        return app(CustomerDocuments::class)->path($storedPath);
    }

    public static function resolveAirTicketPath(?string $storedPath): ?string
    {
        return self::resolveStoredDocumentPath($storedPath);
    }
}
