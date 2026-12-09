<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

namespace Limbas\app\Modules\Kanban\Models;

use Limbas\app\Modules\Kanban\DTOs\Assignee;
use Limbas\app\Modules\Kanban\DTOs\Card;
use Limbas\app\Modules\Kanban\DTOs\Tag;
use Limbas\lib\db\Database;

class Board
{
    /** status label => LMB_SELECT_W.ID */
    private ?array $statusIds = null;

    public function __construct(
        public readonly int $gtabid,
        public readonly array $gsr = [],
    )
    {
    }

    public function fieldId(KanbanField $field): ?int
    {
        return $field->fieldId($this->gtabid);
    }

    /**
     * @return Column[]
     */
    public function columns(): array
    {
        $sqlquery = "SELECT LMB_SELECT_W.ID, LMB_SELECT_W.WERT, LMB_SELECT_W.SORT, LMB_SELECT_W.KEYWORDS FROM LMB_CONF_FIELDS LEFT JOIN LMB_SELECT_W ON LMB_SELECT_W.POOL = LMB_CONF_FIELDS.SELECT_POOL WHERE TAB_ID = " . $this->gtabid . " AND UPPER(FIELD_NAME) = '" . KanbanField::STATUS->value . "'";
        $rs = Database::query($sqlquery);

        $columns = [];
        while (lmbdb_fetch_row($rs)) {
            $columns[lmbdb_result($rs, 'SORT')] = Column::status(
                (string)lmbdb_result($rs, 'id'),
                (string)lmbdb_result($rs, 'WERT'),
                (string)lmbdb_result($rs, 'KEYWORDS'),
            );
        }
        ksort($columns);

        return array_values($columns);
    }

    public function statusId(string $status): int
    {
        if ($status === '') {
            return 0;
        }

        if ($this->statusIds === null) {
            $this->statusIds = [];
            $sqlquery = "SELECT LMB_SELECT_W.ID AS SID, LMB_SELECT_W.WERT FROM LMB_CONF_FIELDS LEFT JOIN LMB_SELECT_W ON LMB_SELECT_W.POOL = LMB_CONF_FIELDS.SELECT_POOL WHERE TAB_ID = " . $this->gtabid . " AND UPPER(FIELD_NAME) = '" . KanbanField::STATUS->value . "'";
            $rs = Database::query($sqlquery);
            while (lmbdb_fetch_row($rs)) {
                $this->statusIds[(string)lmbdb_result($rs, 'WERT')] = (int)lmbdb_result($rs, 'SID');
            }
        }

        return $this->statusIds[$status] ?? 0;
    }

    /**
     * @return Card[]
     */
    public function cards(?int $id = null): array
    {
        $gsr = $this->gsr;
        if ($id !== null) {
            $gsr[$this->gtabid]['ID'] = $id;
        }

        $filter = [];
        $filter['order'][$this->gtabid][0] = [$this->gtabid, $this->fieldId(KanbanField::SORT), 'ASC'];
        $gresult = get_gresult($this->gtabid, 1, $filter, $gsr, null);

        $cards = [];
        foreach ($gresult[$this->gtabid]['id'] as $datakey => $cardId) {
            $cards[] = $this->buildCard($datakey, (int)$cardId, $gresult);
        }

        return $cards;
    }

    public function card(int $id): ?Card
    {
        $cards = $this->cards($id);

        return $cards ? array_shift($cards) : null;
    }

    private function buildCard(int|string $datakey, int $cardId, array $gresult): Card
    {
        $status = $gresult[$this->gtabid][$this->fieldId(KanbanField::STATUS)][$datakey] ?? '';
        $title = $gresult[$this->gtabid][$this->fieldId(KanbanField::TITLE)][$datakey] ?? '';

        $tags = [];
        $row = cftyp_10($datakey, $this->fieldId(KanbanField::TAGS), $this->gtabid, 4, $gresult);
        $colors = $row['keyword'];
        unset($row['keyword']);
        foreach ($row as $key => $tag) {
            $tags[] = new Tag($tag, ($colors[$key] ?? null) ?: Tag::DEFAULT_COLOR);
        }

        $assigned = [];
        $row = cftyp_21($datakey, $this->fieldId(KanbanField::ASSIGNED), $this->gtabid, 4, $gresult);
        if (is_array($row) && lmb_count($row) > 0) {
            foreach ($row['name'] as $name) {
                $assigned[] = Assignee::fromName($name);
            }
        }

        return new Card(
            $cardId,
            $this->statusId((string)$status),
            (string)$title,
            $tags,
            $assigned,
            $this->buildFilters($datakey, $gresult, $assigned),
        );
    }

