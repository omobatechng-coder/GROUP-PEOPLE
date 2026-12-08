<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;

class TermiiSmsAdapter implements SmsGatewayInterface
{
    public function key(): string
    {
        return 'termii';
    }

    public function label(): string
    {
        return 'Termii (Nigeria & Africa SMS Gateway)';
    }

    public function testConnection(array $config): array
    {
        if (empty($config['api_key'])) {
            return [
                'ok' => false,
                'status' => 'not_configured',
                'message' => 'Termii API key is not configured.',
            ];
        }

        $baseUrl = rtrim($config['endpoint'] ?: 'https://v3.api.termii.com', '/');

        try {
            $response = Http::timeout(10)->get("{$baseUrl}/api/get-balance", [
                'api_key' => $config['api_key'],
            ]);

            if ($response->successful() && $response->json('balance') !== null) {
                $balance = $response->json('balance');
                $currency = $response->json('currency', 'NGN');

                return [
                    'ok' => true,
                    'status' => 'connected',
                    'message' => "Termii API connection verified (Wallet balance: {$currency} {$balance}).",
                    'data' => $response->json(),
                ];
            }

            return [
                'ok' => false,
                'status' => 'failed',
                'message' => $response->json('message') ?? ('Termii returned HTTP '.$response->status()),
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'status' => 'failed',
                'message' => 'Unable to reach Termii API: '.$e->getMessage(),
            ];
        }
    }

    public function send(string $recipientPhone, string $messageBody, array $config): array
    {
        if (empty($config['api_key']) || empty($config['sender_id'])) {
            return [
                'ok' => false,
                'status' => 'failed',
                'error' => 'Termii SMS configuration is incomplete (API Key and Sender ID are required).',
            ];
        }

        $phone = $this->normalizeNigerianPhone($recipientPhone);
        if (strlen($phone) < 10) {
            return [
                'ok' => false,
                'status' => 'failed',
                'error' => 'Invalid SMS phone number format.',
            ];
        }

        $baseUrl = rtrim($config['endpoint'] ?: 'https://v3.api.termii.com', '/');
        $channel = $config['termii_channel'] ?: 'generic';

        try {
            $response = Http::timeout(12)->post("{$baseUrl}/api/sms/send", [
                'to' => $phone,
                'from' => $config['sender_id'],
                'sms' => $messageBody,
                'type' => 'plain',
                'channel' => $channel,
                'api_key' => $config['api_key'],
            ]);

            $json = $response->json() ?? [];
            if ($response->successful() && (! empty($json['message_id']) || ($json['code'] ?? null) === 'ok')) {
                return [
                    'ok' => true,
                    'status' => 'submitted', // API acceptance is 'submitted', NOT 'delivered' until callback confirms
                    'provider_message_id' => $json['message_id'] ?? $json['message_id_str'] ?? null,
                    'response' => $json,
                ];
            }

            return [
                'ok' => false,
                'status' => 'failed',
                'error' => $json['message'] ?? ('Termii API rejected request with HTTP '.$response->status()),
                'response' => $json,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'status' => 'failed',
                'error' => 'Termii request error: '.$e->getMessage(),
            ];
        }
    }

    private function normalizeNigerianPhone(string $raw): string
    {
        $digits = preg_replace('/[^\d]/', '', $raw);
        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            return '234'.substr($digits, 1);
        }

        return $digits;
    }
}
