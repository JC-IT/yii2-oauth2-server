<?php
declare(strict_types=1);

namespace JCIT\oauth2\repositories;

use JCIT\oauth2\helpers\DateTime;
use JCIT\oauth2\models\activeRecord\RefreshToken;
use JCIT\oauth2\queries\RefreshTokenQuery;
use JCIT\oauth2\traits\SaveTokenTrait;

class RefreshTokenRepository
{
    use SaveTokenTrait;

    /** @var class-string<RefreshToken> */
    public string $refreshTokenClass = RefreshToken::class;

    public function create(array $attributes): RefreshToken
    {
        $model = new ($this->refreshTokenClass)($attributes);
        $this->saveToken($model);
        return $model;
    }

    public function fetch(string $identifier): ?RefreshToken
    {
        return $this->find()->andWhere(['identifier' => $identifier])->one();
    }

    public function find(): RefreshTokenQuery
    {
        return $this->refreshTokenClass::find();
    }

    public function isRevoked(string $identifier): bool
    {
        $model = $this->fetch($identifier);

        return !$model || $model->isRevoked;
    }

    public function revoke(string $identifier): void
    {
        $this->refreshTokenClass::updateAll(
            ['revokedAt' => DateTime::now()],
            ['identifier' => $identifier, 'revokedAt' => null]
        );
    }
}
