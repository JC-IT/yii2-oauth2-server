<?php
declare(strict_types=1);

namespace JCIT\oauth2\repositories;

use JCIT\oauth2\helpers\DateTime;
use JCIT\oauth2\models\activeRecord\AccessToken;
use JCIT\oauth2\queries\AccessTokenQuery;
use JCIT\oauth2\traits\SaveTokenTrait;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\UserEntityInterface;

class AccessTokenRepository
{
    use SaveTokenTrait;

    /** @var class-string<AccessToken> */
    public string $accessTokenClass = AccessToken::class;

    public function __construct(
        protected ClientRepository $clientRepository
    ) {
    }

    public function create(array $attributes): AccessToken
    {
        $model = new ($this->accessTokenClass)($attributes);
        $this->saveToken($model);
        return $model;
    }

    public function fetch(string $identifier): ?AccessToken
    {
        return $this->find()->andWhere(['identifier' => $identifier])->one();
    }

    public function fetchValidForUser(UserEntityInterface $user, ClientEntityInterface $client): ?AccessToken
    {
        $clientModel = $this->clientRepository->fetchByIdentifier($client->getIdentifier());
        if (!$clientModel) {
            return null;
        }

        return $this->find()
            ->andWhere([
                'userId' => $user->getIdentifier(),
                'clientId' => $clientModel->id,
            ])
            ->notRevoked()
            ->notExpired()
            ->orderBy(['expiresAt' => SORT_DESC])
            ->one();
    }

    public function find(): AccessTokenQuery
    {
        return $this->accessTokenClass::find();
    }

    public function isRevoked(string $identifier): bool
    {
        $model = $this->fetch($identifier);

        return !$model || $model->isRevoked;
    }

    public function revoke(string $identifier): void
    {
        $this->accessTokenClass::updateAll(
            ['revokedAt' => DateTime::now()],
            ['identifier' => $identifier, 'revokedAt' => null]
        );
    }
}
