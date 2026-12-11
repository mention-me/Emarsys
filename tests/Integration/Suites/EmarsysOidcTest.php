<?php

namespace Snowcap\Emarsys\Tests\Integration;

use GuzzleHttp\Client as GuzzleClient;
use Http\Factory\Guzzle\RequestFactory;
use Http\Factory\Guzzle\StreamFactory;
use Snowcap\Emarsys\Client;
use Snowcap\Emarsys\Exception\AuthenticationException;

/**
 * Runs every EmarsysTest test against v3 with an OIDC bearer token, plus a check that a bad token gets a 401.
 */
class EmarsysOidcTest extends EmarsysTest
{
    private const TOKEN_URL = 'https://auth.emarsys.net/oauth2/token';

    /**
     * Shared across tests: the token endpoint is rate limited (50/min) and a token lasts an hour.
     */
    private static ?string $accessToken = null;

    protected function createClient(): Client
    {
        return $this->createClientWithToken($this->getAccessToken());
    }

    public function testItShouldGetAvailableLanguages(): void
    {
        // An OIDC credential only reaches the endpoints granted to it in Emarsys, and MentionMe doesn't call this one
        $this->markTestSkipped('The sandbox OIDC credential has no permission for language (403)');
    }

    public function testItThrowsAnAuthenticationExceptionForABadToken(): void
    {
        $client = $this->createClientWithToken('not-a-real-token');

        $this->expectException(AuthenticationException::class);

        $client->getLanguages();
    }

    private function createClientWithToken(string $accessToken): Client
    {
        return new Client(
            new GuzzleClient(),
            new RequestFactory(),
            new StreamFactory(),
            '',
            '',
            Client::LIVE_V3_BASE_URL,
            accessToken: $accessToken,
        );
    }

    private function getAccessToken(): string
    {
        if (self::$accessToken !== null) {
            return self::$accessToken;
        }

        $clientId = getenv('EMARSYS_CLIENT_ID');
        $clientSecret = getenv('EMARSYS_CLIENT_SECRET');
        if (! $clientId || ! $clientSecret) {
            $this->markTestSkipped('No Emarsys OIDC credentials are specified');
        }

        $response = (new GuzzleClient())->post(self::TOKEN_URL, [
            'auth'        => [$clientId, $clientSecret],
            'form_params' => ['grant_type' => 'client_credentials'],
        ]);

        $body = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::$accessToken = $body['access_token'];

        return self::$accessToken;
    }
}
