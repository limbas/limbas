<?php

namespace Limbas\admin\tools\constraints;

abstract class KeyConstraint implements Constraint
{
    protected function __construct(
        public string $name,
        public string $tableName,
        public string $columnName
    )
    {
    }

    public function isLimbasInternal(): bool
    {
        return strtolower(substr($this->name, 0, 4)) === 'lmb_';
    }
}