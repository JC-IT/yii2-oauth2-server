<?php
declare(strict_types=1);

namespace JCIT\oauth2\controllers\deviceAuthorization;

use JCIT\oauth2\exceptions\OAuthHttpException;
use JCIT\oauth2\Module;
use League\OAuth2\Server\Exception\OAuthServerException;
use yii\base\Action;
use yii\helpers\Json;
use yii\web\HttpException;
use yii\web\ServerErrorHttpException;

class Create extends Action
{
    public function run()
    {
        /** @var Module $module */
        $module = $this->controller->module;

        try {
            $response = $module->getAuthorizationServer()
                ->respondToDeviceAuthorizationRequest(
                    $module->getServerRequest(),
                    $module->getServerResponse()
                );

            return Json::decode($response->getBody()->__toString());
        } catch (OAuthServerException $exception) {
            throw new OAuthHttpException($exception);
        } catch (HttpException $exception) {
            throw $exception;
        } catch (\Exception $exception) {
            throw new ServerErrorHttpException(
                'Unable to respond to device authorization request.',
                0,
                YII_DEBUG ? $exception : null
            );
        }
    }
}
