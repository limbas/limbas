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

class Assignee implements JsonSerializable
{
    public function __construct(
        public readonly string $initials,
        public readonly string $name,
    )
    {
    }

    public static function fromName(string $name): self
    {
        $initials = '';
        foreach (explode(' ', $name) as $namePart) {
            $initials .= lmb_strtoupper($namePart[0] ?? '');
        }

        return new self($initials, $name);
    }

    public function jsonSerialize(): array
    {
        return ['short' => $this->initials, 'long' => $this->name];
    }
}
