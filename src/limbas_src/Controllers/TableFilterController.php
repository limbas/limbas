<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */
namespace Limbas\Controllers;

use Limbas\gtab\lib\tables\TableFilter;
use Symfony\Component\HttpFoundation\Request;

class TableFilterController extends LimbasController
{

    public function handleRequest(Request|array $request): array
    {
        return match ($request->get('action')) {
            'save' => $this->save($request),
            'delete' => $this->delete($request),
            default => ['success' => false],
        };
    }


    /**
     * Save new snapshot
     *
     * @param Request $request
     * @return array
     */
    private function save(Request $request): array
    {
        
        $orgFilterId = intval($request->get('snap_id',0));
        $tabId = intval($request->get('gtabid',0));
        $name = $request->get('limbasSnapshotName');

        $filterId = TableFilter::create($tabId,$name,$orgFilterId);
        if(empty($orgFilterId)) {
            echo $filterId;
        }
        return [];
    }


    /**
     * Delete snapshot
     *
     * @param Request $request
     * @return array
     */
    private function delete(Request $request): array
    {
        $filterId = intval($request->get('snap_id',0));
        
        $tableFilter = TableFilter::get($filterId);
        if(!$tableFilter->delete()) {
            echo 'Error on delete snapshot : '. $filterId;
        }
        return [];
    }


    
    
    
}
