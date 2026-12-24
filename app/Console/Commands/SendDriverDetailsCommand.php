<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Modules\Booking\Services\Notifications\DriverDetailsNotifier;
use Throwable;

class SendDriverDetailsCommand extends Command
{
    protected $signature = 'bookings:send-driver-details';

    protected $description = 'Send driver and vehicle details to customers shortly (2-3 hours) before pickup';

    public function handle(DriverDetailsNotifier $notifier): int
    {
        $sent = 0;
        $failed = 0;

        foreach ($notifier->waiting() as $booking) {
            try {
                if (! $notifier->isDue($booking)) {
                    continue;
                }

                $notifier->send($booking) ? $sent++ : $failed++;
            } catch (Throwable $e) {
                $failed++;
                Log::error("Driver details for transfer booking {$booking->booking_ref} failed.", ['error' => $e::class]);
            }
        }

        $this->info("Driver details sent: {$sent}, not sent: {$failed}.");
        Log::info("bookings:send-driver-details finished. Sent: {$sent}, not sent: {$failed}.");

        return self::SUCCESS;
    }
}
