<?php
declare(strict_types=1);

namespace JCIT\oauth2\repositories;

use JCIT\oauth2\models\activeRecord\Client;
use JCIT\oauth2\queries\ClientQuery;

class ClientRepository
{
    /** @var class-string<Client> */
    public string $clientClass = Client::class;

    public function createNew(): Client
    {
        return new ($this->clientClass)();
    }

    public function fetch(int|string $id): ?Client
    {
        return $this->find()->andWhere(['id' => $id])->one();
    }

    public function fetchByIdentifier(string $identifier): ?Client
    {
        return $this->find()->andWhere(['identifier' => $identifier])->one();
    }

    public function fetchActiveByIdentifier(string $identifier): ?Client
    {
        return $this->find()->andWhere(['identifier' => $identifier])->notRevoked()->one();
    }

    public function find(): ClientQuery
    {
        return $this->clientClass::find();
    }
}
