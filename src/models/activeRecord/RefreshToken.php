<?php
declare(strict_types=1);

namespace JCIT\oauth2\models\activeRecord;

use JCIT\oauth2\models\ActiveRecord;
use JCIT\oauth2\queries\AccessTokenQuery;
use JCIT\oauth2\queries\RefreshTokenQuery;
use yii\validators\ExistValidator;
use yii\validators\RequiredValidator;
use yii\validators\StringValidator;

/**
 * @property int $id
 * @property string $identifier
 * @property int $accessTokenId
 * @property string|null $expiresAt
 *
 * @property-read AccessToken $accessToken
 */
class RefreshToken extends ActiveRecord
{
    protected string $accessTokenClass = AccessToken::class;

    public static function tableName(): string
    {
        return '{{%refresh_token}}';
    }

    /**
     * @return RefreshTokenQuery<static>
     */
    public static function find(): RefreshTokenQuery
    {
        return \Yii::createObject(RefreshTokenQuery::class, [get_called_class()]);
    }

    public function getAccessToken(): AccessTokenQuery
    {
        return $this->hasOne($this->accessTokenClass, ['id' => 'accessTokenId']);
    }

    public function rules(): array
    {
        return [
            [['!accessTokenId', '!identifier'], RequiredValidator::class],
            [['!identifier'], StringValidator::class, 'max' => 100],
            [['!accessTokenId'], ExistValidator::class, 'targetRelation' => 'accessToken'],
        ];
    }
}
