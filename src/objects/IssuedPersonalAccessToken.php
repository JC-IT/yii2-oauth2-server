<?php
declare(strict_types=1);

namespace JCIT\oauth2\objects;

use JCIT\oauth2\models\activeRecord\AccessToken;

/**
 * The token itself is only available right after issuing it, only its identifier is stored
 */
class IssuedPersonalAccessToken
{
    public function __construct(
        #[\SensitiveParameter]
        public readonly string $token,
        public readonly AccessToken $accessToken,
    ) {
    }
}
