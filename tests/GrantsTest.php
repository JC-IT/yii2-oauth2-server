<?php
declare(strict_types=1);

namespace JCIT\oauth2\tests;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use JCIT\oauth2\models\activeRecord\AccessToken;
use JCIT\oauth2\models\activeRecord\AuthCode;
use JCIT\oauth2\models\activeRecord\RefreshToken;
use JCIT\oauth2\Module;
use League\OAuth2\Server\ResourceServer;

class GrantsTest extends TestCase
{
    public function testClientCredentialsGrantIssuesTokenWithoutUser(): void
    {
        $this->createClient();

        $response = $this->requestToken([
            'grant_type' => 'client_credentials',
            'client_id' => self::CLIENT_IDENTIFIER,
            'client_secret' => self::CLIENT_SECRET,
        ]);

        $this->assertArrayHasKey('access_token', $response);
        $token = AccessToken::find()->one();
        $this->assertNull($token->userId);
        $this->assertSame(['read'], $token->scopes);
    }

    public function testInvalidClientSecretIsRejected(): void
    {
        $this->createClient();

        $this->assertOAuthError('invalid_client', fn () => $this->requestToken([
            'grant_type' => 'client_credentials',
            'client_id' => self::CLIENT_IDENTIFIER,
            'client_secret' => 'wrong',
        ]));
    }

    public function testRevokedClientIsRejected(): void
    {
        $this->createClient(['revokedAt' => '2020-01-01 00:00:00']);

        $this->assertOAuthError('invalid_client', fn () => $this->requestToken([
            'grant_type' => 'client_credentials',
            'client_id' => self::CLIENT_IDENTIFIER,
            'client_secret' => self::CLIENT_SECRET,
        ]));
    }

    public function testGrantNotAllowedForClientIsRejected(): void
    {
        $this->createClient(['grantTypes' => [Module::GRANT_AUTHORIZATION_CODE]]);

        $this->assertOAuthError('unauthorized_client', fn () => $this->requestToken([
            'grant_type' => 'client_credentials',
            'client_id' => self::CLIENT_IDENTIFIER,
            'client_secret' => self::CLIENT_SECRET,
        ]));
    }

    public function testNoRefreshTokenWithoutRefreshTokenGrant(): void
    {
        $this->createClient(['grantTypes' => [Module::GRANT_PASSWORD]]);
        $this->createUser();

        $response = $this->passwordGrant();

        $this->assertArrayHasKey('access_token', $response);
        $this->assertArrayNotHasKey('refresh_token', $response);
        $this->assertSame(0, (int) RefreshToken::find()->count());
    }

    public function testPasswordGrantAndRefreshTokenRotation(): void
    {
        $this->createClient();
        $user = $this->createUser();

        $first = $this->passwordGrant();
        $this->assertArrayHasKey('refresh_token', $first);
        $this->assertEquals($user->id, AccessToken::find()->one()->userId);

        $refresh = fn (string $refreshToken) => $this->requestToken([
            'grant_type' => 'refresh_token',
            'client_id' => self::CLIENT_IDENTIFIER,
            'client_secret' => self::CLIENT_SECRET,
            'refresh_token' => $refreshToken,
        ]);

        $second = $refresh($first['refresh_token']);
        $this->assertArrayHasKey('access_token', $second);
        $this->assertNotSame($first['access_token'], $second['access_token']);

        // Old refresh token and access token are revoked after rotation
        $this->assertSame(1, (int) RefreshToken::find()->revoked()->count());
        $this->assertSame(1, (int) AccessToken::find()->revoked()->count());
        $this->assertOAuthError('invalid_grant', fn () => $refresh($first['refresh_token']));

        // The new one keeps working
        $this->assertArrayHasKey('access_token', $refresh($second['refresh_token']));
    }

