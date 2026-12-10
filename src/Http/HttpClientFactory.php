<?php

namespace SkyHacker\LaravelPayments\Http;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use SkyHacker\LaravelPayments\Exceptions\GatewayException;
use Throwable;

class HttpClientFactory
{
    public function __construct(
        private readonly ConfigRepository $config,
    ) {
    }

    /**
     * @param  array<string, string>  $headers
     */
    public function make(
        string $gateway,
        string $baseUrl,
        array $headers = [],
        bool $asJson = true,
    ): PendingRequest
    {
        $connectTimeout = (int) $this->config->get('payments.http.connect_timeout', 5);
        $timeout = (int) $this->config->get('payments.http.timeout', 30);

        $request = Http::baseUrl(rtrim($baseUrl, '/'))
            ->withOptions(['connect_timeout' => $connectTimeout])
            ->timeout($timeout)
            ->acceptJson()
            ->withHeaders($headers);

        return $asJson ? $request->asJson() : $request;
    }

    /**
     * @param  array<string, mixed>  $query
     * @throws GatewayException
     */
    public function get(
        string $gateway,
        string $baseUrl,
        string $uri,
        array $query = [],
        array $headers = [],
    ): ApiResponse {
        try {
            $response = $this->make($gateway, $baseUrl, $headers)->get(ltrim($uri, '/'), $query);
        } catch (Throwable $exception) {
            throw new GatewayException(
                gateway: $gateway,
                message: sprintf('HTTP GET request to [%s] failed: %s', $gateway, $exception->getMessage()),
                code: (int) $exception->getCode(),
                context: ['uri' => $uri, 'query' => $query],
                previous: $exception,
            );
        }

        return ApiResponse::fromLaravelResponse($response);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @throws GatewayException
     */
    public function post(
        string $gateway,
        string $baseUrl,
        string $uri,
        array $payload = [],
        array $headers = [],
    ): ApiResponse {
        try {
            $response = $this->make($gateway, $baseUrl, $headers)->post(ltrim($uri, '/'), $payload);
        } catch (Throwable $exception) {
            throw new GatewayException(
                gateway: $gateway,
                message: sprintf('HTTP POST request to [%s] failed: %s', $gateway, $exception->getMessage()),
                code: (int) $exception->getCode(),
                context: ['uri' => $uri, 'payload' => $payload],
                previous: $exception,
            );
        }

        return ApiResponse::fromLaravelResponse($response);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @throws GatewayException
     */
    public function postForm(
        string $gateway,
        string $baseUrl,
        string $uri,
        array $payload = [],
        array $headers = [],
    ): ApiResponse {
        try {
            $response = $this->make($gateway, $baseUrl, $headers, false)
                ->asForm()
                ->post(ltrim($uri, '/'), $payload);
        } catch (Throwable $exception) {
            throw new GatewayException(
                gateway: $gateway,
                message: sprintf('HTTP POST request to [%s] failed: %s', $gateway, $exception->getMessage()),
                code: (int) $exception->getCode(),
                context: ['uri' => $uri],
                previous: $exception,
            );
        }

        return ApiResponse::fromLaravelResponse($response);
    }
}