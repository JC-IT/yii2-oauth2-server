<?php
declare(strict_types=1);

use JCIT\oauth2\models\DeviceVerification;
use yii\helpers\Html;
use yii\web\View;
use yii\widgets\ActiveForm;

/**
 * @var DeviceVerification $model
 * @var View $this
 */

$this->title = \Yii::t('JCIT.oauth2', 'Connect a device');

echo Html::tag('h1', Html::encode($this->title));
echo Html::tag('p', \Yii::t('JCIT.oauth2', 'Enter the code shown on your device.'));

$form = ActiveForm::begin([
    'method' => 'post',
]);

echo $form->field($model, 'userCode')->textInput(['autocomplete' => 'off', 'autofocus' => true]);

echo Html::beginTag('div', ['class' => ['text-right']]);
echo Html::submitButton(\Yii::t('JCIT.oauth2', 'Continue'), ['class' => ['btn', 'btn-primary']]);
echo Html::endTag('div');

ActiveForm::end();
