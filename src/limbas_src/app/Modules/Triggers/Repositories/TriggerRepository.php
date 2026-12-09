<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

namespace Limbas\app\Modules\Triggers\Repositories;

use Limbas\app\Modules\Triggers\Models\Trigger;

/**
 * @todo: when LimbasModel get()/all() are lifted, move them here
 */
class TriggerRepository
{

    /**
     * @return Trigger[]
     */
    public function getDbTriggers(bool $intern = false): array
    {
        return Trigger::all(['SQLTRIGGER' => true, 'INTERN' => $intern]);
    }

    /**
     * @return Trigger[]
     */
    public function getLimbasTriggers(bool $intern = false): array
    {
        return Trigger::all(['SQLTRIGGER' => false, 'INTERN' => $intern]);
    }

    /**
     * @return Trigger[]
     */
    public function getByKind(bool $sqlTrigger, bool $intern = false): array
    {
        return Trigger::all(['SQLTRIGGER' => $sqlTrigger, 'INTERN' => $intern]);
    }

    /**
     * @return Trigger[]
     */
    public function getForTable(string $table, bool $sqlTrigger = true, bool $intern = false): array
    {
        return Trigger::all(['SQLTRIGGER' => $sqlTrigger, 'INTERN' => $intern, 'TABLE_NAME' => $table]);
    }

    public function find(int $id): ?Trigger
    {
        return Trigger::get($id);
    }

    /**
     * @return array<string, Trigger[]>
     */
    public function getGroupedByTable(bool $sqlTrigger, bool $intern = false): array
    {
        $grouped = [];
        foreach ($this->getByKind($sqlTrigger, $intern) as $trigger) {
            $grouped[$trigger->tableName][] = $trigger;
        }
        return $grouped;
    }

}
