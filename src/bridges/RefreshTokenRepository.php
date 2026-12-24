<?php
declare(strict_types=1);

namespace JCIT\oauth2\bridges;

use JCIT\oauth2\exceptions\FailedSaveException;
use JCIT\oauth2\helpers\DateTime;
use League\OAuth2\Server\Entities\RefreshTokenEntityInterface;
use League\OAuth2\Server\Repositories\RefreshTokenRepositoryInterface;

class RefreshTokenRepository implements RefreshTokenRepositoryInterface
{

    public function __construct(
        protected \JCIT\oauth2\repositories\AccessTokenRepository $accessTokenRepository,
        protected \JCIT\oauth2\repositories\RefreshTokenRepository $refreshTokenRepository,
    ) {
    }

    public function getNewRefreshToken(): RefreshToken
    {
        return new RefreshToken();
    }

    public function isRefreshTokenRevoked(string $tokenId): bool
    {
        return $this->refreshTokenRepository->isRevoked($tokenId);
    }

    public function persistNewRefreshToken(RefreshTokenEntityInterface $refreshTokenEntity): void
    {
        $accessToken = $this->accessTokenRepository->fetch($refreshTokenEntity->getAccessToken()->getIdentifier())
            ?? throw new FailedSaveException(['accessTokenId' => ['Access token not found.']]);

        $this->refreshTokenRepository->create([
            'identifier' => $refreshTokenEntity->getIdentifier(),
            'accessTokenId' => $accessToken->id,
            'expiresAt' => DateTime::format($refreshTokenEntity->getExpiryDateTime()),
        ]);
    }

    public function revokeRefreshToken(string $tokenId): void
    {
        $this->refreshTokenRepository->revoke($tokenId);
    }
}
