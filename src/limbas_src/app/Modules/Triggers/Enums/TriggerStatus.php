<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

namespace Limbas\app\Modules\Triggers\Enums;

enum TriggerStatus: string
{
    case Unchecked = 'unchecked';
    case Empty = 'empty';
    case Valid = 'valid';
    case SyntaxError = 'syntax_error';
    case DatabaseError = 'database_error';

    public static function parse(?string $value): ?self
    {
        return $value === null ? null : self::tryFrom(lmb_strtolower(trim($value)));
    }

    public function name(): string
    {
        global $lang;

        $label = match ($this) {
            self::Unchecked => $lang[3256] ?? null,
            self::Empty => $lang[3260] ?? null,
            self::Valid => $lang[3257] ?? null,
            self::SyntaxError => $lang[3258] ?? null,
            self::DatabaseError => $lang[3259] ?? null,
        };

        return $label ?: $this->value;
    }
}
