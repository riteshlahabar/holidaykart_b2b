<?php

namespace Modules\Booking\Actions\CustomPackage;

use App\Mail\CustomPackageLeadMail;
use App\Repositories\Contracts\InquiryRepositoryInterface;
use Modules\Booking\Services\CustomPackage\CityNames;
use Modules\Booking\Services\CustomPackage\InquiryMailer;
use Modules\Booking\Services\CustomPackage\Travellers;
use Modules\Shared\Support\IndianDate;
use Modules\Vendor\Models\B2bVendor;

/** Records the lead as soon as the first step of the trip builder is filled in. */
final class StartInquiry
{
    public function __construct(
        private readonly InquiryRepositoryInterface $inquiries,
        private readonly InquiryMailer $mailer,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $meta
     */
    public function handle(B2bVendor $vendor, array $data, array $meta): void
    {
        $passengers = Travellers::fromArray($data)->label();
        $cities = array_map(
            fn (array $row) => array_merge($row, ['transfer_city' => ($row['transfer_city'] ?? null) ?: $row['city']]),
            $data['cities']
        );

        $this->inquiries->recordForVendor($vendor->id, [
            'name' => $data['contact_name'],
            'email' => $data['contact_email'],
            'phone' => $data['contact_phone'],
            'subject' => 'Custom Package Enquiry Started',
            'message' => $this->message($data, $passengers, $cities),
        ]);

        $this->mailer->toAdmin(new CustomPackageLeadMail([
            'contact_name' => $data['contact_name'],
            'contact_email' => $data['contact_email'],
            'contact_phone' => $data['contact_phone'],
            'travel_date' => IndianDate::display($data['travel_date']),
            'passengers_label' => $passengers,
            'cities' => $cities,
            'cities_label' => implode(', ', CityNames::unique(array_column($cities, 'city'))),
        ], $meta));
    }

    private function message(array $data, string $passengers, array $cities): string
    {
        return implode("\n", [
            'A guest started a custom package enquiry on the website.',
            'They have not submitted the full itinerary yet.',
            '',
            'Name: '.$data['contact_name'],
            'Email: '.$data['contact_email'],
            'Phone: '.$data['contact_phone'],
            'Travel date: '.IndianDate::display($data['travel_date']),
            'Passengers: '.$passengers,
            '',
            'Trip plan:',
            ...array_map(fn (array $row) => $row['city'].' ('.(int) $row['nights'].' night'.((int) $row['nights'] !== 1 ? 's' : '').')', $cities),
        ]);
    }
}
