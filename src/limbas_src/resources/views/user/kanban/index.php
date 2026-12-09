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

$fformid = (int)($gtab["tab_view_tform"][$gtabid] ?? 0) ?: '';

$columns = $controller->columns();
$canAddCards = $controller->canAddCards();

$jscols = array();
for ($i = 0; $i < count($columns); $i++) {
    $jscols[] = '#kanban' . $i;
}

?>

<script type="text/javascript">
    const kanban_columns = '<?= implode(',', $jscols) ?>';

    <?php
    $kanbanRoutes = [];
    foreach (['index', 'store', 'show', 'move', 'update', 'delete', 'edit', 'form'] as $routeAction) {
        $kanbanRoutes["kanban.cards.$routeAction"] =
            route("kanban.cards.$routeAction", ['gtabid' => $gtabid, 'id' => '__ID__'], strict: false);
    }
    ?>
    const kanban_routes = <?= json_encode($kanbanRoutes) ?>;

    <?php
    echo "
jsvar['gtabid'] = {$gtabid};
jsvar['fformid'] = '{$fformid}';

";

if($form_id OR $form_id = $gformlist[$gtabid]["id"][$gtab["tab_view_tform"][$gtabid]]){
	echo "jsvar['formid'] = '".$form_id."';\n";
	echo "jsvar['form_dimension'] = '".$gformlist[$gtabid]["dimension"][$gtab["tab_view_tform"][$gtabid]]."';\n";
}


if ($gtab['params2'][$gtabid]['showactive']){
    echo "jsvar['kan_showactive'] = {$gtab['params2'][$gtabid]['showactive']};\n";
}
    ?>
</script>


<div class="p-3 d-flex flex-column vh-100">
<nav class="navbar navbar-expand-sm center-navigation bg-nav mb-3 lmbGtabmenu lmbGtabmenu-list lmbGtabmenu-table-20">
<div class="container-fluid">
    <a class="navbar-brand" href="#" onclick="kanban_reload()"><span nowrap="" class="lmbGtabTabmenuActive"><?= $gtab['desc'][$gtabid] ?></span></a>
    <button class="btn btn-primary" type="button" id="kanban-filter-toggle"
            data-bs-toggle="collapse" data-bs-target="#kanban-filter-panel"
            aria-expanded="true" aria-controls="kanban-filter-panel">
        <i class="fa-solid fa-filter"></i> <?= e($lang[2608]) ?>
        <span id="kanban-filter-toggle-count" class="badge rounded-pill bg-dark ms-1 d-none"></span>
    </button>
</div>
</nav>

<div class="container-fluid p-0 d-flex flex-row gap-3 flex-grow-1 overflow-hidden">
<?php include RESOURCEPATH . 'views/user/kanban/filter_panel.php'; ?>
<?php include RESOURCEPATH . 'views/user/kanban/board.php'; ?>
</div>
</div>

<?php require(COREPATH  . 'gtab/html/contextmenus/gtab_filter.php'); ?>

<form action="main.php" method="post" name="form1" id ="form1" autocomplete="off">
<input type="hidden" id="cardID" name="ID">
<input type="hidden" name="history_fields">
<input type="hidden" name="action" value="<?=$action?>">
<input type="hidden" name="gtabid" value="<?=$gtabid?>">
<input type="hidden" name="history_search">
<input type="hidden" name="change_ok">
<input type="hidden" name="use_typ">
<input type="hidden" name="use_record">
<input type="hidden" name="snap_id">
<input type="hidden" name="gfrist">
<input type="hidden" name="verkn_relationpath" VALUE="<?=$verkn_relationpath;?>">

<?php include RESOURCEPATH . 'views/user/kanban/card_modal.php'; ?>
</form>
