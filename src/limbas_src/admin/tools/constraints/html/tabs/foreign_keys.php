<?php

use Limbas\admin\tools\constraints\constraints\ForeignKey;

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
                    <th><?= $GLOBALS['lang'][2727] ?></th>
                    <th><?= $GLOBALS['lang'][2728] ?></th>
                    <th>rule</th>
                    <th data-orderable="false">
                        <input type="checkbox" class="constraint-checkall">
                    </th>
                </tr>
                </thead>
                <?php
                $constraints = ForeignKey::fromDbf();
                foreach ($constraints as $constraint) { ?>
                    <tr>
                        <td class="<?= $constraint->isLimbasInternal() ? '' : 'text-info' ?>">
                            <?= $constraint->name ?>
                        </td>
                        <td><?= $constraint->tableName ?></td>
                        <td><?= $constraint->columnName ?></td>
                        <td><?= $constraint->refTableName ?></td>
                        <td><?= $constraint->refColumnName ?></td>
                        <td><span class="<?= $constraint->rule !== 'restrict' ? "text-danger" : '' ?>"><?= $constraint->rule ?></span></td>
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
                        class="btn btn-outline-danger"
                        id="btn-delete-constraint"
                        data-url="<?= route('admin.constraints.delete') ?>">
                    <?= $GLOBALS['lang'][160] ?>
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>
