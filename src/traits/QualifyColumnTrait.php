<?php
declare(strict_types=1);

namespace JCIT\oauth2\traits;

trait QualifyColumnTrait
{
    protected function qualify(string $column): string
    {
        [, $alias] = $this->getTableNameAndAlias();
        return $alias . '.' . $column;
    }
}
