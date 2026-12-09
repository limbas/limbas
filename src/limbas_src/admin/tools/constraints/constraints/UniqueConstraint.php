<?php

namespace Limbas\admin\tools\constraints\constraints;

use Limbas\admin\tools\constraints\KeyConstraint;
use Limbas\lib\db\Database;
use Limbas\lib\db\functions\Dbf;

class UniqueConstraint extends KeyConstraint
{
    /**
     * @return UniqueConstraint[]
     */
    public static function fromDbf(): array
    {
        global $DBA;

        $constr = Dbf::getUniqueConstraints($DBA['DBSCHEMA']);

        return array_map(
            function ($key, $tableName, $columnName) {
                return new self($key, $tableName, $columnName);
            },
            $constr["PK_NAME"],
            $constr["TABLE_NAME"],
            $constr["COLUMN_NAME"]
        );
    }

    public static function deleteObjectArray(array $constraints, array $options = []): bool
    {
        if (!$constraints) {
            return false;
        }

        foreach ($constraints as $constraint) {
            $name = Dbf::handleCaseSensitive($constraint['constraintname']);
            $tableName = Dbf::handleCaseSensitive($constraint['tablename']);
            $columnName = Dbf::handleCaseSensitive($constraint['columnname']);
            if (!$name or !$tableName or !$columnName) {
                continue;
            }

            $sqlquery = Dbf::dropConstraintSql($tableName, $name);
            $rs = Database::query($sqlquery);
            if ($rs) {
                lmb_alert("constraint $name deleted");
            }
        }

        return true;
    }
}