<?php

namespace Limbas\admin\tools\constraints\constraints;

use Limbas\admin\tools\constraints\KeyConstraint;
use Limbas\lib\db\Database;
use Limbas\lib\db\functions\Dbf;

class Index extends KeyConstraint
{
    public function __construct(
        string        $name,
        string        $tableName,
        string        $columnName,
        public string $isUnique,
        public string $used
    )
    {
        parent::__construct($name, $tableName, $columnName);
    }

    /**
     * @return Index[]
     */
    public static function fromDbf(): array
    {
        global $DBA;

        $sqlquery = Dbf::getIndicesSql($DBA["DBSCHEMA"], noPrimary: true);
        $rs = Database::query($sqlquery);

        $indices = [];
        while (lmbdb_fetch_row($rs)) {
            $indices[] = new self(
                lmbdb_result($rs, "INDEXNAME"),
                lmbdb_result($rs, "TABLENAME"),
                lmbdb_result($rs, "COLUMNNAME"),
                lmbdb_result($rs, "IS_UNIQUE"),
                lmbdb_result($rs, "INDEX_USED")
            );
        }

        return $indices;
    }

    public static function deleteObjectArray(array $constraints, array $options = []): bool
    {
        if (!$constraints) {
            return false;
        }

        foreach ($constraints as $constraint) {
            $name = Dbf::handleCaseSensitive($constraint['name']);
            $tableName = Dbf::handleCaseSensitive($constraint['tablename']);
            $columnName = Dbf::handleCaseSensitive($constraint['columnname']);
            if (!$name or !$tableName or !$columnName) {
                continue;
            }

            $sqlquery = Dbf::dropIndexSql($name, $tableName);
            $rs = Database::query($sqlquery);
            if ($rs) {
                lmb_alert("index $name deleted");
            }

            if ($options['rebuild']) {
                $name = lmb_getConstraintName('LMB_INDV', $tableName, $columnName);
                $sqlquery = Dbf::createIndexSql($name, $tableName, $columnName);
                $rs = Database::query($sqlquery);
                if ($rs) {
                    lmb_alert("index $name created");
                }
            }
        }

        return true;
    }

}