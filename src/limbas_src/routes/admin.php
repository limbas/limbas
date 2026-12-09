<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

use Limbas\admin\tools\constraints\ConstraintController;
use Limbas\app\Areas\Admin\Procedures\Controllers\ProceduresController;
use Limbas\app\Areas\Admin\Triggers\Controllers\TriggersController;
use Limbas\app\Framework\Http\Route;
use Limbas\Controllers\Admin\JobController;

Route::group(['prefix' => 'admin', 'name' => 'admin.'], function () {
    Route::resource('jobs', JobController::class, 'jobs', options: ['exclude' => ['show']]);
    Route::get('jobs/{id}/run', [JobController::class, 'run'])->name('jobs.run');
    Route::get('procedures', [ProceduresController::class, 'index'])->name('procedures.index');
    Route::post('triggers/sync', [TriggersController::class, 'sync'])->name('triggers.sync');
    Route::post('triggers/{id}/move', [TriggersController::class, 'move'])->name('triggers.move');
    Route::resource('triggers', TriggersController::class, 'triggers', options: ['exclude' => ['create', 'edit']]);
    Route::get('constraints', [ConstraintController::class, 'index'])->name('constraints.index');
    Route::get('constraints/{tab}', [ConstraintController::class, 'showTab'])->name('constraints.tab');
    Route::post('constraints/delete', [ConstraintController::class, 'deleteConstraint'])->name('constraints.delete');
    Route::get('constraints/integrity/{conffieldid}', [ConstraintController::class, 'showIntegrityViolations'])->name('constraints.integrity');
});

return Route::getRoutes();
