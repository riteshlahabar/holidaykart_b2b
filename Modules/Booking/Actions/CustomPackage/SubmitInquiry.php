<?php

namespace Modules\Booking\Actions\CustomPackage;

use App\Mail\CustomPackageInquiryConfirmationMail;
use App\Mail\CustomPackageInquiryMail;
use App\Repositories\Contracts\InquiryRepositoryInterface;
use Modules\Booking\Repositories\UnfinishedTripRepository;
use Modules\Booking\Services\CustomPackage\CustomTrip;
use Modules\Booking\Services\CustomPackage\InquiryMailer;
use Modules\Booking\Services\CustomPackage\Pricing\PricedItem;
use Modules\Booking\Services\CustomPackage\TripAssembler;
use Modules\Booking\Support\SellerName;
use Modules\Shared\Support\IndianDate;
use Modules\Vendor\Models\B2bVendor;

final class SubmitInquiry
{
    private const LISTED_ITEMS = 12;

    public function __construct(
        private readonly TripAssembler $assembler,
        private readonly InquiryRepositoryInterface $inquiries,
        private readonly InquiryMailer $mailer,
        private readonly UnfinishedTripRepository $unfinished,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $meta
     */
    public function handle(B2bVendor $vendor, array $data, array $meta): void
    {
        $trip = $this->assembler->assemble($data);

        $this->inquiries->recordForVendor($vendor->id, [
            ...$trip->contact,
            'subject' => 'Custom Package Inquiry',
            'message' => $this->message($trip),
        ]);
        $this->unfinished->delete($vendor->id);

        $details = $trip->inquiryData();
        $this->mailer->toAdmin(new CustomPackageInquiryMail($details, $meta));
        $this->mailer->toCustomer($trip->contact['email'], new CustomPackageInquiryConfirmationMail($details, SellerName::ofVendor($vendor)));
    }

    private function message(CustomTrip $trip): string
    {
        $lines = [
            'Custom package inquiry submitted from the website.',
            'Trip: '.$trip->title(),
            'Travel date: '.IndianDate::display($trip->travelDate),
            'Phone: '.$trip->contact['phone'],
            'Passengers: '.$trip->travellers->label(),
            'Estimated total: '.$trip->currencySymbol.number_format($trip->total, 2).' '.$trip->currencyCode,
            'Subtotal: '.$trip->currencySymbol.number_format($trip->subtotal, 2),
            'Tax: '.$trip->currencySymbol.number_format($trip->tax, 2),
            '',
            'Day-wise plan:',
            ...array_map($this->dayLine(...), $trip->days),
        ];

        if ($trip->notes !== '') {
            array_push($lines, '', 'Notes: '.$trip->notes);
        }
        array_push($lines, '', 'Items: '.implode(', ', array_slice($trip->itemTitles(), 0, self::LISTED_ITEMS)));

        return implode("\n", $lines);
    }

    private function dayLine(array $day): string
    {
        $label = 'Day '.$day['day'];
        if ($day['city']) {
            $label .= ' ('.$day['city'].')';
        }
        if ($day['transfer_city']) {
            $label .= ' [transfer: '.$day['transfer_city'].']';
        }

        $items = array_map(
            fn (PricedItem $item) => ucfirst($item->type).': '.$item->title.' — '.$item->currencySymbol.number_format($item->subtotal, 2),
            $day['items']
        );

        return $label.': '.implode('; ', $items);
    }
}
