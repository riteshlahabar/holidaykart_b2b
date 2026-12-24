<?php

namespace Modules\Booking\Actions\PackageRequest;

use App\Mail\PackageRequestInquiryMail;
use App\Models\TransferRoute;
use App\Models\TravelPackage;
use App\Repositories\Contracts\InquiryRepositoryInterface;
use Illuminate\Support\Collection;
use Modules\Booking\Services\CustomPackage\InquiryMailer;
use Modules\Booking\Services\CustomPackage\Travellers;
use Modules\Vendor\Models\B2bVendor;

final class SubmitPackageRequest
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
        $travellers = Travellers::fromArray($data);
        $activities = TravelPackage::query()->whereKey($data['activity_ids'] ?? [])->get();
        $transfers = TransferRoute::with('tradingCountry')->whereKey($data['transfer_route_ids'] ?? [])->get();

        $this->inquiries->recordForVendor($vendor->id, [
            'name' => $data['customer_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'subject' => 'Package Request Inquiry',
            'message' => $this->message($travellers, $activities, $transfers, $data['notes'] ?? null),
        ]);

        $customer = [
            'customer_name' => $data['customer_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'adults' => $travellers->adults,
            'children' => $travellers->children,
            'infants' => $travellers->infants,
            'passengers' => $travellers->total(),
            'notes' => $data['notes'] ?? null,
        ];
        $this->mailer->toAdmin(new PackageRequestInquiryMail($customer, $activities, $transfers, $meta));
    }

    private function message(Travellers $travellers, Collection $activities, Collection $transfers, ?string $notes): string
    {
        $lines = [
            'Package inquiry submitted from the website.',
            sprintf(
                'Passengers: %d Adult(s), %d Child(ren), %d Infant(s) (Total: %d)',
                $travellers->adults,
                $travellers->children,
                $travellers->infants,
                $travellers->total()
            ),
        ];

        if ($activities->isNotEmpty()) {
            $lines[] = 'Activities: '.$activities->implode('title', ', ');
        }
        if ($transfers->isNotEmpty()) {
            $lines[] = 'Transfers: '.$transfers->implode('title', ', ');
        }
        if (filled($notes)) {
            $lines[] = 'Notes: '.$notes;
        }

        return implode("\n", $lines);
    }
}
