<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

use Limbas\app\Modules\Kanban\Models\Column;

/** @var Column[] $columns */
/** @var bool $canAddCards */

?>

<div class="kanban-wrapper d-flex w-100 mw-100 overflow-auto">
    <div class="kanban">

        <div class="kanban-header d-flex flex-row">
            <?php foreach ($columns as $column) { ?>
                <div class="kanban-column kanban-column-header d-flex justify-content-between align-items-center"
                     style="border-color: <?= e($column->color) ?>">
                    <div class="col-title"><?= e($column->title) ?></div>
                    <?php if ($canAddCards) { ?>
                        <div class="col-add cursor-pointer" data-status="<?= e($column->id) ?>">
                            <i class="fa-solid fa-square-plus"></i>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>

        <div class="kanban-body d-flex flex-row">
            <?php foreach ($columns as $index => $column) { ?>
                <div class="kanban-column kanban-sort"
                     id="kanban<?= $index ?>"
                     data-status="<?= e($column->id) ?>"
                     data-statustitle="<?= e($column->title) ?>"></div>
            <?php } ?>
        </div>

    </div>
</div>
