<?php
declare(strict_types=1);

namespace JCIT\oauth2\bridges;

use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\Traits\ClientTrait;
use League\OAuth2\Server\Entities\Traits\EntityTrait;

class Client implements ClientEntityInterface
{
    use ClientTrait;
    use EntityTrait;

    /**
     * @param string[] $redirectUri
     * @param string[] $grantTypes Grants the client may use (and the module has enabled)
     */
    public function __construct(
        string $identifier,
        string $name,
        array $redirectUri,
        bool $isConfidential = false,
        private readonly array $grantTypes = [],
    ) {
        $this->identifier = $identifier;
        $this->name = $name;
        $this->redirectUri = $redirectUri;
        $this->isConfidential = $isConfidential;
    }

    /**
     * Used by the League server to check the grant of a request and whether refresh tokens are issued
     */
    public function supportsGrantType(string $grantType): bool
    {
        return in_array($grantType, $this->grantTypes, true);
    }
}
