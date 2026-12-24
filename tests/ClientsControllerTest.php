<?php
declare(strict_types=1);

namespace JCIT\oauth2\tests;

use yii\web\ForbiddenHttpException;

class ClientsControllerTest extends TestCase
{
    public function testClientsCanNotBeManagedWithoutConfiguredRole(): void
    {
        $this->assertNull($this->module()->manageClientsRole);
        \Yii::$app->user->setIdentity($this->createUser());

        $this->expectException(ForbiddenHttpException::class);
        $this->module()->runAction('clients/index');
    }
}
