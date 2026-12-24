<?php
declare(strict_types=1);

namespace JCIT\oauth2\models;

use JCIT\oauth2\helpers\DateTime;
use JCIT\oauth2\Module;
use yii\behaviors\TimestampBehavior;
use yii\helpers\ArrayHelper;

/**
 * @property string|null $createdAt
 * @property string|null $updatedAt
 * @property string|null $revokedAt
 *
 * @property-read bool $isRevoked
 */
abstract class ActiveRecord extends \yii\db\ActiveRecord
{
    public function behaviors(): array
    {
        return ArrayHelper::merge(
            parent::behaviors(),
            [
                TimestampBehavior::class => [
                    'class' => TimestampBehavior::class,
                    'createdAtAttribute' => 'createdAt',
                    'updatedAtAttribute' => 'updatedAt',
                    'value' => static fn () => DateTime::now(),
                ]
            ]
        );
    }

    public static function getDb()
    {
        return Module::getInstance()->getDb();
    }

    public function getIsRevoked(): bool
    {
        return !is_null($this->revokedAt);
    }
}
