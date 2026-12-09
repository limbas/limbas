<?php

namespace Limbas\admin\tools\constraints\constraints;

use Limbas\admin\tools\constraints\KeyConstraint;
use Limbas\lib\db\functions\Dbf;

class PrimaryKey extends KeyConstraint
{
    /**
     * @return PrimaryKey[]
     */
    public static function fromDbf(): array
    {
        global $DBA;

        $keys = Dbf::getPrimaryKeys($DBA['DBSCHEMA']);

        return array_map(
            function ($key, $tableName, $columnName) {
                return new self($key, $tableName, $columnName);
            },
            $keys["PK_NAME"],
            $keys["TABLE_NAME"],
            $keys["COLUMN_NAME"]
        );
    }

    public static function deleteObjectArray(array $constraints, array $options = []): bool
    {
        return false;
    }
}