<?php

namespace Modules\Notification\Services\Whatsapp;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;

/** Turns a failed provider response into a hint the admin can act on. */
final class WhatsappErrorReader
{
    public function read(Response $response): string
    {
        $status = $response->status();
        $apiError = $this->apiError($response);

        return match (true) {
            $status === 503 => $this->unavailable($response->body()),
            $status === 403 && $apiError !== null => $apiError.' Copy the API Secret Key from the OTP admin panel for your Client ID and save it in HolidayKart WhatsApp settings.',
            $apiError !== null => $apiError,
            $status === 404 => 'WhatsApp API returned 404. Check Client ID matches the instance name in the WhatsApp admin panel (e.g. HolidayKart).',
            default => 'HTTP '.$status.': '.$this->bodySummary($response->body()),
        };
    }

    private function apiError(Response $response): ?string
    {
        $body = $response->json();
        $error = is_array($body) ? ($body['error'] ?? null) : null;

        if (empty($error)) {
            return null;
        }

        return is_string($error) ? $error : (string) json_encode($error);
    }

    private function unavailable(string $body): string
    {
        return Str::contains($body, ['temporarily busy', 'Service Unavailable'])
            ? 'WhatsApp API returned HTTP 503. If Base URL uses http://, change it to https://otp.turnkeyinfotech.live (HTTP is blocked on this server).'
            : 'WhatsApp API server is down or restarting (HTTP 503). In cPanel open Node.js, restart the otp.turnkeyinfotech.live app, then try again.';
    }

    private function bodySummary(string $body): string
    {
        if (! Str::contains($body, ['<!DOCTYPE', '<html'])) {
            return Str::limit($body, 200);
        }

        return preg_match('/<title>([^<]+)<\/title>/i', $body, $title)
            ? trim(html_entity_decode($title[1]))
            : 'WhatsApp API returned an HTML error page — the Node.js app may be stopped. Restart it in cPanel.';
    }
}
