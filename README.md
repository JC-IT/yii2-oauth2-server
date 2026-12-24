# OAuth2 Server module for Yii2

[![CI](https://github.com/JC-IT/yii2-oauth2-server/actions/workflows/ci.yml/badge.svg)](https://github.com/JC-IT/yii2-oauth2-server/actions/workflows/ci.yml)

This extension provides a [The PHP League: OAuth 2.0 Server](https://oauth2.thephpleague.com/) module for the Yii2 Framework.

## Installation

```bash
composer require jc-it/yii2-oauth2-server
```

## Configuration

Register the module and bootstrap it (the bootstrap registers the URL rules):

```php
'bootstrap' => ['oauth'],
'modules' => [
    'oauth' => [
        'class' => \JCIT\oauth2\Module::class,
        // Database connection (component id, config array or Connection) used for the OAuth tables
        'db' => 'db',

        // Either keyPath (containing oauth2-private.key, oauth2-public.key and oauth2-encryption.key)...
        'keyPath' => '@app/runtime/oauth2',
        // ...or the keys themselves
        // 'privateKey' => '-----BEGIN PRIVATE KEY-----...',
        // 'publicKey' => '-----BEGIN PUBLIC KEY-----...',
        // 'encryptionKey' => 'def000...',

        // Must implement League\OAuth2\Server\Entities\UserEntityInterface
        'identityClass' => \app\models\User::class,
        // Column of the identity class the userId of tokens refers to
        'identityIdentifierColumn' => 'id',
        // Column type of userId, set before running the migrations, i.e. 'integer', 'bigInteger', 'char(36)'
        'userIdColumnType' => 'integer',

        // Map of identifier => description
        'scopes' => [
            'profile' => 'Read your profile',
        ],

        // Defaults shown
        'enabledGrants' => ['authorization_code', 'client_credentials', 'refresh_token'],
        'accessTokensExpireIn' => 'PT6H',
        'authCodesExpireIn' => 'PT10M',
        'refreshTokensExpireIn' => 'P30D',
        'deviceCodesExpireIn' => 'PT10M',
        'deviceCodeInterval' => 5,
        'requireCodeChallengeForPublicClients' => true,
        'revokeRefreshTokens' => true,

        // RBAC role required to manage clients via /oauth/clients
        'manageClientsRole' => 'admin',
    ],
],
```

The password grant (`'password'`) and implicit grant (`'implicit'`) are deprecated in OAuth 2.1 and therefore not enabled
by default. The device code grant (`Module::GRANT_DEVICE_CODE`) is opt-in as well, see below. When enabling the password
grant, a `League\OAuth2\Server\Repositories\UserRepositoryInterface`
implementation must be configured via the `userRepository` property or the DI container.

Clients can only use the grants selected for them (and enabled in the module), refresh tokens are only issued to clients
that have the refresh token grant.

The default views use plain Yii widgets without styling, override them via a theme or `viewPath`.

### Endpoints

| Endpoint | Purpose |
|---|---|
| `GET,POST oauth/authorize` | Authorization (consent) page of the authorization code and implicit grant |
| `POST oauth/token` (or `oauth/access-token`) | Token endpoint |
| `POST oauth/device-authorization` | Device authorization endpoint of the device code grant |
| `GET,POST oauth/device` | Page where users enter the code shown on their device |
| `oauth/clients` | Client management, requires `manageClientsRole` (denied to everyone when not set) |

### Device code grant

The device code grant ([RFC 8628](https://datatracker.ietf.org/doc/html/rfc8628)) lets devices without (convenient)
input, like TVs and CLIs, log in: the device requests a code at `oauth/device-authorization`, shows the user code and
verification uri, and polls the token endpoint while the user enters the code at `oauth/device` and approves.

```php
'enabledGrants' => [..., \JCIT\oauth2\Module::GRANT_DEVICE_CODE],
// Optional, defaults to the oauth/device page of the module
'deviceVerificationUri' => 'https://example.com/oauth/device',
```

### Personal access tokens

Users can get tokens for scripts and integrations without an OAuth flow: personal access tokens act as the user, are
limited by their scopes and can be revoked. They are access tokens of the client configured in
`personalAccessTokenClient` (default `personal-access-tokens`), so they are validated like any other bearer token.
Create that client without grants, so nobody can request tokens for it at the token endpoint.

```php
$issued = \Yii::createObject(\JCIT\oauth2\components\PersonalAccessTokenIssuer::class)->issue(
    $user,              // UserEntityInterface
    'Website sync',     // name
    ['events.read'],    // scopes
    new DateTimeImmutable('+90 days'), // or null to never expire
);
$issued->token;         // show once, only its identifier is stored
$issued->accessToken;   // the stored access token
```

The bearer auth method stores when a token was last used (`AccessToken::$lastUsedAt`, at most once per minute).
`AccessTokenRepository::revokeAllForClient()` revokes all tokens of a client, including their refresh tokens.

### Token response

Extra parameters can be added to the token response:

```php
'tokenResponseParams' => fn (\League\OAuth2\Server\Entities\AccessTokenEntityInterface $accessToken) => [
    'user_id' => \JCIT\oauth2\Module::getInstance()->getSubjectForUserIdentifier($accessToken->getUserIdentifier()),
],
```

### User identifiers

The user identifier stored with tokens is whatever `UserEntityInterface::getIdentifier()` of the identity returns. Tokens
are linked back to the identity via `identityIdentifierColumn`, so these two must refer to the same value. Configure
`userIdColumnType` before running the migrations so the `userId` columns can hold it.

The only place the user is communicated externally is the subject of the access token (the JWT `sub` claim, available
as the `oauth_user_id` request attribute on the resource server). Auth codes and refresh tokens are encrypted.

To store the integer id but communicate a uuid, configure the attribute to expose:

```php
'identityIdentifierColumn' => 'id',
'subjectAttribute' => 'uuid',
```

This costs one identity lookup per issued access token. Use `Module::findIdentityBySubject()` to resolve a subject back
to the identity. Tokens issued via the client credentials grant have the client identifier as subject.

Alternatively, store the uuid itself (no lookup, but the `userId` columns hold uuids):

```php
// Identity class
public function getIdentifier(): string
{
    return $this->uuid;
}

// Module configuration
'identityIdentifierColumn' => 'uuid',
'userIdColumnType' => 'string(36)',
```

Note that `AccessToken::$userId` then contains the uuid, use the `user` relation to get to the identity.

### Migrations

Add the migration namespace to the console application:

```php
'controllerMap' => [
    'migrate' => [
        'class' => \yii\console\controllers\MigrateController::class,
        'migrationNamespaces' => ['JCIT\oauth2\migrations'],
    ],
],
```

### Console commands

- `yii oauth/keys/generate [--force]` generates the key pair and encryption key in `keyPath` (with `0600` permissions).
- `yii oauth/tokens/purge [--retention=P7D]` deletes auth codes, device codes and tokens that expired or were revoked longer than the
  retention period ago. Run it periodically, i.e. daily via cron.

### Protecting an API

Use the auth method in the controllers of your API:

```php
public function behaviors(): array
{
    $behaviors = parent::behaviors();
    $behaviors['authenticator']['authMethods'] = [\JCIT\oauth2\components\authMethods\HttpBearerAuth::class];
    return $behaviors;
}
```

By default it validates the token and calls `User::loginByAccessToken()` with the access token identifier and the
class name of the auth method as type, so `findIdentityByAccessToken()` of your identity class must resolve it (i.e. via
`JCIT\oauth2\repositories\AccessTokenRepository::fetch()`). Override `validate()` to use the `oauth_user_id`,
`oauth_client_id` or `oauth_scopes` request attributes instead.

### Events

The events of the League authorization server are triggered as class level events on the module, i.e. to log or rate
limit failed logins:

```php
use JCIT\oauth2\events\ServerEvent;

\yii\base\Event::on(\JCIT\oauth2\Module::class, ServerEvent::USER_AUTHENTICATION_FAILED, function (ServerEvent $event) {
    $request = $event->getRequest();
});
```

Available: `CLIENT_AUTHENTICATION_FAILED`, `USER_AUTHENTICATION_FAILED`, `REFRESH_TOKEN_CLIENT_FAILED`,
`ACCESS_TOKEN_ISSUED` (`$event->getAccessToken()`) and `REFRESH_TOKEN_ISSUED` (`$event->getRefreshToken()`).

`AuthCodeCreated::EVENT` is triggered when an authorization code is issued.

### Translations

Messages use the category `JCIT.oauth2` and are translated to Dutch in `src/i18n`. Configure the category in the `i18n`
component of the application to use another message source, i.e. to manage the translations in a database:

```php
'i18n' => [
    'translations' => [
        'JCIT.oauth2' => [
            'class' => \yii\i18n\DbMessageSource::class,
            'sourceLanguage' => 'en-US',
        ],
    ],
],
```

## Tests

The tests are integration tests against MySQL:

```bash
docker run -d --rm -p 127.0.0.1:33061:3306 -e MYSQL_ROOT_PASSWORD=test -e MYSQL_DATABASE=oauth2_test mysql:8.0
composer test
```

The connection can be changed via the `OAUTH2_TEST_DSN`, `OAUTH2_TEST_USERNAME` and `OAUTH2_TEST_PASSWORD` environment
variables.

## Contributing

Commit messages follow [Conventional Commits](https://www.conventionalcommits.org), i.e. `feat: add device code grant`
or `fix!: ...` for breaking changes. They are checked by [commitlint](https://commitlint.js.org) in the `commit-msg`
hook (installed by `composer install`) and in CI. Run `npm install` once to install commitlint for the hook (Node.js 18+).

GitHub Actions checks the commit messages, runs the linter (`composer lint`) and the tests on PHP 8.3, 8.4 and 8.5
against MySQL 8 for every push to `master` and `*.x` branches and for pull requests, including a run with the lowest
allowed dependency versions.

## Credits
- [Joey Claessen](https://github.com/joester89)
