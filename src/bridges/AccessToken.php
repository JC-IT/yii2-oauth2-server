<?php
declare(strict_types=1);

namespace JCIT\oauth2\bridges;

use JCIT\oauth2\Module;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Entities\Traits\AccessTokenTrait;
use League\OAuth2\Server\Entities\Traits\EntityTrait;
use League\OAuth2\Server\Entities\Traits\TokenEntityTrait;

class AccessToken implements AccessTokenEntityInterface
{
    use AccessTokenTrait;
    use EntityTrait;
    use TokenEntityTrait;

    private string $subjectIdentifier;

    /**
     * @param ScopeEntityInterface[] $scopes
     */
    public function __construct(
        string|null $userIdentifier,
        array $scopes,
        ClientEntityInterface $client
    ) {
        // Client credentials grant tokens do not have a user
        if ($userIdentifier !== null) {
            $this->setUserIdentifier($userIdentifier);
        }

        foreach ($scopes as $scope) {
            $this->addScope($scope);
        }

        $this->setClient($client);
    }

    /**
     * Overrides the trait method used for the `sub` claim so the subject can differ from the stored user identifier
     */
    private function getSubjectIdentifier(): string
    {
        if (!isset($this->subjectIdentifier)) {
            $userIdentifier = $this->getUserIdentifier();
            $this->subjectIdentifier = $userIdentifier === null
                ? $this->getClient()->getIdentifier()
                : Module::getInstance()->getSubjectForUserIdentifier($userIdentifier);
        }

        return $this->subjectIdentifier;
    }
}
