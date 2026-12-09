<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

namespace Limbas\app\Areas\User\Kanban\Controllers;

use Limbas\app\Modules\Kanban\Models\Board;
use Limbas\app\Modules\Kanban\Models\Column;
use Limbas\app\Modules\Kanban\Models\KanbanField;
use Limbas\app\Framework\Auth\Session;
use Limbas\Controllers\LimbasController;
use Limbas\Controllers\UserGroupController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class KanbanController extends LimbasController
{
    private ?Board $board = null;

    public function __construct(
        private ?int $gtabid = null,
        private array $gsr = [],
    )
    {
    }

    private function board(): Board
    {
        return $this->board ??= new Board($this->gtabid, $this->gsr);
    }

    private function authorize(int $gtabid): void
    {
        global $LINK, $gtab;

        if (empty($LINK[335]) || ($gtab['typ'][$gtabid] ?? null) != 7) {
            throw new AccessDeniedHttpException();
        }
    }

    /**
     * ext_kanban.inc hooks expect a $lmb_kanban variable holding the board object.
     */
    private function loadExtensions(): void
    {
        $lmb_kanban = $this;
        foreach ($GLOBALS['gLmbExt']['ext_kanban.inc'] ?? [] as $extfile) {
            require_once($extfile);
        }
    }

    public function index(Request $request): string
    {
        global $gsr, $gtab, $gformlist, $action, $form_id, $verkn_relationpath, $gsnap, $snap_id, $session, $lang;

        $this->gtabid ??= (int)$request->get('gtabid');
        $this->authorize($this->gtabid);
        $this->gsr = $gsr ?? [];

        $this->loadExtensions();

        $gtabid = $this->gtabid;
        $controller = $this;

        ob_start();
        include RESOURCEPATH . 'views/user/kanban/index.php';
        return ob_get_clean() ?: '';
    }

    public function handleRequest(array $request): array
    {
        return [];
    }

    private function initBoardFromRequest(Request $request): void
    {
        global $gsr, $gfield, $gtab;

        $this->gtabid = (int)$request->attributes->get('gtabid');
        $this->authorize($this->gtabid);

        // register variables
        $searchChanged = false;
        if ($request->get('gs')) {
            $gsr = $request->get('gs');
            $searchChanged = true;
        }
        if ($request->get('filter_reset')) {
            unset($gsr[$this->gtabid]);
            unset($gsr[$gfield[$this->gtabid]['verkntabid'][$gtab['params1'][$this->gtabid]]]);
            $searchChanged = true;
        }

        // main_dyns.php persisted $gsr on every request; routes must do it themselves
        if ($searchChanged) {
            Session::saveSessionVars();
        }

        $this->gsr = $gsr ?? [];
        $this->board = null;

        require_once(COREPATH . 'gtab/gtab.lib');

        $this->loadExtensions();
    }

    /**
     * HTML responses. Still appends the showAlert() script main_dyns.php used to flush,
     * because the markup these produce is evaluated with ajaxEvalScript() anyway.
     */
    private function captureLegacyOutput(callable $action): Response
    {
        global $alert;

        ob_start();
        $action();
        $body = ob_get_clean() ?: '';

        if (is_array($alert) && $alert) {
            $body .= "<script language=\"JavaScript\">\n showAlert('" . implode("\\n", array_unique($alert)) . "');\n</script>";
            $alert = null;
        }

        return new Response($body);
    }

    /**
     * JSON envelope for the mutating endpoints, so kanban.js needs no ajaxEvalScript().
     *
     * update_data() and del_data() report through the $alert global and never echo, so any stray
     * output is unexpected — surface it as an alert rather than dropping it silently.
     *
     * @param callable $action returns the payload to merge into the response, or a bool success
     */
    private function jsonResult(callable $action): Response
    {
        global $alert;

        ob_start();
        $result = $action();
        $strayOutput = trim(ob_get_clean() ?: '');

        $alerts = is_array($alert) ? array_values(array_unique($alert)) : [];
        if ($strayOutput !== '') {
            $alerts[] = $strayOutput;
        }
        $alert = null;

        $payload = is_array($result) ? $result : ['success' => (bool)$result];
        $payload['alerts'] = $alerts;

        return $this->json($payload);
    }

    /**
     * The {id} route parameter. index() is the board *page*, so the card collection is cards().
     */
    private function cardId(Request $request): int
    {
        return (int)$request->attributes->get('id');
    }

    /**
     * GET kanban/{gtabid}/cards - the search arrives as a query string (gs[...], filter_reset).
     */
    public function cards(Request $request): Response
    {
        $this->initBoardFromRequest($request);
        require_once(COREPATH . 'gtab/gtab_type_erg.lib');

        return $this->json($this->board()->cards());
    }

    /**
     * GET kanban/{gtabid}/cards/{id}
     */
    public function show(Request $request): Response
    {
        $this->initBoardFromRequest($request);
        require_once(COREPATH . 'gtab/gtab_type_erg.lib');

        $card = $this->board()->card($this->cardId($request));

        return $card ? $this->json($card) : new Response('0');
    }

    /**
     * POST kanban/{gtabid}/cards
     */
    public function store(Request $request): Response
    {
        $this->initBoardFromRequest($request);

        return $this->jsonResult(function () use ($request) {
            $id = $this->board()->addCard((int)$request->get('status'));

            return ['success' => $id > 0, 'id' => $id];
        });
    }

    /**
     * PATCH kanban/{gtabid}/cards/{id} - drag & drop moves status and sort order, nothing else.
     */
    public function move(Request $request): Response
    {
        $this->initBoardFromRequest($request);

        return $this->jsonResult(function () use ($request) {
            $this->board()->dropCard(
                $this->cardId($request),
                (int)$request->get('status'),
                (string)$request->get('order'),
            );

            return true;
        });
    }

    /**
     * DELETE kanban/{gtabid}/cards/{id}[?archive=1] - archiving is a soft delete, not a resource.
     */
    public function delete(Request $request): Response
    {
        $this->initBoardFromRequest($request);

        $archive = (bool)$request->query->get('archive');

        return $this->jsonResult(fn() => $this->board()->deleteCard($this->cardId($request), $archive));
    }

    /**
     * GET kanban/{gtabid}/cards/{id}/edit - the default card form as JSON.
     * Tables with a custom form use form() instead; kanban.js picks by jsvar['fformid'].
     */
    public function edit(Request $request): Response
    {
        global $LINK, $gtab;

        $this->initBoardFromRequest($request);
        require_once(COREPATH . 'gtab/gtab_type_erg.lib');

        $userGroups = new UserGroupController();
        $form = $this->board()->cardForm($this->cardId($request));

        $toOption = fn(array $entity) => [
            'key' => ($entity['type'] === 'group' ? 'g' : 'u') . $entity['id'],
            'name' => $entity['name'],
            'type' => $entity['type'],
        ];
        $form['options']['assigned'] = array_map($toOption, array_merge(
            $userGroups->getUsers()['data'],
            $userGroups->getGroups()['data'],
        ));
        $form['permissions'] = [
            'delete' => (bool)($LINK[11] && $gtab['delete'][$this->gtabid]),
            'archive' => (bool)($LINK[164] && $gtab['hide'][$this->gtabid]),
        ];
        $form['success'] = true;

        return $this->json($form);
    }

    /**
     * PUT kanban/{gtabid}/cards/{id} - one resource, two representations:
     *   application/json                    the default form (saveCard(), no $_REQUEST, no form1)
     *   application/x-www-form-urlencoded   the legacy custom form (form1 + history_fields)
     */
    public function update(Request $request): Response
    {
        $this->initBoardFromRequest($request);

        return $this->jsonResult(function () use ($request) {
            global $LINK;

            if (!$LINK[3]) {
                return false;
            }

            $cardId = $this->cardId($request);
            if ($cardId <= 0) {
                return false;
            }

            if ($request->getContentTypeFormat() !== 'json') {
                return $this->updateFromLegacyForm($request);
            }

            $input = $request->toArray();
            unset($input['id']);

            return $this->board()->saveCard($cardId, $input);
        });
    }

    private function updateFromLegacyForm(Request $request): bool
    {
        $historyFields = $request->get('history_fields');
        if (!$historyFields) {
            return true;
        }

        $_REQUEST += $request->request->all();

        $chtyp = $request->get('old_action') === 'gtab_erg' ? 2 : 1;

        return (bool)update_data($historyFields, $chtyp);
    }

    /**
     * GET kanban/{gtabid}/cards/{id}/form - the *custom* (gtab_form.lib) card form.
     * Legacy markup with inline scripts; kanban.js runs it through ajaxEvalScript().
     */
    public function form(Request $request): Response
    {
        $this->initBoardFromRequest($request);

        return $this->captureLegacyOutput(function () use ($request) {
            global $gform;

            $gtabid = $this->gtabid;
            $ID = $this->cardId($request);
            $formId = $request->query->get('form_id');
            $act = $request->query->get('act');
            $gresult = null;

            if (!$formId) {
                return;
            }

            require_once(COREPATH . 'gtab/gtab_form.lib');
            require_once(COREPATH . 'gtab/gtab_type.lib');
            require_once(COREPATH . 'gtab/sql/gtab_change.dao');

            if ($act === 'gtab_change') {
                $gresult = get_gresult($gtabid, null, null, null, null, $gform[$formId]['used_fields'], $ID);
                form_gresult($ID, $gtabid, $formId, $gresult); # need for fields of related tables
            } else {
                $ID = 0; # bei Anlage neuer Datensatz
            }

            formListElements($act, $gtabid, $ID, $gresult, $formId);
        });
    }

    /**
     * The board's status columns.
     *
     * @return Column[]
     */
    public function columns(): array
    {
        return $this->board()->columns();
    }

    /**
     * Whether the current user may create cards, i.e. whether columns get an add button.
     */
    public function canAddCards(): bool
    {
        global $LINK, $gtab;

        return (bool)($LINK[1] && $gtab['add'][$this->gtabid]);
    }

    /**
     * The client-side filter panel's fields, one accordion item each. Rendered by filter_panel.php.
     *
     * 'name' matches the data-f<name> attributes buildFilters() writes onto each card, and the item
     * values match what it writes into them — that pairing is what makes kanban_filter() match.
     *
     * @return array<int,array{name:string,desc:string,type:string,items:array}>
     */
    public function filterFields(): array
    {
        global $gfield, $gtab;

        $searchable = $gtab['params2'][$this->gtabid]['searchKanban'] ?? [];

        $fields = [];
        foreach (KanbanField::filterable() as $kanbanField) {
            $fieldId = $kanbanField->fieldId($this->gtabid);

            if (!in_array($fieldId, $searchable)) {
                continue;
            }

            $field = [
                'name' => lmb_strtolower($gfield[$this->gtabid]['field_name'][$fieldId]),
                'desc' => $gfield[$this->gtabid]['spelling'][$fieldId],
            ];

            // an unsupported field type used to `return ''`, discarding every *other* filter too
            switch ($gfield[$this->gtabid]['field_type'][$fieldId]) {
                case 1:
                case 3:
                    $fields[] = $field + ['type' => 'text', 'items' => []];
                    break;
                case 4:
                    $fields[] = $field + ['type' => 'list', 'items' => $this->selectPoolItems($kanbanField)];
                    break;
                case 16:
                    $fields[] = $field + ['type' => 'list', 'items' => $this->userGroupItems($kanbanField)];
                    break;
            }
        }

        return $fields;
    }

    /**
     * @return array<int,array{value:string,label:string,color:string,icon:string}>
     */
    private function selectPoolItems(KanbanField $field): array
    {
        $toItem = fn(array $option) => [
            'value' => lmb_strtolower($option['label']),
            'label' => $option['label'],
            'color' => $option['color'],
            'icon' => '',
        ];

        return array_map($toItem, $this->board()->selectOptions($field));
    }

    /**
     * @return array<int,array{value:string,label:string,color:string,icon:string}>
     */
    private function userGroupItems(KanbanField $field): array
    {
        global $userdat, $groupdat, $session, $lang;

        $items = [];

        if ($field === KanbanField::ASSIGNED) {
            $items[] = ['value' => 'n', 'label' => e($lang[3249]), 'color' => '', 'icon' => '']; //TODO: lang
        }

        foreach ($userdat['name'] as $id => $name) {
            if ($userdat['hidden'][$id]) {
                continue;
            }
            if ($session['multitenant'] and !in_array($session['mid'], $userdat['multitenant'][$id])) {
                continue;
            }
            $items[] = [
                'value' => 'u' . $id,
                'label' => $userdat['vorname'][$id] . ' ' . $name,
                'color' => '',
                'icon' => 'fa-user',
            ];
        }

        foreach ($groupdat['name'] as $id => $name) {
            $items[] = ['value' => 'g' . $id, 'label' => $name, 'color' => '', 'icon' => 'fa-users'];
        }

        return $items;
    }


    public function getDefaultFilter(): string
    {
        global $gfield, $gtab, $lang;

        # extension
        if (function_exists($GLOBALS["gLmbExt"]["kanSearchMenu"][$this->gtabid])) {
            $GLOBALS["gLmbExt"]["kanSearchMenu"][$this->gtabid]($this->gtabid);
        }

        # todo: make this a view
        $output = '';

        if ($gtab['params2'][$this->gtabid]['searchKanban']) {

            $output .= "<tr class=\"tabSubHeader\"><td colspan=\"2\" align=\"center\" class=\"tabSubHeaderItem\">" . $gtab["desc"][$this->gtabid] . "</td></tr>";

            foreach ($gtab['params2'][$this->gtabid]['searchKanban'] as $key => $value) {
                if (!$gfield[$this->gtabid]['sort'][$value]) {
                    continue;
                }
                $output .= "<tr class=\"tabBody\"><td nowrap>" . $gfield[$this->gtabid]['spelling'][$value] . ":</td><td ondblclick=\"limbasDetailSearch(event,this,'$this->gtabid','$value','')\">";
                ob_start();
                lmbGlistSearchDetail($this->gtabid, $value);
                $output .= ob_get_contents();
                ob_end_clean();

                $output .= "</td></tr>";
            }
        }

        $output .= '<tr><td colspan="2" align="center"><input value="' . e($lang[1626]) . '" onclick="kanban_reload()" type="button"></tr>';

        return "<table id='extsearchtab' style=\"width:100%\">$output</table>";
    }

    /**
     * Cards assigned to the current user, for the multiframe menu.
     */
    public function preview(): string
    {
        global $lang, $session, $umgvar;

        require_once(COREPATH . 'gtab/gtab.lib');

        $this->loadExtensions();

        $assignedField = KanbanField::ASSIGNED->fieldId($this->gtabid);
        $titleField = KanbanField::TITLE->fieldId($this->gtabid);
        if ($assignedField === null) {
            return '<span>' . $lang[98] . '</span>';
        }

        $gsr = [];
        $gsr[$this->gtabid][$assignedField][0] = '#u#' . $session['user_id'];
        $gsr[$this->gtabid][$assignedField]['num'][0] = 1;

        $gcount = 1;
        foreach ($session['subgroup'] as $groupid) {
            $gsr[$this->gtabid][$assignedField][$gcount] = '#g#' . $groupid;
            $gsr[$this->gtabid][$assignedField]['num'][$gcount] = 1;
            $gsr[$this->gtabid][$assignedField]['andor'][$gcount] = 2;
            $gcount++;
        }

        $filter = [];
        $filter['show_count'][$this->gtabid] = $umgvar['preview_maxcount'];
        $extension = [];
        $extension['order'][0] = "ERSTDATUM DESC";
        $gresult = get_gresult($this->gtabid, 1, $filter, $gsr, null, null, null, $extension);

        if ($gresult[$this->gtabid]['res_count'] <= 0) {
            return '<span>' . $lang[98] . '</span>';
        }

        $output = '<table width="100%"><tbody>';
        foreach ($gresult[$this->gtabid]['id'] as $key => $ID) {
            $output .= '<tr><td style="padding-left:20px" title=""><a target="main" href="main.php?&amp;action=gtab_change&amp;gtabid=' . $this->gtabid . '&amp;ID=' . $ID . '&amp;gfrist=&amp;form_id=&amp;wfl_id=" style="color:green">' . $gresult[$this->gtabid]['ERSTDATUM'][$key] . '</a>&nbsp;<br><span style="color:grey">' . $gresult[$this->gtabid][$titleField][$key] . '</span></td></tr>';
        }

        return $output . '</tbody></table>';
    }
}
