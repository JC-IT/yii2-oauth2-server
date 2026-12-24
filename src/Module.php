<?php
declare(strict_types=1);

namespace JCIT\oauth2;

use DateInterval;
use Defuse\Crypto\Key;
use JCIT\oauth2\bridges\AccessTokenRepository as BridgeAccessTokenRepository;
use JCIT\oauth2\bridges\AuthCodeRepository as BridgeAuthCodeRepository;
use JCIT\oauth2\bridges\ClientRepository as BridgeClientRepository;
use JCIT\oauth2\bridges\DeviceCodeRepository as BridgeDeviceCodeRepository;
use JCIT\oauth2\bridges\RefreshTokenRepository as BridgeRefreshTokenRepository;
use JCIT\oauth2\bridges\ScopeRepository;
use Closure;
use JCIT\oauth2\components\BearerTokenResponse;
use JCIT\oauth2\components\ServerRequest;
use JCIT\oauth2\components\ServerResponse;
use JCIT\oauth2\events\ServerEvent;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\CryptKey;
use League\OAuth2\Server\Entities\UserEntityInterface;
use League\OAuth2\Server\Grant\AuthCodeGrant;
use League\OAuth2\Server\Grant\ClientCredentialsGrant;
use League\OAuth2\Server\Grant\DeviceCodeGrant;
use League\OAuth2\Server\Grant\ImplicitGrant;
use League\OAuth2\Server\Grant\PasswordGrant;
use League\OAuth2\Server\Grant\RefreshTokenGrant;
use League\OAuth2\Server\Repositories\AccessTokenRepositoryInterface;
use League\OAuth2\Server\Repositories\AuthCodeRepositoryInterface;
use League\OAuth2\Server\Repositories\ClientRepositoryInterface;
use League\OAuth2\Server\Repositories\DeviceCodeRepositoryInterface;
use League\OAuth2\Server\Repositories\RefreshTokenRepositoryInterface;
use League\OAuth2\Server\Repositories\ScopeRepositoryInterface;
use League\OAuth2\Server\Repositories\UserRepositoryInterface;
use League\OAuth2\Server\RequestEvent;
use yii\base\Event;
use yii\base\BootstrapInterface;
use yii\base\InvalidConfigException;
use yii\db\Connection;
use yii\di\Instance;
use yii\helpers\ArrayHelper;
use yii\i18n\PhpMessageSource;
use yii\rest\UrlRule;
use yii\web\GroupUrlRule;
use yii\helpers\Url;
use yii\web\Request;

class Module extends \yii\base\Module implements BootstrapInterface
{
    public const GRANT_AUTHORIZATION_CODE = 'authorization_code';
    public const GRANT_CLIENT_CREDENTIALS = 'client_credentials';
    public const GRANT_DEVICE_CODE = 'urn:ietf:params:oauth:grant-type:device_code';
    public const GRANT_IMPLICIT = 'implicit';
    public const GRANT_PASSWORD = 'password';
    public const GRANT_REFRESH_TOKEN = 'refresh_token';
    public const GRANTS = [
        self::GRANT_AUTHORIZATION_CODE,
        self::GRANT_CLIENT_CREDENTIALS,
        self::GRANT_DEVICE_CODE,
        self::GRANT_IMPLICIT,
        self::GRANT_PASSWORD,
        self::GRANT_REFRESH_TOKEN,
    ];

    public string|array|Connection $db = 'db';

    public array|string|AccessTokenRepositoryInterface $accessTokenRepository = BridgeAccessTokenRepository::class;
    public array|string|AuthCodeRepositoryInterface $authCodeRepository = BridgeAuthCodeRepository::class;
    public array|string|ClientRepositoryInterface $clientRepository = BridgeClientRepository::class;
    public array|string|DeviceCodeRepositoryInterface $deviceCodeRepository = BridgeDeviceCodeRepository::class;
    public array|string|RefreshTokenRepositoryInterface $refreshTokenRepository = BridgeRefreshTokenRepository::class;
    public array|string|ScopeRepositoryInterface $scopeRepository = ScopeRepository::class;

