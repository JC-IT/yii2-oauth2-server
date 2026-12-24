<?php
declare(strict_types=1);

namespace JCIT\oauth2\components\authMethods;

use JCIT\oauth2\components\ServerRequest;
use JCIT\oauth2\exceptions\OAuthHttpException;
use JCIT\oauth2\Module;
use JCIT\oauth2\repositories\AccessTokenRepository;
use League\OAuth2\Server\AuthorizationValidators\AuthorizationValidatorInterface;
use League\OAuth2\Server\CryptKey;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Repositories\AccessTokenRepositoryInterface;
use League\OAuth2\Server\ResourceServer;
use yii\web\HttpException;
use yii\web\IdentityInterface;
use yii\web\Request;
use yii\web\Response;
use yii\web\User;

/**
 * Validates the token and logs in via User::loginByAccessToken() with the access token identifier
 * (the `oauth_access_token_id` attribute), the type passed is the class name of the auth method.
 * Use the `oauth_user_id`, `oauth_client_id` and `oauth_scopes` attributes by overriding validate().
 */
abstract class AuthMethod extends \yii\filters\auth\AuthMethod
{
    public function authenticate($user, $request, $response)
    {
        if (!$this->tokenTypeExists($request)) {
            return null;
        }

        $accessTokenRepository = $this->getAccessTokenRepository();

        return $this->validate(
            new ResourceServer(
                $accessTokenRepository,
                $this->getPublicKey(),
                $this->getAuthorizationValidator()
            ),
            new ServerRequest($request),
            $response,
            $user
        );
    }

    abstract protected function getAccessTokenRepository(): AccessTokenRepositoryInterface;
    abstract protected function getAuthorizationValidator(): AuthorizationValidatorInterface;
    abstract protected function getTokenType(): string;

    protected function getPublicKey(): CryptKey
    {
        return Module::getInstance()->createPublicCryptKey();
    }

    public function handleFailure($response)
    {
        throw new OAuthHttpException(OAuthServerException::accessDenied());
    }

    protected function tokenTypeExists(Request $request): bool
    {
        $authHeader = $request->getHeaders()->get('Authorization');

        return $authHeader !== null
            && preg_match('/^' . preg_quote($this->getTokenType(), '/') . '\s+\S+/i', $authHeader) === 1;
    }

    /**
     * Registers the use of the token, shown as last used for i.e. personal access tokens
     */
    protected function touchAccessToken(string $identifier): void
    {
        \Yii::createObject(AccessTokenRepository::class)->touch($identifier);
    }

    protected function validate(
        ResourceServer $resourceServer,
        ServerRequest $serverRequest,
        Response $response,
        User $user
    ): ?IdentityInterface {
        try {
            $serverRequest = $resourceServer->validateAuthenticatedRequest($serverRequest);

            $identity = $user->loginByAccessToken(
                $serverRequest->getAttribute('oauth_access_token_id'),
                static::class
            );

            if ($identity === null) {
                $this->handleFailure($response);
            }

            $this->touchAccessToken((string) $serverRequest->getAttribute('oauth_access_token_id'));

            return $identity;
        } catch (OAuthServerException $e) {
            throw new OAuthHttpException($e);
        } catch (HttpException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new HttpException(500, 'Unable to validate the request.', 0, YII_DEBUG ? $e : null);
        }
    }
}
