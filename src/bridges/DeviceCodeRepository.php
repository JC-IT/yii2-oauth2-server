<?php
declare(strict_types=1);

namespace JCIT\oauth2\bridges;

use DateTimeImmutable;
use JCIT\oauth2\exceptions\FailedSaveException;
use JCIT\oauth2\helpers\DateTime;
use JCIT\oauth2\Module;
use JCIT\oauth2\traits\FormatScopesForStorageTrait;
use League\OAuth2\Server\Entities\DeviceCodeEntityInterface;
use League\OAuth2\Server\Repositories\DeviceCodeRepositoryInterface;

class DeviceCodeRepository implements DeviceCodeRepositoryInterface
{
    use FormatScopesForStorageTrait;

    public function __construct(
        protected \JCIT\oauth2\repositories\DeviceCodeRepository $deviceCodeRepository,
        protected \JCIT\oauth2\repositories\ClientRepository $clientRepository,
    ) {
    }

    public function getNewDeviceCode(): DeviceCode
    {
        return new DeviceCode();
    }

    /**
     * Called when the code is issued, polled and approved/denied by the user
     */
    public function persistDeviceCode(DeviceCodeEntityInterface $deviceCodeEntity): void
    {
        $client = $this->clientRepository->fetchByIdentifier($deviceCodeEntity->getClient()->getIdentifier())
            ?? throw new FailedSaveException(['clientId' => ['Client not found.']]);

        $lastPolledAt = $deviceCodeEntity->getLastPolledAt();

        $this->deviceCodeRepository->save([
            'identifier' => $deviceCodeEntity->getIdentifier(),
            'userCode' => $deviceCodeEntity->getUserCode(),
            'userId' => $deviceCodeEntity->getUserIdentifier(),
            'userApproved' => $deviceCodeEntity->getUserApproved(),
            'clientId' => $client->id,
            'scopes' => $this->scopesToArray($deviceCodeEntity->getScopes()),
            'interval' => $deviceCodeEntity->getInterval(),
            'lastPolledAt' => $lastPolledAt ? DateTime::format($lastPolledAt) : null,
            'expiresAt' => DateTime::format($deviceCodeEntity->getExpiryDateTime()),
        ]);
    }

    public function getDeviceCodeEntityByDeviceCode(string $deviceCodeEntity): ?DeviceCodeEntityInterface
    {
        $module = Module::getInstance();
        $model = $this->deviceCodeRepository->fetch($deviceCodeEntity);
        $client = $model ? $module->clientRepository->getClientEntity($model->client->identifier) : null;
        if (!$model || !$client) {
            return null;
        }

        $entity = $this->getNewDeviceCode();
        $entity->setIdentifier($model->identifier);
        $entity->setUserCode($model->userCode);
        $entity->setClient($client);
        $entity->setVerificationUri($module->getDeviceVerificationUri());
        $entity->setInterval($model->interval);
        $entity->setExpiryDateTime(new DateTimeImmutable($model->expiresAt));
        $entity->setUserApproved((bool) $model->userApproved);
        if ($model->userId !== null) {
            $entity->setUserIdentifier((string) $model->userId);
        }
        if ($model->lastPolledAt !== null) {
            $entity->setLastPolledAt(new DateTimeImmutable($model->lastPolledAt));
        }
        foreach ($model->scopes ?? [] as $scopeIdentifier) {
            if ($scope = $module->scopeRepository->getScopeEntityByIdentifier($scopeIdentifier)) {
                $entity->addScope($scope);
            }
        }

        return $entity;
    }

    public function revokeDeviceCode(string $codeId): void
    {
        $this->deviceCodeRepository->revoke($codeId);
    }

    public function isDeviceCodeRevoked(string $codeId): bool
    {
        return $this->deviceCodeRepository->isRevoked($codeId);
    }
}
