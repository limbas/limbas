<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

namespace Limbas\app\Modules\Kanban\Models;

enum KanbanField: string
{
    case STATUS = 'STATUS';
    case TITLE = 'TITLE';
    case DESCRIPTION = 'DESCRIPTION';
    case TAGS = 'TAGS';
    case SORT = 'SORT';
    case ASSIGNED = 'ASSIGNED';

    public function fieldId(int $gtabid): ?int
    {
        global $gfield;

        $fieldId = $gfield[$gtabid]['argresult_name'][$this->value] ?? null;

        return $fieldId === null ? null : (int)$fieldId;
    }

    public function label(int $gtabid): string
    {
        global $gfield;

        return e($gfield[$gtabid]['spelling'][$this->fieldId($gtabid)] ?? $this->value);
    }

    /**
     * The fields a card can be filtered by, in display order.
     *
     * @return KanbanField[]
     */
    public static function filterable(): array
    {
        return [self::STATUS, self::TAGS, self::ASSIGNED, self::TITLE];
    }
}
