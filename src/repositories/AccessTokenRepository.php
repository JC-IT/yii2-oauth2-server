<?php
declare(strict_types=1);

namespace JCIT\oauth2\repositories;

use JCIT\oauth2\helpers\DateTime;
use JCIT\oauth2\models\activeRecord\AccessToken;
use JCIT\oauth2\models\activeRecord\RefreshToken;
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

    /**
     * Revokes all access tokens of a client and the refresh tokens issued with them
     *
     * @return int Number of revoked access tokens
     */
    public function revokeAllForClient(int $clientId): int
    {
        $now = DateTime::now();
        $accessTokenIds = $this->find()
            ->select('id')
            ->andWhere(['clientId' => $clientId])
            ->notRevoked()
            ->column();

        foreach (array_chunk($accessTokenIds, 1000) as $ids) {
            RefreshToken::updateAll(['revokedAt' => $now], ['accessTokenId' => $ids, 'revokedAt' => null]);
        }

        return $this->accessTokenClass::updateAll(['revokedAt' => $now], ['id' => $accessTokenIds, 'revokedAt' => null]);
    }

    /**
     * Registers that the token was used, writes at most once per minute per token
     */
    public function touch(string $identifier): void
    {
        $now = new \DateTimeImmutable();

        $this->accessTokenClass::updateAll(
            ['lastUsedAt' => DateTime::format($now)],
            [
                'AND',
                ['identifier' => $identifier],
                [
                    'OR',
                    ['lastUsedAt' => null],
                    ['<', 'lastUsedAt', DateTime::format($now->modify('-1 minute'))],
                ],
            ]
        );
    }

    public function revoke(string $identifier): void
    {
        $this->accessTokenClass::updateAll(
            ['revokedAt' => DateTime::now()],
            ['identifier' => $identifier, 'revokedAt' => null]
        );
    }
}
