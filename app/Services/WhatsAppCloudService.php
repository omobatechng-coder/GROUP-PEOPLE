<?php

namespace App\Services;

use App\Models\DirectMessage;
use App\Models\Person;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Http;

class WhatsAppCloudService
{
    public function config(): array
    {
        $mode = SystemSetting::getValue('whatsapp_mode', config('teamhub.whatsapp.mode', 'direct_app'));
        if (! in_array($mode, ['direct_app', 'cloud_api'], true)) {
            $mode = 'direct_app';
        }

        $wabaId = SystemSetting::getValue('whatsapp_business_account_id', config('teamhub.whatsapp.business_account_id'));
        $phoneId = SystemSetting::getValue('whatsapp_phone_number_id', config('teamhub.whatsapp.phone_number_id'));
        $token = SystemSetting::getValue('whatsapp_access_token', config('teamhub.whatsapp.access_token'));
        $verifyToken = SystemSetting::getValue('whatsapp_verify_token', config('teamhub.whatsapp.verify_token'));
        $version = SystemSetting::getValue('whatsapp_api_version', config('teamhub.whatsapp.api_version', 'v21.0'));
        $dailyLimit = (int) SystemSetting::getValue('whatsapp_daily_limit', config('teamhub.whatsapp.daily_limit', 250));
        $lastTestOk = SystemSetting::getValue('whatsapp_last_test_ok');
        $lastTestAt = SystemSetting::getValue('whatsapp_last_test_at');
        $lastDeliveryOk = DirectMessage::where('channel', 'whatsapp')->whereIn('status', ['delivered', 'read', 'sent'])->exists();

        $hasPhone = ! empty($phoneId);
        $hasToken = ! empty($token);
        $hasAny = $hasPhone || $hasToken || ! empty($wabaId);

        if ($mode === 'direct_app') {
            $state = 'direct_ready';
        } elseif (! $hasAny) {
            $state = 'not_configured';
        } elseif (! $hasPhone || ! $hasToken) {
            $state = 'incomplete';
        } elseif ($lastDeliveryOk) {
            $state = 'delivery_verified';
        } elseif ($lastTestOk === '1') {
            $state = 'verified';
        } elseif ($lastTestOk === '0') {
            $state = 'failed';
        } else {
            $state = 'configured_untested';
        }

        return [
            'mode' => $mode,
            'is_direct_app' => $mode === 'direct_app',
            'business_account_id' => $wabaId,
            'phone_number_id' => $phoneId,
            'access_token' => $token,
            'has_access_token' => $hasToken,
            'verify_token' => $verifyToken,
            'has_verify_token' => ! empty($verifyToken),
            'api_version' => $version,
            'daily_limit' => $dailyLimit,
            'configured' => $mode === 'direct_app' || ($hasPhone && $hasToken),
            'cloud_configured' => $hasPhone && $hasToken,
            'state' => $state,
            'last_test_at' => $lastTestAt,
        ];
    }

    /**
     * Builds an official WhatsApp Click-to-Chat URL (https://wa.me/{phone}?text=...)
     * that opens directly in WhatsApp on the user's phone, WhatsApp Desktop, or WhatsApp Web.
     */
    public function buildDirectLink(string $phone, string $message): ?string
    {
        $cleanPhone = $this->normalizePhone($phone);
        if (strlen($cleanPhone) < 10) {
            return null;
        }

        return 'https://wa.me/'.$cleanPhone.'?text='.rawurlencode($message);
    }

