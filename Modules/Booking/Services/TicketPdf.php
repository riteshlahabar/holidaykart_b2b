<?php

namespace Modules\Booking\Services;

use App\Models\Booking;
use App\Models\CustomPackageSave;
use App\Models\Setting;
use App\Models\TransferBooking;
use Barryvdh\DomPDF\PDF;
use Illuminate\Contracts\Container\Container;
use Modules\Booking\Services\Invoice\InvoiceBuilder;
use Modules\Booking\Services\Voucher\VoucherBuilder;
use Modules\Booking\Services\Voucher\VoucherPageNumbers;
use Modules\Booking\Support\TicketAccess;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Support\VendorBrand;

/** Builds the customer's PDFs on the letterhead of the vendor who made the booking. */
final class TicketPdf
{
    private const DEFAULT_LOGO = 'assets/img/HolidayKart.png';

    public function __construct(
        private readonly Container $container,
        private readonly VendorBrand $vendorBrand,
        private readonly VoucherBuilder $vouchers,
        private readonly InvoiceBuilder $invoices,
    ) {}

    /** The invoice, with prices. */
    public function package(Booking $booking): PDF
    {
        TicketAccess::assertReady($booking);
        $booking->loadMissing(['package.tradingCountry', 'b2bVendor']);

        return $this->render('pdf.booking-ticket', ['booking' => $booking, 'invoice' => $this->invoices->build($booking)], $booking->b2bVendor);
    }

    /** The tour plan for the client, without any amount. The invoice is package(). */
    public function voucher(Booking $booking): PDF
    {
        TicketAccess::assertReady($booking);
        $booking->loadMissing(['package', 'b2bVendor']);

        $pdf = $this->render('pdf.voucher', ['voucher' => $this->vouchers->build($booking)], $booking->b2bVendor);

        // The fonts and their measurements are in the project, so nothing has to be written on the server.
        $pdf->setOption(['fontDir' => resource_path('fonts/voucher'), 'isFontSubsettingEnabled' => true]);
        $pdf->getDomPDF()->getFontMetrics()->loadFontFamilies();
        $pdf->getDomPDF()->setCallbacks([['event' => 'end_document', 'f' => new VoucherPageNumbers]]);

        return $pdf;
    }

    public function transfer(TransferBooking $booking): PDF
    {
        TicketAccess::assertReady($booking);
        $booking->loadMissing(['pickupSpot', 'dropoffSpot', 'transferRoute.tradingCountry', 'vehicle', 'b2bVendor']);

        return $this->render('pdf.transfer-ticket', ['booking' => $booking], $booking->b2bVendor);
    }

    public function customPackage(CustomPackageSave $save): PDF
    {
        $save->loadMissing('b2bVendor');

        return $this->render('pdf.custom-package-save', ['save' => $save], $save->b2bVendor);
    }

    /** For the WhatsApp test in admin settings, so no real customer's ticket is sent. */
    public function sample(): PDF
    {
        return $this->render('pdf.sample-bill', [], null);
    }

    /** @param array<string, mixed> $data */
    private function render(string $view, array $data, ?B2bVendor $vendor): PDF
    {
        // A new instance each time: dompdf keeps the previous document otherwise.
        $pdf = $this->container->make('dompdf.wrapper');
        $pdf->setOption(['isRemoteEnabled' => false, 'isPhpEnabled' => false]);

        return $pdf->loadView($view, $data + ['brand' => $vendor ? $this->vendorBrand->for($vendor) : $this->siteBrand()]);
    }

    /** Bookings made on the old B2C site have no vendor, so they keep Holiday Kart's details. */
    private function siteBrand(): array
    {
        return [
            'name' => Setting::get('site_name', 'HolidayKart'),
            'logo_path' => $this->siteLogo(),
            'email' => Setting::get('contact_email', 'info@holidaykart.com'),
            'phone' => Setting::get('contact_phone', '+916289684135'),
            'address' => Setting::get('contact_address', 'Jaipur, Rajasthan, India'),
            'gst_number' => null,
        ];
    }

    private function siteLogo(): ?string
    {
        foreach (array_filter([Setting::get('site_logo'), self::DEFAULT_LOGO]) as $logo) {
            if (is_file(public_path($logo))) {
                return public_path($logo);
            }
        }

        return null;
    }
}
