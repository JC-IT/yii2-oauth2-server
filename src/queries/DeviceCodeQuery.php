<?php
declare(strict_types=1);

namespace JCIT\oauth2\queries;

use JCIT\oauth2\traits\ExpirableQueryTrait;
use JCIT\oauth2\traits\QualifyColumnTrait;
use JCIT\oauth2\traits\RevokableQueryTrait;
use JCIT\oauth2\models\activeRecord\DeviceCode;
use yii\db\ActiveQuery;

/**
 * @template T of DeviceCode = DeviceCode
 * @extends ActiveQuery<T>
 */
class DeviceCodeQuery extends ActiveQuery
{
    use ExpirableQueryTrait;
    use QualifyColumnTrait;
    use RevokableQueryTrait;

    /**
     * Codes still waiting for the user to approve or deny them
     */
    public function pending(): static
    {
        return $this->notRevoked()->notExpired()->andWhere([$this->qualify('userId') => null]);
    }
}
