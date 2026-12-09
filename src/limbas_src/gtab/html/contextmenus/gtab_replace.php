<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */



if(!$confirm){$confirm = 1;}
?>

<form action="main.php" method="post" id="lmbForm11" name="form11">
    <input type="hidden" name="use_records">

    <?php pop_top('lmbAjaxContainer'); ?>
    <?php pop_left(); ?>

    <table style="min-width:300px;padding:3px;">
        <tr style="height:20px;">
            <td colspan="2">
                <i class="<?= $LINK["icon_url"][287] ?>"></i>&nbsp;&nbsp;
                <b><?= $lang[$LINK["name"][287]] ?></b>
            </td>
        </tr>
        <tr>
            <td colspan="2"><hr></td>
        </tr>

        <!-- Field selector -->
        <tr>
            <td valign="top" style="width:100px;"><?= $lang[103] ?>:</td>
            <td>
                <select style="width:200px;" onchange="lmb_showReplaceField(this.value);" name="grplfield">
                    <option></option>
                    <?php foreach ($gfield[$gtabid]["sort"] as $key => $value): ?>
                        <?php if ($gfield[$gtabid]["collreplace"][$key] && $gfield[$gtabid]["perm_edit"][$key]): ?>
                            <option value="<?= $key ?>" <?= ($key == $fieldid) ? 'selected' : '' ?>>
                                <?= $gfield[$gtabid]["spelling"][$key] ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>

        <tr>
            <td colspan="2"><hr></td>
        </tr>

        <!-- Replace value row -->
        <?php
        $key1 = 1;
        $display = $fieldid ? '' : 'none';
        ?>
        <tr id="gsea_<?= $key1 ?>" style="display:<?= $display ?>;">
            <td valign="top"><?= $lang[2673] ?></td>
            <td valign="top">
                <?php foreach ($gfield[$gtabid]["sort"] as $key => $value): ?>
                    <?php if ($gfield[$gtabid]["collreplace"][$key]): ?>
                        <?php $display = ($key == $fieldid) ? '' : 'none'; ?>

                        <?php if ($gfield[$gtabid]["field_type"][$key] == 10): ?>
                            <!-- Boolean field -->
                            <div id="gse_<?= $key ?>_<?= $key1 ?>" style="display:<?= $display ?>;">
                                <input type="hidden" name="rules_<?= $key1 ?>" value="num_rules">
                                <select style="width:200px;" name="grplval[<?= $gtabid ?>][<?= $key ?>]">
                                    <option></option>
                                    <option value="true"><?= $lang[1506] ?></option>
                                    <option value="false"><?= $lang[1507] ?></option>
                                </select>
                            </div>

                        <?php elseif ($gfield[$gtabid]["data_type"][$key] == 12 || $gfield[$gtabid]["data_type"][$key] == 14): ?>
                            <!-- Select field (data_type 12 or 14) -->
                            <div id="gse_<?= $key ?>_<?= $key1 ?>" style="display:<?= $display ?>;">
                                <select style="width:200px;" name="grplval[<?= $gtabid ?>][<?= $key ?>]">
                                    <option></option>
                                    <?php
                                    $sqlquery = "SELECT DISTINCT WERT,ID "
                                        . ($gfield[$gtabid]["select_sort"][$key] ? ',' . $gfield[$gtabid]["select_sort"][$key] : '')
                                        . " FROM LMB_SELECT_W WHERE POOL = " . $gfield[$gtabid]["select_pool"][$key]
                                        . ($gfield[$gtabid]["select_sort"][$key] ? " ORDER BY " . $gfield[$gtabid]["select_sort"][$key] : '');
                                    $rs = lmbdb_exec($db, $sqlquery) or errorhandle(lmbdb_errormsg($db), $sqlquery, $action, __FILE__, __LINE__);
                                    while (lmbdb_fetch_row($rs)):
                                        ?>
                                        <option value="<?= str_replace('"', '', lmbdb_result($rs, "WERT")) ?>">
                                            <?= lmbdb_result($rs, "WERT") ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                        <?php elseif ($gfield[$gtabid]["field_type"][$key] == 4): ?>
                            <!-- Multi-select field (field_type 4) -->
                            <div id="gse_<?= $key ?>_<?= $key1 ?>" style="display:<?= $display ?>;">
                                <select multiple style="width:200px;" name="grplval[<?= $gtabid ?>][<?= $key ?>][]">
                                    <option></option>
                                    <?php
                                    $sqlquery = "SELECT DISTINCT WERT,ID"
                                        . ($gfield[$gtabid]["select_sort"][$key] ? ',' . $gfield[$gtabid]["select_sort"][$key] : '')
                                        . " FROM LMB_SELECT_W WHERE POOL = " . $gfield[$gtabid]["select_pool"][$key]
                                        . ($gfield[$gtabid]["select_sort"][$key] ? " ORDER BY " . $gfield[$gtabid]["select_sort"][$key] : '');
                                    $rs = lmbdb_exec($db, $sqlquery) or errorhandle(lmbdb_errormsg($db), $sqlquery, $action, __FILE__, __LINE__);
                                    while (lmbdb_fetch_row($rs)):
                                        ?>
                                        <option value="<?= str_replace('"', '', lmbdb_result($rs, "ID")) ?>">
                                            <?= lmbdb_result($rs, "WERT") ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                        <?php elseif ($gfield[$gtabid]["parse_type"][$key] == 4): ?>
                            <!-- Datetime field -->
                            <?php
                            $dateformat = $gfield[$gtabid]["datetime"][$key]; // 1 = date or 0 = date+time+sec or 4 = data+time
                            if($gfield[$gtabid]["data_type"][$key] == 40){$dateformat = 1;} // DATE

                            $dp = 'date';
                            $step = '';

                            switch ($dateformat) {
                                case 1: # date
                                    $dp = 'date';
                                    break;
                                case 0: # date+time+sec
                                    $dp = 'datetime-local';
                                    $step = "step = \"1\"";
                                    $value = str_replace(' ','T',$value);
                                    break;
                                case 4: # date+time
                                    $dp = 'datetime-local';
                                    $value = str_replace(' ','T',$value);
                                    break;
                            }

                            ?>
                            <div id="gse_<?= $key ?>_<?= $key1 ?>" style="display:<?= $display ?>;">
                                <input type="<?= $dp ?>" style="width:180px;"
                                       name="<?= "grplval[{$gtabid}][{$key}]" ?>"
                                       value="<?= $gsrres ?>"
                                       <?= $step ?>
                                >
                            </div>

                        <?php elseif ($gfield[$gtabid]["field_type"][$key] != 8 && $gfield[$gtabid]["data_type"][$key] != 39 || $gfield[$gtabid]["data_type"][$key] != 13): ?>
                            <!-- Default text field -->
                            <div id="gse_<?= $key ?>_<?= $key1 ?>" style="display:<?= $display ?>;">
                                <input type="text" style="width:200px;"
                                       name="grplval[<?= $gtabid ?>][<?= $key ?>]"
                                       value="<?= $gsrres ?>">
                            </div>

                        <?php endif; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </td>
        </tr>

        <!-- Submit row -->
        <tr>
            <td></td>
            <td height="50">
                <input type="button" value="<?= $lang[2460] ?>" name="search"
                       onclick="limbasCollectiveReplace(null,this,1,'<?= $gtabid ?>');">
                &nbsp;
            </td>
        </tr>
    </table>

    <?php pop_right(); ?>
    <?php pop_bottom(); ?>

</form>