    /**
     * Only required (and resolved) when the password grant is enabled
     */
    public array|string|UserRepositoryInterface $userRepository = UserRepositoryInterface::class;

    /**
     * Either the keys must be configured or keyPath where oauth2-public.key, oauth2-private.key
     * and oauth2-encryption.key must exist
     */
    public string $encryptionKey;
    public string $publicKey;
    public string $privateKey;
    public string $keyPath;

    /**
     * Whether the permissions of key files must be checked (600 or 660), only applies when using keyPath
     */
    public bool $keyPermissionsCheck = true;

    /**
     * Interval when tokens expire, use interval notation
     * https://www.php.net/manual/en/dateinterval.construct.php
     */
    public string|DateInterval $accessTokensExpireIn = 'PT6H';
    public string|DateInterval $authCodesExpireIn = 'PT10M';
    public string|DateInterval $deviceCodesExpireIn = 'PT10M';
    public string|DateInterval $refreshTokensExpireIn = 'P30D';

    /**
     * The grants the authorization server supports, the password and implicit grant are deprecated in OAuth 2.1
     * and therefore disabled by default.
     *
     * @var string[]
     */
    public array $enabledGrants = [
        self::GRANT_AUTHORIZATION_CODE,
        self::GRANT_CLIENT_CREDENTIALS,
        self::GRANT_REFRESH_TOKEN,
    ];

    /**
     * Minimum number of seconds between polls of the token endpoint in the device code grant
     */
    public int $deviceCodeInterval = 5;

    /**
     * The page where users enter the user code of the device code grant, defaults to the verify action of this module
     */
    public string|array|null $deviceVerificationUri = null;

    /**
     * Identifier of the client personal access tokens are issued for, see PersonalAccessTokenIssuer
     */
    public string $personalAccessTokenClient = 'personal-access-tokens';

    /**
     * Callback returning extra parameters for the token response: function(AccessTokenEntityInterface $accessToken): array
     */
    public Closure|null $tokenResponseParams = null;

    /**
     * Whether public (non-confidential) clients must use PKCE in the authorization code grant
     */
    public bool $requireCodeChallengeForPublicClients = true;

    /**
     * Whether refresh tokens are rotated (old one revoked) when used
     */
    public bool $revokeRefreshTokens = true;

    /**
     * Map of 'identifier' => 'description'
     */
    public array $scopes = [];

    /**
     * Attribute of the identity exposed as the subject (`sub` claim, `oauth_user_id` on the resource server) of
     * access tokens instead of the identifier, i.e. 'uuid' to keep integer ids internal. Null exposes the identifier.
     */
    public string|null $subjectAttribute = null;

    /**
     * Column type (Yii abstract type, optionally with length) used for user identifiers in the
     * migrations, i.e. 'integer', 'bigInteger', 'string(36)' or 'char(36)'
     */
    public string $userIdColumnType = 'integer';

    private ServerRequest $_serverRequest;
    private ServerResponse $_serverResponse;
    public string $authorizationServerComponent = 'authorizationServer';
    public string $consoleControllerNamespace = 'JCIT\\oauth2\\commands';
    public string $defaultScope = '';
    public string $identityClass;
    public string $identityIdentifierColumn = 'identifier';
    public string|null $manageClientsRole = null;
    public array $urlManagerRules = [];
    public string $webControllerNamespace = 'JCIT\\oauth2\\controllers';

