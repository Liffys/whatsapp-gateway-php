<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use WhatsAppGateway\Webhooks;

$rawBody = <<<JSON
{
  "event": "message.received",
  "instance_id": "demo-support-line",
  "instance_name": "Demo Support Line",
  "from": "+9665XXXXXXX",
  "message_text": "Hello, I need help",
  "message_type": "text",
  "timestamp": "2026-05-09T10:00:00Z"
}
JSON;

$payload = Webhooks::parseEvent($rawBody);

switch (Webhooks::eventType($payload)) {
    case 'message.received':
        echo 'Received message from ' . ($payload['from'] ?? 'unknown') . PHP_EOL;
        break;

    case 'recipient.opted_out':
        echo 'Recipient opted out: ' . ($payload['from'] ?? 'unknown') . PHP_EOL;
        break;

    default:
        echo 'Unhandled event: ' . (Webhooks::eventType($payload) ?? 'unknown') . PHP_EOL;
        break;
}
