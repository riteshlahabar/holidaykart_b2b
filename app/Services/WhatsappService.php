<?php

namespace App\Services;

use Modules\Notification\Services\Whatsapp\WhatsappMessenger;

/** Entry point used by the cloned screens. The work is done in Modules\Notification. */
class WhatsappService
{
    public static function sendText(string $phone, string $message): bool
    {
        return self::sendTextDetailed($phone, $message)['success'];
    }

    public static function sendPdf(string $phone, string $pdfUrl, string $fileName, string $caption = ''): bool
    {
        return self::sendPdfDetailed($phone, $pdfUrl, $fileName, $caption)['success'];
    }

    /** @return array{success: bool, phone: string, error?: string} */
    public static function sendTextDetailed(string $phone, string $message): array
    {
        return self::messenger()->text($phone, $message);
    }

    /** @return array{success: bool, phone: string, error?: string} */
    public static function sendPdfDetailed(string $phone, string $pdfUrl, string $fileName, string $caption = ''): array
    {
        return self::messenger()->pdf($phone, $pdfUrl, $fileName, $caption);
    }

    /** @return array{success: bool, text_sent: bool, pdf_sent: bool, phone: string, error?: string} */
    public static function sendTestBill(string $phone, ?string $pdfUrl = null): array
    {
        return self::messenger()->testBill($phone, $pdfUrl);
    }

    /** @return array{ok: bool, base_url?: string, client_id?: string, error?: string} */
    public static function checkApiHealth(): array
    {
        return self::messenger()->health();
    }

    private static function messenger(): WhatsappMessenger
    {
        return app(WhatsappMessenger::class);
    }
}
