<?php

declare(strict_types=1);

namespace WhatsAppGateway;

use RuntimeException;

class ApiException extends RuntimeException
{
    protected int $statusCode;
    protected string $errorCode;
    /** @var array<string, mixed> */
    protected array $details;
    protected ?string $responseBody;

    /**
     * @param array<string, mixed> $details
     */
    public function __construct(
        string $message,
        string $errorCode = 'api_error',
        int $statusCode = 0,
        array $details = [],
        ?string $responseBody = null
    ) {
        parent::__construct($message, $statusCode);
        $this->statusCode = $statusCode;
        $this->errorCode = $errorCode;
        $this->details = $details;
        $this->responseBody = $responseBody;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDetails(): array
    {
        return $this->details;
    }

    public function getResponseBody(): ?string
    {
        return $this->responseBody;
    }
}
