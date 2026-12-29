<?php

namespace App\Providers;

use App\Models\SmtpSetting;
use App\Repositories\Contracts\BookingRepositoryInterface;
use App\Repositories\Contracts\DestinationRepositoryInterface;
use App\Repositories\Contracts\HotelRepositoryInterface;
use App\Repositories\Contracts\InquiryRepositoryInterface;
use App\Repositories\Contracts\PackageRepositoryInterface;
use App\Repositories\Eloquent\BookingRepository;
use App\Repositories\Eloquent\DestinationRepository;
use App\Repositories\Eloquent\HotelRepository;
use App\Repositories\Eloquent\InquiryRepository;
use App\Repositories\Eloquent\PackageRepository;
use App\Services\MailService;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Modules\Booking\Services\CustomPackage\BuilderPayload;
use Modules\Booking\Services\CustomPackage\UnfinishedTripPage;
use Modules\Catalog\Contracts\TripBuilder;
use Modules\Vendor\Contracts\UnfinishedWork;

class AppServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        DestinationRepositoryInterface::class => DestinationRepository::class,
        HotelRepositoryInterface::class => HotelRepository::class,
        PackageRepositoryInterface::class => PackageRepository::class,
        BookingRepositoryInterface::class => BookingRepository::class,
        InquiryRepositoryInterface::class => InquiryRepository::class,
        TripBuilder::class => BuilderPayload::class,
        UnfinishedWork::class => UnfinishedTripPage::class,
    ];

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Dynamically load SMTP settings from database
        try {
            if (class_exists(Schema::class) && Schema::hasTable('smtp_settings')) {
                $smtp = SmtpSetting::first();
                if ($smtp && $smtp->status) {
                    config([
                        'mail.default' => 'smtp',
                        'mail.mailers.smtp.host' => $smtp->host,
                        'mail.mailers.smtp.port' => $smtp->port,
                        'mail.mailers.smtp.username' => $smtp->username,
                        'mail.mailers.smtp.password' => $smtp->password,
                        'mail.mailers.smtp.encryption' => $smtp->encryption === 'none' ? null : $smtp->encryption,
                        'mail.mailers.smtp.scheme' => $smtp->encryption === 'ssl' ? 'smtps' : 'smtp',
                        'mail.mailers.smtp.url' => null,
                        'mail.from.address' => $smtp->from_email,
                        'mail.from.name' => $smtp->from_name,
                    ]);

                }
            }
        } catch (\Throwable $e) {
            // Avoid failing during migrations or CLI commands when database connection is not ready
        }

        // Intercept outgoing emails to prevent dispatches if SMTP is globally disabled
        Event::listen(
            MessageSending::class,
            function (MessageSending $event) {
                if (MailService::$bypassStatusCheck) {
                    return;
                }

                try {
                    if (class_exists(Schema::class) && Schema::hasTable('smtp_settings')) {
                        $smtp = SmtpSetting::first();
                        if (! $smtp || ! $smtp->status) {
                            throw new \Exception('Email sending is disabled. Please enable and configure SMTP in the Admin Panel.');
                        }
                    } else {
                        throw new \Exception('SMTP Settings table does not exist. Please run database migrations.');
                    }
                } catch (\Exception $e) {
                    Log::error('SMTP Mail Sending Prevented: '.$e->getMessage());
                    throw $e;
                }
            }
        );
    }
}
