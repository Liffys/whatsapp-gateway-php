<?php

declare(strict_types=1);

namespace WhatsAppGateway\Tests;

use PHPUnit\Framework\TestCase;
use WhatsAppGateway\ApiException;
use WhatsAppGateway\Client;

final class ClientTest extends TestCase
{
    public function testAllowedMessagePurposesContainsSupport(): void
    {
        $client = new Client(['api_key' => 'wg_live_replace_with_your_key']);

        self::assertContains('support', $client->allowedMessagePurposes());
    }

    public function testMissingRequiredFieldThrowsApiException(): void
    {
        $client = new Client(['api_key' => 'wg_live_replace_with_your_key']);

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Missing required field: phone.');

        $client->sendMessage([
            'instance_id' => 'demo-support-line',
            'message' => 'Your order has shipped.',
            'message_purpose' => 'transactional',
        ]);
    }

    public function testInvalidMessagePurposeThrowsApiException(): void
    {
        $client = new Client(['api_key' => 'wg_live_replace_with_your_key']);

        try {
            $client->sendMessage([
                'instance_id' => 'demo-support-line',
                'phone' => '+9665XXXXXXX',
                'message' => 'Limited time offer.',
                'message_purpose' => 'marketing',
            ]);
        } catch (ApiException $exception) {
            self::assertSame('message_purpose_not_allowed', $exception->getErrorCode());
            return;
        }

        self::fail('Expected ApiException was not thrown.');
    }

    public function testSendMessageCanUseNoNetworkTestClient(): void
    {
        $client = new class(['api_key' => 'wg_live_replace_with_your_key']) extends Client {
            public string $lastMethod = '';
            public string $lastPath = '';

            /**
             * @param array<string, mixed> $payload
             * @return array<string, mixed>
             */
            protected function request(string $method, string $path, array $payload): array
            {
                $this->lastMethod = $method;
                $this->lastPath = $path;

                return [
                    'success' => true,
                    'status' => 'sent',
                    'message_id' => 'wamid.example',
                    'log_id' => 123,
                ];
            }
        };

        $response = $client->sendMessage([
            'instance_id' => 'demo-support-line',
            'phone' => '+9665XXXXXXX',
            'message' => 'Your order has shipped.',
            'message_purpose' => 'transactional',
        ]);

        self::assertSame('POST', $client->lastMethod);
        self::assertSame('/api/send-message', $client->lastPath);
        self::assertTrue($response['success']);
        self::assertSame(123, $response['log_id']);
    }

    public function testApiExceptionGetters(): void
    {
        $exception = new ApiException(
            'API access is not enabled for this account.',
            'module_not_enabled',
            403,
            ['module' => 'api_access'],
            '{"success":false}'
        );

        self::assertSame(403, $exception->getStatusCode());
        self::assertSame('module_not_enabled', $exception->getErrorCode());
        self::assertSame(['module' => 'api_access'], $exception->getDetails());
        self::assertSame('{"success":false}', $exception->getResponseBody());
    }

    public function testApiErrorResponseThrowsApiException(): void
    {
        $client = new class(['api_key' => 'wg_live_replace_with_your_key']) extends Client {
            /**
             * @return array<string, mixed>
             */
            public function parseForTest(int $statusCode, string $responseBody): array
            {
                return $this->parseResponse($statusCode, $responseBody);
            }
        };

        try {
            $client->parseForTest(403, '{"success":false,"error":"module_not_enabled","message":"API access is not enabled for this account.","details":{"module":"api_access"}}');
        } catch (ApiException $exception) {
            self::assertSame(403, $exception->getStatusCode());
            self::assertSame('module_not_enabled', $exception->getErrorCode());
            self::assertSame(['module' => 'api_access'], $exception->getDetails());
            return;
        }

        self::fail('Expected ApiException was not thrown.');
    }

    public function testApiSuccessResponseParsesWithoutNetwork(): void
    {
        $client = new class(['api_key' => 'wg_live_replace_with_your_key']) extends Client {
            /**
             * @return array<string, mixed>
             */
            public function parseForTest(int $statusCode, string $responseBody): array
            {
                return $this->parseResponse($statusCode, $responseBody);
            }
        };

        $response = $client->parseForTest(200, '{"success":true,"status":"sent","message_id":"wamid.example","log_id":123}');

        self::assertTrue($response['success']);
        self::assertSame('sent', $response['status']);
        self::assertSame(123, $response['log_id']);
    }
}
