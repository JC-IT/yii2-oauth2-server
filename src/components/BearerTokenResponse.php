<?php
declare(strict_types=1);

namespace JCIT\oauth2\components;

use Closure;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;

/**
 * Adds the parameters returned by Module::$tokenResponseParams to the token response
 */
class BearerTokenResponse extends \League\OAuth2\Server\ResponseTypes\BearerTokenResponse
{
    public function __construct(
        private readonly Closure|null $extraParams = null
    ) {
    }

    protected function getExtraParams(AccessTokenEntityInterface $accessToken): array
    {
        return $this->extraParams !== null ? ($this->extraParams)($accessToken) : [];
    }
}
