<?php
declare(strict_types=1);

namespace JCIT\oauth2\traits;

use JCIT\oauth2\helpers\DateTime;

trait ExpirableQueryTrait
{
    public function notExpired(): static
    {
        return $this->andWhere([
            'OR',
            [$this->qualify('expiresAt') => null],
            ['>=', $this->qualify('expiresAt'), DateTime::now()],
        ]);
    }

    public function expired(): static
    {
        return $this->andWhere(['<', $this->qualify('expiresAt'), DateTime::now()]);
    }
}
