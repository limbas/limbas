<?php

namespace Limbas\admin\tools\constraints\constraints;


class IntegrityViolation
{
    public function __construct(
        public string $fieldName,
        public string $violationType,
        public string $leftTableName,
        public string $relationTable,
        public string $rightTableName,
        public string $offendingId,
        public string $leftValue = '',
        public string $rightValue = '',
        public string $relationType = ''
    )
    {
    }
}