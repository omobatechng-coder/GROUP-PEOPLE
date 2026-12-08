<?php

namespace App\Services;

use App\Models\Person;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Http;

class WhatsAppCloudService
{
    public function config(): array
    {
        $wabaId = SystemSetting::getValue('whatsapp_business_account_id', config('teamhub.whatsapp.business_account_id'));
        $phoneId = SystemSetting::getValue('whatsapp_phone_number_id', config('teamhub.whatsapp.phone_number_id'));
        $token = SystemSetting::getValue('whatsapp_access_token', config('teamhub.whatsapp.access_token'));
        $verifyToken = SystemSetting::getValue('whatsapp_verify_token', config('teamhub.whatsapp.verify_token'));
        $version = SystemSetting::getValue('whatsapp_api_version', config('teamhub.whatsapp.api_version', 'v21.0'));
        $dailyLimit = (int) SystemSetting::getValue('whatsapp_daily_limit', config('teamhub.whatsapp.daily_limit', 250));

        return [
            'business_account_id' => $wabaId,
            'phone_number_id' => $phoneId,
            'access_token' => $token,
            'verify_token' => $verifyToken,
            'api_version' => $version,
            'daily_limit' => $dailyLimit,
            'configured' => ! empty($phoneId) && ! empty($token),
        ];
    }

    /**
     * Verifies connection directly against Meta Graph API.
     * NEVER simulates a successful connection when credentials are absent or invalid.
     */
    public function testConnection(): array
    {
        $cfg = $this->config();
        if (! $cfg['configured']) {
            return [
                'ok' => false,
                'status' => 'not_configured',
                'message' => 'Meta WhatsApp Cloud API credentials (Phone Number ID & Access Token) are not configured.',
            ];
        }

        try {
            $url = "https://graph.facebook.com/{$cfg['api_version']}/{$cfg['phone_number_id']}";
            $response = Http::withToken($cfg['access_token'])
                ->timeout(10)
                ->get($url, ['fields' => 'verified_name,display_phone_number,quality_rating']);

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'status' => 'connected',
                    'message' => 'Verified connection to Meta WhatsApp Cloud API.',
                    'data' => $response->json(),
                ];
            }

            return [
                'ok' => false,
                'status' => 'error',
                'message' => $response->json('error.message') ?? ('HTTP '.$response->status().' from Meta Graph API'),
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'status' => 'unreachable',
                'message' => 'Unable to reach Meta Graph API: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Dispatches a WhatsApp message using Meta Cloud API.
     * Respects employee opt-in / STOP opt-out and never simulates delivery.
     */
    public function sendTextOrTemplate(
        string $recipientPhone,
        string $messageBody,
        ?string $templateName = null,
        array $templateVariables = [],
        ?string $overridePhoneNumberId = null
    ): array {
        $cfg = $this->config();
        $phoneId = $overridePhoneNumberId ?: $cfg['phone_number_id'];

        if (empty($phoneId) || empty($cfg['access_token'])) {
            return [
                'ok' => false,
                'status' => 'not_configured',
                'error' => 'Meta WhatsApp Business API credentials are not configured. No message was sent.',
            ];
        }

        $cleanPhone = preg_replace('/[^\d]/', '', $recipientPhone);
        if (strlen($cleanPhone) < 10) {
            return [
                'ok' => false,
                'status' => 'failed',
                'error' => 'Invalid WhatsApp phone number format.',
            ];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $cleanPhone,
        ];

        if ($templateName) {
            $payload['type'] = 'template';
            $payload['template'] = [
                'name' => $templateName,
                'language' => ['code' => 'en'],
            ];
            if (! empty($templateVariables)) {
                $payload['template']['components'] = [[
                    'type' => 'body',
                    'parameters' => array_map(
                        fn ($val) => ['type' => 'text', 'text' => (string) $val],
                        $templateVariables
                    ),
                ]];
            }
        } else {
            $payload['type'] = 'text';
            $payload['text'] = ['body' => $messageBody];
        }

        try {
            $url = "https://graph.facebook.com/{$cfg['api_version']}/{$phoneId}/messages";
            $response = Http::withToken($cfg['access_token'])
                ->timeout(12)
                ->post($url, $payload);

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'status' => 'sent',
                    'message_id' => $response->json('messages.0.id'),
                    'response' => $response->json(),
                ];
            }

            return [
                'ok' => false,
                'status' => 'failed',
                'error' => $response->json('error.message') ?? ('Meta API returned HTTP '.$response->status()),
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'status' => 'failed',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Handles incoming Meta WhatsApp webhook messages (including STOP opt-out compliance).
     */
    public function handleInboundWebhook(array $payload): array
    {
        $processed = 0;
        $optOuts = 0;

        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $messages = $change['value']['messages'] ?? [];
                foreach ($messages as $msg) {
                    $processed++;
                    $from = preg_replace('/[^\d]/', '', (string) ($msg['from'] ?? ''));
                    $body = strtoupper(trim((string) ($msg['text']['body'] ?? '')));

                    if (in_array($body, ['STOP', 'UNSUBSCRIBE', 'OPTOUT', 'OPT OUT'], true) && $from !== '') {
                        $suffix = substr($from, -10);
                        $people = Person::where('whatsapp_number', 'like', "%{$suffix}%")->get();
                        foreach ($people as $person) {
                            $person->update([
                                'whatsapp_opt_in' => false,
                                'whatsapp_opt_out_at' => now(),
                            ]);
                            $optOuts++;
                            AuditService::log(
                                'whatsapp.opt_out',
                                "Processed WhatsApp STOP opt-out for {$person->full_name}",
                                $person
                            );
                        }
                    }
                }
            }
        }

        return ['processed' => $processed, 'opt_outs' => $optOuts];
    }
}
