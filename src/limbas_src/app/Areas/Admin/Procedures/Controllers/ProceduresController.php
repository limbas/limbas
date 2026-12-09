<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

namespace Limbas\app\Areas\Admin\Procedures\Controllers;

use Limbas\app\Modules\Procedures\Models\Procedure;
use Limbas\app\Modules\Procedures\Repositories\ProcedureRepository;
use Limbas\Controllers\LimbasController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ProceduresController extends LimbasController
{
    public function handleRequest(Request|array $request): array
    {
        return [];
    }

    public function index(Request $request): Response
    {
        //Gate::authorize('viewAny', Procedure::class);

        if($this->wantsJson($request))
        {
            $name = $request->query->get('name');
            $procedures = Procedure::all($name !== null ? ['NAME' => $name] : []);

            if ($name !== null && !$procedures) {
                return $this->respond(['success' => false, 'error' => 'procedure not found'], Response::HTTP_NOT_FOUND);
            }

            return $this->respond(['success' => true, 'procedures' => $procedures]);
        }
        
        $procedures = (new ProcedureRepository)->getGroupedByName();

        $column = function (array $group, string $property): string {
            $values = array_filter(Procedure::distinctValues($group, $property));
            return $values ? implode(', ', $values) : '-';
        };
        

        return $this->render('admin.procedures.index',compact('procedures', 'column'));
    }

}
