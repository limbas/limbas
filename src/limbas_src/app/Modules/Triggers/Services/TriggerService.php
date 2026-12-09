<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

namespace Limbas\app\Modules\Triggers\Services;

use Limbas\app\Modules\Triggers\Enums\TriggerEvent;
use Limbas\app\Modules\Triggers\Enums\TriggerStatus;
use Limbas\app\Modules\Triggers\Models\Trigger;
use Limbas\lib\db\Database;
use Limbas\lib\db\functions\Dbf;
use Limbas\lib\general\Log\Log;

class TriggerService
{
    /**
     * db errors from the last syncToDatabase()/dropFromDatabase()
     */
    public array $errors = [];

    /** drop every DB trigger, then recreate them from the active definitions */
    public function syncToDatabase(?string $table = null): bool
    {
        global $DBA;

        $this->errors = [];
        $db = Database::get();

        $this->dropFromDatabase(tableName: $table);

        $whereString = '';
        $whereValues = [];
        if(!empty($table)) {
            $whereString = ' AND LOWER(TABLE_NAME) = ?';
            $whereValues[] = strtolower($table);
        }
        $rs = Database::query('SELECT ID, STATUS, NAME, TABLE_NAME, TYPE, TRIGGER_VALUE, DBVENDOR, POSITION FROM ' . Trigger::TABLE . ' WHERE ACTIVE = ' . LMB_DBDEF_TRUE
            . ' AND TYPE IS NOT NULL AND SQLTRIGGER = ' . LMB_DBDEF_TRUE
            . $whereString
            . ' ORDER BY TABLE_NAME,TYPE,POSITION,INTERN', $whereValues);

        $triggers = [];
        while (lmbdb_fetch_row($rs)) {
            $tableName = Dbf::handleCaseSensitive(lmbdb_result($rs, "TABLE_NAME"));
            
            // check if table exists
            if (!Dbf::getTableList($DBA['DBSCHEMA'], $tableName, "'TABLE'")) {
                $this->deleteFromDefinition($tableName);
                continue;
            }
            $triggers[] = [
                'id' => intval(lmbdb_result($rs, 'ID')),
                'status' => (string)lmbdb_result($rs, 'STATUS'),
                'name' => lmbdb_result($rs, 'NAME'),
                'table' => lmbdb_result($rs, 'TABLE_NAME'),
                'type' => lmbdb_result($rs, 'TYPE'),
                'value' => lmbdb_result($rs, 'TRIGGER_VALUE'),
                'vendor' => lmbdb_result($rs, 'DBVENDOR'),
                'position' => lmbdb_result($rs, 'POSITION'),
            ];
        }

        $failed = false;
        $counter = 0;
        foreach ($triggers as $trigger) {
            if (!$trigger['value'] || !$trigger['name'] || !$trigger['position']
                || lmb_strtolower($trigger['vendor']) !== lmb_strtolower($DBA['DB'])) {
                $this->recordStatus($trigger, $trigger['value'] ? TriggerStatus::Unchecked : TriggerStatus::Empty);
                continue;
            }
            $sqlquery = Dbf::createTriggerSql($DBA['DBSCHEMA'], $trigger['name'], $trigger['table'], $trigger['type'], $trigger['value'], $trigger['position']);
            // lmbdb_exec for error msg
            $rs = lmbdb_exec($db, $sqlquery);
            if (!$rs) {
                $message = lmbdb_errormsg($db);
                Log::error('error adding trigger ' . $trigger['name'] . ' - ' . $message);
                $this->errors[$trigger['name']] = $message;
                $this->recordStatus($trigger, TriggerStatus::DatabaseError);
                $failed = true;
            } else {
                $counter++;
                $this->recordStatus($trigger, TriggerStatus::Valid);
            }
        }
        if($counter > 0){
            Log::info("added $counter triggers");
        }

        return !$failed;
    }

    private function recordStatus(array $trigger, TriggerStatus $status): void
    {
        if ($trigger['status'] === $status->value) {
            return;
        }

        Database::query('UPDATE ' . Trigger::TABLE . ' SET STATUS = ? WHERE ID = ?',
            [$status->value, $trigger['id']]);
    }

    /** drop triggers in the database (not the definitions) */
    public function dropFromDatabase(?string $triggerName = null, ?string $tableName = null): bool
    {
        global $DBA;

        $db = Database::get();
        $failed = false;
        if ($triggerlist = Dbf::getTriggerInformation($DBA['DBSCHEMA'], $triggerName, $tableName)) {
            $counter = 0;
            foreach ($triggerlist['triggername'] as $tkey => $tname) {
                $sqlquery = Dbf::dropTriggerSql($triggerlist['tablename'][$tkey], $tname);
                $rs = lmbdb_exec($db, $sqlquery);
                if (!$rs) {
                    Log::error("error drop trigger $tname - " . lmbdb_errormsg($db));
                    $failed = true;
                }
                else {
                    $counter++;
                }
            }
            if($counter > 0){
                Log::info("dropped $counter trigger");
            }
        }

        return !$failed;
    }

