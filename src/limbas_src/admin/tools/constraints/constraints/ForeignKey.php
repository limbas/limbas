<?php

namespace Limbas\admin\tools\constraints\constraints;

use Limbas\admin\tools\constraints\KeyConstraint;
use Limbas\lib\db\Database;
use Limbas\lib\db\functions\Dbf;

class ForeignKey extends KeyConstraint
{
    public function __construct(
        string $name,
        string $tableName,
        string $columnName,
        public string $refTableName,
        public string $refColumnName,
        public string $rule,
    )
    {
        parent::__construct($name, $tableName, $columnName);
    }

    /**
     * @return ForeignKey[]
     */
    public static function fromDbf(): array
    {
        global $DBA;

        $sqlquery = Dbf::getForeignKeySql($DBA["DBSCHEMA"], null);
        $rs = Database::query($sqlquery);

        $instances = [];

        while (lmbdb_fetch_row($rs)) {
            $instances[] = new self(
                Dbf::handleCaseSensitive(lmbdb_result($rs, "FKEYNAME")),
                Dbf::handleCaseSensitive(lmbdb_result($rs, "TABLENAME")),
                Dbf::handleCaseSensitive(lmbdb_result($rs, "COLUMNNAME")),
                Dbf::handleCaseSensitive(lmbdb_result($rs, "REFTABLENAME")),
                Dbf::handleCaseSensitive(lmbdb_result($rs, "REFCOLUMNNAME")),
                Dbf::handleCaseSensitive(lmbdb_result($rs, "ON_DELETE_RULE")),
            );
        }

        return $instances;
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

            $sqlquery = Dbf::dropForeignKeySql($tableName, $name);

            $rs = Database::query($sqlquery);
            if ($rs) {
                lmb_alert("Foreign Key $name deleted");
            }
        }

        return true;
    }
}