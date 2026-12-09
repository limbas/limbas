<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

use Limbas\app\Modules\Kanban\Models\KanbanField;

/** @var int $gtabid */
?>

<div class="modal fade" id="kanban-card-modal" tabindex="-1" aria-labelledby="kanban-card-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="--bs-modal-width: 550px">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="kanban-card-modal-title"><?= e($gtab['desc'][$gtabid]) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div id="kanban-card-form" class="d-none">
                    <input type="hidden" id="kanban-card-id">

                    <div class="row mb-3">
                        <div class="col">
                            <label for="kanban-card-title" class="form-label mb-1"><?= KanbanField::TITLE->label($gtabid) ?></label>
                            <input type="text" class="form-control" id="kanban-card-title">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col">
                            <label for="kanban-card-status" class="form-label mb-1"><?= KanbanField::STATUS->label($gtabid) ?></label>
                            <select class="form-select" id="kanban-card-status"></select>
                        </div>
                        <div class="col">
                            <label for="kanban-card-tags" class="form-label mb-1"><?= KanbanField::TAGS->label($gtabid) ?></label>
                            <select class="form-select" id="kanban-card-tags" multiple size="4"></select>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col">
                            <label for="kanban-card-assigned" class="form-label mb-1"><?= KanbanField::ASSIGNED->label($gtabid) ?></label>
                            <select class="form-select" id="kanban-card-assigned" multiple size="4"></select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col">
                            <label for="kanban-card-description" class="form-label mb-1"><?= KanbanField::DESCRIPTION->label($gtabid) ?></label>
                            <textarea class="form-control" id="kanban-card-description" rows="4"></textarea>
                        </div>
                    </div>
                </div>

                <div id="kanban-card-legacy" class="d-none"></div>
            </div>

            <div class="modal-footer justify-content-between" id="kanban-card-modal-footer">
                <div>
                    <button type="button" class="btn btn-outline-danger d-none" id="kanban-card-delete">
                        <i class="fa-solid fa-trash"></i> <?= e($lang[160]) ?>
                    </button>
                    <button type="button" class="btn btn-outline-secondary d-none" id="kanban-card-archive">
                        <?= e($lang[1257]) ?>
                    </button>
                </div>
                <div>
                    <button type="button" class="btn btn-secondary" id="kanban-card-open">Details</button>
                    <button type="button" class="btn btn-primary" id="kanban-card-save"><?= e($lang[33]) ?></button>
                </div>
            </div>
        </div>
    </div>
</div>
