<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

use Limbas\admin\tools\constraints\ConstraintTabType;

/** @var iterable<ConstraintTabType> $tabTypes */

?>

<link rel="stylesheet" type="text/css" href="assets/vendor/datatables/dataTables.bootstrap5.min.css"/>
<script type="text/javascript" src="assets/vendor/datatables/dataTables.min.js"></script>
<script type="text/javascript" src="assets/vendor/datatables/dataTables.bootstrap5.min.js"></script>
<script src="assets/js/admin/tools/constraints/constraints.js"></script>


<div class="container-fluid p-2">
    <input type="hidden" name="action" value="setup_index">
    <ul class="nav nav-tabs" role="tablist" id="constraints-nav-tab">
        <?php foreach ($tabTypes as $tabType) { ?>
            <li class="nav-item" role="presentation">
                <a
                        class="nav-link"
                        id="<?= $tabType->value ?>-tab"
                        data-bs-toggle="tab"
                        data-url="<?= route('admin.constraints.tab', ['tab' => $tabType->value]) ?>"
                        href="#<?= $tabType->value ?>"
                        role="tab"
                        aria-controls="<?= $tabType->value ?>"
                        aria-selected="false">
                    <?= $tabType->displayName() ?>
                </a>
            </li>
        <?php } ?>
    </ul>
    <div class="tab-content bg-contrast border border-top-0" id="nav-tabContent">
        <?php foreach ($tabTypes as $tabType) { ?>
            <div class="tab-pane" id="<?= $tabType->value ?>" role="tabpanel" aria-labelledby="<?= $tabType->value ?>-tab">
                <div class="d-flex justify-content-center align-items-center" style="height: 200px;">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
</div>


