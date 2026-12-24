<?php
declare(strict_types=1);

namespace JCIT\oauth2\bridges;

use JCIT\oauth2\exceptions\FailedSaveException;
use JCIT\oauth2\helpers\DateTime;
use JCIT\oauth2\traits\FormatScopesForStorageTrait;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Repositories\AccessTokenRepositoryInterface;

class AccessTokenRepository implements AccessTokenRepositoryInterface
{
    use FormatScopesForStorageTrait;

    public function __construct(
        protected \JCIT\oauth2\repositories\AccessTokenRepository $accessTokenRepository,
        protected \JCIT\oauth2\repositories\ClientRepository $clientRepository
    ) {
    }

    public function getNewToken(
        ClientEntityInterface $clientEntity,
        array $scopes,
        string|null $userIdentifier = null
    ): AccessToken {
        return new AccessToken($userIdentifier, $scopes, $clientEntity);
    }

    public function isAccessTokenRevoked(string $tokenId): bool
    {
        return $this->accessTokenRepository->isRevoked($tokenId);
    }

    public function persistNewAccessToken(AccessTokenEntityInterface $accessTokenEntity): void
    {
        $client = $this->clientRepository->fetchByIdentifier($accessTokenEntity->getClient()->getIdentifier())
            ?? throw new FailedSaveException(['clientId' => ['Client not found.']]);

        $this->accessTokenRepository->create([
            'identifier' => $accessTokenEntity->getIdentifier(),
            'userId' => $accessTokenEntity->getUserIdentifier(),
            'clientId' => $client->id,
            'scopes' => $this->scopesToArray($accessTokenEntity->getScopes()),
            'expiresAt' => DateTime::format($accessTokenEntity->getExpiryDateTime()),
        ]);
    }

    public function revokeAccessToken(string $tokenId): void
    {
        $this->accessTokenRepository->revoke($tokenId);
    }
}
