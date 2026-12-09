<?php

use Limbas\admin\tools\constraints\constraints\IntegrityField;

/** @var IntegrityField $integrityField */

?>

<table class="table table-sm table-striped table-hover mb-0 table-integrity">
    <thead>
    <tr>
        <th><?= $GLOBALS['lang'][1460] ?></th>
        <th><?= $GLOBALS['lang'][168] ?></th>
        <th><?= $GLOBALS['lang'][164] . ' (' . $GLOBALS['lang'][1146] . ')' ?></th>
        <th><?= $GLOBALS['lang'][2235] . ' (' . $GLOBALS['lang'][1146] . ')' ?></th>
        <th><?= $GLOBALS['lang'][164] . ' (' . $GLOBALS['lang'][1147] . ')' ?></th>
        <th><?= $GLOBALS['lang'][2235] . ' (' . $GLOBALS['lang'][1147] . ')' ?></th>
        <th>Violation</th>
        <th>Missing ID</th>
    </tr>
    </thead>
    <?php
    $constraints = $integrityField->getViolations();
    foreach ($constraints as $constraint) { ?>
        <tr>
            <td><?= $constraint->relationTable ?></td>
            <td><?= $constraint->fieldName ?></td>
            <td><?= $constraint->leftTableName ?></td>
            <td>
                <?php
                if ($constraint->violationType == 'dangling_left' || $constraint->violationType == 'orphan') { ?>
                    <span class="badge bg-danger"><?= 'missing id: ' . $constraint->leftValue ?></span>
                <?php } else { ?>
                    <?= $constraint->leftValue ?>
                <?php }
                ?>
            </td>
            <td><?= $constraint->rightTableName ?></td>
            <td>
                <?php
                if ($constraint->violationType == 'dangling_right' || $constraint->violationType == 'orphan') { ?>
                    <span class="badge bg-danger"><?= 'missing id: ' . $constraint->rightValue ?></span>
                <?php } else { ?>
                    <?= $constraint->rightValue ?>
                <?php }
                ?>
            </td>
            <td>
                <?php
                $badgeClass = match ($constraint->violationType) {
                    'dangling_left'  => 'bg-warning text-dark',
                    'dangling_right' => 'bg-secondary',
                    'orphan'         => 'bg-danger',
                    default          => 'bg-light text-dark',
                };
                ?>
                <span class="badge <?= $badgeClass ?>"><?= $constraint->relationType . ' ' . $constraint->violationType ?></span>
            </td>
            <td><?= $constraint->offendingId ?></td>
        </tr>
    <?php } ?>
</table>