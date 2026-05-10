<?php

declare(strict_types=1);

namespace WhatsAppGateway;

class Client
{
    private string $apiKey;
    private string $baseUrl;
    private int $timeout;

    /** @var array<int, string> */
    private const ALLOWED_MESSAGE_PURPOSES = [
        'transactional',
        'operational',
        'support',
        'internal_team',
        'authentication',
    ];

    /**
     * @param array{api_key?:string,base_url?:string,timeout?:int|string} $config
     */
    public function __construct(array $config)
    {
        $apiKey = trim((string) ($config['api_key'] ?? ''));
        if ($apiKey === '') {
            throw new ApiException('API key is required.', 'configuration_error');
        }

        $baseUrl = trim((string) ($config['base_url'] ?? 'https://evoapi.faisak.com'));
        if ($baseUrl === '') {
            $baseUrl = 'https://evoapi.faisak.com';
        }

        $timeout = (int) ($config['timeout'] ?? 15);
        if ($timeout <= 0) {
            $timeout = 15;
        }

        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->timeout = $timeout;
    }

    /**
     * @return array<int, string>
     */
    public function allowedMessagePurposes(): array
    {
        return self::ALLOWED_MESSAGE_PURPOSES;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function sendMessage(array $payload): array
    {
        $this->validateSendMessagePayload($payload);

        return $this->request('POST', '/api/send-message', $payload);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    protected function request(string $method, string $path, array $payload): array
    {
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES);
        if (!is_string($body)) {
            throw new ApiException('Unable to encode request payload.', 'encoding_error');
        }

        $ch = curl_init($this->baseUrl . '/' . ltrim($path, '/'));
        if ($ch === false) {
            throw new ApiException('Unable to initialize HTTP request.', 'transport_error');
        }

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiKey,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_POSTFIELDS => $body,
        ]);

        $rawResponse = curl_exec($ch);
        $curlError = curl_error($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($rawResponse === false) {
            throw new ApiException(
                $curlError !== '' ? $curlError : 'HTTP transport error.',
                'transport_error',
                0
            );
        }

        return $this->parseResponse($statusCode, (string) $rawResponse);
    }

    /**
     * @return array<string, mixed>
     */
    protected function parseResponse(int $statusCode, string $responseBody): array
    {
        $decoded = json_decode($responseBody, true);
        if (!is_array($decoded)) {
            throw new ApiException(
                'WhatsApp Gateway returned an invalid JSON response.',
                'invalid_response',
                $statusCode,
                [],
                $responseBody
            );
        }

        if ($statusCode < 200 || $statusCode >= 300 || ($decoded['success'] ?? true) === false) {
            $details = is_array($decoded['details'] ?? null) ? $decoded['details'] : [];
            throw new ApiException(
                (string) ($decoded['message'] ?? 'WhatsApp Gateway API request failed.'),
                (string) ($decoded['error'] ?? 'api_error'),
                $statusCode,
                $details,
                $responseBody
            );
        }

        return $decoded;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function validateSendMessagePayload(array $payload): void
    {
        foreach (['instance_id', 'phone', 'message', 'message_purpose'] as $field) {
            if (!array_key_exists($field, $payload) || trim((string) $payload[$field]) === '') {
                throw new ApiException(
                    sprintf('Missing required field: %s.', $field),
                    'validation_error'
                );
            }
        }

        $purpose = strtolower(trim((string) $payload['message_purpose']));
        if (!in_array($purpose, self::ALLOWED_MESSAGE_PURPOSES, true)) {
            throw new ApiException(
                'Message purpose is not allowed.',
                'message_purpose_not_allowed',
                0,
                ['allowed_values' => self::ALLOWED_MESSAGE_PURPOSES]
            );
        }
    }
}
