<?php
declare(strict_types=1);

namespace JCIT\oauth2\bridges;

use JCIT\oauth2\Module;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Repositories\ScopeRepositoryInterface;

class ScopeRepository implements ScopeRepositoryInterface
{
    public function __construct(
        protected \JCIT\oauth2\repositories\ScopeRepository $scopeRepository,
    ) {
    }

    protected function getModule(): Module
    {
        return Module::getInstance();
    }

    public function getScopeEntityByIdentifier(string $identifier): ?ScopeEntityInterface
    {
        $scope = $this->scopeRepository->fetch($this->getModule(), $identifier);

        return $scope ? new Scope($scope->getIdentifier()) : null;
    }

    /**
     * @param ScopeEntityInterface[] $scopes
     * @return Scope[]
     */
    public function finalizeScopes(
        array $scopes,
        string $grantType,
        ClientEntityInterface $clientEntity,
        string|null $userIdentifier = null,
        ?string $authCodeId = null
    ): array {
        $resolved = $this->scopeRepository->resolve(
            $this->getModule(),
            $clientEntity->getIdentifier(),
            array_map(static fn (ScopeEntityInterface $scope) => $scope->getIdentifier(), $scopes)
        );

        return array_values(array_map(static fn ($scope) => new Scope($scope->getIdentifier()), $resolved));
    }
}
