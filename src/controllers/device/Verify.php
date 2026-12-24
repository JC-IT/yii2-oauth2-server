<?php
declare(strict_types=1);

namespace JCIT\oauth2\controllers\device;

use JCIT\oauth2\exceptions\OAuthHttpException;
use JCIT\oauth2\models\DeviceVerification;
use JCIT\oauth2\Module;
use JCIT\oauth2\repositories\ScopeRepository;
use League\OAuth2\Server\Entities\UserEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use yii\base\Action;
use yii\web\Request;
use yii\web\User;

/**
 * Lets the user enter the code shown on the device (or opens with ?user_code=), shows the client and scopes, and
 * approves or denies the request
 */
class Verify extends Action
{
    public string $formModelClass = DeviceVerification::class;

    public function __construct(
        $id,
        $controller,
        protected ScopeRepository $scopeRepository,
        $config = []
    ) {
        parent::__construct($id, $controller, $config);
    }

    public function run(Request $request, User $user)
    {
        if ($user->isGuest) {
            return $user->loginRequired();
        }

        /** @var Module $module */
        $module = $this->controller->module;

        /** @var DeviceVerification $model */
        $model = \Yii::createObject($this->formModelClass);

        if ($request->isPost) {
            $model->load($request->bodyParams);
        } else {
            $model->userCode = $request->getQueryParam('user_code');
        }

        if ($model->userCode === null || !$model->validate()) {
            return $this->controller->render('verify', ['model' => $model]);
        }

        $deviceCode = $model->getDeviceCode();

        if ($request->isPost && $model->accept !== null && $model->accept !== '') {
            /** @var UserEntityInterface $identity */
            $identity = $user->identity;
            $approved = (bool) $model->accept;

            try {
                $module->getAuthorizationServer()->completeDeviceAuthorizationRequest(
                    $deviceCode->identifier,
                    $identity->getIdentifier(),
                    $approved
                );
            } catch (OAuthServerException $exception) {
                throw new OAuthHttpException($exception);
            }

            return $this->controller->render('completed', ['approved' => $approved, 'model' => $model]);
        }

        return $this->controller->render(
            'authorize',
            [
                'model' => $model,
                'scopes' => $this->scopeRepository->resolve($module, $deviceCode->client->identifier, $deviceCode->scopes ?? []),
            ]
        );
    }
}
