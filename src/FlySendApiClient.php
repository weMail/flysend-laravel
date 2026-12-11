<?php

namespace FlySend\Laravel;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\GuzzleException;

class FlySendApiClient
{
    protected Client $http;

    public function __construct(
        protected string $apiKey,
        protected string $endpoint = 'https://api.flysend.co',
        ?Client $http = null,
    ) {
        $this->http = $http ?? new Client([
            'base_uri' => rtrim($this->endpoint, '/'),
            'timeout' => 30,
        ]);
    }

    /**
     * Send an email via the FlySend API.
     *
     * @param  array  $payload
     * @return array
     *
     * @throws FlySendException when the API answers with an error status
     *                           or cannot be reached.
     */
    public function sendEmail(array $payload): array
    {
        try {
            $response = $this->http->post('/emails', [
                'headers' => [
                    'Authorization' => 'Bearer '.$this->apiKey,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ],
                'json' => $payload,
            ]);

            return json_decode($response->getBody()->getContents(), true);
        } catch (BadResponseException $e) {
            $body = json_decode((string) $e->getResponse()->getBody(), true);
            $message = is_array($body) ? ($body['message'] ?? $body['error'] ?? null) : null;

            throw new FlySendException($message ?? 'FlySend API request failed', $e->getCode(), $e);
        } catch (GuzzleException $e) {
            throw new FlySendException('FlySend API request failed', $e->getCode(), $e);
        }
    }
}
