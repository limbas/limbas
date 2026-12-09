<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

namespace Limbas\app\Areas\Admin\Triggers\Controllers;

use Exception;
use ParseError;
use Limbas\app\Modules\Triggers\Enums\TriggerEvent;
use Limbas\app\Modules\Triggers\Enums\TriggerPosition;
use Limbas\app\Modules\Triggers\Enums\TriggerStatus;
use Limbas\app\Modules\Triggers\Models\Trigger;
use Limbas\app\Modules\Triggers\Repositories\TriggerRepository;
use Limbas\Controllers\LimbasController;
use Limbas\lib\db\functions\Dbf;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Limbas\app\Modules\Triggers\Services\TriggerService;

class TriggersController extends LimbasController
{
    public function handleRequest(Request|array $request): array
    {
        return [];
    }

    /**
     * @throws Exception
     */
    public function index(Request $request): Response
    {
        $repository = new TriggerRepository();

        if ($this->wantsJson($request)) {
            $sqlTrigger = $this->isSqlTriggerRequest($request);
            $intern = (bool)$request->query->get('showsystr');
            $table = $request->query->get('table');

            $triggers = $table
                ? $repository->getForTable($table, $sqlTrigger, $intern)
                : $repository->getByKind($sqlTrigger, $intern);

            return $this->respond(['success' => true, 'triggers' => $triggers]);
        }

        $sqlTrigger = $this->isSqlTriggerRequest($request);
        $intern = (bool)$request->get('showsystr');

        $tableList = Dbf::getTableList($GLOBALS['DBA']['DBSCHEMA'], null, "'TABLE'");

        return $this->render('admin.triggers.index', [
            'triggers' => $repository->getGroupedByTable($sqlTrigger, $intern),
            'tables' => $tableList['table_name'] ?? [],
            'triggerTyp' => $sqlTrigger ? 1 : 2,
            'showsystr' => $intern,
        ]);
    }

    /**
     * @throws Exception
     */
    public function store(Request $request): Response
    {
        if (!$this->authorize()) {
            return $this->forbidden();
        }

        $sqlTrigger = $request->get('kind') !== null
            ? $request->get('kind') !== 'limbas'
            : $this->isSqlTriggerRequest($request);

        [$trigger, $errors] = $this->buildFromInput([
            'description' => $request->get('description'),
            'table' => $request->get('table'),
            'event' => $request->get('event'),
            'position' => $request->get('position', 'AFTER'),
            'definition' => $request->get('definition', ''),
            'active' => $request->get('active', true),
        ], $sqlTrigger);

        if ($errors) {
            return $this->respond(['success' => false, 'errors' => $errors], 422);
        }
        if (!$this->saveWithStatus($trigger, $warning)) {
            return $this->respond(['success' => false, 'error' => 'error saving trigger'], 500);
        }

        return $this->respond(['success' => true, 'warning' => $warning, 'trigger' => $trigger], 201);
    }

    /**
     * GET /admin/triggers/{id}
     */
    public function show(Request $request): Response
    {
        $trigger = Trigger::get((int)$request->get('id'));
        if (!$trigger) {
            return $this->respond(['success' => false, 'error' => 'trigger not found'], 404);
        }

        return $this->respond(['success' => true, 'trigger' => $trigger]);
    }

    /**
     * PUT /admin/triggers/{id}
     *
     * Applies description/event/position/definition/active. Never table or kind recreate the trigger to move it. Intern triggers may only toggle active.
     */
    public function update(Request $request): Response
    {
        if (!$this->authorize()) {
            return $this->forbidden();
        }

        $trigger = Trigger::get((int)$request->get('id'));
        if (!$trigger) {
            return $this->respond(['success' => false, 'error' => 'trigger not found'], 404);
        }

        $body = $request->request;
        $errors = [];

        if ($body->has('active')) {
            $trigger->active = $this->toBool($body->get('active'));
        }

        if (!$trigger->intern) {
            if ($body->has('description')) {
                $description = trim((string)$body->get('description'));
                if ($description === '') {
                    $errors['description'] = 'must not be empty';
                } else {
                    $trigger->description = $description;
                }
            }
            if ($body->has('event')) {
                $event = TriggerEvent::parse((string)$body->get('event'));
                if ($event === null) {
                    $errors['event'] = 'must be one of INSERT, UPDATE, DELETE';
                } else {
                    $trigger->event = $event;
                }
            }
            if ($body->has('position')) {
                $position = TriggerPosition::parse((string)$body->get('position'));
                if ($position === null) {
                    $errors['position'] = 'must be one of BEFORE, AFTER';
                } else {
                    $trigger->position = $position;
                }
            }
            if ($body->has('definition')) {
                $trigger->definition = (string)$body->get('definition');
            }
        }

        if ($errors) {
            return $this->respond(['success' => false, 'errors' => $errors], 422);
        }

        if (!$this->saveWithStatus($trigger, $warning)) {
            return $this->respond(['success' => false, 'error' => 'error saving trigger'], 500);
        }

        return $this->respond(['success' => true, 'warning' => $warning, 'trigger' => $trigger]);
    }

