<?php
declare(strict_types=1);

namespace JCIT\oauth2\repositories;

use JCIT\oauth2\helpers\DateTime;
use JCIT\oauth2\models\activeRecord\AuthCode;
use JCIT\oauth2\queries\AuthCodeQuery;
use JCIT\oauth2\traits\SaveTokenTrait;

class AuthCodeRepository
{
    use SaveTokenTrait;

    /** @var class-string<AuthCode> */
    public string $authCodeClass = AuthCode::class;

    public function create(array $attributes): AuthCode
    {
        $model = new ($this->authCodeClass)($attributes);
        $this->saveToken($model);
        return $model;
    }

    public function fetch(string $identifier): ?AuthCode
    {
        return $this->find()->andWhere(['identifier' => $identifier])->one();
    }

    public function find(): AuthCodeQuery
    {
        return $this->authCodeClass::find();
    }

    public function isRevoked(string $identifier): bool
    {
        $model = $this->fetch($identifier);

        return !$model || $model->isRevoked;
    }

    public function revoke(string $identifier): void
    {
        $this->authCodeClass::updateAll(
            ['revokedAt' => DateTime::now()],
            ['identifier' => $identifier, 'revokedAt' => null]
        );
    }
}
