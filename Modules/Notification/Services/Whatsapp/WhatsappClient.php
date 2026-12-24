<?php

namespace Modules\Notification\Services\Whatsapp;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

/** Sends one request to the WhatsApp provider. Log lines never hold the message, the key or a full phone number. */
final class WhatsappClient
{
    private const ATTEMPTS = 3;

    public function __construct(
        private readonly WhatsappSettings $settings,
        private readonly WhatsappErrorReader $errors,
    ) {}

    /**
     * @param  array<string, string>  $payload
     * @return array{success: bool, error?: string}
     */
    public function send(string $path, WhatsappPhone $phone, array $payload, int $timeout): array
    {
        $error = 'Unknown WhatsApp API error.';

        for ($attempt = 1; $attempt <= self::ATTEMPTS; $attempt++) {
            try {
                $response = Http::timeout($timeout)
                    ->withHeaders(['x-api-key' => $this->settings->apiKey()])
                    ->asJson()
                    ->post($this->settings->baseUrl().$path, ['clientId' => $this->settings->clientId(), 'phone' => $phone->number] + $payload);

                if ($response->successful() && $response->json('success') === true) {
                    Log::info("WhatsApp {$path} sent to {$phone->masked()}.");

                    return ['success' => true];
                }

                $error = $this->errors->read($response);
                Log::error("WhatsApp {$path} to {$phone->masked()} failed with HTTP {$response->status()} (attempt {$attempt}).");

                if ($response->status() !== 503) {
                    break;
                }
                $pause = 1500;
            } catch (ConnectionException $e) {
                $error = 'Cannot reach the WhatsApp API.';
                Log::error("WhatsApp {$path} to {$phone->masked()} could not connect (attempt {$attempt}).");

                if (! str_contains(strtolower($e->getMessage()), 'timed out')) {
                    break;
                }
                $pause = 500;
            }

            if ($attempt < self::ATTEMPTS) {
                Sleep::for($pause)->milliseconds();
            }
        }

        return ['success' => false, 'error' => $error];
    }

    /** @return array{ok: bool, base_url: string, client_id: string, error?: string} */
    public function health(): array
    {
        $result = ['base_url' => $this->settings->baseUrl(), 'client_id' => $this->settings->clientId()];

        try {
            $response = Http::timeout(10)->get($result['base_url'].'/health');
        } catch (ConnectionException) {
            return ['ok' => false, 'error' => 'Cannot reach WhatsApp API at '.$result['base_url'].'/health'] + $result;
        }

        return $response->successful() && str_contains(strtoupper($response->body()), 'OK')
            ? ['ok' => true] + $result
            : ['ok' => false, 'error' => $this->errors->read($response)] + $result;
    }
}