    /**
     * DELETE /admin/triggers/{id}
     */
    public function delete(Request $request): Response
    {
        if (!$this->authorize()) {
            return $this->forbidden();
        }

        $trigger = Trigger::get((int)$request->get('id'));
        if (!$trigger) {
            return $this->respond(['success' => false, 'error' => 'trigger not found'], 404);
        }
        if ($trigger->intern) {
            return $this->respond(['success' => false, 'error' => 'system triggers cannot be deleted'], 403);
        }

        if (!$trigger->delete()) {
            return $this->respond(['success' => false, 'error' => 'error deleting trigger'], 500);
        }

        $this->syncIfDbTrigger($trigger);

        return $this->respond(['success' => true]);
    }

    /**
     * POST /admin/triggers/{id}/move  {direction: up|down}
     */
    public function move(Request $request): Response
    {
        if (!$this->authorize()) {
            return $this->forbidden();
        }

        $direction = lmb_strtolower(trim((string)$request->get('direction', '')));
        if (!in_array($direction, ['up', 'down'], true)) {
            return $this->respond(['success' => false, 'errors' => ['direction' => 'must be up or down']], 422);
        }

        $trigger = Trigger::get((int)$request->get('id'));
        if (!$trigger) {
            return $this->respond(['success' => false, 'error' => 'trigger not found'], 404);
        }
        if ($trigger->intern) {
            return $this->respond(['success' => false, 'error' => 'system triggers cannot be sorted'], 403);
        }

        if (!$trigger->move($direction)) {
            return $this->respond(['success' => false, 'error' => 'could not move trigger'], 500);
        }

        return $this->respond(['success' => true, 'trigger' => $trigger]);
    }

    /**
     * POST /admin/triggers/sync — import triggers that exist in the DB but not in LMB_TRIGGER
     */
    public function sync(Request $request): Response
    {
        if (!$this->authorize()) {
            return $this->forbidden();
        }

        $service = new TriggerService();
        $imported = $service->syncFromDatabase();
        $service->syncToDatabase();

        return $this->respond(['success' => true, 'imported' => $imported]);
    }

    private function saveWithStatus(Trigger $trigger, ?string &$warning = null): bool
    {
        $warning = $this->phpSyntaxError($trigger);

        if (trim($trigger->definition) === '') {
            $trigger->status = TriggerStatus::Empty;
        } elseif ($warning !== null) {
            $trigger->status = TriggerStatus::SyntaxError;
        } else {
            $trigger->status = $trigger->sqlTrigger ? TriggerStatus::Unchecked : TriggerStatus::Valid;
        }

        if (!$trigger->save()) {
            return false;
        }

        if ($trigger->sqlTrigger && $trigger->status !== TriggerStatus::Empty) {
            $syncError = $this->syncIfDbTrigger($trigger);
            $trigger->updateStatus($syncError === null ? TriggerStatus::Valid : TriggerStatus::DatabaseError);
            $warning ??= $syncError;
        }

        return true;
    }

    private function phpSyntaxError(Trigger $trigger): ?string
    {
        if ($trigger->sqlTrigger || trim($trigger->definition) === '') {
            return null;
        }

        try {
            token_get_all('<?php ' . $trigger->definition, TOKEN_PARSE);
        } catch (ParseError $e) {
            return $e->getMessage();
        }

        return null;
    }

    private function syncIfDbTrigger(Trigger $trigger): ?string
    {
        if (!$trigger->sqlTrigger) {
            return null;
        }

        $service = new TriggerService();
        $service->syncToDatabase();

        return $service->errors[$trigger->name] ?? null;
    }

    /**
     * Build a new Trigger from request input. Returns [$trigger, $errors].
     */
    private function buildFromInput(array $input, bool $sqlTrigger): array
    {
        $errors = [];

        $description = trim((string)($input['description'] ?? ''));
        if ($description === '') {
            $errors['description'] = 'is required';
        }

        $table = trim((string)($input['table'] ?? ''));
        if ($table === '') {
            $errors['table'] = 'is required';
        } elseif (!Dbf::getTableList($GLOBALS['DBA']['DBSCHEMA'], $table, "'TABLE'")) {
            $errors['table'] = 'does not exist';
        }

        $event = TriggerEvent::parse((string)($input['event'] ?? ''));
        if ($event === null && $sqlTrigger) {
            $errors['event'] = 'must be one of INSERT, UPDATE, DELETE';
        }elseif ($event === null) {
            $errors['event'] = 'must be one of INSERT, UPDATE, DELETE, TRASH, ARCHIVE, RESTORE';
        }

        $position = TriggerPosition::parse((string)($input['position'] ?? 'AFTER'));
        if ($position === null) {
            $errors['position'] = 'must be one of BEFORE, AFTER';
        }

        if ($errors) {
            return [null, $errors];
        }

        return [new Trigger(
            description: $description,
            tableName: $table,
            event: $event,
            position: $position,
            definition: (string)($input['definition'] ?? ''),
            active: array_key_exists('active', $input) ? $this->toBool($input['active']) : true,
            sqlTrigger: $sqlTrigger,
        ), []];
    }

    private function authorize(): bool
    {
        return ($GLOBALS['LINK']['setup_trigger'] ?? 0) == 1;
    }

    private function forbidden(): Response
    {
        return $this->respond(['success' => false, 'error' => 'forbidden'], 403);
    }

    private function toBool(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? (bool)$value;
    }

    private function isSqlTriggerRequest(Request $request): bool
    {
        $typ = $request->get('trigger_typ');
        if ($typ !== null) {
            return (int)$typ !== 2;
        }
        return $request->get('kind', 'db') !== 'limbas';
    }
}