    public function bootstrap($app)
    {
        if ($app instanceof \yii\console\Application) {
            $this->controllerNamespace = $this->consoleControllerNamespace;
        } elseif ($app instanceof \yii\web\Application) {
            $this->controllerNamespace = $this->webControllerNamespace;

            $app->getUrlManager()
                ->addRules(ArrayHelper::merge(
                    (new GroupUrlRule([
                        'ruleConfig' => [
                            'class' => UrlRule::class,
                            'pluralize' => false,
                            'only' => ['create', 'options']
                        ],
                        'rules' => ArrayHelper::merge([
                            ['controller' => [
                                $this->uniqueId . '/token',
                                $this->uniqueId . '/access-token' => $this->uniqueId . '/token',
                                $this->uniqueId . '/device-authorization',
                            ]],
                        ], $this->urlManagerRules)
                    ]))->rules,
                    [
                        'GET,POST ' . $this->uniqueId . '/authorize' => $this->uniqueId . '/authorize/authorize',
                        'GET,POST ' . $this->uniqueId . '/device' => $this->uniqueId . '/device/verify',
                    ]
                ), false);
        }
    }

    protected function createAuthorizationServer(): AuthorizationServer
    {
        $server = new AuthorizationServer(
            $this->clientRepository,
            $this->accessTokenRepository,
            $this->scopeRepository,
            $this->createPrivateCryptKey(),
            $this->createEncryptionKey(),
            new BearerTokenResponse($this->tokenResponseParams),
        );

        $this->forwardServerEvents($server);

        return $server;
    }

    /**
     * Triggers the events of the League server as class level events on this module, see ServerEvent
     */
    protected function forwardServerEvents(AuthorizationServer $server): void
    {
        foreach (ServerEvent::EVENTS as $name) {
            $server->getEmitter()->subscribeTo(
                $name,
                static fn (RequestEvent $event) => Event::trigger(static::class, $name, new ServerEvent($event))
            );
        }
    }

    public function getDeviceVerificationUri(): string
    {
        return Url::to($this->deviceVerificationUri ?? ['/' . $this->uniqueId . '/device/verify'], true);
    }

    protected function createEncryptionKey(): string|Key
    {
        $key = $this->encryptionKey ?? file_get_contents($this->keyPath . DIRECTORY_SEPARATOR . 'oauth2-encryption.key');
        return Key::loadFromAsciiSafeString(trim($key));
    }

    public function createPrivateCryptKey(): CryptKey
    {
        if (isset($this->privateKey)) {
            return new CryptKey($this->privateKey, null, false);
        }

        return new CryptKey(
            'file://' . $this->keyPath . DIRECTORY_SEPARATOR . 'oauth2-private.key',
            null,
            $this->keyPermissionsCheck
        );
    }

    public function createPublicCryptKey(): CryptKey
    {
        if (isset($this->publicKey)) {
            return new CryptKey($this->publicKey, null, false);
        }

        return new CryptKey(
            'file://' . $this->keyPath . DIRECTORY_SEPARATOR . 'oauth2-public.key',
            null,
            $this->keyPermissionsCheck
        );
    }

    public function getAuthorizationServer(): AuthorizationServer
    {
        return $this->get($this->authorizationServerComponent);
    }

    public function getDb(): Connection
    {
        return $this->db = Instance::ensure($this->db, Connection::class, $this->module);
    }

    public function getServerRequest(): ServerRequest
    {
        if (!isset($this->_serverRequest)) {
            /** @var Request $request */
            $request = $this->module->get('request');
            $this->_serverRequest = (new ServerRequest($request))
                ->withParsedBody($request->bodyParams)
                ->withQueryParams($request->queryParams);
        }

        return $this->_serverRequest;
    }

    public function getServerResponse(): ServerResponse
    {
        if (!isset($this->_serverResponse)) {
            $this->_serverResponse = new ServerResponse();
        }

        return $this->_serverResponse;
    }

