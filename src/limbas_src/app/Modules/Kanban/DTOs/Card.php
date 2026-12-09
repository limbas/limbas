<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

namespace Limbas\app\Modules\Kanban\DTOs;

use JsonSerializable;

class Card implements JsonSerializable
{
    /**
     * @param Tag[] $tags
     * @param Assignee[] $assigned
     * @param array $filters field name => scalar value, or list of values for multi-value fields
     */
    public function __construct(
        public readonly int $id,
        public readonly int $status,
        public readonly string $title,
        public readonly array $tags = [],
        public readonly array $assigned = [],
        public readonly array $filters = [],
    )
    {
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'title' => $this->title,
            'tags' => $this->tags,
            'assigned' => $this->assigned,
            'filters' => $this->filters,
        ];
    }
}
