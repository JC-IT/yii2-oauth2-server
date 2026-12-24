<?php
declare(strict_types=1);

namespace JCIT\oauth2\tests\_data;

use League\OAuth2\Server\Entities\UserEntityInterface;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

/**
 * @property int|string $id
 * @property string|null $uuid
 * @property string $username
 */
class User extends ActiveRecord implements IdentityInterface, UserEntityInterface
{
    public static function tableName(): string
    {
        return '{{%user}}';
    }

    public static function findIdentity($id)
    {
        return static::findOne(['id' => $id]);
    }

    public static function findIdentityByAccessToken($token, $type = null)
    {
        return null;
    }

    public function getId()
    {
        return $this->id;
    }

    public function getIdentifier(): string
    {
        return (string) $this->id;
    }

    public function getAuthKey()
    {
        return null;
    }

    public function validateAuthKey($authKey)
    {
        return false;
    }
}
