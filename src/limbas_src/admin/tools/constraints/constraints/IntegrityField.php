<?php

namespace Limbas\admin\tools\constraints\constraints;

use Limbas\admin\tools\constraints\Constraint;
use Limbas\lib\db\Database;
use Limbas\lib\db\functions\Dbf;

class IntegrityField implements Constraint
{
    private function __construct(
        public int    $confFieldId,
        public string $fieldName,
        public string $leftTable,
        public string $rightTable,
        public string $relationTable,
        public int    $leftTabId,
        public int    $rightTabId,
        public int    $dataType,
        public bool   $hasViolation = false
    )
    {
    }

    /**
     * @param int $confFieldId
     * @return IntegrityField|null
     */
    public static function get(int $confFieldId): ?self {
        return self::getAllOrSingle($confFieldId)[0] ?? null;
    }

    /**
     * @return IntegrityField[]
     */
    public static function getAll(): array {
        return self::getAllOrSingle();
    }
    private static function getAllOrSingle(?int $confFieldId = null): array
    {
        $where = $confFieldId !== null ? "AND f.id = {$confFieldId}" : '';

        $sqlQuery = "
            SELECT
                f.id AS conf_field_id,
                f.MD5TAB,
                lower(f.FIELD_NAME) AS field_name,
                lower(tl.tabelle)   AS left_table,
                lower(tr.tabelle)   AS right_table,
                f.TAB_ID            AS left_tab_id,
                f.VERKNTABID        AS right_tab_id,
                f.DATA_TYPE         AS data_type
            FROM lmb_conf_fields f
            JOIN lmb_conf_tables tl ON tl.id = f.TAB_ID
            JOIN lmb_conf_tables tr ON tr.id = f.VERKNTABID
            WHERE
                (f.data_type = 27 OR f.data_type = 24)
                AND f.refint = false
                $where
        ";

        $rs = Database::query($sqlQuery);
        $fields = [];

        while (lmbdb_fetch_row($rs)) {
            $confFieldId = (int)lmbdb_result($rs, 'conf_field_id');
            $fieldName = lmbdb_result($rs, 'field_name');
            $leftTable = lmbdb_result($rs, 'left_table');
            $rightTable = lmbdb_result($rs, 'right_table');
            $relationTable = lmbdb_result($rs, 'MD5TAB');
            $leftTabId = (int)lmbdb_result($rs, 'left_tab_id');
            $rightTabId = (int)lmbdb_result($rs, 'right_tab_id');
            $dataType = (int)lmbdb_result($rs, 'data_type');

            $relationTableSafe = Dbf::handleCaseSensitive($relationTable);
            $leftTableSafe = Dbf::handleCaseSensitive($leftTable);
            $rightTableSafe = Dbf::handleCaseSensitive($rightTable);

            $rsCheck = Database::query("
                SELECT 1
                FROM {$relationTableSafe} rel
                LEFT JOIN {$leftTableSafe}  lt ON rel.id       = lt.id
                LEFT JOIN {$rightTableSafe} rt ON rel.verkn_id = rt.id
                WHERE lt.id IS NULL OR rt.id IS NULL
                LIMIT 1
            ");

            $fields[] = new self(
                confFieldId: $confFieldId,
                fieldName: $fieldName,
                leftTable: $leftTable,
                rightTable: $rightTable,
                relationTable: $relationTable,
                leftTabId: $leftTabId,
                rightTabId: $rightTabId,
                dataType: $dataType,
                hasViolation: lmbdb_fetch_row($rsCheck) !== false
            );
        }

        return $fields;
    }

    public function getViolations(): array
    {
        global $gfield;

        $leftTabId = $this->leftTabId;
        $rightTabId = $this->rightTabId;
        $dataType = $this->dataType;

        $relationType = ($dataType === 27) ? '1:n' : 'n:m';

        $lMainFieldName = $gfield[$leftTabId]['field_name'][$gfield[$leftTabId]['mainfield']] ?? '';
        $rMainFieldName = $gfield[$rightTabId]['field_name'][$gfield[$rightTabId]['mainfield']] ?? '';

        $lSelect = $lMainFieldName ? "lt.{$lMainFieldName}" : "NULL";
        $rSelect = $rMainFieldName ? "rt.{$rMainFieldName}" : "NULL";

        $relationTableSafe = Dbf::handleCaseSensitive($this->relationTable);
        $leftTableSafe = Dbf::handleCaseSensitive($this->leftTable);
        $rightTableSafe = Dbf::handleCaseSensitive($this->rightTable);

        $rs = Database::query("
            SELECT
                rel.id AS rel_left_id,
                rel.verkn_id AS rel_right_id,
                lt.id AS left_id,
                rt.id AS right_id,
                {$lSelect} AS left_val,
                {$rSelect} AS right_val
            FROM {$relationTableSafe} rel
            LEFT JOIN {$leftTableSafe}  lt ON rel.id       = lt.id
            LEFT JOIN {$rightTableSafe} rt ON rel.verkn_id = rt.id
            WHERE lt.id IS NULL OR rt.id IS NULL
        ");

        $violations = [];

        while (lmbdb_fetch_row($rs)) {
            $relLeftId = lmbdb_result($rs, 'rel_left_id');
            $relRightId = lmbdb_result($rs, 'rel_right_id');
            $actualLeft = lmbdb_result($rs, 'left_id');
            $actualRight = lmbdb_result($rs, 'right_id');
            $valLeft = lmbdb_result($rs, 'left_val');
            $valRight = lmbdb_result($rs, 'right_val');

            $valLeft = $valLeft ? $valLeft . " ($relLeftId)" : $relLeftId;
            $valRight = $valRight ? $valRight . " ($relRightId)" : $relRightId;

            if ($actualLeft === null && $actualRight === null) {
                $type = 'orphan';
                $offendingId = "L:{$relLeftId}, R:{$relRightId}";
            } elseif ($actualLeft === null) {
                $type = 'dangling_left';
                $offendingId = $relLeftId;
            } else {
                $type = 'dangling_right';
                $offendingId = $relRightId;
            }

            $violations[] = new IntegrityViolation(
                fieldName: $this->fieldName,
                violationType: $type,
                leftTableName: $this->leftTable,
                relationTable: $this->relationTable,
                rightTableName: $this->rightTable,
                offendingId: $offendingId,
                leftValue: $valLeft,
                rightValue: $valRight,
                relationType: $relationType
            );
        }

        return $violations;
    }

    public static function deleteObjectArray(array $constraints, array $options = []): bool
    {
        $success = true;

        foreach ($constraints as $constraint) {
            $leftTable = $constraint['lefttable'];
            $rightTable = $constraint['righttable'];
            $confFieldId = (int)$constraint['conffieldid'];

            $rs = Database::query("
                SELECT f.MD5TAB
                FROM lmb_conf_fields f
                WHERE f.id = {$confFieldId}
            ");

            if (!lmbdb_fetch_row($rs)) {
                $success = false;
                continue;
            }

            $relationTable = lmbdb_result($rs, 'MD5TAB');
            $relationTableSafe = Dbf::handleCaseSensitive($relationTable);
            $leftTableSafe = Dbf::handleCaseSensitive($leftTable);
            $rightTableSafe = Dbf::handleCaseSensitive($rightTable);

            $rs1 = Database::query("
                DELETE FROM {$relationTableSafe}
                WHERE id NOT IN (
                    SELECT id FROM {$leftTableSafe}
                )
            ");

            $rs2 = Database::query("
                DELETE FROM {$relationTableSafe}
                WHERE verkn_id NOT IN (
                    SELECT id FROM {$rightTableSafe}
                )
            ");

            if ($rs1 === false || $rs2 === false) {
                $success = false;
            }
        }

        return $success;
    }
}