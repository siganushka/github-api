<?php

declare(strict_types=1);

namespace Siganushka\ApiFactory\Github\Tests\OAuth;

use PHPUnit\Framework\TestCase;
use Siganushka\ApiFactory\Exception\ParseResponseException;
use Siganushka\ApiFactory\Github\OAuth\AccessToken;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

class AccessTokenTest extends TestCase
{
    protected AccessToken $request;

    protected function setUp(): void
    {
        $this->request = new AccessToken();
    }

    public function testResolve(): void
    {
        $options = [
            'client_id' => 'foo',
            'client_secret' => 'bar',
            'code' => 'baz',
        ];

        static::assertEquals([
            'redirect_uri' => null,
            'client_id' => 'foo',
            'client_secret' => 'bar',
            'code' => 'baz',
            'code_verifier' => null,
        ], $this->request->resolve($options));

        static::assertEquals([
            'redirect_uri' => '/foo',
            'client_id' => 'foo',
            'client_secret' => 'bar',
            'code' => 'baz',
            'code_verifier' => 'test_code_verifier',
        ], $this->request->resolve($options + ['redirect_uri' => '/foo', 'code_verifier' => 'test_code_verifier']));
    }

    public function testBuild(): void
    {
        $requestOptions = $this->request->build(['client_id' => 'foo', 'client_secret' => 'bar', 'code' => 'baz']);

        static::assertSame('POST', $requestOptions->getMethod());
        static::assertSame('https://github.com/login/oauth/access_token', $requestOptions->getUrl());
        static::assertEquals([
            'headers' => [
                'Accept' => 'application/json',
            ],
            'body' => [
                'client_id' => 'foo',
                'client_secret' => 'bar',
                'code' => 'baz',
            ],
        ], $requestOptions->toArray());

        $requestOptions = $this->request->build(['client_id' => 'foo', 'client_secret' => 'bar', 'code' => 'baz', 'redirect_uri' => '/foo', 'code_verifier' => 'test_code_verifier']);
        static::assertEquals([
            'headers' => [
                'Accept' => 'application/json',
            ],
            'body' => [
                'client_id' => 'foo',
                'client_secret' => 'bar',
                'code' => 'baz',
                'redirect_uri' => '/foo',
                'code_verifier' => 'test_code_verifier',
            ],
        ], $requestOptions->toArray());
    }

    public function testSend(): void
    {
        $data = ['access_token' => 'foo', 'scope' => 12, 'token_type' => 'bar'];
        $body = json_encode($data, \JSON_THROW_ON_ERROR);

        $mockResponse = new MockResponse($body);
        $client = new MockHttpClient($mockResponse);

        $result = (new AccessToken($client))->send(['client_id' => 'foo', 'client_secret' => 'bar', 'code' => 'baz']);
        static::assertSame($data, $result);
    }

    public function testSendWithParseResponseException(): void
    {
        $this->expectException(ParseResponseException::class);
        $this->expectExceptionCode(0);
        $this->expectExceptionMessage('test error (error)');

        $data = ['error' => 'error', 'error_description' => 'test error'];
        $body = json_encode($data, \JSON_THROW_ON_ERROR);

        $mockResponse = new MockResponse($body);
        $client = new MockHttpClient($mockResponse);

        (new AccessToken($client))->send(['client_id' => 'foo', 'client_secret' => 'bar', 'code' => 'baz']);
    }

    public function testSendWithCache(): void
    {
        $calls = 0;
        $data = ['access_token' => 'foo'];

        $client = new MockHttpClient(static function () use (&$calls, $data) {
            ++$calls;

            return new MockResponse(json_encode($data, \JSON_THROW_ON_ERROR));
        });

        $request = new AccessToken($client, new ArrayAdapter());
        $options = ['client_id' => 'foo', 'client_secret' => 'bar', 'code' => 'baz'];

        $first = $request->send($options);
        $second = $request->send($options);

        static::assertSame($data, $first);
        static::assertSame($data, $second);
        static::assertSame(1, $calls);
    }

    public function testSendWithEmptyResponseParseResponseException(): void
    {
        $this->expectException(ParseResponseException::class);
        $this->expectExceptionMessage('error (0)');

        $body = json_encode([], \JSON_THROW_ON_ERROR);
        $client = new MockHttpClient(new MockResponse($body));

        (new AccessToken($client))->send(['client_id' => 'foo', 'client_secret' => 'bar', 'code' => 'baz']);
    }

    public function testClientIdMissingOptionsException(): void
    {
        $this->expectException(MissingOptionsException::class);
        $this->expectExceptionMessage('The required option "client_id" is missing');

        $this->request->build([
            'client_secret' => 'bar',
            'code' => 'baz',
        ]);
    }

    public function testClientSecretMissingOptionsException(): void
    {
        $this->expectException(MissingOptionsException::class);
        $this->expectExceptionMessage('The required option "client_secret" is missing');

        $this->request->build([
            'client_id' => 'foo',
            'code' => 'baz',
        ]);
    }

    public function testCodeMissingOptionsException(): void
    {
        $this->expectException(MissingOptionsException::class);
        $this->expectExceptionMessage('The required option "code" is missing');

        $this->request->build([
            'client_id' => 'foo',
            'client_secret' => 'bar',
        ]);
    }
}
