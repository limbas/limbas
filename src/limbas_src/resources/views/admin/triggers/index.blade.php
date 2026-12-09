@extends('layouts.default')
@php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

use Limbas\app\Modules\Triggers\Models\Trigger;

/** @var array<string,Trigger[]> $triggers */
/** @var string[] $tables */
/** @var int $triggerTyp   1 = DB triggers, 2 = Limbas triggers */
/** @var bool $showsystr */

$lang = $GLOBALS['lang'];
$userdat = $GLOBALS['userdat'] ?? [];

$editorMode = $triggerTyp == 1 ? 'text/x-sql' : 'text/x-php';

$statusClass = [
    'valid'          => 'text-bg-success',
    'syntax_error'   => 'text-bg-danger',
    'database_error' => 'text-bg-danger',
    'empty'          => 'text-bg-secondary',
    'unchecked'      => 'text-bg-secondary',
];
$colCount = $triggerTyp == 2 ? 9 : 8;
@endphp

@section('content')

<link rel="stylesheet" type="text/css" href="@asset('assets/vendor/codemirror/lib/codemirror.css')"/>
<style>
    .trigger-definition .CodeMirror {
        height: 250px;
        resize: vertical;
        overflow: hidden;
        border: 1px solid var(--bs-border-color);
    }
</style>