    private function buildFilters(int|string $datakey, array $gresult, array $assigned): array
    {
        global $gfield;

        $filters = [];
        foreach (KanbanField::filterable() as $field) {
            $fieldId = $this->fieldId($field);
            $dataType = $gfield[$this->gtabid]['data_type'][$fieldId];
            $fieldName = lmb_strtolower($gfield[$this->gtabid]['field_name'][$fieldId]);

            switch ($dataType) {
                case 18:
                    $filters[$fieldName] = [];
                    $row = cftyp_10($datakey, $fieldId, $this->gtabid, 4, $gresult);
                    unset($row['keyword']);
                    foreach ($row as $value) {
                        $filters[$fieldName][] = lmb_strtolower($value);
                    }
                    break;
                case 38:
                    $filters[$fieldName] = [];
                    $row = cftyp_21($datakey, $fieldId, $this->gtabid, 4, $gresult);
                    if (is_array($row) && lmb_count($row) > 0) {
                        foreach ($row['id'] as $key => $id) {
                            $filters[$fieldName][] = $row['typ'][$key][0] . $id;
                        }
                    }
                    if (lmb_count($assigned) <= 0 && $field === KanbanField::ASSIGNED) {
                        $filters[$fieldName][] = 'n';
                    }
                    break;
                default:
                    $filters[$fieldName] = lmb_strtolower($gresult[$this->gtabid][$fieldId][$datakey]);
            }
        }

        return $filters;
    }

    public function dropCard(int $id, int $statusId, string $order): void
    {
        $this->updateCardStatus($id, $statusId);
        $this->updateCardOrder($order);
    }

    public function updateCardStatus(int $id, int $statusId): bool
    {
        $rs = Database::query("SELECT WERT FROM LMB_SELECT_W WHERE ID = " . $statusId);
        $status = '';
        while (lmbdb_fetch_row($rs)) {
            $status = lmbdb_result($rs, 'WERT');
        }

        $update = ["{$this->gtabid},{$this->fieldId(KanbanField::STATUS)},$id" => $status];

        return (bool)update_data($update);
    }

    /**
     * @param string $order comma separated card ids, in their new order
     */
    public function updateCardOrder(string $order): bool
    {
        $update = [];
        foreach (explode(',', $order) as $sort => $id) {
            $update["{$this->gtabid},{$this->fieldId(KanbanField::SORT)},$id"] = $sort;
        }

        return (bool)update_data($update);
    }

    /**
     * @return int the new card id, or 0 on failure
     */
    public function addCard(int $statusId): int
    {
        lmb_StartTransaction();

        $id = new_record($this->gtabid);
        if (!$id || !$this->updateCardStatus($id, $statusId)) {
            lmb_EndTransaction(0);
            return 0;
        }

        lmb_EndTransaction(1);

        return $id;
    }

    public function deleteCard(int $id, bool $archive = false): bool
    {
        return (bool)del_data($this->gtabid, $id, $archive ? 'hide' : 'delete', false);
    }

    /**
     * @return array<int, array{id:int, label:string, color:string}>
     */
    public function selectOptions(KanbanField $field): array
    {
        global $gfield;

        $pool = (int)($gfield[$this->gtabid]['select_pool'][$this->fieldId($field)] ?? 0);
        if (!$pool) {
            return [];
        }

        $rs = Database::query("SELECT ID, WERT, KEYWORDS FROM LMB_SELECT_W WHERE POOL = $pool AND HIDE = " . LMB_DBDEF_FALSE . " ORDER BY SORT, WERT");

        $options = [];
        while (lmbdb_fetch_row($rs)) {
            $options[] = [
                'id' => (int)lmbdb_result($rs, 'ID'),
                'label' => (string)lmbdb_result($rs, 'WERT'),
                'color' => (string)lmbdb_result($rs, 'KEYWORDS'),
            ];
        }

        return $options;
    }

