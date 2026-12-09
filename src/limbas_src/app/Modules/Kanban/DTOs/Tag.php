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

class Tag implements JsonSerializable
{
    public const DEFAULT_COLOR = '#bbbbbb';

    public function __construct(
        public readonly string $label,
        public readonly string $color = self::DEFAULT_COLOR,
    )
    {
    }

    public function jsonSerialize(): array
    {
        return ['tag' => $this->label, 'color' => $this->color];
    }
}
