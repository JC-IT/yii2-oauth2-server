<?php
declare(strict_types=1);

namespace JCIT\oauth2\bridges;

use JCIT\oauth2\Module;
use League\OAuth2\Server\Repositories\ClientRepositoryInterface;
use yii\base\Security;

class ClientRepository implements ClientRepositoryInterface
{
    public function __construct(
        protected \JCIT\oauth2\repositories\ClientRepository $clientRepository,
        protected Security $security,
    ) {
    }

    public function getClientEntity(string $clientIdentifier): ?Client
    {
        $client = $this->clientRepository->fetchActiveByIdentifier($clientIdentifier);

        if (!$client) {
            return null;
        }

        return new Client(
            $client->identifier,
            $client->name,
            $client->redirectUris,
            $client->isConfidential,
            array_values(array_filter(
                $client->grantTypes,
                static fn (string $grant) => Module::getInstance()->hasGrant($grant)
            )),
        );
    }

    /**
     * Only authenticates the client, whether it may use the grant is checked by the server via Client::supportsGrantType()
     */
    public function validateClient(string $clientIdentifier, ?string $clientSecret, ?string $grantType): bool
    {
        $client = $this->clientRepository->fetchActiveByIdentifier($clientIdentifier);

        if (!$client) {
            return false;
        }

        return !$client->isConfidential || $this->verifySecret((string) $clientSecret, $client->secret);
    }

    protected function verifySecret(string $clientSecret, string $storedHash): bool
    {
        return $clientSecret !== '' && $this->security->validatePassword($clientSecret, $storedHash);
    }
}
