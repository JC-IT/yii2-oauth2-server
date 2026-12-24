<?php
declare(strict_types=1);

namespace JCIT\oauth2\tests;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use JCIT\oauth2\bridges\Client as ClientEntity;
use JCIT\oauth2\models\activeRecord\AccessToken;
use JCIT\oauth2\models\activeRecord\AuthCode;
use JCIT\oauth2\repositories\AccessTokenRepository;
use JCIT\oauth2\tests\_data\UuidUser;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser;
use League\OAuth2\Server\ResourceServer;

/**
 * The user table has an integer primary key, tokens identify the user by its uuid column
 */
class UuidColumnUserIdTest extends TestCase
{
    private const UUID = '0193f5a2-7c1e-7b3a-9d4e-2f6a8b1c3d5e';

    protected function moduleConfig(): array
    {
        return [
            'identityClass' => UuidUser::class,
            'identityIdentifierColumn' => 'uuid',
            'userIdColumnType' => 'string(36)',
        ];
    }

    protected function userPrimaryKeyType(): string
    {
        return 'pk';
    }

    public function testPasswordGrantExposesUuidInsteadOfId(): void
    {
        $this->createClient();
        $user = $this->createUser(uuid: self::UUID);
        $this->assertIsInt($user->id);

        $response = $this->passwordGrant();

        $jwt = (new Parser(new JoseEncoder()))->parse($response['access_token']);
        $this->assertSame(self::UUID, $jwt->claims()->get('sub'));

        $token = AccessToken::find()->one();
        $this->assertSame(self::UUID, $token->userId);
        $this->assertSame($user->id, $token->user->id);

        $resourceServer = new ResourceServer($this->module()->accessTokenRepository, $this->module()->createPublicCryptKey());
        $validated = $resourceServer->validateAuthenticatedRequest(
            (new ServerRequest('GET', 'https://server.test/api'))->withHeader('Authorization', 'Bearer ' . $response['access_token'])
        );
        $this->assertSame(self::UUID, $validated->getAttribute('oauth_user_id'));

        $client = new ClientEntity(self::CLIENT_IDENTIFIER, 'Test client', [self::REDIRECT_URI]);
        $found = \Yii::createObject(AccessTokenRepository::class)->fetchValidForUser($user, $client);
        $this->assertSame($token->id, $found?->id);
    }

    public function testAuthorizationCodeGrantStoresUuid(): void
    {
        $this->createClient(['secret' => null]);
        $user = $this->createUser(uuid: self::UUID);
        $verifier = str_repeat('v', 64);

        $server = $this->module()->getAuthorizationServer();
        $authRequest = $server->validateAuthorizationRequest(
            (new ServerRequest('GET', 'https://server.test/oauth/authorize'))->withQueryParams([
                'response_type' => 'code',
                'client_id' => self::CLIENT_IDENTIFIER,
                'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
                'code_challenge_method' => 'S256',
            ])
        );
        $authRequest->setUser($user);
        $authRequest->setAuthorizationApproved(true);
        $query = $this->locationQuery($server->completeAuthorizationRequest($authRequest, new Response()));

        $authCode = AuthCode::find()->one();
        $this->assertSame(self::UUID, $authCode->userId);
        $this->assertSame($user->id, $authCode->user->id);

        $this->requestToken([
            'grant_type' => 'authorization_code',
            'client_id' => self::CLIENT_IDENTIFIER,
            'code' => $query['code'],
            'code_verifier' => $verifier,
        ]);
        $this->assertSame(self::UUID, AccessToken::find()->one()->userId);
    }
}
