<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

namespace Limbas\app\Modules\Triggers\Models;

use JsonSerializable;
use Limbas\app\Modules\Triggers\Enums\TriggerEvent;
use Limbas\app\Modules\Triggers\Enums\TriggerPosition;
use Limbas\app\Modules\Triggers\Enums\TriggerStatus;
use Limbas\lib\db\Database;
use Limbas\lib\LimbasModel;
use PDOStatement;

class Trigger extends LimbasModel implements JsonSerializable
{
    const TABLE = 'LMB_TRIGGER';

    public int $id = 0;
    public string $name = '';
    public string $vendor = '';
    public ?string $editDate = null;
    public ?int $editUser = null;

    public TriggerStatus $status = TriggerStatus::Unchecked;

    public function __construct(
        public string $description = '',
        public string $tableName = '',
        public TriggerEvent    $event = TriggerEvent::Insert,
        public TriggerPosition $position = TriggerPosition::After,
        public string $definition = '',
        public bool   $active = true,
        public bool   $sqlTrigger = true,
        public bool   $intern = false,
        public int    $sort = 0,
    )
    {
    }

    private static function fromRow(PDOStatement $rs): self
    {
        $trigger = new self(
            description: (string)lmbdb_result($rs, 'DESCRIPTION'),
            tableName: (string)lmbdb_result($rs, 'TABLE_NAME'),
            event: TriggerEvent::parse(lmbdb_result($rs, 'TYPE')) ?? TriggerEvent::Insert,
            position: TriggerPosition::parse(lmbdb_result($rs, 'POSITION')) ?? TriggerPosition::After,
            definition: trim((string)lmbdb_result($rs, 'TRIGGER_VALUE')),
            active: boolval(lmbdb_result($rs, 'ACTIVE')),
            sqlTrigger: boolval(lmbdb_result($rs, 'SQLTRIGGER')),
            intern: boolval(lmbdb_result($rs, 'INTERN')),
            sort: intval(lmbdb_result($rs, 'SORT')),
        );

        $trigger->id = intval(lmbdb_result($rs, 'ID'));
        $trigger->name = (string)lmbdb_result($rs, 'NAME');
        $trigger->vendor = (string)lmbdb_result($rs, 'DBVENDOR');
        $trigger->status = TriggerStatus::parse(lmbdb_result($rs, 'STATUS')) ?? TriggerStatus::Unchecked;
        $trigger->editDate = lmbdb_result($rs, 'EDITDATUM') ?: null;
        $trigger->editUser = lmbdb_result($rs, 'EDITUSER') !== null ? intval(lmbdb_result($rs, 'EDITUSER')) : null;

        return $trigger;
    }

    public static function get(int $id): ?Trigger
    {
        $rs = Database::select(self::TABLE, where: ['ID' => $id], limit: 1);
        return lmbdb_fetch_row($rs) ? self::fromRow($rs) : null;
    }