    /**
     * Verifies connection directly against Meta Graph API (or confirms Direct WhatsApp App mode).
     * NEVER simulates a Meta Cloud API connection when credentials are absent or invalid.
     */
    public function testConnection(): array
    {
        $cfg = $this->config();
        if ($cfg['is_direct_app']) {
            return [
                'ok' => true,
                'status' => 'direct_ready',
                'message' => 'Direct WhatsApp App mode is active. Clicking Send WhatsApp opens WhatsApp directly on your phone or laptop with your message pre-filled — no Meta API setup required.',
            ];
        }

        if (! $cfg['cloud_configured']) {
            return [
                'ok' => false,
                'status' => 'not_configured',
                'message' => 'Meta WhatsApp Cloud API credentials (Phone Number ID and Access Token) are not configured.',
            ];
        }

        try {
            $url = "https://graph.facebook.com/{$cfg['api_version']}/{$cfg['phone_number_id']}";
            $response = Http::withToken($cfg['access_token'])
                ->timeout(10)
                ->get($url, ['fields' => 'verified_name,display_phone_number,quality_rating']);

            if ($response->successful()) {
                SystemSetting::setValue('whatsapp', 'whatsapp_last_test_ok', '1', false, auth()->id());
                SystemSetting::setValue('whatsapp', 'whatsapp_last_test_at', now()->toIso8601String(), false, auth()->id());

                $verifiedName = $response->json('verified_name') ?? 'Verified Number';
                $displayNum = $response->json('display_phone_number') ?? $cfg['phone_number_id'];

                return [
                    'ok' => true,
                    'status' => 'connected',
                    'message' => "Connection verified with Meta WhatsApp Cloud API ({$verifiedName} · {$displayNum}).",
                    'data' => $response->json(),
                ];
            }

            SystemSetting::setValue('whatsapp', 'whatsapp_last_test_ok', '0', false, auth()->id());
            SystemSetting::setValue('whatsapp', 'whatsapp_last_test_at', now()->toIso8601String(), false, auth()->id());

            return [
                'ok' => false,
                'status' => 'error',
                'message' => $response->json('error.message') ?? ('HTTP '.$response->status().' from Meta Graph API'),
            ];
        } catch (\Throwable $e) {
            SystemSetting::setValue('whatsapp', 'whatsapp_last_test_ok', '0', false, auth()->id());
            SystemSetting::setValue('whatsapp', 'whatsapp_last_test_at', now()->toIso8601String(), false, auth()->id());

            return [
                'ok' => false,
                'status' => 'unreachable',
                'message' => 'Unable to reach Meta Graph API: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Submits a WhatsApp message using Meta Cloud API.
     * IMPORTANT: API acceptance returns status = 'submitted' (NOT 'delivered').
     * Real delivery/read/failed updates arrive asynchronously via Meta webhook callbacks.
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
                'status' => 'failed',
                'error' => 'Meta WhatsApp Cloud API is not configured. Configure Phone Number ID and Access Token under Settings.',
            ];
        }

        $cleanPhone = $this->normalizePhone($recipientPhone);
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
                    'status' => 'submitted', // Honest status: accepted by Meta API, awaiting webhook delivery receipt
                    'provider_message_id' => $response->json('messages.0.id'),
                    'response' => $response->json(),
                ];
            }

            return [
                'ok' => false,
                'status' => 'failed',
                'error' => $response->json('error.message') ?? ('Meta API returned HTTP '.$response->status()),
                'response' => $response->json(),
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
     * Handles incoming Meta WhatsApp webhook callbacks:
     * 1. Delivery status receipts (sent, delivered, read, failed + error reason)
     * 2. Inbound STOP opt-out messages for NDPA / Meta compliance
     */
    public function handleInboundWebhook(array $payload): array
    {
        $processed = 0;
        $statusUpdates = 0;
        $optOuts = 0;

        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $value = $change['value'] ?? [];

                // 1. Real delivery status webhooks from Meta
                foreach ($value['statuses'] ?? [] as $st) {
                    $wamid = $st['id'] ?? null;
                    $state = strtolower((string) ($st['status'] ?? ''));
                    if (! $wamid) {
                        continue;
                    }

                    $dm = DirectMessage::where('channel', 'whatsapp')->where('provider_message_id', $wamid)->first();
                    if (! $dm) {
                        continue;
                    }

                    $statusUpdates++;
                    if ($state === 'sent') {
                        $dm->update(['status' => 'sent', 'sent_at' => now()]);
                    } elseif ($state === 'delivered') {
                        $dm->update(['status' => 'delivered', 'delivered_at' => now(), 'failure_reason' => null]);
                    } elseif ($state === 'read') {
                        $dm->update(['status' => 'read', 'read_at' => now(), 'delivered_at' => $dm->delivered_at ?? now()]);
                    } elseif ($state === 'failed') {
                        $errTitle = $st['errors'][0]['title'] ?? $st['errors'][0]['message'] ?? 'Meta reported delivery failure.';
                        $errDetail = $st['errors'][0]['error_data']['details'] ?? null;
                        $dm->update([
                            'status' => 'failed',
                            'failed_at' => now(),
                            'failure_reason' => trim($errTitle.($errDetail ? " ({$errDetail})" : '')),
                        ]);
                    }
                }

                // 2. Inbound STOP opt-out messages
                foreach ($value['messages'] ?? [] as $msg) {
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

        return ['processed' => $processed, 'status_updates' => $statusUpdates, 'opt_outs' => $optOuts];
    }

    public function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/[^\d]/', '', $raw);
        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            return '234'.substr($digits, 1);
        }

        return $digits;
    }
}
