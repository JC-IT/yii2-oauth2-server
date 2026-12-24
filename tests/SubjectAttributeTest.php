<?php
declare(strict_types=1);

namespace JCIT\oauth2\tests;

use GuzzleHttp\Psr7\ServerRequest;
use JCIT\oauth2\models\activeRecord\AccessToken;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser;
use League\OAuth2\Server\ResourceServer;

/**
 * The integer id is stored, the uuid is communicated externally
 */
class SubjectAttributeTest extends TestCase
{
    private const UUID = '0193f5a2-7c1e-7b3a-9d4e-2f6a8b1c3d5e';

    protected function moduleConfig(): array
    {
        return [
            'identityIdentifierColumn' => 'id',
            'subjectAttribute' => 'uuid',
        ];
    }

    private function subject(string $jwt): string
    {
        return (new Parser(new JoseEncoder()))->parse($jwt)->claims()->get('sub');
    }

    public function testUuidIsCommunicatedButIdIsStored(): void
    {
        $this->createClient();
        $user = $this->createUser(uuid: self::UUID);

        $response = $this->passwordGrant();

        $this->assertSame(self::UUID, $this->subject($response['access_token']));
        $this->assertSame($user->id, AccessToken::find()->one()->userId);

        $resourceServer = new ResourceServer($this->module()->accessTokenRepository, $this->module()->createPublicCryptKey());
        $validated = $resourceServer->validateAuthenticatedRequest(
            (new ServerRequest('GET', 'https://server.test/api'))->withHeader('Authorization', 'Bearer ' . $response['access_token'])
        );
        $this->assertSame(self::UUID, $validated->getAttribute('oauth_user_id'));
        $this->assertSame($user->id, $this->module()->findIdentityBySubject(self::UUID)?->id);

        // Refreshed tokens communicate the uuid as well
        $refreshed = $this->requestToken([
            'grant_type' => 'refresh_token',
            'client_id' => self::CLIENT_IDENTIFIER,
            'client_secret' => self::CLIENT_SECRET,
            'refresh_token' => $response['refresh_token'],
        ]);
        $this->assertSame(self::UUID, $this->subject($refreshed['access_token']));
    }

    public function testClientCredentialsSubjectIsTheClient(): void
    {
        $this->createClient();

        $response = $this->requestToken([
            'grant_type' => 'client_credentials',
            'client_id' => self::CLIENT_IDENTIFIER,
            'client_secret' => self::CLIENT_SECRET,
        ]);

        $this->assertSame(self::CLIENT_IDENTIFIER, $this->subject($response['access_token']));
    }
}
