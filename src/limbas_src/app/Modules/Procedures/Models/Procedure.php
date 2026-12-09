<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

namespace Limbas\app\Modules\Procedures\Models;

use InvalidArgumentException;
use JsonSerializable;
use Limbas\lib\db\Database;
use Limbas\lib\db\functions\Dbf;
use Limbas\lib\LimbasModel;

class Procedure extends LimbasModel implements JsonSerializable
{
    public function __construct(
        public string $id,
        public string $name,
        public string $type,
        public string $returnType,
        public string $language,
        public string $source
    )
    {
    }

    public static function get(int $id): ?Procedure
    {
        return null;
    }

    public static function all(array $where = []): array
    {
        global $DBA;

        if ($unsupported = array_diff(array_keys($where), ['NAME'])) {
            throw new InvalidArgumentException('unsupported filter: ' . implode(', ', $unsupported));
        }

        $name = isset($where['NAME']) ? (string)$where['NAME'] : null;
        $rs = Database::query(Dbf::getProceduresSql($DBA["DBSCHEMA"], $name));

        $procedures = [];
        while (lmbdb_fetch_row($rs)) {
            $procedure = new self(
                (string)lmbdb_result($rs, "PROCEDUREID"),
                (string)lmbdb_result($rs, "PROCEDURENAME"),
                (string)lmbdb_result($rs, "PROCEDURETYPE"),
                (string)lmbdb_result($rs, "RETURNTYPE"),
                (string)lmbdb_result($rs, "LANGUAGE"),
                (string)lmbdb_result($rs, "DEFINITION")
            );

            if ($procedure->isLimbasInternal()) {
                continue;
            }

            $procedures[] = $procedure;
        }

        return $procedures;
    }

    private function isLimbasInternal(): bool
    {
        return strtolower(substr($this->name, 0, 4)) === 'lmb_';
    }

    public static function distinctValues(array $procedures, string $property): array
    {
        return array_values(array_unique(array_map(fn(Procedure $p) => $p->$property, $procedures)));
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'returnType' => $this->returnType,
            'language' => $this->language,
            'source' => $this->source,
        ];
    }

    public function save(): bool
    {
        return false;
    }

    public function delete(): bool
    {
        return false;
    }
}