    public function testDisabledGrantIsUnsupported(): void
    {
        $this->module()->enabledGrants = [Module::GRANT_CLIENT_CREDENTIALS];
        $this->module()->clear($this->module()->authorizationServerComponent);
        $this->module()->init();
        $this->createClient(['grantTypes' => [Module::GRANT_CLIENT_CREDENTIALS]]);
        $this->createUser();

        $this->assertOAuthError('unsupported_grant_type', fn () => $this->passwordGrant());
    }

    public function testRequestedScopesAreLimitedToAllowedScopes(): void
    {
        $this->createClient();
        $this->createUser();

        $this->passwordGrant(extra: ['scope' => 'write']);
        $this->assertEqualsCanonicalizing(['read', 'write'], AccessToken::find()->one()->scopes);

        $this->assertOAuthError('invalid_scope', fn () => $this->passwordGrant(extra: ['scope' => 'unknown']));
    }

    public function testAuthorizationCodeGrantWithPkce(): void
    {
        $this->createClient(['secret' => null]);
        $user = $this->createUser();
        $verifier = str_repeat('v', 64);

        $server = $this->module()->getAuthorizationServer();
        $authRequest = $server->validateAuthorizationRequest(
            (new ServerRequest('GET', 'https://server.test/oauth/authorize'))->withQueryParams([
                'response_type' => 'code',
                'client_id' => self::CLIENT_IDENTIFIER,
                'redirect_uri' => self::REDIRECT_URI,
                'state' => 'a&b=c',
                'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
                'code_challenge_method' => 'S256',
            ])
        );
        $authRequest->setUser($user);
        $authRequest->setAuthorizationApproved(true);

        $query = $this->locationQuery($server->completeAuthorizationRequest($authRequest, new Response()));
        $this->assertSame('a&b=c', $query['state']);
        $this->assertEquals($user->id, AuthCode::find()->one()->userId);

        $exchange = fn () => $this->requestToken([
            'grant_type' => 'authorization_code',
            'client_id' => self::CLIENT_IDENTIFIER,
            'redirect_uri' => self::REDIRECT_URI,
            'code' => $query['code'],
            'code_verifier' => $verifier,
        ]);

        $this->assertArrayHasKey('access_token', $exchange());
        // Codes can only be used once
        $this->assertOAuthError('invalid_grant', $exchange);
    }

    public function testDeniedAuthorizationRedirectsWithEncodedState(): void
    {
        $this->createClient(['secret' => null]);
        $user = $this->createUser();

        $server = $this->module()->getAuthorizationServer();
        $authRequest = $server->validateAuthorizationRequest(
            (new ServerRequest('GET', 'https://server.test/oauth/authorize'))->withQueryParams([
                'response_type' => 'code',
                'client_id' => self::CLIENT_IDENTIFIER,
                'state' => 'x&code=injected',
                'code_challenge' => str_repeat('c', 43),
                'code_challenge_method' => 'S256',
            ])
        );
        $authRequest->setUser($user);
        $authRequest->setAuthorizationApproved(false);

        $exception = $this->assertOAuthError('access_denied', fn () => $server->completeAuthorizationRequest($authRequest, new Response()));
        $query = $this->locationQuery($exception->generateHttpResponse(new Response()));

        $this->assertSame('x&code=injected', $query['state']);
        $this->assertSame('access_denied', $query['error']);
    }

    public function testResourceServerRejectsRevokedAccessToken(): void
    {
        $this->createClient();
        $this->createUser();
        $token = $this->passwordGrant()['access_token'];

        $resourceServer = new ResourceServer($this->module()->accessTokenRepository, $this->module()->createPublicCryptKey());
        $request = (new ServerRequest('GET', 'https://server.test/api'))->withHeader('Authorization', 'Bearer ' . $token);

        $validated = $resourceServer->validateAuthenticatedRequest($request);
        $accessToken = AccessToken::find()->one();
        $this->assertSame($accessToken->identifier, $validated->getAttribute('oauth_access_token_id'));

        $this->module()->accessTokenRepository->revokeAccessToken($accessToken->identifier);

        $this->assertOAuthError('access_denied', fn () => $resourceServer->validateAuthenticatedRequest($request));
    }
}
