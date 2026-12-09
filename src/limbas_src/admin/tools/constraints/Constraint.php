<?php

namespace Limbas\admin\tools\constraints;

interface Constraint
{
    public static function deleteObjectArray(array $constraints, array $options = []): bool;
}