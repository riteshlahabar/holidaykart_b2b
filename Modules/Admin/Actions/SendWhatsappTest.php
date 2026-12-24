<?php

namespace Modules\Admin\Actions;

use App\Services\WhatsappService;
use Modules\Booking\Support\TicketLink;

class SendWhatsappTest
{
    public function __construct(private readonly TicketLink $tickets) {}

    /** @return array{success: bool, message: string} */
    public function handle(string $phone, bool $includePdf): array
    {
        $result = WhatsappService::sendTestBill($phone, $includePdf ? $this->tickets->sample() : null);

        return $result['success']
            ? ['success' => true, 'message' => $this->successMessage($result)]
            : ['success' => false, 'message' => $this->errorMessage($result['error'] ?? null)];
    }

    private function successMessage(array $result): string
    {
        $message = "Test WhatsApp sent to {$result['phone']}.";
        $message .= $result['text_sent'] ? ' Confirmation message delivered.' : '';

        return $message.match (true) {
            (bool) $result['pdf_sent'] => ' Test PDF bill delivered.',
            ! empty($result['error']) => ' '.$result['error'],
            default => '',
        };
    }

    private function errorMessage(?string $error): string
    {
        $health = WhatsappService::checkApiHealth();

        if ($error === null && ! $health['ok'] && ! empty($health['error'])) {
            return $health['error'];
        }

        $error ??= 'WhatsApp test failed. Check API settings and try again.';

        return empty($health['base_url']) ? $error : $error.' (API: '.$health['base_url'].')';
    }
}
