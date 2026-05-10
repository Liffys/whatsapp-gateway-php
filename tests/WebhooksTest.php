<?php

declare(strict_types=1);

namespace WhatsAppGateway\Tests;

use PHPUnit\Framework\TestCase;
use WhatsAppGateway\Webhooks;

final class WebhooksTest extends TestCase
{
    public function testValidPrefixedSignaturePasses(): void
    {
        $rawBody = '{"event":"message.received"}';
        $timestamp = '1778215200';
        $secret = 'replace_with_webhook_signing_secret';
        $signature = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);

        self::assertTrue(Webhooks::verifySignature($rawBody, $timestamp, $signature, $secret));
    }

    public function testValidBareSignaturePasses(): void
    {
        $rawBody = '{"event":"message.received"}';
        $timestamp = '1778215200';
        $secret = 'replace_with_webhook_signing_secret';
        $signature = hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);

        self::assertTrue(Webhooks::verifySignature($rawBody, $timestamp, $signature, $secret));
    }

    public function testInvalidSignatureFails(): void
    {
        self::assertFalse(Webhooks::verifySignature(
            '{"event":"message.received"}',
            '1778215200',
            'sha256=invalid_signature',
            'replace_with_webhook_signing_secret'
        ));
    }

    public function testParseEventReturnsEventType(): void
    {
        $payload = Webhooks::parseEvent('{"event":"recipient.opted_out","reason":"recipient_requested_stop"}');

        self::assertSame('recipient.opted_out', Webhooks::eventType($payload));
    }

    public function testParseEventHandlesMessageReceived(): void
    {
        $payload = Webhooks::parseEvent('{"event":"message.received","from":"+9665XXXXXXX","message_text":"Hello"}');

        self::assertSame('message.received', Webhooks::eventType($payload));
        self::assertSame('Hello', $payload['message_text']);
    }
}
