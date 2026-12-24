<?php
declare(strict_types=1);

namespace JCIT\oauth2\traits;

trait RevokableQueryTrait
{
    public function notRevoked(): static
    {
        return $this->andWhere([$this->qualify('revokedAt') => null]);
    }

    public function revoked(): static
    {
        return $this->andWhere(['not', [$this->qualify('revokedAt') => null]]);
    }
}
