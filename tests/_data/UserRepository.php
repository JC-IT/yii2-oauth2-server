<?php
declare(strict_types=1);

namespace JCIT\oauth2\tests\_data;

use JCIT\oauth2\Module;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\UserEntityInterface;
use League\OAuth2\Server\Repositories\UserRepositoryInterface;

class UserRepository implements UserRepositoryInterface
{
    public const PASSWORD = 'secret';

    public function getUserEntityByUserCredentials(
        string $username,
        string $password,
        string $grantType,
        ClientEntityInterface $clientEntity
    ): ?UserEntityInterface {
        return $password === self::PASSWORD
            ? Module::getInstance()->identityClass::findOne(['username' => $username])
            : null;
    }
}
