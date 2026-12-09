<script src="assets/vendor/select2/select2.full.min.js"></script>
<link href="assets/vendor/select2/select2.min.css" rel="stylesheet">
<script src="assets/js/gtab/html/gtab.js?v=<?= $umgvar["version"] ?>"></script>

<script>
    $(function () {
        $('.reminder-edit').on('click', function () {
            const tableId = $(this).data('tableid');
            sendReminderAction({tableId: tableId, dataId: $(this).data('dataid'), reminderId: $(this).data('reminderid'), listmode: 0, action: 'show'})
                .then(result => {
                    limbasDivShowReminderPost(result, tableId);
                    // small hack to update reminder list
                    const $top = window.top.$;
                    $top('#btn-save-reminder').one('click', () =>
                        $top('#general-main-modal').one('hidden.bs.modal', () => location.reload()));
                });
        });
    });

    function limbasUserGroupShare(el, reminder_id, destUser, del, edit, drop, type) {

        if (typeof (del) == "undefined") {
            del = 0;
        }
        if (typeof (edit) == "undefined") {
            edit = 0;
        }
        if (typeof (drop) == "undefined") {
            drop = 0;
        }

        ajaxGet('', 'main_dyns.php', 'handleUserGroup&action=shareSelect&gtabid=' + reminder_id + '&destUser=' + destUser + '&del=' + del + '&edit=' + edit + '&drop=' + drop + '&type=' + type + '&reminder_owner=<?=$reminder_owner?>', '', function (result) {
            $('#lmbAjaxContainer').html(result).show();
            if (el) {
                $('#modal_publicShare').modal('show');
            }
        },null,null,1);

    }

    function lmbUserGroupShareSelect(ugval, snapname, gtabid) {
        limbasUserGroupShare(null, gtabid, ugval,0,0,0,'reminder');
        if(gtabid == 'all'){
            document.location.href='main.php?action=user_reminder_perm&category=<?=$category?>&reminder_owner=<?=$reminder_owner?>';
        }
    }

    function lmbDeleteAllShared() {
        if(confirm('<?=$lang[401]?>')) {
            document.location.href = 'main.php?action=user_reminder_perm&category=<?=$category?>&deleteShared=1&reminder_owner=<?=$reminder_owner?>';
        }
    }


    <?php if($changeUserPerm){ ?>
    $(function () {
        $('#reminder-user-input').select2({
            placeholder: '<?=$lang[1242]?>',
            multiple: false,
            width: '100%',
            ajax: {
                delay: 250,
                dataType: 'json',
                url: 'main_dyns.php?actid=handleUserGroup&action=data',
                processResults: function (data) {
                    return {
                        results: data.data.map(({id, name}) => ({
                            id,
                            text: name
                        }))
                    }
                }
            }
        })
    })
    <?php } ?>

</script>


<!-- Modal public share -->
<div class="modal" id="modal_publicShare">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header">
                <h4 class="modal-title">Public share</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body" id="lmbAjaxContainer">
            </div>

        </div>
    </div>
</div>

<?php


$curDate = time();
?>

<?php # form stub for reminder edit modal ?>
<form name="form1"><input type="hidden" name="action" value="user_w_vorlage"><input type="hidden" name="form_id" value=""></form>

