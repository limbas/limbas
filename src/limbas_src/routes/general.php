<?php
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

use Limbas\app\Areas\User\Kanban\Controllers\KanbanController;
use Limbas\app\Framework\Http\Route;
use Limbas\Controllers\ApiController;
use Limbas\Controllers\DefaultController;

Route::get('/', [DefaultController::class, 'index'])->name('index');
Route::post('/', [DefaultController::class, 'index'])->name('index.post');

Route::get('cron', [DefaultController::class, 'cron'])->name('cron');

Route::group(['prefix' => 'kanban/{gtabid}', 'name' => 'kanban.'], function () {
    Route::get('cards', [KanbanController::class, 'cards'])->name('cards.index');
    Route::post('cards', [KanbanController::class, 'store'])->name('cards.store');

    Route::get('cards/{id}', [KanbanController::class, 'show'])->name('cards.show')->where(['id' => '\d+']);

    // PATCH = partial (drag & drop: status + sort order). PUT = the whole card, from either form.
    Route::patch('cards/{id}', [KanbanController::class, 'move'])->name('cards.move')->where(['id' => '\d+']);
    Route::put('cards/{id}', [KanbanController::class, 'update'])->name('cards.update')->where(['id' => '\d+']);

    // ?archive=1 makes it a soft delete (del_data(..., 'hide')), not a distinct resource
    Route::delete('cards/{id}', [KanbanController::class, 'delete'])->name('cards.delete')->where(['id' => '\d+']);

    // the two edit representations: default form as JSON, custom gtab_form.lib form as markup
    Route::get('cards/{id}/edit', [KanbanController::class, 'edit'])->name('cards.edit')->where(['id' => '\d+']);
    Route::get('cards/{id}/form', [KanbanController::class, 'form'])->name('cards.form')->where(['id' => '\d+']);
});

Route::all('api/{table}', ApiController::class, 'api.table');
Route::all('api/{table}/{id}', ApiController::class, 'api.dataset');
Route::all('api/{table}/{id}/{field}', ApiController::class, 'api.relation');
Route::all('api/{path}', [ApiController::class, 'notFound'], 'api.fallback', ['path' => '.+']);


return Route::getRoutes();
