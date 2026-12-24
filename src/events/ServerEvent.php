<?php
declare(strict_types=1);

namespace JCIT\oauth2\events;

use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\RefreshTokenEntityInterface;
use League\OAuth2\Server\RequestAccessTokenEvent;
use League\OAuth2\Server\RequestEvent;
use League\OAuth2\Server\RequestRefreshTokenEvent;
use Psr\Http\Message\ServerRequestInterface;
use yii\base\Event;

/**
 * Event of the League authorization server, triggered as class level event on the module:
 *
 * Event::on(Module::class, ServerEvent::CLIENT_AUTHENTICATION_FAILED, fn (ServerEvent $event) => ...);
 */
class ServerEvent extends Event
{
    public const CLIENT_AUTHENTICATION_FAILED = RequestEvent::CLIENT_AUTHENTICATION_FAILED;
    public const USER_AUTHENTICATION_FAILED = RequestEvent::USER_AUTHENTICATION_FAILED;
    public const REFRESH_TOKEN_CLIENT_FAILED = RequestEvent::REFRESH_TOKEN_CLIENT_FAILED;
    public const ACCESS_TOKEN_ISSUED = RequestEvent::ACCESS_TOKEN_ISSUED;
    public const REFRESH_TOKEN_ISSUED = RequestEvent::REFRESH_TOKEN_ISSUED;

    public const EVENTS = [
        self::CLIENT_AUTHENTICATION_FAILED,
        self::USER_AUTHENTICATION_FAILED,
        self::REFRESH_TOKEN_CLIENT_FAILED,
        self::ACCESS_TOKEN_ISSUED,
        self::REFRESH_TOKEN_ISSUED,
    ];

    public function __construct(
        private readonly RequestEvent $serverEvent,
        $config = []
    ) {
        parent::__construct($config);
    }

    public function getServerEvent(): RequestEvent
    {
        return $this->serverEvent;
    }

    public function getRequest(): ServerRequestInterface
    {
        return $this->serverEvent->getRequest();
    }

    /**
     * Only for ACCESS_TOKEN_ISSUED
     */
    public function getAccessToken(): ?AccessTokenEntityInterface
    {
        return $this->serverEvent instanceof RequestAccessTokenEvent ? $this->serverEvent->getAccessToken() : null;
    }

    /**
     * Only for REFRESH_TOKEN_ISSUED
     */
    public function getRefreshToken(): ?RefreshTokenEntityInterface
    {
        return $this->serverEvent instanceof RequestRefreshTokenEvent ? $this->serverEvent->getRefreshToken() : null;
    }
}
