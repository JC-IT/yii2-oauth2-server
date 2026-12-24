<?php
declare(strict_types=1);

use JCIT\oauth2\models\DeviceVerification;
use JCIT\oauth2\objects\Scope;
use yii\helpers\Html;
use yii\web\View;
use yii\widgets\ActiveForm;

/**
 * @var DeviceVerification $model
 * @var Scope[] $scopes
 * @var View $this
 */

$client = $model->getDeviceCode()->client;
$this->title = \Yii::t('JCIT.oauth2', 'Authorize {client}', ['client' => $client->name]);

echo Html::tag('h1', Html::encode($this->title));

$form = ActiveForm::begin([
    'method' => 'post',
]);

echo Html::activeHiddenInput($model, 'userCode');
echo Html::tag('p', Html::encode($model->getAttributeLabel('client')) . ': ' . Html::tag('strong', Html::encode($client->name)));
echo Html::tag('p', Html::encode($model->getAttributeLabel('scopes')) . ':');
echo Html::ul(array_map(static fn (Scope $scope) => $scope->getDescription(), $scopes));

echo Html::beginTag('div', ['class' => ['text-right']]);
echo Html::submitButton(\Yii::t('JCIT.oauth2', 'Reject'), ['name' => Html::getInputName($model, 'accept'), 'value' => 0, 'class' => ['btn', 'btn-secondary']]);
echo ' ';
echo Html::submitButton(\Yii::t('JCIT.oauth2', 'Authorize'), ['name' => Html::getInputName($model, 'accept'), 'value' => 1, 'class' => ['btn', 'btn-primary']]);
echo Html::endTag('div');

ActiveForm::end();
