<?php
declare(strict_types=1);

namespace JCIT\oauth2\repositories;

use JCIT\oauth2\helpers\DateTime;
use JCIT\oauth2\models\activeRecord\DeviceCode;
use JCIT\oauth2\queries\DeviceCodeQuery;
use JCIT\oauth2\traits\SaveTokenTrait;

class DeviceCodeRepository
{
    use SaveTokenTrait;

    /** @var class-string<DeviceCode> */
    public string $deviceCodeClass = DeviceCode::class;

    /**
     * Creates the code or updates it when one with the same identifier exists
     */
    public function save(array $attributes): DeviceCode
    {
        $model = $this->fetch($attributes['identifier']) ?? new ($this->deviceCodeClass)();
        $model->setAttributes($attributes, false);
        $this->saveToken($model);
        return $model;
    }

    public function fetch(string $identifier): ?DeviceCode
    {
        return $this->find()->andWhere(['identifier' => $identifier])->one();
    }

    /**
     * Fetches a code waiting for user approval by the code the user entered
     */
    public function fetchPendingByUserCode(string $userCode): ?DeviceCode
    {
        $userCode = strtoupper(preg_replace('/[^a-z]/i', '', $userCode));
        if ($userCode === '') {
            return null;
        }

        return $this->find()->pending()->andWhere(['userCode' => $userCode])->one();
    }

    public function find(): DeviceCodeQuery
    {
        return $this->deviceCodeClass::find();
    }

    public function isRevoked(string $identifier): bool
    {
        $model = $this->fetch($identifier);

        return !$model || $model->isRevoked;
    }

    public function revoke(string $identifier): void
    {
        $this->deviceCodeClass::updateAll(
            ['revokedAt' => DateTime::now()],
            ['identifier' => $identifier, 'revokedAt' => null]
        );
    }
}
