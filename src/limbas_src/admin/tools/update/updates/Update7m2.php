<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */


namespace Limbas\admin\tools\update\updates;

use Limbas\admin\tools\update\Update;
use Limbas\lib\db\functions\Dbf;

class Update7m2 extends Update
{

    public function __construct()
    {
        $this->id = 8;
        $this->major = 7;
        $this->minor = 2;
    }

    /**
     * remove tabschema entries without group
     * @return bool
     */
    protected function patch0(): bool
    {
        return $this->databaseUpdate('DELETE FROM LMB_GTAB_PATTERN WHERE VIEWID = 0 AND GROUPNAME IS NULL');
    }


    /**
     * add lmb_reminder_shared
     * @return bool
     */
    protected function patch1(): bool
    {

        $sqlQueries = [
            'CREATE TABLE LMB_REMINDER_SHARED (
             ID ' . LMB_DBTYPE_INTEGER . ' NOT NULL ' . LMB_DBFUNC_PRIMARY_KEY . ',
             OWNER ' . LMB_DBTYPE_INTEGER . ',
             EDIT ' . LMB_DBTYPE_BOOLEAN . ',
             DEL ' . LMB_DBTYPE_BOOLEAN . ',
             USER_ID ' . LMB_DBTYPE_INTEGER .',
             GROUP_ID ' . LMB_DBTYPE_INTEGER . ',
             REMINDER_ID ' . LMB_DBTYPE_INTEGER . '
            )',
            'ALTER TABLE LMB_RULES_REPFORM ADD EXT1 ' . LMB_DBTYPE_BOOLEAN
        ];

        return $this->databaseUpdate($sqlQueries);
    }


    /**
     * alter lmb_reminder_list name to integer
     * @return bool
     */
    protected function patch2(): bool
    {
        $sqlquery = Dbf::modifyColumnTypeSql('LMB_REMINDER_LIST', 'NAME', 'INTEGER');
        return $this->databaseUpdate($sqlquery);
    }


    /**
     * update lmb_umgvar add reminder categorie sorting order
     * @return bool
     */
    protected function patch3(): bool
    {
        $exists = $this->valueExistsInDb('LMB_UMGVAR', 'FORM_NAME', 'reminder_sort');
        $nextId = null;
        $sqlQueries = [];
        if (!$exists) {
            $nextId = next_db_id('LMB_UMGVAR');
            $sqlQueries[] = "INSERT INTO LMB_UMGVAR VALUES($nextId,$nextId,'reminder_sort','0','sorting order for reminder categorie',2818,'select','[\"tablebased\",\"ascending\"]')";
        }


        if(empty($sqlQueries)) {
            return true;
        }

        return $this->databaseUpdate($sqlQueries);
    }

    /**
     * update lmb_umgvar add resultcalc_limit
     * @return bool
     */
    protected function patch4(): bool
    {
        $exists = $this->valueExistsInDb('LMB_UMGVAR', 'FORM_NAME', 'resultcalc_limit');
        $nextId = null;
        $sqlQueries = [];
        if (!$exists) {
            $nextId = next_db_id('LMB_UMGVAR');
            $sqlQueries[] = "INSERT INTO LMB_UMGVAR VALUES($nextId,$nextId,'resultcalc_limit','1000','the threshold up to which an exact set of results is calculated',1896,'',". LMB_DBDEF_NULL . ")";
        }

        if(empty($sqlQueries)) {
            return true;
        }

        return $this->databaseUpdate($sqlQueries);
    }


    /**
     * add trigger status
     * @return bool
     */
    protected function patch5(): bool
    {
        $sqlQueries = [
            'ALTER TABLE LMB_TRIGGER ADD STATUS ' . LMB_DBTYPE_VARCHAR . '(20)',
            "UPDATE LMB_TRIGGER SET STATUS = 'unchecked'"
        ];

        return $this->databaseUpdate($sqlQueries);
    }

    /**
     * add DMS upload rule
     * @return bool
     */
    protected function patch6(): bool
    {
        $sqlQueries = [
            'ALTER TABLE LDMS_RULES ADD ADDU ' . LMB_DBTYPE_BOOLEAN,
            "UPDATE LDMS_RULES SET ADDU = LMADD"
        ];

        return $this->databaseUpdate($sqlQueries);
    }

    /**
     * rebuild procedures
     * @return bool
     */
    protected function patch7(): bool
    {
        global $DBA;
        if(Dbf::createLimbasVknFunction($DBA["DBSCHEMA"])){
            return true;
        }

        return false;
    }

    /**
     * update lmb_umgvar add resultcalc_limit
     * @return bool
     */
    protected function patch8(): bool
    {
        $exists = $this->valueExistsInDb('LMB_UMGVAR', 'FORM_NAME', 'numrowcalc');
        $nextId = null;
        $sqlQueries = [];
        if (!$exists) {
            $nextId = next_db_id('LMB_UMGVAR');
            $sqlQueries[] = "INSERT INTO LMB_UMGVAR VALUES($nextId,$nextId,'numrowcalc','','default way the resultcount is calculated',1896,'','{\"auto\":0,\"estimate\":2,\"exact\":3}')";
        }

        if(empty($sqlQueries)) {
            return true;
        }

        return $this->databaseUpdate($sqlQueries);
    }
}