<div class="container-fluid p-3">
    <input type="hidden" id="add_trigger_kind" value="<?= $triggerTyp == 1 ? 'db' : 'limbas' ?>">

    <ul class="nav nav-tabs">
        <?php # todo: check if trigger_typ parameter can be moved into route() ?>
        <?php if ($triggerTyp == 1): ?>
            <li class="nav-item"><a class="nav-link active bg-contrast" href="#"><?= $lang[2450] ?></a></li>
            <li class="nav-item"><a class="nav-link" href="<?= route('admin.triggers.index') ?>?trigger_typ=2"><?= $lang[2451] ?></a></li>
        <?php else: ?>
            <li class="nav-item"><a class="nav-link" href="<?= route('admin.triggers.index') ?>?trigger_typ=1"><?= $lang[2450] ?></a></li>
            <li class="nav-item"><a class="nav-link active bg-contrast" href="#"><?= $lang[2451] ?></a></li>
        <?php endif; ?>
    </ul>

    <div class="tab-content border border-top-0 bg-contrast">
        <div class="tab-pane active">
            <table class="table table-sm table-striped mb-0">
                <thead>
                <tr>
                    <th class="border-top-0"><?= $lang[4] ?></th>
                    <th class="border-top-0"><?= $lang[2270] ?></th>
                    <th class="border-top-0"><?= $lang[2271] ?></th>
                    <th class="border-top-0"><?= $lang[925] ?></th>
                    <th class="border-top-0"><?= $lang[2269] ?></th>
                    <th class="border-top-0">aktiv</th>
                    <th class="border-top-0">status</th>
                    <?= ($triggerTyp == 2) ? '<th class="border-top-0">order</th>' : '' ?>
                    <th class="border-top-0"></th>
                </tr>
                </thead>

                <?php foreach ($triggers as $tableName => $group): ?>
                    <tr class="table-section"><td colspan="<?= $colCount ?>"><?= $lang[164] ?>: <span class="fw-bold"><?= e($tableName) ?></span></td></tr>

                    <?php foreach ($group as $trigger): ?>
                        <tr id="trigger_<?= $trigger->id ?>"
                            data-id="<?= $trigger->id ?>"
                            data-url="<?= route('admin.triggers.update', ['id' => $trigger->id]) ?>"
                            <?= $trigger->intern ? 'class="table-warning"' : '' ?>>
                            <td><?= e($trigger->description) ?></td>
                            <td><?= get_date($trigger->editDate, 1) ?></td>
                            <td><?= e($userdat['bezeichnung'][$trigger->editUser] ?? '') ?></td>
                            <td><?= e($trigger->position->value . ' ' . $trigger->event->value) ?></td>
                            <td><i class="lmb-icon lmb-pencil" style="cursor:pointer" data-trigger-toggle="<?= $trigger->id ?>"></i></td>
                            <td><input type="checkbox" id="active_<?= $trigger->id ?>" data-trigger-active="<?= $trigger->id ?>" <?= $trigger->active ? 'checked' : '' ?>></td>
                            <td>
                                <span class="badge <?= $statusClass[$trigger->status->value] ?? 'text-bg-secondary' ?>"
                                      id="status_<?= $trigger->id ?>"><?= e($trigger->status->name()) ?></span>
                            </td>

                            <?php if ($triggerTyp == 2): ?>
                                <td>
                                    <?php if (!$trigger->intern): ?>
                                        <i class="lmb-icon lmb-long-arrow-up" style="cursor:pointer"
                                           data-trigger-move="up" data-url="<?= route('admin.triggers.move', ['id' => $trigger->id]) ?>"></i>
                                        <i class="lmb-icon lmb-long-arrow-down" style="cursor:pointer"
                                           data-trigger-move="down" data-url="<?= route('admin.triggers.move', ['id' => $trigger->id]) ?>"></i>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>

                            <td>
                                <?php if (!$trigger->intern): ?>
                                    <i class="fas fa-times cursor-pointer link-danger"
                                       data-trigger-delete="<?= $trigger->id ?>"
                                       data-url="<?= route('admin.triggers.delete', ['id' => $trigger->id]) ?>"></i>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <tr id="definition_<?= $trigger->id ?>" class="trigger-definition" data-id="<?= $trigger->id ?>"
                            style="display:<?= $trigger->definition ? 'none' : '' ?>">
                            <td colspan="<?= $colCount ?>">
                                <textarea <?= $trigger->intern ? 'readonly' : '' ?> class="form-control"
                                          data-mode="<?= $editorMode ?>"
                                          style="width:100%;height:100px;overflow:visible;"><?= e($trigger->definition) ?></textarea>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>

                <tfoot>
                    <tr class="border-bottom border-top">
                        <td colspan="<?= $colCount ?>" class="text-end">
                            <?php if ($triggerTyp == 1): ?>
                                show system trigger <input type="checkbox" id="showsystr" <?= $showsystr ? 'checked' : '' ?>>&nbsp;&nbsp;
                                <button class="btn btn-sm btn-warning" type="button" id="btn-trigger-sync"
                                        data-url="<?= route('admin.triggers.sync') ?>"><?= $lang[3224] ?></button>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-primary" type="button" id="btn-trigger-save"><?= $lang[842] ?></button>
                        </td>
                    </tr>

                    <tr>
                        <td><input class="form-control form-control-sm" type="text" id="add_trigger_name"></td>
                        <td colspan="2">
                            <select id="add_trigger_table" class="form-select form-select-sm">
                                <option></option>
                                <?php foreach ($tables as $table): ?>
                                    <option><?= e($table) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select id="add_trigger_pos" class="form-select form-select-sm">
                                <option value="AFTER">AFTER</option>
                                <option value="BEFORE">BEFORE</option>
                            </select>
                        </td>
                        <td>
                            <select id="add_trigger_type" class="form-select form-select-sm">
                                <option value="INSERT">INSERT</option>
                                <option value="UPDATE">UPDATE</option>
                                <option value="DELETE">DELETE</option>
                                <?php if($triggerTyp == 2){?>
                                <optgroup label="Status">
                                <option value="TRASH">TRASH</option>
                                <option value="ARCHIVE">ARCHIVE</option>
                                <option value="RESTORE">RESTORE</option>
                                </optgroup>
                                <?php } ?>
                            </select>
                        </td>
                        <td colspan="4" class="text-end">
                            <button class="btn btn-sm btn-primary" type="button" id="btn-trigger-add"
                                    data-url="<?= route('admin.triggers.store') ?>"><?= $lang[540] ?></button>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script type="text/javascript" src="@asset('assets/vendor/codemirror/lib/codemirror.js')"></script>
<script type="text/javascript" src="@asset('assets/vendor/codemirror/addon/edit/matchbrackets.js')"></script>
<script type="text/javascript" src="@asset('assets/vendor/codemirror/mode/sql/sql.js')"></script>
<?php if ($triggerTyp == 2): ?>
    <script type="text/javascript" src="@asset('assets/vendor/codemirror/mode/xml/xml.js')"></script>
    <script type="text/javascript" src="@asset('assets/vendor/codemirror/mode/javascript/javascript.js')"></script>
    <script type="text/javascript" src="@asset('assets/vendor/codemirror/mode/css/css.js')"></script>
    <script type="text/javascript" src="@asset('assets/vendor/codemirror/mode/htmlmixed/htmlmixed.js')"></script>
    <script type="text/javascript" src="@asset('assets/vendor/codemirror/mode/clike/clike.js')"></script>
    <script type="text/javascript" src="@asset('assets/vendor/codemirror/mode/php/php.js')"></script>
<?php endif; ?>
<script type="text/javascript" src="@versionedAsset('assets/js/admin/triggers/triggers.js')"></script>

@endsection