    /** delete the DB-trigger definitions of one or all tables */
    public function deleteFromDefinition(?string $table = null, bool $intern = false): void
    {
        $query = 'DELETE FROM ' . Trigger::TABLE . ' WHERE SQLTRIGGER = ' . LMB_DBDEF_TRUE;
        $whereString = '';
        $whereValues = [];
        if($intern){
            $query .= ' AND INTERN = ' . LMB_DBDEF_TRUE;
        }
        if($table){
            $whereString .= ' AND LOWER(TABLE_NAME) = ?';
            $whereValues[] = lmb_strtolower($table);
        }
        
        Database::query(
            $query . $whereString,
            $whereValues
        );
    }

    /**
     * Create an intern (system) DB trigger
     */
    public function saveSystemTrigger(string $description, TriggerEvent $event, string $table, string $definition): bool
    {
        $rs = Database::query(
            'SELECT ID FROM ' . Trigger::TABLE . ' WHERE LOWER(TABLE_NAME) = ? AND TYPE = ? AND POSITION = ?'
            . ' AND SQLTRIGGER = ' . LMB_DBDEF_TRUE . ' AND INTERN = ' . LMB_DBDEF_TRUE,
            [lmb_strtolower($table), $event->value, 'AFTER']
        );
        $ids = [];
        while (lmbdb_fetch_row($rs)) {
            $ids[] = intval(lmbdb_result($rs, 'ID'));
        }
        foreach ($ids as $id) {
            Database::delete(Trigger::TABLE, ['ID' => $id]);
        }

        return (new Trigger(
            description: $description,
            tableName: $table,
            event: $event,
            definition: $definition,
            sqlTrigger: true,
            intern: true,
        ))->save();
    }

    /** add the INSERT/DELETE counter triggers of a relation table */
    public function addRelationTriggers($relationTable, $parentTable, $parentField, $childTable, $childField = null, $archive = 1): bool
    {
        global $DBA;

        $args = [
            $DBA['DBSCHEMA'],
            Dbf::handleCaseSensitive($relationTable),
            Dbf::handleCaseSensitive($parentTable),
            Dbf::handleCaseSensitive($parentField),
        ];
        $tail = [
            Dbf::handleCaseSensitive($childTable),
            $childField ? Dbf::handleCaseSensitive($childField) : null,
            intval($archive),
        ];

        $addFunc = Dbf::relationTriggerFunctionSql(...[...$args, '+', ...$tail]);
        $delFunc = Dbf::relationTriggerFunctionSql(...[...$args, '-', ...$tail]);

        $success1 = $this->saveSystemTrigger('INSERT_' . $relationTable, TriggerEvent::Insert, $relationTable, $addFunc);
        $success2 = $this->saveSystemTrigger('DELETE_' . $relationTable, TriggerEvent::Delete, $relationTable, $delFunc);

        return $success1 && $success2;
    }

