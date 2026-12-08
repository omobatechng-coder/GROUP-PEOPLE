<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;

class CustomHttpSmsAdapter implements SmsGatewayInterface
{
    public function key(): string
    {
        return 'custom_http';
    }

    public function label(): string
    {
        return 'Custom HTTP JSON SMS Gateway';
    }

    public function testConnection(array $config): array
    {
        if (empty($config['endpoint']) || empty($config['api_key'])) {
            return [
                'ok' => false,
                'status' => 'not_configured',
                'message' => 'Custom SMS endpoint URL and API key are required.',
            ];
        }

        try {
            $response = Http::withToken($config['api_key'])->timeout(8)->head($config['endpoint']);
            if ($response->status() < 500) {
                return [
                    'ok' => true,
                    'status' => 'connected',
                    'message' => "Reached SMS endpoint {$config['endpoint']} (HTTP {$response->status()}).",
                ];
            }

            return [
                'ok' => false,
                'status' => 'failed',
                'message' => "SMS endpoint returned HTTP {$response->status()}.",
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'status' => 'failed',
                'message' => 'Unable to reach custom SMS endpoint: '.$e->getMessage(),
            ];
        }
    }

    public function send(string $recipientPhone, string $messageBody, array $config): array
    {
        if (empty($config['endpoint']) || empty($config['api_key'])) {
            return [
                'ok' => false,
                'status' => 'failed',
                'error' => 'Custom SMS gateway endpoint or API key is missing.',
            ];
        }

        $phone = preg_replace('/[^\d+]/', '', $recipientPhone);

        try {
            $response = Http::withToken($config['api_key'])
                ->acceptJson()
                ->timeout(12)
                ->post($config['endpoint'], [
                    'to' => $phone,
                    'from' => $config['sender_id'] ?? 'TEAMHUB',
                    'message' => $messageBody,
                ]);

            $json = $response->json() ?? [];
            if ($response->successful()) {
                return [
                    'ok' => true,
                    'status' => 'submitted',
                    'provider_message_id' => $json['message_id'] ?? $json['id'] ?? null,
                    'response' => $json,
                ];
            }

            return [
                'ok' => false,
                'status' => 'failed',
                'error' => $json['message'] ?? $json['error'] ?? ('Gateway returned HTTP '.$response->status()),
                'response' => $json,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'status' => 'failed',
                'error' => 'Custom SMS request error: '.$e->getMessage(),
            ];
        }
    }
}
