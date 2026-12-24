<?php
declare(strict_types=1);

namespace JCIT\oauth2\controllers;

use JCIT\oauth2\controllers\clients\Create;
use JCIT\oauth2\controllers\clients\Delete;
use JCIT\oauth2\controllers\clients\Index;
use JCIT\oauth2\controllers\clients\Update;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\web\Controller;

class ClientsController extends Controller
{
    public string|null $accessRole = null;

    public function actions(): array
    {
        return [
            'create' => Create::class,
            'delete' => Delete::class,
            'index' => Index::class,
            'update' => Update::class,
        ];
    }

    public function behaviors(): array
    {
        $result = [
            'verb' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'create' => ['GET', 'POST'],
                    // Yii's ActionColumn sends a POST for delete
                    'delete' => ['POST', 'DELETE'],
                    'index' => ['GET'],
                    'update' => ['GET', 'PUT'],
                ]
            ],
        ];

        // Without a configured role nobody may manage clients here, the pages must never be open by default
        $result['access'] = [
            'class' => AccessControl::class,
            'rules' => $this->accessRole
                ? [
                    [
                        'allow' => true,
                        'actions' => ['create', 'delete', 'index', 'update'],
                        'roles' => [$this->accessRole],
                    ],
                ]
                : [],
        ];

        return ArrayHelper::merge(parent::behaviors(), $result);
    }

    public function init()
    {
        $this->accessRole = $this->accessRole ?? $this->module->manageClientsRole;

        parent::init();
    }
}
