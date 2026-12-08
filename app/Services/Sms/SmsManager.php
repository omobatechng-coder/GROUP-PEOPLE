<?php

namespace App\Services\Sms;

use App\Models\DirectMessage;
use App\Models\SystemSetting;

class SmsManager
{
    /** @var array<string, SmsGatewayInterface> */
    private array $adapters;

    public function __construct()
    {
        $this->adapters = [
            'termii' => new TermiiSmsAdapter(),
            'custom_http' => new CustomHttpSmsAdapter(),
        ];
    }

    public function providers(): array
    {
        return collect($this->adapters)->map(fn (SmsGatewayInterface $a) => $a->label())->all();
    }

    public function config(): array
    {
        $provider = SystemSetting::getValue('sms_provider', config('teamhub.sms.provider', 'termii'));
        $apiKey = SystemSetting::getValue('sms_api_key', config('teamhub.sms.api_key'));
        $senderId = SystemSetting::getValue('sms_sender_id', config('teamhub.sms.sender_id'));
        $endpoint = SystemSetting::getValue('sms_endpoint', config('teamhub.sms.endpoint', 'https://v3.api.termii.com'));
        $termiiChannel = SystemSetting::getValue('sms_termii_channel', 'generic');
        $lastTestOk = SystemSetting::getValue('sms_last_test_ok');
        $lastTestAt = SystemSetting::getValue('sms_last_test_at');
        $lastDeliveryOk = DirectMessage::where('channel', 'sms')->whereIn('status', ['delivered', 'sent'])->exists();

        $hasKey = ! empty($apiKey);
        $hasSender = ! empty($senderId);
        $hasEndpoint = ! empty($endpoint);

        if (! $hasKey && ! $hasSender) {
            $state = 'not_configured';
        } elseif (! $hasKey || ! $hasSender || ($provider === 'custom_http' && ! $hasEndpoint)) {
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
            'provider' => $provider,
            'api_key' => $apiKey,
            'has_api_key' => $hasKey,
            'sender_id' => $senderId,
            'endpoint' => $endpoint,
            'termii_channel' => $termiiChannel,
            'configured' => $hasKey && $hasSender,
            'state' => $state,
            'last_test_at' => $lastTestAt,
        ];
    }

    public function adapter(?string $provider = null): SmsGatewayInterface
    {
        $key = $provider ?: $this->config()['provider'];

        return $this->adapters[$key] ?? $this->adapters['termii'];
    }

    public function testConnection(): array
    {
        $cfg = $this->config();
        $result = $this->adapter($cfg['provider'])->testConnection($cfg);

        SystemSetting::setValue('sms', 'sms_last_test_ok', $result['ok'] ? '1' : '0', false, auth()->id());
        SystemSetting::setValue('sms', 'sms_last_test_at', now()->toIso8601String(), false, auth()->id());

        return $result;
    }

    public function send(string $recipientPhone, string $messageBody): array
    {
        $cfg = $this->config();

        return $this->adapter($cfg['provider'])->send($recipientPhone, $messageBody, $cfg);
    }

    /**
     * Handles delivery receipt (DLR) callbacks from Termii / generic SMS gateways.
     */
    public function handleDeliveryCallback(array $payload): int
    {
        $msgId = $payload['message_id'] ?? $payload['id'] ?? null;
        $rawStatus = strtolower((string) ($payload['status'] ?? $payload['dlr_status'] ?? ''));

        if (! $msgId) {
            return 0;
        }

        $dm = DirectMessage::where('channel', 'sms')->where('provider_message_id', $msgId)->first();
        if (! $dm) {
            return 0;
        }

        if (in_array($rawStatus, ['delivered', 'delivrd', 'dlvrd'], true)) {
            $dm->update(['status' => 'delivered', 'delivered_at' => now(), 'failure_reason' => null]);
        } elseif (in_array($rawStatus, ['sent', 'submitted', 'buffered'], true)) {
            $dm->update(['status' => 'sent', 'sent_at' => now()]);
        } elseif (in_array($rawStatus, ['failed', 'rejected', 'undelivered', 'dnd rejected', 'expired'], true)) {
            $dm->update([
                'status' => 'failed',
                'failed_at' => now(),
                'failure_reason' => $payload['reason'] ?? $payload['status'] ?? 'Provider reported SMS delivery failure.',
            ]);
        }

        return 1;
    }
}
