<?php

use Limbas\admin\tools\constraints\constraints\PrimaryKey;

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
                </tr>
                </thead>
                <?php
                $constraints = PrimaryKey::fromDbf();

                foreach ($constraints as $constraint) { ?>
                    <tr>
                        <td><?= $constraint->name ?></td>
                        <td><?= $constraint->tableName ?></td>
                        <td><?= $constraint->columnName ?></td>
                    </tr>
                <?php } ?>
            </table>
        </div>
    </div>
</div>