<?php
declare(strict_types=1);

namespace JCIT\oauth2\models\activeRecord;

use JCIT\oauth2\models\ActiveRecord;
use JCIT\oauth2\Module;
use JCIT\oauth2\queries\ClientQuery;
use JCIT\oauth2\queries\DeviceCodeQuery;
use League\OAuth2\Server\Entities\UserEntityInterface;
use yii\db\ActiveQuery;
use yii\validators\BooleanValidator;
use yii\validators\DefaultValueValidator;
use yii\validators\EachValidator;
use yii\validators\ExistValidator;
use yii\validators\NumberValidator;
use yii\validators\RangeValidator;
use yii\validators\RequiredValidator;
use yii\validators\StringValidator;

/**
 * @property int $id
 * @property string $identifier
 * @property string $userCode
 * @property int|string|null $userId Set once the user approved or denied the request
 * @property bool $userApproved
 * @property int $clientId
 * @property array $scopes
 * @property int $interval
 * @property string|null $lastPolledAt
 * @property string|null $expiresAt
 *
 * @property-read Client $client
 * @property-read UserEntityInterface|null $user
 */
class DeviceCode extends ActiveRecord
{
    protected string $clientClass = Client::class;

    public static function tableName(): string
    {
        return '{{%device_code}}';
    }

    /**
     * @return DeviceCodeQuery<static>
     */
    public static function find(): DeviceCodeQuery
    {
        return \Yii::createObject(DeviceCodeQuery::class, [get_called_class()]);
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
            [['!clientId', '!identifier', '!userCode', '!interval'], RequiredValidator::class],
            [['!identifier'], StringValidator::class, 'max' => 100],
            [['!userCode'], StringValidator::class, 'max' => 20],
            [['!interval'], NumberValidator::class, 'integerOnly' => true, 'min' => 1],
            [['!userApproved'], DefaultValueValidator::class, 'value' => false],
            [['!userApproved'], BooleanValidator::class],
            [['!lastPolledAt'], StringValidator::class],
            [['scopes'], DefaultValueValidator::class, 'value' => []],
            [['scopes'], EachValidator::class, 'rule' => [RangeValidator::class, 'range' => array_keys(Module::getInstance()->scopes)]],
            [['!clientId'], ExistValidator::class, 'targetRelation' => 'client'],
            [['!userId'], ExistValidator::class, 'targetRelation' => 'user', 'forceMasterDb' => false],
        ];
    }
}
