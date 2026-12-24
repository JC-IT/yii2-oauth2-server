<?php
declare(strict_types=1);

namespace JCIT\oauth2\models\activeRecord;

use JCIT\oauth2\models\ActiveRecord;
use JCIT\oauth2\Module;
use JCIT\oauth2\queries\AccessTokenQuery;
use JCIT\oauth2\queries\ClientQuery;
use JCIT\oauth2\queries\RefreshTokenQuery;
use League\OAuth2\Server\Entities\UserEntityInterface;
use yii\db\ActiveQuery;
use yii\validators\DefaultValueValidator;
use yii\validators\EachValidator;
use yii\validators\ExistValidator;
use yii\validators\RangeValidator;
use yii\validators\RequiredValidator;
use yii\validators\StringValidator;

/**
 * @property int $id
 * @property string $identifier
 * @property int|string|null $userId Null for tokens issued via the client credentials grant
 * @property int $clientId
 * @property string|null $name
 * @property array $scopes
 * @property string|null $expiresAt Null for personal access tokens that never expire
 * @property string|null $lastUsedAt Updated when the token is used, at most once per minute
 *
 * @property-read Client $client
 * @property-read RefreshToken[] $refreshTokens
 * @property-read UserEntityInterface|null $user
 */
class AccessToken extends ActiveRecord
{
    protected string $clientClass = Client::class;
    protected string $refreshTokenClass = RefreshToken::class;

    public static function tableName(): string
    {
        return '{{%access_token}}';
    }

    /**
     * @return AccessTokenQuery<static>
     */
    public static function find(): AccessTokenQuery
    {
        return \Yii::createObject(AccessTokenQuery::class, [get_called_class()]);
    }

    public function getClient(): ClientQuery
    {
        return $this->hasOne($this->clientClass, ['id' => 'clientId']);
    }

    public function getRefreshTokens(): RefreshTokenQuery
    {
        return $this->hasMany($this->refreshTokenClass, ['accessTokenId' => 'id']);
    }

    public function getUser(): ActiveQuery
    {
        $module = Module::getInstance();
        return $this->hasOne($module->identityClass, [$module->identityIdentifierColumn => 'userId']);
    }

    public function rules(): array
    {
        return [
            [['!clientId', '!identifier'], RequiredValidator::class],
            [['!identifier'], StringValidator::class, 'max' => 100],
            [['scopes'], DefaultValueValidator::class, 'value' => []],
            [['scopes'], EachValidator::class, 'rule' => [RangeValidator::class, 'range' => array_keys($this->scopeOptions())]],
            [['name'], StringValidator::class],
            [['!clientId'], ExistValidator::class, 'targetRelation' => 'client'],
            [['!userId'], ExistValidator::class, 'targetRelation' => 'user', 'forceMasterDb' => false],
        ];
    }

    public function scopeOptions(): array
    {
        return Module::getInstance()->scopes;
    }
}
