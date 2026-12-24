<?php
declare(strict_types=1);

use JCIT\oauth2\models\DeviceVerification;
use yii\helpers\Html;
use yii\web\View;

/**
 * @var bool $approved
 * @var DeviceVerification $model
 * @var View $this
 */

$this->title = $approved
    ? \Yii::t('JCIT.oauth2', 'Device connected')
    : \Yii::t('JCIT.oauth2', 'Device not connected');

echo Html::tag('h1', Html::encode($this->title));
echo Html::tag('p', $approved
    ? \Yii::t('JCIT.oauth2', 'You can return to your device.')
    : \Yii::t('JCIT.oauth2', 'The request of the device was rejected.'));
