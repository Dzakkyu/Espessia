<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    public function send(string $phone, string $message): void
    {
        $endpoint = (string) config('services.whatsapp.endpoint');
        $token = (string) config('services.whatsapp.token');

        if ($endpoint === '' || $token === '') {
            Log::warning('WhatsApp notification skipped because provider credentials are not configured.');

            return;
        }

        $provider = config('services.whatsapp.provider');
        $payload = $provider === 'meta'
            ? [
                'messaging_product' => 'whatsapp',
                'to' => $phone,
                'type' => 'text',
                'text' => ['body' => $message],
            ]
            : [
                'target' => $phone,
                'message' => $message,
            ];

        $response = Http::withToken($token)->acceptJson()->post($endpoint, $payload);

        if (! $response->successful()) {
            throw new \RuntimeException('WhatsApp notification delivery failed.');
        }
    }
}
