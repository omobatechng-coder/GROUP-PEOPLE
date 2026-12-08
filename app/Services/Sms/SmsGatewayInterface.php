<?php

namespace App\Services\Sms;

interface SmsGatewayInterface
{
    public function key(): string;

    public function label(): string;

    /**
     * Tests live connectivity with the SMS provider API. Never simulates success.
     *
     * @return array{ok: bool, status: string, message: string, data?: array}
     */
    public function testConnection(array $config): array;

    /**
     * Submits an SMS message to the provider.
     * API acceptance MUST return status = 'submitted' (never 'delivered').
     *
     * @return array{ok: bool, status: string, provider_message_id?: string|null, error?: string|null, response?: array|null}
     */
    public function send(string $recipientPhone, string $messageBody, array $config): array;
}