    /**
     * @param array $where accepts SQLTRIGGER (bool), INTERN (bool), TABLE_NAME (string)
     * @return Trigger[]
     */
    public static function all(array $where = []): array
    {
        $conds = [];
        $values = [];
        if (array_key_exists('SQLTRIGGER', $where)) {
            $conds[] = 'SQLTRIGGER = ' . parse_db_bool($where['SQLTRIGGER'] ? 1 : 0);
        }
        if (array_key_exists('INTERN', $where)) {
            $conds[] = 'INTERN = ' . parse_db_bool($where['INTERN'] ? 1 : 0);
        }
        if (!empty($where['TABLE_NAME'])) {
            $conds[] = 'TABLE_NAME = ?';
            $values[] = $where['TABLE_NAME'];
        }

        $sql = 'SELECT * FROM ' . self::TABLE;
        if ($conds) {
            $sql .= ' WHERE ' . implode(' AND ', $conds);
        }
        $sql .= ' ORDER BY TABLE_NAME, SORT';

        $rs = Database::query($sql, $values);

        $triggers = [];
        while (lmbdb_fetch_row($rs)) {
            $triggers[] = self::fromRow($rs);
        }
        return $triggers;
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'table' => $this->tableName,
            'event' => $this->event->value,
            'position' => $this->position->value,
            'definition' => $this->definition,
            'active' => $this->active,
            'intern' => $this->intern,
            'sort' => $this->sort,
            'status' => $this->status->value,
            'statusName' => $this->status->name(),
            'kind' => $this->sqlTrigger ? 'db' : 'limbas',
            'vendor' => $this->vendor,
        ];
    }

    public function save(): bool
    {
        $this->normalize();
        return $this->id ? $this->update() : $this->insert();
    }

    private function insert(): bool
    {
        global $session, $DBA;

        $id = next_db_id(self::TABLE);
        $now = date('Y-m-d H:i:s');
        $name = self::generateName($this->tableName, $this->event->value, $this->position->value, $id);
        $vendor = lmb_substr($DBA['DB'], 0, 15);

        $sql = 'INSERT INTO ' . self::TABLE . ' (ID,ERSTDATUM,EDITDATUM,EDITUSER,ERSTUSER,NAME,TABLE_NAME,TYPE,'
            . 'TRIGGER_VALUE,DESCRIPTION,SORT,DBVENDOR,POSITION,STATUS,ACTIVE,INTERN,SQLTRIGGER) VALUES '
            . '(?,?,?,?,?,?,?,?,?,?,?,?,?,?,'
            . parse_db_bool($this->active ? 1 : 0) . ','
            . parse_db_bool($this->intern ? 1 : 0) . ','
            . parse_db_bool($this->sqlTrigger ? 1 : 0) . ')';

        $rs = Database::query($sql, [
            $id,
            $now,
            $now,
            intval($session['user_id'] ?? 0),
            intval($session['user_id'] ?? 0),
            $name,
            $this->tableName,
            $this->event->value,
            $this->definition,
            $this->description,
            $this->sort,
            $vendor,
            $this->position->value,
            $this->status->value,
        ]);

        if (!$rs) {
            return false;
        }

        $this->id = $id;
        $this->name = $name;
        $this->vendor = $vendor;
        $this->editDate = $now;
        $this->editUser = intval($session['user_id'] ?? 0);

        return true;
    }

    private function update(): bool
    {
        global $session;

        // NAME encodes table/event/position, so it has to follow them
        $name = self::generateName($this->tableName, $this->event->value, $this->position->value, $this->id);
        $now = date('Y-m-d H:i:s');
        $user = intval($session['user_id'] ?? 0);

        $rs = Database::query(
            'UPDATE ' . self::TABLE . ' SET DESCRIPTION = ?, TYPE = ?, POSITION = ?, TRIGGER_VALUE = ?,'
            . ' NAME = ?, SORT = ?, STATUS = ?, EDITDATUM = ?, EDITUSER = ?,'
            . ' ACTIVE = ' . parse_db_bool($this->active ? 1 : 0)
            . ' WHERE ID = ?',
            [
                $this->description,
                $this->event->value,
                $this->position->value,
                $this->definition,
                $name,
                $this->sort,
                $this->status->value,
                $now,
                $user,
                $this->id,
            ]
        );

        if (!$rs) {
            return false;
        }

        $this->name = $name;
        $this->editDate = $now;
        $this->editUser = $user;

        return true;
    }

    public function updateStatus(TriggerStatus $status): bool
    {
        if ($status === $this->status) {
            return true;
        }

        $this->status = $status;

        return (bool)Database::query(
            'UPDATE ' . self::TABLE . ' SET STATUS = ? WHERE ID = ?',
            [$status->value, $this->id]
        );
    }

    private function normalize(): void
    {
        $this->description = lmb_substr($this->description, 0, 50);
        $this->tableName = lmb_strtoupper(lmb_substr($this->tableName, 0, 50));
        $this->definition = lmb_substr($this->definition, 0, 4000);
    }

    public function delete(): bool
    {
        if ($this->intern) {
            return false;
        }
        return Database::delete(self::TABLE, ['ID' => $this->id]);
    }

    private static function generateName(string $table, string $type, string $position, int $id): string
    {
        return lmb_strtoupper(lmb_substr('LMB_TRG_' . md5($table . '_' . $type . '_' . $position . '_' . $id), 0, 18));
    }


    public function move(string $direction): bool
    {
        $ids = array_map(
            fn(Trigger $t) => $t->id,
            self::all(['SQLTRIGGER' => $this->sqlTrigger, 'INTERN' => false])
        );

        $pos = array_search($this->id, $ids, true);
        if ($pos === false) {
            return false;
        }

        $swap = $direction === 'up' ? $pos - 1 : $pos + 1;
        if ($swap < 0 || $swap >= count($ids)) {
            return true;
        }

        [$ids[$pos], $ids[$swap]] = [$ids[$swap], $ids[$pos]];

        foreach ($ids as $sort => $rowId) {
            Database::update(self::TABLE, ['SORT' => $sort], ['ID' => $rowId]);
        }

        $this->sort = $swap;
        return true;
    }
}
