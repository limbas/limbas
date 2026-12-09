<?php

use Limbas\admin\tools\constraints\constraints\IntegrityField;

?>

<div class="container-fluid">
    <div class="row">
        <div class="col px-2">
            <table class="table table-sm table-striped table-hover mb-0 table-constraint">
                <thead>
                <tr>
                    <th></th>
                    <th><?= $GLOBALS['lang'][168] ?></th>
                    <th><?= $GLOBALS['lang'][164] . ' (' . $GLOBALS['lang'][1146] . ')' ?></th>
                    <th><?= $GLOBALS['lang'][164] . ' (' . $GLOBALS['lang'][1147] . ')' ?></th>
                    <th><?= $GLOBALS['lang'][941] ?></th>
                    <th><input type="checkbox" class="constraint-checkall"</th>
                </tr>
                </thead>
                <tbody>
                <?php
                    $integrityFields = IntegrityField::getAll();
                    foreach ($integrityFields as $integrityField) { ?>
                        <tr>
                            <td data-url="<?= route('admin.constraints.integrity', ['conffieldid' => $integrityField->confFieldId]) ?>"></td>
                            <td><label for="constraintField-<?= $integrityField->confFieldId ?>"></label><?= $integrityField->fieldName ?></td>
                            <td><?= $integrityField->leftTable ?></td>
                            <td><?= $integrityField->rightTable ?></td>
                            <td class="violation-indicator">
                            <?php if ($integrityField->hasViolation) { ?>
                                <?php /* invisible 1/0 for DataTable ordering */ ?>
                                <div class="d-none">1</div>
                                <i class="fa-solid fa-circle-xmark text-danger"></i>
                            <?php } else { ?>
                                <div class="d-none">0</div>
                                <i class="fa-solid fa-circle-check text-success"></i>
                            <?php } ?>
                            </td>
                            <td>
                                <input
                                        type="checkbox"
                                        name="constraint[]"
                                        <?= $integrityField->hasViolation ? '' : 'disabled' ?>
                                        id="constraintField-<?= $integrityField->confFieldId ?>"
                                        data-conffieldid="<?= $integrityField->confFieldId ?>"
                                        data-fieldname="<?= $integrityField->fieldName ?>"
                                        data-lefttable="<?= $integrityField->leftTable ?>"
                                        data-righttable="<?= $integrityField->rightTable ?>"
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="row mb-2">
        <div class="col d-flex justify-content-end">
            <?php if ($integrityFields) : ?>
                <button
                        type="button"
                        class="btn btn-outline-danger"
                        id="btn-delete-constraint"
                        data-url="<?= route('admin.constraints.delete') ?>"
                        data-mode="delete">
                    <?= $GLOBALS['lang'][160] ?>
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>