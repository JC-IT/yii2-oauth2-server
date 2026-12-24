<?php
declare(strict_types=1);

namespace JCIT\oauth2\tests;

use DateTimeImmutable;
use GuzzleHttp\Psr7\ServerRequest;
use JCIT\oauth2\components\PersonalAccessTokenIssuer;
use JCIT\oauth2\models\activeRecord\AccessToken;
use JCIT\oauth2\models\activeRecord\RefreshToken;
use JCIT\oauth2\repositories\AccessTokenRepository;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\ResourceServer;
use yii\base\InvalidArgumentException;
use yii\base\InvalidConfigException;

class PersonalAccessTokenTest extends TestCase
{
    private const UUID = '0193f5a2-7c1e-7b3a-9d4e-2f6a8b1c3d5e';

    protected function moduleConfig(): array
    {
        return ['subjectAttribute' => 'uuid'];
    }

    private function createPersonalAccessTokenClient(): void
    {
        $this->createClient([
            'identifier' => 'personal-access-tokens',
            'name' => 'Personal access tokens',
            'secret' => null,
            'redirectUris' => [],
            'grantTypes' => [],
            'allowedScopes' => ['*'],
            'defaultScopes' => [],
        ]);
    }

    private function issuer(): PersonalAccessTokenIssuer
    {
        return \Yii::createObject(PersonalAccessTokenIssuer::class);
    }

    private function validate(string $token): ServerRequest
    {
        $resourceServer = new ResourceServer($this->module()->accessTokenRepository, $this->module()->createPublicCryptKey());

        return $resourceServer->validateAuthenticatedRequest(
            (new ServerRequest('GET', 'https://server.test/api'))->withHeader('Authorization', 'Bearer ' . $token)
        );
    }

    public function testIssuedTokenIsAValidBearerToken(): void
    {
        $this->createPersonalAccessTokenClient();
        $user = $this->createUser(uuid: self::UUID);
        $expiresAt = new DateTimeImmutable('+30 days');

        $issued = $this->issuer()->issue($user, ' Website sync ', ['read', 'read'], $expiresAt);

        $this->assertSame('Website sync', $issued->accessToken->name);
        $this->assertSame(['read'], $issued->accessToken->scopes);
        $this->assertEquals($user->id, $issued->accessToken->userId);
        $this->assertSame($expiresAt->format('Y-m-d H:i'), (new DateTimeImmutable($issued->accessToken->expiresAt))->format('Y-m-d H:i'));

        $request = $this->validate($issued->token);
        $this->assertSame($issued->accessToken->identifier, $request->getAttribute('oauth_access_token_id'));
        $this->assertSame(self::UUID, $request->getAttribute('oauth_user_id'));
        $this->assertSame(['read'], $request->getAttribute('oauth_scopes'));
    }

    public function testTokenWithoutExpiryIsStoredWithoutExpiryAndCanBeRevoked(): void
    {
        $this->createPersonalAccessTokenClient();
        $user = $this->createUser(uuid: self::UUID);

        $issued = $this->issuer()->issue($user, 'CLI', ['read', 'write']);

        $this->assertNull(AccessToken::findOne($issued->accessToken->id)->expiresAt);
        $this->validate($issued->token);

        \Yii::createObject(AccessTokenRepository::class)->revoke($issued->accessToken->identifier);

        $this->expectException(OAuthServerException::class);
        $this->validate($issued->token);
    }

    public function testInvalidInputIsRejected(): void
    {
        $this->createPersonalAccessTokenClient();
        $user = $this->createUser(uuid: self::UUID);

        foreach ([
            fn () => $this->issuer()->issue($user, ' ', ['read']),
            fn () => $this->issuer()->issue($user, 'Name', []),
            fn () => $this->issuer()->issue($user, 'Name', ['unknown']),
            fn () => $this->issuer()->issue($user, 'Name', ['*']),
            fn () => $this->issuer()->issue($user, 'Name', ['read'], new DateTimeImmutable('-1 minute')),
        ] as $i => $issue) {
            try {
                $issue();
                $this->fail("Case {$i} was not rejected");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(0, (int) AccessToken::find()->count());
    }

    public function testMissingClientIsAConfigurationError(): void
    {
        $user = $this->createUser(uuid: self::UUID);

        $this->expectException(InvalidConfigException::class);
        $this->issuer()->issue($user, 'Name', ['read']);
    }

    public function testTouchIsThrottled(): void
    {
        $this->createPersonalAccessTokenClient();
        $issued = $this->issuer()->issue($this->createUser(uuid: self::UUID), 'CLI', ['read']);
        $repository = \Yii::createObject(AccessTokenRepository::class);

        $repository->touch($issued->accessToken->identifier);
        $first = AccessToken::findOne($issued->accessToken->id)->lastUsedAt;
        $this->assertNotNull($first);

        // A recent use is not written again
        AccessToken::updateAll(['lastUsedAt' => '2020-01-01 00:00:00'], ['id' => $issued->accessToken->id]);
        AccessToken::updateAll(['lastUsedAt' => (new DateTimeImmutable('-30 seconds'))->format('Y-m-d H:i:s')], ['id' => $issued->accessToken->id]);
        $recent = AccessToken::findOne($issued->accessToken->id)->lastUsedAt;
        $repository->touch($issued->accessToken->identifier);
        $this->assertSame($recent, AccessToken::findOne($issued->accessToken->id)->lastUsedAt);

        // An older use is
        AccessToken::updateAll(['lastUsedAt' => '2020-01-01 00:00:00'], ['id' => $issued->accessToken->id]);
        $repository->touch($issued->accessToken->identifier);
        $this->assertNotSame('2020-01-01 00:00:00', AccessToken::findOne($issued->accessToken->id)->lastUsedAt);
    }

    public function testRevokeAllForClient(): void
    {
        $client = $this->createClient();
        $this->createUser(uuid: self::UUID);
        $this->passwordGrant();
        $this->passwordGrant();

        $revoked = \Yii::createObject(AccessTokenRepository::class)->revokeAllForClient($client->id);

        $this->assertSame(2, $revoked);
        $this->assertSame(0, (int) AccessToken::find()->notRevoked()->count());
        $this->assertSame(0, (int) RefreshToken::find()->notRevoked()->count());
    }
}
