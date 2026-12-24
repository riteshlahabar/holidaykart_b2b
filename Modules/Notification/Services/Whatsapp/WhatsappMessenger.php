<?php

namespace Modules\Notification\Services\Whatsapp;

use App\Models\Setting;
use Illuminate\Support\Facades\Log;

/** Sends WhatsApp texts and PDF files, when the admin has switched the integration on. */
final class WhatsappMessenger
{
    private const DISABLED = 'WhatsApp integration is disabled in admin settings.';

    public function __construct(
        private readonly WhatsappSettings $settings,
        private readonly WhatsappClient $client,
    ) {}

    /** @return array{success: bool, phone: string, error?: string} */
    public function text(string $phone, string $message): array
    {
        return $this->deliver('/send-text', $phone, ['message' => $message], 45);
    }

    /** @return array{success: bool, phone: string, error?: string} */
    public function pdf(string $phone, string $pdfUrl, string $fileName, string $caption = ''): array
    {
        return $this->deliver('/send-pdf', $phone, compact('pdfUrl', 'fileName', 'caption'), 25);
    }

    /** @return array{success: bool, text_sent: bool, pdf_sent: bool, phone: string, error?: string} */
    public function testBill(string $phone, ?string $pdfUrl = null): array
    {
        $text = $this->text($phone, $this->testMessage());
        $result = ['success' => $text['success'], 'text_sent' => $text['success'], 'pdf_sent' => false, 'phone' => $text['phone']];

        if (! $text['success']) {
            return $result + ['error' => $text['error'] ?? 'Failed to send test message.'];
        }

        if ($pdfUrl) {
            $pdf = $this->pdf($phone, $pdfUrl, 'transfer_test_bill.pdf', 'Test Transfer Bill - TRF-TEST');
            $result['pdf_sent'] = $pdf['success'];

            if (! $pdf['success']) {
                $result['error'] = $pdf['error'] ?? 'Test message sent, but PDF bill failed.';
            }
        }

        return $result;
    }

    /** @return array{ok: bool, base_url?: string, client_id?: string, error?: string} */
    public function health(): array
    {
        return $this->settings->enabled() ? $this->client->health() : ['ok' => false, 'error' => self::DISABLED];
    }

    /** @param array<string, string> $payload */
    private function deliver(string $path, string $phone, array $payload, int $timeout): array
    {
        if (! $this->settings->enabled()) {
            Log::info('WhatsApp skipped: integration is disabled in admin settings.');

            return ['success' => false, 'phone' => '', 'error' => self::DISABLED];
        }

        $recipient = WhatsappPhone::parse($phone, $this->settings->countryCode());
        if ($recipient === null) {
            Log::warning('WhatsApp skipped: invalid phone number.');

            return ['success' => false, 'phone' => '', 'error' => "Invalid phone number: {$phone}"];
        }

        if (! $this->settings->isConfigured()) {
            Log::warning('WhatsApp is enabled but the Client ID or API key is missing.');

            return ['success' => false, 'phone' => $recipient->number, 'error' => 'Client ID or API key is not configured.'];
        }

        return ['phone' => $recipient->number] + $this->client->send($path, $recipient, $payload, $timeout);
    }

    private function testMessage(): string
    {
        return implode("\n", [
            'Hello,',
            '',
            'This is a *test transfer booking bill* from '.Setting::get('site_name', 'HolidayKart').'. 🚗',
            '',
            '• Booking Reference: *TRF-TEST*',
            '• Route: *Sample Airport Transfer*',
            '• Date: '.now('Asia/Kolkata')->format('d/m/Y').' at 10:00 AM',
            '• Passengers: 2',
            '• Amount: ฿1,196',
            '• Status: pending',
            '',
            'If you received this message, WhatsApp API is working correctly.',
        ]);
    }
}
