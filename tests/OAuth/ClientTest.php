<?php

declare(strict_types=1);

namespace Siganushka\ApiFactory\Github\Tests\OAuth;

use PHPUnit\Framework\TestCase;
use Siganushka\ApiFactory\Github\ConfigurationExtension;
use Siganushka\ApiFactory\Github\OAuth\Client;
use Siganushka\ApiFactory\Github\Tests\ConfigurationTest;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

class ClientTest extends TestCase
{
    private Client $client;

    protected function setUp(): void
    {
        $this->client = new Client();
    }

    public function testResolve(): void
    {
        static::assertEquals([
            'client_id' => 'foo',
            'client_secret' => 'bar',
            'redirect_uri' => null,
            'login' => null,
            'scope' => null,
            'state' => null,
            'code_challenge' => null,
            'code_challenge_method' => null,
            'allow_signup' => null,
            'prompt' => null,
        ], $this->client->resolve([
            'client_id' => 'foo',
            'client_secret' => 'bar',
        ]));

        static::assertEquals([
            'client_id' => 'foo',
            'client_secret' => 'bar',
            'redirect_uri' => 'test_redirect_uri',
            'login' => 'test_login',
            'scope' => 'test_scope',
            'state' => 'test_state',
            'code_challenge' => 'test_code_challenge',
            'code_challenge_method' => 'test_code_challenge_method',
            'allow_signup' => 'true',
            'prompt' => 'test_prompt',
        ], $this->client->resolve([
            'client_id' => 'foo',
            'client_secret' => 'bar',
            'redirect_uri' => 'test_redirect_uri',
            'login' => 'test_login',
            'scope' => 'test_scope',
            'state' => 'test_state',
            'code_challenge' => 'test_code_challenge',
            'code_challenge_method' => 'test_code_challenge_method',
            'allow_signup' => 'true',
            'prompt' => 'test_prompt',
        ]));
    }

    public function testGetRedirectUrl(): void
    {
        $redirectUrl = $this->client->getRedirectUrl([
            'client_id' => 'foo',
            'client_secret' => 'bar',
        ]);

        static::assertStringStartsWith('https://github.com/login/oauth/authorize', $redirectUrl);
        static::assertStringContainsString('client_id=foo', $redirectUrl);
        static::assertStringNotContainsString('redirect_uri=', $redirectUrl);
        static::assertStringNotContainsString('login=', $redirectUrl);
        static::assertStringNotContainsString('scope=', $redirectUrl);
        static::assertStringNotContainsString('state=', $redirectUrl);
        static::assertStringNotContainsString('code_challenge=', $redirectUrl);
        static::assertStringNotContainsString('code_challenge_method=', $redirectUrl);
        static::assertStringNotContainsString('allow_signup=', $redirectUrl);
        static::assertStringNotContainsString('prompt=', $redirectUrl);

        $redirectUrl = $this->client->getRedirectUrl([
            'client_id' => 'foo',
            'client_secret' => 'bar',
            'redirect_uri' => 'test_redirect_uri',
            'login' => 'test_login',
            'scope' => 'test_scope',
            'state' => 'test_state',
            'code_challenge' => 'test_code_challenge',
            'code_challenge_method' => 'test_code_challenge_method',
            'allow_signup' => 'true',
            'prompt' => 'test_prompt',
        ]);

        static::assertStringStartsWith('https://github.com/login/oauth/authorize', $redirectUrl);
        static::assertStringContainsString('client_id=foo', $redirectUrl);
        static::assertStringContainsString('redirect_uri=', $redirectUrl);
        static::assertStringContainsString('login=', $redirectUrl);
        static::assertStringContainsString('scope=', $redirectUrl);
        static::assertStringContainsString('state=', $redirectUrl);
        static::assertStringContainsString('code_challenge=', $redirectUrl);
        static::assertStringContainsString('code_challenge_method=', $redirectUrl);
        static::assertStringContainsString('allow_signup=', $redirectUrl);
        static::assertStringContainsString('prompt=', $redirectUrl);
    }

    public function testGetAccessToken(): void
    {
        $data = ['access_token' => 'foo'];
        $client = new MockHttpClient(new MockResponse(json_encode($data, \JSON_THROW_ON_ERROR)));

        $client = new Client($client);
        $client->extend(new ConfigurationExtension(ConfigurationTest::create()));

        static::assertSame($data, $client->getAccessToken(['code' => 'baz']));
    }

    public function testGetUser(): void
    {
        $data = ['id' => 65535];
        $client = new MockHttpClient(new MockResponse(json_encode($data, \JSON_THROW_ON_ERROR)));

        static::assertSame($data, (new Client($client))->getUser(['access_token' => 'foo']));
    }

    public function testAllowSignupInvalidOptionsException(): void
    {
        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The option "allow_signup" with value "foo" is invalid');

        $this->client->getRedirectUrl([
            'client_id' => 'foo',
            'client_secret' => 'bar',
            'allow_signup' => 'foo',
        ]);
    }

    public function testClientIdMissingOptionsException(): void
    {
        $this->expectException(MissingOptionsException::class);
        $this->expectExceptionMessage('The required option "client_id" is missing');

        $this->client->getRedirectUrl(['client_secret' => 'bar']);
    }

    public function testClientSecretMissingOptionsException(): void
    {
        $this->expectException(MissingOptionsException::class);
        $this->expectExceptionMessage('The required option "client_secret" is missing');

        $this->client->getRedirectUrl(['client_id' => 'foo']);
    }
}
