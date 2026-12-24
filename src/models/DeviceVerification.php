<?php
declare(strict_types=1);

namespace JCIT\oauth2\models;

use JCIT\oauth2\models\activeRecord\DeviceCode;
use JCIT\oauth2\repositories\DeviceCodeRepository;
use yii\base\Model;
use yii\validators\BooleanValidator;
use yii\validators\RequiredValidator;
use yii\validators\StringValidator;

class DeviceVerification extends Model
{
    public string|null $userCode = null;

    /**
     * Null while the user has only entered the code, the consent form sets it
     */
    public bool|int|string|null $accept = null;

    private DeviceCode|null $deviceCode = null;

    public function __construct(
        protected DeviceCodeRepository $deviceCodeRepository,
        $config = []
    ) {
        parent::__construct($config);
    }

    public function attributeLabels(): array
    {
        return [
            'userCode' => \Yii::t('JCIT.oauth2', 'Code'),
            'client' => \Yii::t('JCIT.oauth2', 'Client to authorize'),
            'scopes' => \Yii::t('JCIT.oauth2', 'Scopes to authorize'),
        ];
    }

    public function getDeviceCode(): ?DeviceCode
    {
        return $this->deviceCode;
    }

    public function rules(): array
    {
        return [
            [['userCode'], RequiredValidator::class],
            [['userCode'], StringValidator::class, 'max' => 20],
            [['userCode'], function () {
                $this->deviceCode = $this->deviceCodeRepository->fetchPendingByUserCode((string) $this->userCode);
                if (!$this->deviceCode) {
                    $this->addError('userCode', \Yii::t('JCIT.oauth2', 'The code is invalid or has expired.'));
                }
            }],
            [['accept'], BooleanValidator::class],
        ];
    }
}
