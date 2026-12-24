<?php
declare(strict_types=1);

namespace JCIT\oauth2\repositories;

use JCIT\oauth2\Module;
use JCIT\oauth2\objects\Scope;
use League\OAuth2\Server\RequestTypes\AuthorizationRequestInterface;

class ScopeRepository
{
    public function __construct(
        protected ClientRepository $clientRepository,
    ) {
    }

    public function fetch(Module $module, string $identifier): ?Scope
    {
        if (isset($module->scopes[$identifier])) {
            return new Scope($identifier, $module->scopes[$identifier]);
        }

        return null;
    }

    /**
     * Resolves the scopes a client gets: its default scopes plus the requested ones, limited to the
     * scopes the client is allowed to use
     *
     * @param string[] $requestedScopeIdentifiers
     * @return array<string, Scope> indexed by identifier
     */
    public function resolve(Module $module, string $clientIdentifier, array $requestedScopeIdentifiers): array
    {
        $client = $this->clientRepository->fetchByIdentifier($clientIdentifier);
        if (!$client) {
            return [];
        }

        $expand = static fn (array $identifiers): array => in_array('*', $identifiers, true)
            ? array_keys($module->scopes)
            : $identifiers;

        $allowed = $expand($client->allowedScopes ?? []);
        $result = [];
        foreach (array_merge($expand($client->defaultScopes ?? []), $requestedScopeIdentifiers) as $identifier) {
            if (in_array($identifier, $allowed, true) && ($scope = $this->fetch($module, $identifier))) {
                $result[$identifier] = $scope;
            }
        }

        return $result;
    }

    /**
     * @return array<string, Scope>
     */
    public function resolveForAuthorizationRequest(Module $module, AuthorizationRequestInterface $authorizationRequest): array
    {
        return $this->resolve(
            $module,
            $authorizationRequest->getClient()->getIdentifier(),
            array_map(static fn ($scope) => $scope->getIdentifier(), $authorizationRequest->getScopes())
        );
    }
}