    /**
     * @return int[]
     */
    public function tagIds(int $cardId): array
    {
        $fieldId = (int)$this->fieldId(KanbanField::TAGS);
        $rs = Database::query("SELECT W_ID FROM LMB_SELECT_D WHERE TAB_ID = {$this->gtabid} AND FIELD_ID = $fieldId AND DAT_ID = $cardId");

        $ids = [];
        while (lmbdb_fetch_row($rs)) {
            $ids[] = (int)lmbdb_result($rs, 'W_ID');
        }

        return $ids;
    }

    /**
     * @return string[]
     */
    public function assigneeKeys(int $cardId): array
    {
        $fieldId = (int)$this->fieldId(KanbanField::ASSIGNED);
        $rs = Database::query("SELECT UGID, TYP FROM LMB_UGLST WHERE TABID = {$this->gtabid} AND FIELDID = $fieldId AND DATID = $cardId");

        $keys = [];
        while (lmbdb_fetch_row($rs)) {
            $keys[] = lmb_strtolower((string)lmbdb_result($rs, 'TYP')) . (int)lmbdb_result($rs, 'UGID');
        }

        return $keys;
    }

    public function cardForm(int $cardId): array
    {
        $gresult = get_gresult($this->gtabid, 1, null, null, null, null, $cardId);
        $value = fn(KanbanField $field) => (string)($gresult[$this->gtabid][$this->fieldId($field)][0] ?? '');

        return [
            'id' => $cardId,
            'values' => [
                'title' => $value(KanbanField::TITLE),
                'description' => $value(KanbanField::DESCRIPTION),
                'status' => $value(KanbanField::STATUS),
                'tags' => $this->tagIds($cardId),
                'assigned' => $this->assigneeKeys($cardId),
            ],
            'options' => [
                'status' => $this->selectOptions(KanbanField::STATUS),
                'tags' => $this->selectOptions(KanbanField::TAGS),
            ],
        ];
    }

    /**
     * @param array{title?:string, description?:string, status?:string, tags?:int[], assigned?:string[]} $input
     */
    public function saveCard(int $cardId, array $input): bool
    {
        $descriptor = fn(KanbanField $field) => "{$this->gtabid},{$this->fieldId($field)},$cardId";

        $update = [];
        $scalarFields = [
            ['title', KanbanField::TITLE],
            ['description', KanbanField::DESCRIPTION],
            ['status', KanbanField::STATUS],
        ];
        foreach ($scalarFields as [$key, $field]) {
            if (array_key_exists($key, $input)) {
                $update[$descriptor($field)] = (string)$input[$key];
            }
        }
        if (array_key_exists('tags', $input)) {
            $update[$descriptor(KanbanField::TAGS)] = array_map('intval', $input['tags']);
        }

        $success = !$update || (bool)update_data($update);

        if (array_key_exists('assigned', $input)) {
            $success = $this->syncAssignees($cardId, array_map('strval', $input['assigned'])) && $success;
        }

        return $success;
    }

    /**
     * @param string[] $wanted "u12" / "g3"
     */
    private function syncAssignees(int $cardId, array $wanted): bool
    {
        $current = $this->assigneeKeys($cardId);
        $toggles = array_merge(array_diff($wanted, $current), array_diff($current, $wanted));

        $descriptor = "{$this->gtabid},{$this->fieldId(KanbanField::ASSIGNED)},$cardId";
        $success = true;

        foreach ($toggles as $key) {
            $type = lmb_strtolower(substr($key, 0, 1));
            $id = (int)substr($key, 1);
            if (!$id || ($type !== 'u' && $type !== 'g')) {
                continue;
            }

            // uftyp_21 expects "<id>_<u|g>"
            $success = (bool)update_data([$descriptor => "{$id}_{$type}"]) && $success;
        }

        return $success;
    }
}
