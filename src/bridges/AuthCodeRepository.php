<?php
declare(strict_types=1);

namespace JCIT\oauth2\bridges;

use JCIT\oauth2\events\AuthCodeCreated;
use JCIT\oauth2\exceptions\FailedSaveException;
use JCIT\oauth2\helpers\DateTime;
use JCIT\oauth2\traits\EventDispatchTrait;
use JCIT\oauth2\traits\FormatScopesForStorageTrait;
use League\OAuth2\Server\Entities\AuthCodeEntityInterface;
use League\OAuth2\Server\Repositories\AuthCodeRepositoryInterface;

class AuthCodeRepository implements AuthCodeRepositoryInterface
{
    use EventDispatchTrait;
    use FormatScopesForStorageTrait;

    public function __construct(
        protected \JCIT\oauth2\repositories\AuthCodeRepository $authCodeRepository,
        protected \JCIT\oauth2\repositories\ClientRepository $clientRepository,
    ) {
    }

    public function getNewAuthCode(): AuthCode
    {
        return new AuthCode();
    }

    public function isAuthCodeRevoked(string $codeId): bool
    {
        return $this->authCodeRepository->isRevoked($codeId);
    }

    public function persistNewAuthCode(AuthCodeEntityInterface $authCodeEntity): void
    {
        $client = $this->clientRepository->fetchByIdentifier($authCodeEntity->getClient()->getIdentifier())
            ?? throw new FailedSaveException(['clientId' => ['Client not found.']]);

        $this->authCodeRepository->create([
            'identifier' => $authCodeEntity->getIdentifier(),
            'userId' => $authCodeEntity->getUserIdentifier(),
            'clientId' => $client->id,
            'scopes' => $this->scopesToArray($authCodeEntity->getScopes()),
            'expiresAt' => DateTime::format($authCodeEntity->getExpiryDateTime()),
        ]);

        $this->dispatch(AuthCodeCreated::EVENT, new AuthCodeCreated(
            $authCodeEntity->getIdentifier(),
            $authCodeEntity->getUserIdentifier(),
            $authCodeEntity->getClient()->getIdentifier()
        ));
    }

    public function revokeAuthCode(string $codeId): void
    {
        $this->authCodeRepository->revoke($codeId);
    }
}
