<?php
declare(strict_types=1);

namespace JCIT\oauth2\tests;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use JCIT\oauth2\models\activeRecord\AccessToken;
use JCIT\oauth2\models\activeRecord\DeviceCode;
use JCIT\oauth2\Module;

class DeviceCodeTest extends TestCase
{
    private function requestDeviceCode(): array
    {
        $request = (new ServerRequest('POST', 'https://server.test/oauth/device-authorization'))->withParsedBody([
            'client_id' => self::CLIENT_IDENTIFIER,
            'scope' => 'write',
        ]);

        $response = $this->module()->getAuthorizationServer()->respondToDeviceAuthorizationRequest($request, new Response());

        return json_decode((string) $response->getBody(), true);
    }

    private function pollToken(string $deviceCode): array
    {
        return $this->requestToken([
            'grant_type' => Module::GRANT_DEVICE_CODE,
            'client_id' => self::CLIENT_IDENTIFIER,
            'client_secret' => self::CLIENT_SECRET,
            'device_code' => $deviceCode,
        ]);
    }

    /**
     * Runs the verify action as the given user with the given POST data (or GET when null)
     */
    private function verify(?array $post, array $query = []): string
    {
        $_SERVER['REQUEST_METHOD'] = $post === null ? 'GET' : 'POST';
        $request = \Yii::$app->request;
        $request->setBodyParams($post ?? []);
        $request->setQueryParams($query);

        return (string) $this->module()->runAction('device/verify', $query);
    }

    protected function tearDown(): void
    {
        unset($_SERVER['REQUEST_METHOD']);
        parent::tearDown();
    }

    public function testDeviceCodeFlow(): void
    {
        $this->createClient();
        $user = $this->createUser();

        $authorization = $this->requestDeviceCode();
        $this->assertSame('https://server.test/oauth/device', $authorization['verification_uri']);
        $this->assertStringContainsString($authorization['user_code'], $authorization['verification_uri_complete']);
        $this->assertSame(5, $authorization['interval']);

        // Not approved yet, polling too fast slows down
        $this->assertOAuthError('authorization_pending', fn () => $this->pollToken($authorization['device_code']));
        $this->assertOAuthError('slow_down', fn () => $this->pollToken($authorization['device_code']));

        \Yii::$app->user->setIdentity($user);

        // Entering the code (with formatting) shows the client and scopes
        $formatted = substr($authorization['user_code'], 0, 4) . '-' . strtolower(substr($authorization['user_code'], 4));
        $page = $this->verify(['DeviceVerification' => ['userCode' => $formatted]]);
        $this->assertStringContainsString('Authorize Test client', $page);
        $this->assertStringContainsString('Read', $page);
        $this->assertStringContainsString('Write', $page);

        $page = $this->verify(['DeviceVerification' => ['userCode' => $authorization['user_code'], 'accept' => '1']]);
        $this->assertStringContainsString('Device connected', $page);

        // The code can not be entered again
        $page = $this->verify(['DeviceVerification' => ['userCode' => $authorization['user_code']]]);
        $this->assertStringContainsString('The code is invalid or has expired.', $page);

        DeviceCode::updateAll(['lastPolledAt' => null]);
        $token = $this->pollToken($authorization['device_code']);
        $this->assertArrayHasKey('access_token', $token);
        $this->assertArrayHasKey('refresh_token', $token);

        $accessToken = AccessToken::find()->one();
        $this->assertEquals($user->id, $accessToken->userId);
        $this->assertEqualsCanonicalizing(['read', 'write'], $accessToken->scopes);

        // Device codes can only be exchanged once
        $this->assertOAuthError('invalid_request', fn () => $this->pollToken($authorization['device_code']));
    }

    public function testDeniedDeviceCode(): void
    {
        $this->createClient();
        $user = $this->createUser();
        $authorization = $this->requestDeviceCode();

        \Yii::$app->user->setIdentity($user);
        $page = $this->verify(null, ['user_code' => $authorization['user_code']]);
        $this->assertStringContainsString('Authorize Test client', $page);

        $page = $this->verify(['DeviceVerification' => ['userCode' => $authorization['user_code'], 'accept' => '0']]);
        $this->assertStringContainsString('Device not connected', $page);

        $this->assertOAuthError('access_denied', fn () => $this->pollToken($authorization['device_code']));
    }

    public function testClientWithoutDeviceCodeGrantIsRejected(): void
    {
        $this->createClient(['grantTypes' => [Module::GRANT_CLIENT_CREDENTIALS]]);

        $this->assertOAuthError('unauthorized_client', fn () => $this->requestDeviceCode());
    }

    public function testInvalidUserCode(): void
    {
        $this->createClient();
        \Yii::$app->user->setIdentity($this->createUser());

        $page = $this->verify(['DeviceVerification' => ['userCode' => 'BCDFGHJK']]);

        $this->assertStringContainsString('The code is invalid or has expired.', $page);
    }
}
