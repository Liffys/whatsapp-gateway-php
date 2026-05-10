<?php

declare(strict_types=1);

namespace WhatsAppGateway;

use InvalidArgumentException;

class Webhooks
{
    public static function verifySignature(
        string $rawBody,
        string $timestamp,
        string $signature,
        string $secret
    ): bool {
        $timestamp = trim($timestamp);
        $signature = trim($signature);
        $secret = trim($secret);

        if ($timestamp === '' || $signature === '' || $secret === '') {
            return false;
        }

        $hmac = hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        $expected = 'sha256=' . $hmac;
        $provided = str_starts_with($signature, 'sha256=') ? $signature : 'sha256=' . $signature;

        return hash_equals($expected, $provided);
    }

    /**
     * @return array<string, mixed>
     */
    public static function parseEvent(string $rawBody): array
    {
        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            throw new InvalidArgumentException('Webhook payload is not valid JSON.');
        }

        return $payload;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function eventType(array $payload): ?string
    {
        $event = $payload['event'] ?? null;
        return is_string($event) && $event !== '' ? $event : null;
    }

    /**
     * @return array<int, string>
     */
    public static function supportedEvents(): array
    {
        return [
            'message.received',
            'recipient.opted_out',
            'message.sent',
            'message.failed',
            'instance.connected',
            'instance.disconnected',
            'instance.connection_updated',
            'instance.qr_updated',
            'message.delivered',
            'message.read',
            'message.status_updated',
            'conversation.updated',
            'call.received',
            'call.missed',
            'group.message_received',
            'group.updated',
        ];
    }
}
