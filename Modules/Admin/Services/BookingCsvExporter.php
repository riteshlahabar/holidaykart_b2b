<?php

namespace Modules\Admin\Services;

use App\Models\Booking;
use Modules\Admin\Repositories\BookingRepository;
use Modules\Admin\Support\BookingCurrency;
use Modules\Admin\Support\BookingFilter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingCsvExporter
{
    private const TIMEZONE = 'Asia/Kolkata';

    private const COLUMNS = [
        'Booking ID', 'Customer Name', 'Email', 'Phone', 'Package', 'Travel Date', 'Persons', 'Currency', 'Total Amount',
        'Booking Status', 'Payment Status', 'Created At', 'B2B Vendor',
    ];

    public function __construct(private readonly BookingRepository $bookings) {}

    public function download(BookingFilter $filter): StreamedResponse
    {
        return response()->streamDownload(function () use ($filter): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, self::COLUMNS);

            foreach ($this->bookings->export($filter) as $booking) {
                fputcsv($file, array_map($this->safeCell(...), $this->row($booking)));
            }

            fclose($file);
        }, 'bookings_'.now(self::TIMEZONE)->format('d-m-Y').'.csv', ['Content-Type' => 'text/csv', 'Cache-Control' => 'no-store']);
    }

    private function row(Booking $booking): array
    {
        return [
            $booking->booking_id, $booking->customer_name, $booking->email, $booking->phone,
            $booking->package->title ?? 'N/A', $booking->travel_date->format('d/m/Y'), $booking->persons,
            BookingCurrency::of($booking)->code, $booking->total_amount, $booking->booking_status, $booking->payment_status,
            $booking->created_at->timezone(self::TIMEZONE)->format('d/m/Y H:i'),
            $booking->b2bVendor->business_name ?? 'B2C',
        ];
    }

    /** Excel runs a cell that starts with = + - or @ as a formula, and customers type these names. */
    private function safeCell(mixed $value): mixed
    {
        $isFormula = is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) && ! preg_match('/^\+?[\d\s()-]+$/', $value);

        return $isFormula ? "'".$value : $value;
    }
}
