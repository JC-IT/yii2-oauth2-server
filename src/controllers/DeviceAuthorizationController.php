<?php
declare(strict_types=1);

namespace JCIT\oauth2\controllers;

use JCIT\oauth2\controllers\deviceAuthorization\Create;
use yii\filters\Cors;
use yii\rest\Controller;
use yii\rest\OptionsAction;

/**
 * Device authorization endpoint of the device code grant (RFC 8628)
 */
class DeviceAuthorizationController extends Controller
{
    public function actions(): array
    {
        return [
            'create' => Create::class,
            'options' => OptionsAction::class,
        ];
    }

    public function behaviors(): array
    {
        $result = parent::behaviors();

        $result['cors'] = [
            'class' => Cors::class,
        ];

        $result['authenticator']['optional'] = [
            'create',
            'options'
        ];

        return $result;
    }
}
