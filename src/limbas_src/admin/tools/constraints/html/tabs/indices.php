<?php

use Limbas\admin\tools\constraints\constraints\Index;

?>
<div class="container-fluid">
    <div class="row">
        <div class="col px-2">
            <table class="table table-sm table-striped table-hover mb-0 table-constraint">
                <thead>
                <tr>
                    <th><?= $GLOBALS['lang'][4] ?></th>
                    <th><?= $GLOBALS['lang'][164] ?></th>
                    <th><?= $GLOBALS['lang'][168] ?></th>
                    <th>unique</th>
                    <th><?= $GLOBALS['lang'][1856] ?></th>
                    <th data-orderable="false">
                        <input type="checkbox" class="constraint-checkall">
                    </th>
                </tr>
                </thead>
                <?php
                $constraints = Index::fromDbf();
                foreach ($constraints as $constraint) { ?>
                    <tr>
                        <td class="<?= $constraint->isLimbasInternal() ? '' : 'text-info' ?>"><?= $constraint->name ?></td>
                        <td><?= $constraint->tableName ?></td>
                        <td><?= $constraint->columnName ?></td>
                        <td><?= $constraint->isUnique ?></td>
                        <td><?= $constraint->used ?></td>
                        <td>
                            <input
                                    type="checkbox"
                                    name="constraint[]"
                                    data-constraintname="<?= $constraint->name ?>"
                                    data-tablename="<?= $constraint->tableName ?>"
                                    data-columnName="<?= $constraint->columnName ?>">
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>
    </div>
    <div class="row mb-2">
        <div class="col d-flex justify-content-end">
            <?php if ($constraints) : ?>
                <button
                        type="button"
                        class="btn btn-outline-danger me-2"
                        id="btn-delete-constraint"
                        data-url="<?= route('admin.constraints.delete') ?>">
                    <?= $GLOBALS['lang'][160] ?>
                </button>
                <button type="button" class="btn btn-primary" id="btn-rebuild-constraints"><?= $GLOBALS['lang'][1858] ?></button>
            <?php endif; ?>
        </div>
    </div>
</div>