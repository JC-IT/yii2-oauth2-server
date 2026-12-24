<?php
declare(strict_types=1);

namespace JCIT\oauth2\components;

use DateTimeImmutable;
use JCIT\oauth2\bridges\AccessToken as AccessTokenEntity;
use JCIT\oauth2\bridges\Scope;
use JCIT\oauth2\helpers\DateTime;
use JCIT\oauth2\Module;
use JCIT\oauth2\objects\IssuedPersonalAccessToken;
use JCIT\oauth2\repositories\AccessTokenRepository;
use JCIT\oauth2\repositories\ClientRepository;
use League\OAuth2\Server\Entities\UserEntityInterface;
use yii\base\InvalidArgumentException;
use yii\base\InvalidConfigException;

/**
 * Issues personal access tokens: access tokens a user creates for scripts and integrations, acting as that user.
 *
 * They are regular access tokens of the client configured in Module::$personalAccessTokenClient, so they are validated
 * like any other bearer token and can be revoked. Tokens that never expire get a JWT expiry far in the future and are
 * stored without expiry date.
 */
class PersonalAccessTokenIssuer
{
    public const NEVER_EXPIRES = '+100 years';

    public function __construct(
        protected AccessTokenRepository $accessTokenRepository,
        protected ClientRepository $clientRepository,
    ) {
    }

    protected function getModule(): Module
    {
        return Module::getInstance() ?? throw new InvalidConfigException('The OAuth2 module is not loaded.');
    }

    /**
     * @param string[] $scopes
     */
    public function issue(
        UserEntityInterface $user,
        string $name,
        array $scopes,
        ?DateTimeImmutable $expiresAt = null,
    ): IssuedPersonalAccessToken {
        $module = $this->getModule();

        $name = trim($name);
        if ($name === '') {
            throw new InvalidArgumentException('A personal access token needs a name.');
        }

        $scopes = array_values(array_unique($scopes));
        if (empty($scopes)) {
            throw new InvalidArgumentException('A personal access token needs at least one scope.');
        }
        foreach ($scopes as $scope) {
            if (!isset($module->scopes[$scope])) {
                throw new InvalidArgumentException('Unknown scope: ' . $scope);
            }
        }

        if ($expiresAt !== null && $expiresAt <= new DateTimeImmutable()) {
            throw new InvalidArgumentException('The expiry date of a personal access token must be in the future.');
        }

        $client = $this->clientRepository->fetchActiveByIdentifier($module->personalAccessTokenClient);
        $clientEntity = $client ? $module->clientRepository->getClientEntity($client->identifier) : null;
        if (!$client || !$clientEntity) {
            throw new InvalidConfigException('The personal access token client "' . $module->personalAccessTokenClient . '" does not exist or is revoked.');
        }

        $entity = new AccessTokenEntity(
            $user->getIdentifier(),
            array_map(static fn (string $scope) => new Scope($scope), $scopes),
            $clientEntity
        );
        $entity->setIdentifier(bin2hex(random_bytes(40)));
        $entity->setExpiryDateTime($expiresAt ?? (new DateTimeImmutable())->modify(self::NEVER_EXPIRES));
        $entity->setPrivateKey($module->createPrivateCryptKey());

        $accessToken = $this->accessTokenRepository->create([
            'identifier' => $entity->getIdentifier(),
            'name' => $name,
            'userId' => $user->getIdentifier(),
            'clientId' => $client->id,
            'scopes' => $scopes,
            'expiresAt' => $expiresAt ? DateTime::format($expiresAt) : null,
        ]);

        return new IssuedPersonalAccessToken($entity->toString(), $accessToken);
    }
}
