<?php
declare(strict_types=1);

namespace JCIT\oauth2\models\activeRecord;

use JCIT\oauth2\models\ActiveRecord;
use JCIT\oauth2\Module;
use JCIT\oauth2\queries\AuthCodeQuery;
use JCIT\oauth2\queries\ClientQuery;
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
 * @property int|string $userId
 * @property int $clientId
 * @property array $scopes
 * @property string|null $expiresAt
 *
 * @property-read Client $client
 * @property-read UserEntityInterface $user
 */
class AuthCode extends ActiveRecord
{
    protected string $clientClass = Client::class;

    public static function tableName(): string
    {
        return '{{%auth_code}}';
    }

    /**
     * @return AuthCodeQuery<static>
     */
    public static function find(): AuthCodeQuery
    {
        return \Yii::createObject(AuthCodeQuery::class, [get_called_class()]);
    }

    public function getClient(): ClientQuery
    {
        return $this->hasOne($this->clientClass, ['id' => 'clientId']);
    }

    public function getUser(): ActiveQuery
    {
        $module = Module::getInstance();
        return $this->hasOne($module->identityClass, [$module->identityIdentifierColumn => 'userId']);
    }

    public function rules(): array
    {
        return [
            [['!clientId', '!identifier', '!userId'], RequiredValidator::class],
            [['!identifier'], StringValidator::class, 'max' => 100],
            [['scopes'], DefaultValueValidator::class, 'value' => []],
            [['scopes'], EachValidator::class, 'rule' => [RangeValidator::class, 'range' => array_keys($this->scopeOptions())]],
            [['!clientId'], ExistValidator::class, 'targetRelation' => 'client'],
            [['!userId'], ExistValidator::class, 'targetRelation' => 'user', 'forceMasterDb' => false],
        ];
    }

    public function scopeOptions(): array
    {
        return Module::getInstance()->scopes;
    }
}