    /**
     * Resolves the subject communicated externally for a user identifier, see $subjectAttribute
     */
    public function getSubjectForUserIdentifier(string $userIdentifier): string
    {
        if ($this->subjectAttribute === null) {
            return $userIdentifier;
        }

        $subject = $this->findIdentity([$this->identityIdentifierColumn => $userIdentifier])?->{$this->subjectAttribute};
        if ($subject === null || $subject === '') {
            throw new \RuntimeException('Unable to resolve the subject of user ' . $userIdentifier . '.');
        }

        return (string) $subject;
    }

    /**
     * Finds the identity for a subject as communicated externally (i.e. the `oauth_user_id` request attribute)
     */
    public function findIdentityBySubject(string $subject): ?UserEntityInterface
    {
        return $this->findIdentity([$this->subjectAttribute ?? $this->identityIdentifierColumn => $subject]);
    }

    private function findIdentity(array $condition): ?UserEntityInterface
    {
        /** @var class-string<\yii\db\ActiveRecordInterface> $identityClass */
        $identityClass = $this->identityClass;
        $identity = $identityClass::findOne($condition);

        return $identity instanceof UserEntityInterface ? $identity : null;
    }

    /**
     * @return array<string, string> Map of grant identifier => label
     */
    public static function grantOptions(): array
    {
        return [
            self::GRANT_AUTHORIZATION_CODE => \Yii::t('JCIT.oauth2', 'Authorization code'),
            self::GRANT_CLIENT_CREDENTIALS => \Yii::t('JCIT.oauth2', 'Client credentials'),
            self::GRANT_DEVICE_CODE => \Yii::t('JCIT.oauth2', 'Device code'),
            self::GRANT_IMPLICIT => \Yii::t('JCIT.oauth2', 'Implicit'),
            self::GRANT_PASSWORD => \Yii::t('JCIT.oauth2', 'Password'),
            self::GRANT_REFRESH_TOKEN => \Yii::t('JCIT.oauth2', 'Refresh token'),
        ];
    }

    public function hasGrant(string $grant): bool
    {
        return in_array($grant, $this->enabledGrants, true);
    }

    public function hasScope(string $identifier): bool
    {
        return $identifier === '*' || array_key_exists($identifier, $this->scopes);
    }

    public function init()
    {
        $this->registerTranslations();

        // Not via grantOptions(), that would load the translations on every request the module is bootstrapped
        $unknownGrants = array_diff($this->enabledGrants, self::GRANTS);
        if (!empty($unknownGrants)) {
            throw new InvalidConfigException('Unknown grant(s) enabled: ' . implode(', ', $unknownGrants));
        }

        $this->accessTokenRepository = Instance::ensure($this->accessTokenRepository, AccessTokenRepositoryInterface::class);
        $this->authCodeRepository = Instance::ensure($this->authCodeRepository, AuthCodeRepositoryInterface::class);
        $this->clientRepository = Instance::ensure($this->clientRepository, ClientRepositoryInterface::class);
        $this->scopeRepository = Instance::ensure($this->scopeRepository, ScopeRepositoryInterface::class);
        $this->refreshTokenRepository = Instance::ensure($this->refreshTokenRepository, RefreshTokenRepositoryInterface::class);
        if ($this->hasGrant(self::GRANT_DEVICE_CODE)) {
            $this->deviceCodeRepository = Instance::ensure($this->deviceCodeRepository, DeviceCodeRepositoryInterface::class);
        }
        if ($this->hasGrant(self::GRANT_PASSWORD)) {
            $this->userRepository = Instance::ensure($this->userRepository, UserRepositoryInterface::class);
        }

        if (isset($this->keyPath)) {
            $this->keyPath = \Yii::getAlias(rtrim($this->keyPath, DIRECTORY_SEPARATOR));
        } elseif (!isset($this->encryptionKey, $this->privateKey, $this->publicKey)) {
            throw new InvalidConfigException('Either keyPath or encryptionKey, privateKey and publicKey must be set.');
        }

        /** Test if interval configuration is correct */
        $this->accessTokensExpireIn = $this->ensureInterval($this->accessTokensExpireIn);
        $this->authCodesExpireIn = $this->ensureInterval($this->authCodesExpireIn);
        $this->deviceCodesExpireIn = $this->ensureInterval($this->deviceCodesExpireIn);
        $this->refreshTokensExpireIn = $this->ensureInterval($this->refreshTokensExpireIn);

        if (!is_subclass_of($this->identityClass, UserEntityInterface::class)) {
            throw new InvalidConfigException('Identity class must implement ' . UserEntityInterface::class);
        }

        $this->registerAuthorizationServer();

        parent::init();
    }