    /** rebuild the limbas-internal (intern) triggers from LMB_CONF_TABLES/FIELDS */
    public function rebuildSystem(?string $onlyTable = null): bool
    {
        if (!LMB_DBFUNC_PROCEDUREHANDLE) {
            return true;
        }

        $failed = false;
        $changed = false;

        if ($onlyTable === null) {
            $this->deleteFromDefinition(intern: true);
        }

        $tab = [];
        $rs = Database::query('SELECT TAB_ID,TABELLE FROM LMB_CONF_TABLES');
        while (lmbdb_fetch_row($rs)) {
            $tab[lmbdb_result($rs, 'TAB_ID')] = lmbdb_result($rs, 'TABELLE');
        }

        $whereString = '';
        $whereValues = [];
        if($onlyTable !== null) {
            $whereString .= ' WHERE LOWER(TABELLE) = ?';
            $whereValues[] = strtolower($onlyTable);
        }
        
        $rs = Database::query('SELECT TAB_ID,TABELLE,VERKN,TYP FROM LMB_CONF_TABLES' . $whereString, $whereValues);
        while (lmbdb_fetch_row($rs)) {

            $tableName = lmbdb_result($rs, 'TABELLE');
            $tableid = lmbdb_result($rs, 'TAB_ID');
            $type = intval(lmbdb_result($rs,'TYP'));
            $syncTable = null; // TODO: $syncTable is always null

            # Calendar Trigger
            if ($type === 2) {
                # kalendar trigger lastmodified
                $this->deleteFromDefinition($tableName, true);
                $this->saveSystemTrigger('LMB_LASTMODIFIED_' . $tableid, TriggerEvent::Update, $tableName, Dbf::lastModifiedTriggerFunctionSql($tableid));
            }

            # Relation Trigger
            $rs1 = Database::query('SELECT FIELD_ID,FIELD_NAME,DATA_TYPE,FIELD_TYPE,MD5TAB,VERKNTABID,VERKNFIELDID,'
                . 'VERKNTABLETYPE,REFINT,HASRECVERKN,VERKNGROUP FROM LMB_CONF_FIELDS WHERE TAB_ID = ? AND FIELD_TYPE = 11',
                [intval($tableid)]);
            while (lmbdb_fetch_row($rs1)) {
                # limbas relations
                $dataType = intval(lmbdb_result($rs1, 'DATA_TYPE'));
                if (!lmbdb_result($rs1, 'VERKNTABID') || 
                    !lmbdb_result($rs1, 'MD5TAB') || 
                    intval(lmbdb_result($rs1, 'VERKNTABLETYPE')) !== 1 ||
                    ($dataType !== 27 && $dataType !== 24)
                ) {
                    continue;
                }

                
                $ptable = $tab[lmbdb_result($rs1, 'VERKNTABID')];
                $ftable = lmbdb_result($rs1, 'MD5TAB');
                // VERKNGROUP used for archived triggercount if VERKNGROUP = 2
                $archive = lmbdb_result($rs1, 'VERKNGROUP');

                // drop table triggers from definition
                if($onlyTable !== null) {
                    $this->deleteFromDefinition($ftable, true);
                }
                
                // skip count calculation
                if ($archive == 3) {
                    continue;
                }

                $pfieldname = 0;
                if (lmbdb_result($rs1, 'HASRECVERKN')) {
                    $rs2 = Database::query('SELECT FIELD_NAME FROM LMB_CONF_FIELDS WHERE TAB_ID = ? AND FIELD_ID = ?',
                        [intval(lmbdb_result($rs1, 'VERKNTABID')), intval(lmbdb_result($rs1, 'HASRECVERKN'))]);
                    lmbdb_fetch_row($rs2);
                    $pfieldname = lmbdb_result($rs2, 'FIELD_NAME') ?: 0;
                }

                $changed = true;
                if (!$this->addRelationTriggers($ftable, $tableName, lmbdb_result($rs1, 'FIELD_NAME'), $ptable, $pfieldname, $archive)) {
                    $failed = true;
                }

                if($onlyTable !== null) {
                    $this->syncToDatabase($syncTable);
                }
            }
        }

        if ($failed) {
            return false;
        }
        if ($changed && $onlyTable === null) {
            return $this->syncToDatabase();
        }

        return true;
    }

    /**
     * Import triggers that exist in the database but not in LMB_TRIGGER.
     *
     * @return int number of imported rows
     */
    public function syncFromDatabase(): int
    {
        global $DBA, $session;

        $imported = 0;
        $triggerlist = Dbf::getTriggerInformation($DBA['DBSCHEMA']);
        if (!$triggerlist) {
            return 0;
        }

        foreach ($triggerlist['triggername'] as $tkey => $trigerName) {
            $tableName = $triggerlist['tablename'][$tkey];
            $event = $triggerlist['event'][$tkey];

            $definition = explode(LMB_DBFUNC_SPLIT_TRIGGER, $triggerlist['definition'][$tkey]);
            unset($definition[0]);
            $definition = trim(implode(LMB_DBFUNC_SPLIT_TRIGGER, $definition));
            $definition = ltrim(rtrim($definition, ')'), '(');

            $existing = Database::count(Trigger::TABLE, [
                'NAME' => lmb_strtoupper($trigerName),
                'TABLE_NAME' => lmb_strtoupper($tableName),
                'TYPE' => lmb_strtoupper($event),
            ]);
            if ($existing) {
                continue;
            }

            $rs = Database::query(
                'INSERT INTO ' . Trigger::TABLE . ' (ID,ERSTDATUM,EDITDATUM,EDITUSER,ERSTUSER,NAME,TABLE_NAME,TYPE,'
                . 'TRIGGER_VALUE,DESCRIPTION,DBVENDOR,STATUS,ACTIVE,SQLTRIGGER) VALUES '
                . '(?,?,?,?,?,?,?,?,?,?,?,?,' . LMB_DBDEF_TRUE . ',' . LMB_DBDEF_TRUE . ')',
                [
                    next_db_id(Trigger::TABLE),
                    date('Y-m-d H:i:s'),
                    date('Y-m-d H:i:s'),
                    intval($session['user_id'] ?? 0),
                    intval($session['user_id'] ?? 0),
                    lmb_strtoupper($trigerName),
                    lmb_strtoupper($tableName),
                    lmb_strtoupper($event),
                    $definition,
                    lmb_substr(lmb_strtoupper($event) . '_' . $tableName, 0, 50),
                    $DBA['DB'],
                    TriggerStatus::Valid->value,
                ]
            );
            if ($rs) {
                $imported++;
            }
        }

        return $imported;
    }
}
