<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

use Limbas\app\Areas\User\Kanban\Controllers\KanbanController;

/** @var KanbanController $controller */
/** @var int $gtabid */

$filterFields = $controller->filterFields();
$showDefaultSearch = (bool)($gtab['params2'][$gtabid]['showdefaultsearch'] ?? false);

$item = function (array $item) {
    $style = $item['color'] !== '' ? ' style="background-color: ' . e($item['color']) . '"' : '';
    $icon = $item['icon'] !== '' ? '<i class="fa-solid fa-sm ' . e($item['icon']) . '"></i> ' : '';

    return '<div class="filter-item cursor-pointer d-flex align-items-center gap-1" data-ftype="list" data-factive="0"'
        . ' data-fvalue="' . e($item['value']) . '"' . $style . '>'
        . '<span class="name flex-grow-1">' . $icon . e($item['label']) . '</span>'
        . '<span class="counter badge bg-secondary rounded-pill"></span></div>';
};
?>

<div class="collapse collapse-horizontal show kanban-filter-panel" id="kanban-filter-panel">
    <div class="kanban-filter-panel-inner border rounded p-2 h-100 overflow-auto">

        <div id="active-filters" class="d-flex flex-wrap"></div>

        <form action="main.php" method="post" name="formKanban" id="formKanban" onsubmit="return false;">
            <input type="hidden" name="action" value="kanban">
            <input type="hidden" name="gtabid" value="<?= $gtabid ?>">

            <div class="accordion" id="kanban-filter-acc">
                <?php foreach ($filterFields as $field) { ?>
                    <?php $target = 'kanban-filter-' . $field['name']; ?>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#<?= e($target) ?>"
                                    aria-expanded="false" aria-controls="<?= e($target) ?>">
                                <?= e($field['desc']) ?>
                                <span class="filter-active-count badge rounded-pill bg-warning text-dark ms-2 d-none"></span>
                            </button>
                        </h2>
                        <div id="<?= e($target) ?>" class="accordion-collapse collapse" data-bs-parent="#kanban-filter-acc">
                            <div class="accordion-body p-1 filter-list" data-filter="<?= e($field['name']) ?>">
                                <?php if ($field['type'] === 'text') { ?>
                                    <div class="filter-item" data-ftype="text">
                                        <div class="input-group input-group-sm">
                                            <input type="text" class="form-control">
                                            <button class="btn btn-outline-secondary" type="button" title="<?= e($lang[1875]) ?>">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </div>
                                    </div>
                                <?php } else { ?>
                                    <?php foreach ($field['items'] as $filterItem) { echo $item($filterItem); } ?>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                <?php } ?>

                <?php if ($showDefaultSearch) { ?>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#kanban-filter-default"
                                    aria-expanded="false" aria-controls="kanban-filter-default">
                                <?= e($lang[421]) ?>
                            </button>
                        </h2>
                        <div id="kanban-filter-default" class="accordion-collapse collapse" data-bs-parent="#kanban-filter-acc">
                            <div class="accordion-body">
                                <?= $controller->getDefaultFilter() ?>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </form>

        <div class="d-flex mt-2 gap-2 justify-content-evenly">
            <button class="btn btn-sm btn-primary" type="button" onclick="limbasDetailSearch(event,this,'<?= $gtabid ?>','','')"><?= e($lang[773]) ?></button>
            <button class="btn btn-sm btn-secondary" type="button" onclick="kanban_filter_reset()"><?= e($lang[1875]) ?></button>
        </div>

    </div>
</div>
