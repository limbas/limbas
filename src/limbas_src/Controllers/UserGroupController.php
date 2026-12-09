<?php

namespace Limbas\Controllers;

use Limbas\gtab\lib\tables\TableFilter;
use Limbas\lib\db\Database;
use Symfony\Component\HttpFoundation\Request;

class UserGroupController extends LimbasController
{

    public function handleRequest(Request|array $request): array
    {
        return match ($request->get('action')) {
            'data' => $this->getUsers($request),
            'groups' => $this->getGroups(),
            'shareSelect' => $this->shareSelect($request),
            default => ['success' => false],
        };
    }

    public function getUsers(Request $request = null): array
    {
        global $userdat;
        $data = array();
        $term = '';
        if($request !== null) {
            $term = $request->get('term');
            if ($term) {
                $term = strtolower($term);
            }
        }

        foreach ($userdat['username'] as $key => $value) {
            if ($userdat['hidden'][$key]) {
                continue;
            }

            $name = $userdat['bezeichnung'][$key];
            if ($term && !str_contains(strtolower($name), $term)) {
                continue;
            }

            $data[] = [
                'id' => $key,
                'name' => $name,
                'type' => 'user'
            ];
        }
        return ['success' => true, 'data' => $data];
    }

    public function getGroups(): array
    {
        global $groupdat;
        $data = array();
        foreach($groupdat["name"] as $key => $value) {
            $data[] = array(
                "id" => $key,
                "name" => $value,
                "type" => "group"
            );
        }
        return ['success' => true, 'data' => $data];
    }


    public function shareSelect(Request $request): array
    {
        $params = $request->query->all();

        if($params['destUser'] AND $params['gtabid']){

            if(($params['type'] ?? '') === 'reminder') {
                require_once (COREPATH . 'extra/workflow/reminder.lib');
                share_reminder($params);
            }
            else {
                $tableFilter = TableFilter::get($params['gtabid']);
                $tableFilter->share($params['destUser'],$params['del'],$params['edit'],$params['drop']);
            }

        }

        $content = $this->shareDisplay($params);

        $params['usefunction'] = 'lmbUserGroupShareSelect';
        dyns_showUserGroups($params, $content);
        return [];
    }

    private function shareDisplay(array $params): string
    {
        global $session;
        global $db;
        global $lang;
        global $userdat;
        global $groupdat;

        $recordId = $params["gtabid"];
        $type = $params['type'] ?? '';

        if($type === 'reminder') {
            global $greminder;
            $reminderOwner = ($params['reminder_owner'] && $greminder[$greminder["argresult_id"][$recordId]]["changeUserPerm"][$recordId]) ? $params['reminder_owner'] : $session['user_id'];
            $table = 'LMB_REMINDER_SHARED';
            $fields = [
                'EDIT',
                'DEL',
                'GROUP_ID',
                'USER_ID'
            ];
            $where = [
                'REMINDER_ID' => $recordId,
                'OWNER' => $reminderOwner
            ];
            $orderBy = ['USER_ID'=>'ASC','GROUP_ID'=>'ASC'];
        }
        else {
            $table = 'LMB_SNAP_SHARED';
            $fields = [
                'EDIT',
                'DEL',
                'ENTITY_TYPE',
                'ENTITY_ID'
            ];
            $where = [
                'SNAPSHOT_ID' => $recordId,
            ];
            $orderBy = ['ENTITY_TYPE'=>'DESC','ENTITY_ID'=>'ASC'];
        }
        $rs = Database::select($table,$fields, $where,orderBy:$orderBy);

        $output = "<table cellpadding=\"0\" cellspacing=\"0\" width=\"100%\">
	<tr><td colspan=\"6\"><hr></td></tr>
	<tr><td></td><td></td>
	<td style=\"width:25px\" align=\"center\"><i class=\"lmb-icon lmb-eye\"></i></td>
	<td style=\"width:25px\" align=\"center\"><i class=\"lmb-icon lmb-pencil\"></i></td>
	<td style=\"width:25px\" align=\"center\"><i class=\"lmb-icon lmb-trash\"></td>
	</tr>
	";

        while(lmbdb_fetch_row($rs)){


            if($type === 'reminder') {
                $userId = lmbdb_result($rs,'USER_ID');
                $groupId = lmbdb_result($rs,'GROUP_ID');
                if(!empty($userId)){
                    $uid = 'U_' . $userId;
                    $pic = " lmb-user ";
                    $name = $userdat["bezeichnung"][$userId];
                }elseif(!empty($groupId)){
                    $uid = 'G_' . $groupId;
                    $pic = " lmb-group ";
                    $name = $groupdat["name"][$groupId];
                }else{
                    continue;
                }
            }
            else {
                $uid = lmbdb_result($rs,'ENTITY_ID') . '_' . lmbdb_result($rs,'ENTITY_TYPE');
                if(lmbdb_result($rs,"ENTITY_TYPE")==="U"){
                    $pic = " lmb-user ";
                    $name = $userdat["bezeichnung"][lmbdb_result($rs,"ENTITY_ID")];
                }elseif(lmbdb_result($rs,"ENTITY_TYPE")==="G"){
                    $pic = " lmb-group ";
                    $name = $groupdat["name"][lmbdb_result($rs,"ENTITY_ID")];
                }else{
                    continue;
                }
            }

            if(lmbdb_result($rs,"EDIT")){$edit = "CHECKED";}else{$edit = "";}
            if(lmbdb_result($rs,"DEL")){$del = "CHECKED";}else{$del = "";}

            $output .= "<tr>
		<td><i class=\"lmb-icon $pic\"></i></td>
		<td>".$name."</td>
		<td align=\"center\"><i class=\"lmb-icon lmb-check-alt\"></i></td>
		<td align=\"center\"><input type=\"checkbox\" class=\"checkb\" onclick=\"limbasUserGroupShare(null,$recordId,'$uid',0,1,0,'$type')\" $edit></td>
		<td align=\"center\"><input type=\"checkbox\" class=\"checkb\" onclick=\"limbasUserGroupShare(null,$recordId,'$uid',1,0,0,'$type')\" $del></td>
		<td align=\"center\" style=\"width:20px;\"><i class=\"lmb-icon lmb-erase\" style=\"cursor:pointer;\" onclick=\"limbasUserGroupShare(null,$recordId,'$uid',0,0,1,'$type')\"></td>
		</tr>
		";
        }
        $output .= "</table>";

        return $output;
    }


}
