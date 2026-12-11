<?php

namespace FlySend\Laravel\Tests;

use FlySend\Laravel\FlySendApiClient;
use FlySend\Laravel\FlySendException;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

class FlySendApiClientTest extends TestCase
{
    /**
     * @var array<int, array{request: \Psr\Http\Message\RequestInterface}>
     */
    protected array $history = [];

    protected function clientReturning(mixed ...$responses): FlySendApiClient
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));

        return new FlySendApiClient(
            'test-key',
            'https://api.flysend.test',
            new Client(['handler' => $stack, 'base_uri' => 'https://api.flysend.test']),
        );
    }

    public function test_posts_the_payload_and_returns_the_decoded_response(): void
    {
        $client = $this->clientReturning(new Response(200, [], '{"id":"em_123"}'));

        $result = $client->sendEmail(['to' => 'user@example.com', 'subject' => 'Hi']);

        $this->assertSame(['id' => 'em_123'], $result);
        $request = $this->history[0]['request'];
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('https://api.flysend.test/emails', (string) $request->getUri());
        $this->assertSame('Bearer test-key', $request->getHeaderLine('Authorization'));
        $this->assertSame('{"to":"user@example.com","subject":"Hi"}', (string) $request->getBody());
    }

    public function test_an_error_response_throws_with_the_api_message_and_status(): void
    {
        $client = $this->clientReturning(new Response(422, [], '{"message":"The from address is not verified."}'));

        try {
            $client->sendEmail(['to' => 'user@example.com']);
            $this->fail('Expected a FlySendException.');
        } catch (FlySendException $e) {
            $this->assertSame('The from address is not verified.', $e->getMessage());
            $this->assertSame(422, $e->getCode());
        }
    }

    public function test_an_error_response_without_a_message_throws_the_generic_message(): void
    {
        $client = $this->clientReturning(new Response(500, [], 'Internal Server Error'));

        $this->expectException(FlySendException::class);
        $this->expectExceptionMessage('FlySend API request failed');
        $this->expectExceptionCode(500);

        $client->sendEmail(['to' => 'user@example.com']);
    }

    public function test_a_connection_failure_throws_a_flysend_exception(): void
    {
        $client = $this->clientReturning(
            new ConnectException('Could not resolve host', new Request('POST', 'https://api.flysend.test/emails')),
        );

        $this->expectException(FlySendException::class);
        $this->expectExceptionMessage('FlySend API request failed');

        $client->sendEmail(['to' => 'user@example.com']);
    }
}
