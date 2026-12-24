<?php
declare(strict_types=1);

namespace JCIT\oauth2\tests\_data;

/**
 * Integer primary key, exposed to OAuth via its uuid
 */
class UuidUser extends User
{
    public function getIdentifier(): string
    {
        return $this->uuid;
    }
}
