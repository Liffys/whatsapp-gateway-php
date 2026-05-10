<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use WhatsAppGateway\ApiException;
use WhatsAppGateway\Client;

$client = new Client([
    'api_key' => 'wg_live_replace_with_your_key',
    'base_url' => 'https://evoapi.faisak.com',
]);

try {
    $response = $client->sendMessage([
        'instance_id' => 'demo-support-line',
        'phone' => '+9665XXXXXXX',
        'message' => 'Your support request has been updated.',
        'message_purpose' => 'support',
    ]);

    echo 'Sent message: ' . ($response['message_id'] ?? 'unknown') . PHP_EOL;
} catch (ApiException $exception) {
    echo 'Request failed: ' . $exception->getErrorCode() . ' - ' . $exception->getMessage() . PHP_EOL;
}