<div class="container-fluid p-3">

    <div class="d-flex flex-row justify-content-between">
    <ul class="nav nav-tabs">
        <li class="nav-item">
            <a class="nav-link <?= ($action=='user_w_vorlage' ? 'active bg-contrast' : '' )?>" href="main.php?action=user_w_vorlage&category=<?=$category?>&reminder_owner=<?=$reminder_owner?>"><?=$lang[2743]?></a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($action=='user_reminder_perm' ? 'active bg-contrast' : '' )?>" href="main.php?action=user_reminder_perm&category=<?=$category?>&reminder_owner=<?=$reminder_owner?>"><?=$lang[788]?></a>
        </li>
    </ul>

    <?php if($changeUserPerm){ ?>
    <div class="d-flex pb-1 w-25">
        <label for="reminder-user-input" class="col-form-label me-2"><?= $lang[1242] ?></label>
        <div class="w-100 align-content-center">
            <select id="reminder-user-input" type="text" class="form-select w-100" name="reminder_owner" OnChange="document.location.href='main.php?action=user_w_vorlage&category=<?=$category?>&reminder_owner='+this.value"><option selected value="<?=$reminder_owner?>"><?=$userdat['bezeichnung'][$reminder_owner]?></option></select>
        </div>
    </div>
    <?php } ?>
    </div>

    <?php if($action == 'user_w_vorlage'): ?>

    
    <?php if(!$remdata): ?>
    <div class="card card-body">
        <?=$lang[98]?>
    </div>
    <?php else:
    
        foreach ($remdata["id"] as $groupid => $groupData): ?>
            <div class="card card-body border-top-0 mb-3">
            <h5><?=$tabgroup['beschreibung'][$groupid]?></h5>
        
        <?php

            foreach ($groupData as $tabid => $tabData): ?>

                <div class="row mb-1 p-1 cursor-pointer alert alert-warning">
                <div class='col'><a href="main.php?action=gtab_erg&source=root&gtabid=<?=$tabid?>"><?=$gtab['desc'][$tabid]?></a></div>
                </div>
    
                <?php foreach ($tabData as $remKey => $remval):
                    $reminderFrist = $remdata['validdate'][$groupid][$tabid][$remKey];
                    $readableDate = get_date($reminderFrist, 4);
                    $icon = '';
                    $owner = '';
                    $fromuser = '';
                    $class = '';

                    # reminder in past?
                    if ($curDate >= get_stamp($reminderFrist)) {
                        $class = 'alert-light';
                    }

                    if ($remdata['owner'][$groupid][$tabid][$remKey] && $remdata['owner'][$groupid][$tabid][$remKey] != $session["user_id"]) {
                        $owner = "<i class=\"lmb-icon fa-user-tag fa-sm\" title=\"" . $userdat["bezeichnung"][$remdata['owner'][$groupid][$tabid][$remKey]] . "\"></i> ".$userdat['bezeichnung'][$remdata['owner'][$groupid][$tabid][$remKey]];
                    }

                    if ($remdata['fromuser'][$groupid][$tabid][$remKey] && $remdata['fromuser'][$groupid][$tabid][$remKey] != $session["user_id"]) {
                        $fromuser = "<i class=\"lmb-icon lmb-tag fa-sm\" title=\"" . $userdat["bezeichnung"][$remdata['fromuser'][$groupid][$tabid][$remKey]] . "\"></i> ".$userdat['bezeichnung'][$remdata['fromuser'][$groupid][$tabid][$remKey]];
                    }
                    
                    ?>
                    <div class="row cursor-pointer alert <?=$class?> mb-1 p-1" onclick="document.location.href='main.php?action=gtab_change&gtabid=<?=$tabid?>&ID=<?=$remdata['dat_id'][$groupid][$tabid][$remKey]?>'">
                        <div class='col-sm-2'  ><?=$readableDate?></div>
                        <div class="col-sm-2"><?=$greminder[ $greminder["argresult_id"][$remdata['category'][$groupid][$tabid][$remKey]] ]["name"][ $remdata['category'][$groupid][$tabid][$remKey] ]?></div>
                        <div class="col-sm-2"><?=$remdata['content'][$groupid][$tabid][$remKey]?></div>
                        <div class="col-sm-2"><?=$owner?></div>
                        <div class="col-sm-2"><?=$fromuser?></div>
                        <div class="col-sm-1" onclick="event.preventDefault();event.stopPropagation();return false;">
                            <i class="lmb-icon lmb-pencil cursor-pointer me-2 reminder-edit" data-tableid="<?=$tabid?>" data-dataid="<?=$remdata['dat_id'][$groupid][$tabid][$remKey]?>" data-reminderid="<?=$remdata['id'][$groupid][$tabid][$remKey]?>"></i>
                            <i class="lmb-icon lmb-trash cursor-pointer" onclick="document.location.href='main.php?action=user_w_vorlage&category=<?=$category?>&valid=<?=$valid?>&reminder_owner=<?=$reminder_owner?>&del_id=<?=$remdata['id'][$groupid][$tabid][$remKey]?>'"></i>
                        </div>
                    </div>
                
                    <?php
    
                    # reminder description
                    if (!empty($remdata['desc'][$groupid][$tabid][$remKey])): ?>
                        <div class="fst-italic ps-3">
                            <?=$remdata['desc'][$groupid][$tabid][$remKey]?>
                        </div>
                        <?php
                    endif;
                endforeach;
            endforeach; ?>

    </div>
        
        <?php endforeach;
        
        
    endif;
    ?>

    <div class="form-check">
      <input class="form-check-input" type="checkbox" value="1" <?php if(!$valid){echo 'checked';}?> onclick="document.location.href='main.php?action=user_w_vorlage&category=<?=$category?>&valid='+this.checked+'&reminder_owner=<?=$reminder_owner?>'" >
      <label class="form-check-label" for="flexCheckDefault">
        <?=$lang[3052]?>
      </label>
    </div>



    <?php elseif($action == 'user_reminder_perm' && $greminder): ?>

            <div class="card card-body border-top-0 mb-3">

            <div class="row row-cols-2 alert alert-light mb-1 p-1">
                <div class='col-sm-2 fw-bold'><?=$lang[2136]?></div>
                <div class='col-sm-2 d-flex'>
                    <i class="lmb-icon lmb-groups pe-5" onclick="limbasUserGroupShare(this,'all','',0,0,0,'reminder');"></i>
                    <span class="fa-stack cursor-pointer" onclick="lmbDeleteAllShared()">
                        <i class="lmb-icon lmb-groups fa-stack-1x"></i>
                        <i class="lmb-icon fa-ban text-danger fa-stack-2x"></i>
                    </span>
                </div>
            </div>

            <?php
            $remtablist = array_unique($greminder["argresult_id"]);
            foreach ($remtablist as $key => $gtabid){

                ?>
                <div class="row mb-1 p-1 alert <?=($gtabid ? 'alert-warning' : 'alert-secondary')?>">
                <div class='col'><?=($gtabid ? $gtab['desc'][$gtabid] : $lang[3255])?></a></div>
                </div>

                <?php
                foreach ($greminder[$gtabid]['name'] as $remid => $remname){
                    $count = lmbGetReminderSharedCount($remid,$reminderOwner);
                    ?>
                    <div class="row row-cols-2 alert alert-light mb-1 p-1">
                        <div class='col-sm-2 ps-4'><?=$remname?></div>
                        <div class='col-sm-2'><i class="lmb-icon lmb-groups <?=($count > 0 ? 'text-primary' : '')?>" onclick="limbasUserGroupShare(this,<?=$remid?>,'',0,0,0,'reminder');" style="cursor:pointer;"></i> (<?= $count ?>)</div>
                    </div>
                <?php
                }

            }

            ?>
            </div>

            <?php

    endif;

    ?>

</div>


