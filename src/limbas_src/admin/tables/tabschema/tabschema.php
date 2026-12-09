<div class="ajax_container" ID="fieldinfo"
     style="width:300px;position:absolute;z-index:99999;border:1px solid black;padding:4px;visibility:hidden;background-color:<?= $farbschema['WEB11'] ?>">
</div>


<?php
global $gtab;
global $lang;

if ($deleteG) {
    lmb_DeleteGroup($groupname);
}

if ($groupname):
    ?>
    <div id="tablist" class="ajax_container overflow-auto m-0 p-0" style="max-height:300px; visibility: hidden">
        <ul id="tablist_ul" class="list-group p-0 m-0">
            <?php
            $presentTabs = lmb_getTabNameByGroup($groupname);
            foreach ($gtab["table"] as $tableID => $tableName):
                if ($gtab["typ"][$tableID] == 5) {
                    continue;
                }
                ?>
                <li id="li_<?= $tableID ?>"
                    style="<?= $presentTabs[$tableName] ? 'display: none' : '' ?>"
                    class="list-group-item px-1 py-0" data-tabadd="<?= $tableID ?>"><?= $tableName ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php
endif;
?>

<div ID="container-fluid" class="" STYLE="width: 100%; height: 80vh;">
    <div id="vieweditorPattern" class="overflow-auto position-relative w-100 h-100 border" data-groupname="<?= $groupname ?>">
        <?php
        if (!$groupname) { ?>
            <div class="position-absolute top-50 start-50 translate-middle text-center fw-bold">
                Select a group to display the tab schema or create a new group.
            </div>
        <?php } else { ?>
            <svg class="overflow-visible" height="100%" width="100%">
                <defs>
                    <marker
                            id="arrow"
                            viewBox="0 0 10 10"
                            refX="5"
                            refY="5"
                            markerWidth="6"
                            markerHeight="6"
                            orient="auto-start-reverse">
                        <path d="M 0 0 L 10 5 L 0 10 z"/>
                    </marker>
                </defs>
                <g id="svg_lines">

                </g>
            </svg>
            <?php

            if ($setdrag) {
                $groupnamedrag = strstr($setdrag, ";", true);
                $groupnamedrag = str_replace(";", "", $groupnamedrag);

                $groupnamedrag = explode(":", $groupnamedrag);
                if ($groupnamedrag[0] != 'group') {
                    $groupnamedrag = $groupnamedrag[0];
                    lmb_SetTabschemaPattern($setdrag, groupName: $groupname);
                } else {
                    $groupnamedrag = $groupnamedrag[1];
                    $setdragWOgroup = substr(strstr($setdrag, ";"), 1);
                    lmb_SetTabschemaPattern($setdragWOgroup, groupName: $groupnamedrag);
                }
            }

            if ($groupnamedrag) {
                $pat = lmb_GetTabschemaPattern(groupName: $groupnamedrag);
            } else {
                $pat = lmb_GetTabschemaPattern(groupName: $groupname);
            }

            foreach ($pat["id"] as $key => $id) {
                if ($gtab["table"][$key]) {
                    schema_tab($pat, $key, $pat["posx"][$key], $pat["posy"][$key], $groupnamedrag ?: $groupname);
                    schema_link($key);
                }
            } ?>
        <?php } ?>
    </div>
</div>

<?php
$addGroupLang = $lang[561] . ' ' . $lang[540];
$clearGroupLang = $lang[160];
$standardGroupName = $lang[455];
?>

<div class="d-flex justify-content-between pt-3">
    <div class="d-flex align-items-center">
        <b><?= $groupname ?: '' ?></b>
    </div>
    <div class="ps-0">
        <form ACTION="main_admin.php" METHOD="post" name="form1" class="d-flex align-items-center justify-content-between">
            <input type="hidden" name="action" value="<?= $action ?>">
            <input type="hidden" name="setdrag">
            <input type="hidden" name="deleteG">

            <?php if ($groupname): ?>
                <button id="deleteButton" class="btn btn-danger w-100 me-1" type="submit">
                    <?= $clearGroupLang ?>
                </button>
            <?php endif; ?>

            <button id="groupButton" class="btn btn-primary w-100 text-nowrap" type="submit">
                <?= $addGroupLang ?>
            </button>

            <input id="newGroupInput" name="newgroupname" class="form-control ms-2 w-100">

            <select id="groupSelect" name="groupname" class="form-select ms-2 w-100">
                <?php if ($groupname) { ?>
                    <option selected value="<?= $groupname ?>"><?= $groupname ?></option>
                <?php } else { ?>
                    <option selected disabled value=""><?= $standardGroupName ?></option>
                <?php } ?>
                <?php foreach (lmb_getGroupNames() as $key => $grName):
                    if ($grName && $grName != $groupname): ?>
                        <option value="<?= $grName ?>"><?= $grName ?></option>
                    <?php endif;
                endforeach; ?>
            </select>
        </form>

    </div>
</div>