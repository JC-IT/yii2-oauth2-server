<?php
declare(strict_types=1);

namespace JCIT\oauth2\controllers\authorize;

use JCIT\oauth2\exceptions\OAuthHttpException;
use JCIT\oauth2\Module;
use JCIT\oauth2\repositories\AccessTokenRepository;
use JCIT\oauth2\repositories\ScopeRepository;
use JCIT\oauth2\traits\PopulatePsrResponseTrait;
use League\OAuth2\Server\Entities\UserEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\RequestTypes\AuthorizationRequestInterface;
use yii\base\Action;
use yii\web\BadRequestHttpException;
use yii\web\HttpException;
use yii\web\Request;
use yii\web\Response;
use yii\web\ServerErrorHttpException;
use yii\web\Session;
use yii\web\User;

class Authorize extends Action
{
    use PopulatePsrResponseTrait;

    public const SESSION_AUTH_REQUEST = 'oauth2AuthRequest';

    public string $viewFile = 'authorize';
    public string $formModelClass = \JCIT\oauth2\models\Authorize::class;

    public function __construct(
        $id,
        $controller,
        protected AccessTokenRepository $accessTokenRepository,
        protected ScopeRepository $scopeRepository,
        $config = []
    ) {
        parent::__construct($id, $controller, $config);
    }

    protected function approveRequest(
        Module $module,
        AuthorizationRequestInterface $authorizationRequest,
        UserEntityInterface $userEntity,
        Response $response
    ): Response {
        $authorizationRequest->setUser($userEntity);
        $authorizationRequest->setAuthorizationApproved(true);

        $this->convertResponse(
            $module->getAuthorizationServer()->completeAuthorizationRequest($authorizationRequest, $module->getServerResponse()),
            $response
        );

        return $response;
    }

    /**
     * Lets the League server build the access_denied redirect so the redirect uri, state and
     * fragment/query handling follow the specification
     */
    protected function denyRequest(
        Module $module,
        AuthorizationRequestInterface $authorizationRequest,
        UserEntityInterface $userEntity,
        Response $response
    ): Response {
        $authorizationRequest->setUser($userEntity);
        $authorizationRequest->setAuthorizationApproved(false);

        try {
            $psrResponse = $module->getAuthorizationServer()->completeAuthorizationRequest($authorizationRequest, $module->getServerResponse());
        } catch (OAuthServerException $exception) {
            $psrResponse = $exception->generateHttpResponse(
                $module->getServerResponse(),
                $authorizationRequest->getGrantTypeId() === Module::GRANT_IMPLICIT
            );
        }

        $this->convertResponse($psrResponse, $response);

        return $response;
    }

    public function run(
        Request $request,
        Response $response,
        Session $session,
        User $user,
    ) {
        /** @var Module $module */
        $module = $this->controller->module;

        try {
            if ($user->isGuest) {
                // Validate before redirecting to login so invalid requests fail immediately
                if (!$request->isPost) {
                    $module->getAuthorizationServer()->validateAuthorizationRequest($module->getServerRequest());
                }
                return $user->loginRequired();
            }

            /** @var UserEntityInterface $identity */
            $identity = $user->identity;

            if ($request->isPost) {
                // The consent form posts back, the request that was consented to is in the session
                $authRequest = $session->get(self::SESSION_AUTH_REQUEST);
                if (!$authRequest instanceof AuthorizationRequestInterface) {
                    throw new BadRequestHttpException('No authorization request in progress.');
                }

                /** @var \JCIT\oauth2\models\Authorize $model */
                $model = new ($this->formModelClass)($authRequest, $identity);
                if ($model->load($request->bodyParams) && $model->validate()) {
                    $session->remove(self::SESSION_AUTH_REQUEST);

                    return $model->accept
                        ? $this->approveRequest($module, $authRequest, $identity, $response)
                        : $this->denyRequest($module, $authRequest, $identity, $response);
                }
            } else {
                // Always start from the current query, a request left in the session must never take precedence
                $session->remove(self::SESSION_AUTH_REQUEST);
                $authRequest = $module->getAuthorizationServer()->validateAuthorizationRequest($module->getServerRequest());

                /** @var \JCIT\oauth2\models\Authorize $model */
                $model = new ($this->formModelClass)($authRequest, $identity);
            }

            $scopesToApprove = $this->scopeRepository->resolveForAuthorizationRequest($module, $authRequest);

            $accessToken = $this->accessTokenRepository->fetchValidForUser($identity, $authRequest->getClient());
            if ($accessToken) {
                $scopesToApprove = array_filter(
                    $scopesToApprove,
                    static fn ($scope) => !in_array($scope->getIdentifier(), $accessToken->scopes, true)
                );
            }

            if (empty($scopesToApprove)) {
                $session->remove(self::SESSION_AUTH_REQUEST);
                return $this->approveRequest($module, $authRequest, $identity, $response);
            }

            $session->set(self::SESSION_AUTH_REQUEST, $authRequest);

            return $this->controller->render(
                $this->viewFile,
                [
                    'model' => $model,
                    'scopes' => $scopesToApprove,
                ]
            );
        } catch (OAuthServerException $exception) {
            throw new OAuthHttpException($exception);
        } catch (HttpException $exception) {
            throw $exception;
        } catch (\Exception $exception) {
            throw new ServerErrorHttpException(
                'Unable to respond to authorization request.',
                0,
                YII_DEBUG ? $exception : null
            );
        }
    }
}
