<?php

namespace SkyHacker\LaravelPayments\Http;

use Illuminate\Http\Client\Response;
use SkyHacker\LaravelPayments\Exceptions\GatewayException;

readonly class ApiResponse
{
    /**
     * @param  array<string, mixed>  $body
     * @param  array<string, mixed>  $headers
     */
    public function __construct(
        public int $status,
        public array $body,
        public array $headers = [],
        public string $rawBody = '',
    ) {
    }

    public static function fromLaravelResponse(Response $response): self
    {
        $decoded = $response->json();

        return new self(
            status: $response->status(),
            body: is_array($decoded) ? $decoded : [],
            headers: $response->headers(),
            rawBody: $response->body(),
        );
    }

    public function successful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    public function failed(): bool
    {
        return ! $this->successful();
    }

    /**
     * @throws GatewayException
     */
    public function throwIfFailed(string $gateway, ?string $defaultMessage = null): self
    {
        if ($this->failed()) {
            $message = $this->extractErrorMessage()
                ?? $defaultMessage
                ?? sprintf('Gateway [%s] request failed with HTTP status %d.', $gateway, $this->status);

            throw new GatewayException(
                gateway: $gateway,
                message: $message,
                code: $this->status,
                context: [
                    'status' => $this->status,
                    'body' => $this->body,
                ],
            );
        }

        return $this;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return data_get($this->body, $key, $default);
    }

    private function extractErrorMessage(): ?string
    {
        foreach (['message', 'responseMessage', 'error.message', 'error', 'data.message'] as $key) {
            $value = data_get($this->body, $key);

            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        return null;
    }
}