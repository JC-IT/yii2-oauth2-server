<?php
declare(strict_types=1);

namespace JCIT\oauth2\controllers;

use JCIT\oauth2\controllers\device\Verify;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\web\Controller;

/**
 * Verification page of the device code grant where users enter the code shown on their device
 */
class DeviceController extends Controller
{
    public function actions(): array
    {
        return [
            'verify' => Verify::class,
        ];
    }

    public function behaviors(): array
    {
        return ArrayHelper::merge(
            parent::behaviors(),
            [
                'verbs' => [
                    'class' => VerbFilter::class,
                    'actions' => [
                        'verify' => ['GET', 'POST'],
                    ]
                ]
            ]
        );
    }
}
