<?php
declare(strict_types=1);

namespace JCIT\oauth2\tests;

use Defuse\Crypto\Key;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use JCIT\oauth2\migrations\M210617000001CreateClientTable;
use JCIT\oauth2\migrations\M210617000002CreateAuthCodeTable;
use JCIT\oauth2\migrations\M210617000003CreateAccessTokenTable;
use JCIT\oauth2\migrations\M210617000004CreateRefreshTokenTable;
use JCIT\oauth2\migrations\M261224000001UniqueIdentifierIndexes;
use JCIT\oauth2\migrations\M261224000002CreateDeviceCodeTable;
use JCIT\oauth2\migrations\M261224000003AddLastUsedAtToAccessToken;
use JCIT\oauth2\models\activeRecord\Client;
use JCIT\oauth2\Module;
use JCIT\oauth2\tests\_data\User;
use JCIT\oauth2\tests\_data\UserRepository;
use League\OAuth2\Server\Exception\OAuthServerException;
use Psr\Http\Message\ResponseInterface;
use yii\db\Connection;
use yii\helpers\ArrayHelper;
use yii\web\Application;

/**
 * Integration tests against MySQL, configure via OAUTH2_TEST_DSN, OAUTH2_TEST_USERNAME and OAUTH2_TEST_PASSWORD
 */
abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    protected const CLIENT_IDENTIFIER = 'test-client-identifier';
    protected const CLIENT_SECRET = 'client-secret';
    protected const REDIRECT_URI = 'https://client.test/callback';

    private static array $keys;

    protected function setUp(): void
    {
        parent::setUp();

        if (!getenv('OAUTH2_TEST_DSN')) {
            $this->markTestSkipped('OAUTH2_TEST_DSN is not configured.');
        }

        $this->mockApplication();
        $this->createSchema();
    }

    protected function tearDown(): void
    {
        if (isset(\Yii::$app)) {
            $this->dropSchema();
            \Yii::$app = null;
        }

        parent::tearDown();
    }

    protected function moduleConfig(): array
    {
        return [];
    }

    protected function mockApplication(): void
    {
        self::$keys ??= self::generateKeys();

        new Application([
            'id' => 'yii2-oauth2-test',
            'basePath' => __DIR__,
            'vendorPath' => \Yii::getAlias('@vendor'),
            'components' => [
                'db' => [
                    'class' => Connection::class,
                    'dsn' => getenv('OAUTH2_TEST_DSN'),
                    'username' => getenv('OAUTH2_TEST_USERNAME') ?: 'root',
                    'password' => getenv('OAUTH2_TEST_PASSWORD') ?: '',
                    'tablePrefix' => 'oauth_',
                ],
                'assetManager' => [
                    'basePath' => sys_get_temp_dir(),
                    'baseUrl' => '/assets',
                    'bundles' => false,
                ],
                'request' => [
                    'cookieValidationKey' => 'test',
                    'enableCsrfValidation' => false,
                    'hostInfo' => 'https://server.test',
                    'url' => '/oauth/device',
                    'scriptFile' => __FILE__,
                    'scriptUrl' => '/index.php',
                ],
                'user' => [
                    'identityClass' => User::class,
                    'enableSession' => false,
                ],
            ],
            'modules' => [
                'oauth' => ArrayHelper::merge([
                    'class' => Module::class,
                    'identityClass' => User::class,
                    'identityIdentifierColumn' => 'id',
                    'userRepository' => UserRepository::class,
                    'layout' => false,
                    'deviceVerificationUri' => 'https://server.test/oauth/device',
                    'enabledGrants' => [
                        Module::GRANT_AUTHORIZATION_CODE,
                        Module::GRANT_CLIENT_CREDENTIALS,
                        Module::GRANT_DEVICE_CODE,
                        Module::GRANT_PASSWORD,
                        Module::GRANT_REFRESH_TOKEN,
                    ],
                    'scopes' => [
                        'read' => 'Read',
                        'write' => 'Write',
                        'admin' => 'Admin',
                    ],
                    ...self::$keys,
                ], $this->moduleConfig()),
            ],
        ]);
    }

    private static function generateKeys(): array
    {
        $ssl = openssl_pkey_new(['private_key_bits' => 2048, 'default_md' => 'sha256']);
        openssl_pkey_export($ssl, $private);

        return [
            'privateKey' => $private,
            'publicKey' => openssl_pkey_get_details($ssl)['key'],
            'encryptionKey' => Key::createNewRandomKey()->saveToAsciiSafeString(),
        ];
    }

    protected function module(): Module
    {
        return \Yii::$app->getModule('oauth');
    }

    protected function userPrimaryKeyType(): string
    {
        $type = $this->module()->userIdColumnType;
        return $type === 'integer' ? 'pk' : $type . ' NOT NULL PRIMARY KEY';
    }

    protected function createSchema(): void
    {
        $this->dropSchema();

        $module = $this->module();
        $db = $module->getDb();
        $db->createCommand()->createTable('{{%user}}', [
            'id' => $this->userPrimaryKeyType(),
            'uuid' => 'char(36) NULL',
            'username' => 'string NOT NULL',
        ])->execute();

        ob_start();
        try {
            foreach ([
                M210617000001CreateClientTable::class,
                M210617000002CreateAuthCodeTable::class,
                M210617000003CreateAccessTokenTable::class,
                M210617000004CreateRefreshTokenTable::class,
                M261224000001UniqueIdentifierIndexes::class,
                M261224000002CreateDeviceCodeTable::class,
                M261224000003AddLastUsedAtToAccessToken::class,
            ] as $migration) {
                (new $migration(['compact' => true]))->up();
            }
        } finally {
            ob_end_clean();
        }
    }

    protected function dropSchema(): void
    {
        $db = $this->module()->getDb();
        $db->createCommand('SET FOREIGN_KEY_CHECKS = 0')->execute();
        foreach (['refresh_token', 'access_token', 'auth_code', 'device_code', 'client', 'user'] as $table) {
            $db->createCommand('DROP TABLE IF EXISTS ' . $db->quoteTableName('{{%' . $table . '}}'))->execute();
        }
        $db->createCommand('SET FOREIGN_KEY_CHECKS = 1')->execute();
    }

    protected function createClient(array $attributes = []): Client
    {
        $client = new Client();
        $client->setAttributes([
            'identifier' => self::CLIENT_IDENTIFIER,
            'name' => 'Test client',
            'secret' => \Yii::$app->security->generatePasswordHash(self::CLIENT_SECRET, 4),
            'redirectUris' => [self::REDIRECT_URI],
            'grantTypes' => array_keys($client->grantOptions()),
            'allowedScopes' => ['read', 'write'],
            'defaultScopes' => ['read'],
            ...$attributes,
        ], false);
        $this->assertTrue($client->save(), json_encode($client->errors));

        return $client;
    }

    protected function createUser(int|string|null $id = null, string $username = 'user', ?string $uuid = null): User
    {
        $identityClass = $this->module()->identityClass;
        $user = new $identityClass(['username' => $username, 'uuid' => $uuid]);
        if ($id !== null) {
            $user->id = $id;
        }
        $this->assertTrue($user->save());

        return $user;
    }

    /**
     * @return array Decoded token response
     */
    protected function requestToken(array $body): array
    {
        $request = (new ServerRequest('POST', 'https://server.test/oauth/token'))->withParsedBody($body);

        $response = $this->module()->getAuthorizationServer()->respondToAccessTokenRequest($request, new Response());

        return json_decode((string) $response->getBody(), true);
    }

    protected function assertOAuthError(string $errorType, callable $callable): OAuthServerException
    {
        try {
            $callable();
        } catch (OAuthServerException $exception) {
            $this->assertSame($errorType, $exception->getErrorType(), $exception->getMessage() . ' ' . $exception->getHint());
            return $exception;
        }

        $this->fail("Expected OAuth error {$errorType}");
    }

    protected function passwordGrant(string $username = 'user', array $extra = []): array
    {
        return $this->requestToken([
            'grant_type' => 'password',
            'client_id' => self::CLIENT_IDENTIFIER,
            'client_secret' => self::CLIENT_SECRET,
            'username' => $username,
            'password' => UserRepository::PASSWORD,
            ...$extra,
        ]);
    }

    protected function locationQuery(ResponseInterface $response): array
    {
        parse_str((string) parse_url($response->getHeaderLine('Location'), PHP_URL_QUERY), $query);
        return $query;
    }
}