    private function ensureInterval(string|DateInterval $interval): DateInterval
    {
        return $interval instanceof DateInterval ? $interval : new DateInterval($interval);
    }

    protected function registerAuthorizationServer(): void
    {
        $this->set($this->authorizationServerComponent, function () {
            $server = $this->createAuthorizationServer();
            $server->setDefaultScope($this->defaultScope);

            if ($this->hasGrant(self::GRANT_AUTHORIZATION_CODE)) {
                $authCodeGrant = new AuthCodeGrant(
                    $this->authCodeRepository,
                    $this->refreshTokenRepository,
                    $this->authCodesExpireIn,
                );
                if (!$this->requireCodeChallengeForPublicClients) {
                    $authCodeGrant->disableRequireCodeChallengeForPublicClients();
                }
                $authCodeGrant->setRefreshTokenTTL($this->refreshTokensExpireIn);
                $server->enableGrantType($authCodeGrant, $this->accessTokensExpireIn);
            }

            if ($this->hasGrant(self::GRANT_REFRESH_TOKEN)) {
                $refreshTokenGrant = new RefreshTokenGrant($this->refreshTokenRepository);
                $refreshTokenGrant->setRefreshTokenTTL($this->refreshTokensExpireIn);
                $refreshTokenGrant->revokeRefreshTokens($this->revokeRefreshTokens);
                $server->enableGrantType($refreshTokenGrant, $this->accessTokensExpireIn);
            }

            if ($this->hasGrant(self::GRANT_PASSWORD)) {
                $passwordGrant = new PasswordGrant(
                    $this->userRepository,
                    $this->refreshTokenRepository
                );
                $passwordGrant->setRefreshTokenTTL($this->refreshTokensExpireIn);
                $server->enableGrantType($passwordGrant, $this->accessTokensExpireIn);
            }

            if ($this->hasGrant(self::GRANT_DEVICE_CODE)) {
                $deviceCodeGrant = new DeviceCodeGrant(
                    $this->deviceCodeRepository,
                    $this->refreshTokenRepository,
                    $this->deviceCodesExpireIn,
                    $this->getDeviceVerificationUri(),
                    $this->deviceCodeInterval,
                );
                $deviceCodeGrant->setIntervalVisibility(true);
                $deviceCodeGrant->setIncludeVerificationUriComplete(true);
                $deviceCodeGrant->setRefreshTokenTTL($this->refreshTokensExpireIn);
                $server->enableGrantType($deviceCodeGrant, $this->accessTokensExpireIn);
            }

            if ($this->hasGrant(self::GRANT_CLIENT_CREDENTIALS)) {
                $server->enableGrantType(new ClientCredentialsGrant(), $this->accessTokensExpireIn);
            }

            if ($this->hasGrant(self::GRANT_IMPLICIT)) {
                $server->enableGrantType(new ImplicitGrant($this->accessTokensExpireIn), $this->accessTokensExpireIn);
            }

            return $server;
        });
    }

    protected function registerTranslations(): void
    {
        $this->module->i18n->translations['JCIT.oauth2'] =
            $this->module->i18n->translations['JCIT.oauth2']
            ?? [
                'class' => PhpMessageSource::class,
                'sourceLanguage' => 'en-US',
                'basePath' => __DIR__ . '/i18n',
            ];
    }
}
