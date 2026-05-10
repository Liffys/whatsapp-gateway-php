<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use WhatsAppGateway\Webhooks;

$rawBody = file_get_contents('php://input') ?: '{"event":"message.received"}';
$timestamp = $_SERVER['HTTP_X_WHATSAPP_GATEWAY_TIMESTAMP'] ?? '1778215200';
$signature = $_SERVER['HTTP_X_WHATSAPP_GATEWAY_SIGNATURE'] ?? 'sha256=replace_with_hmac_hex';
$secret = 'replace_with_webhook_signing_secret';

if (!Webhooks::verifySignature($rawBody, $timestamp, $signature, $secret)) {
    http_response_code(401);
    echo 'Invalid signature';
    exit;
}

http_response_code(200);
echo 'Signature verified';
