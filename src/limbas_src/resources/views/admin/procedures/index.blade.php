@extends('layouts.default')
@php 
/**
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

use Limbas\app\Modules\Procedures\Models\Procedure;

/** @var array<string,Procedure[]> $procedures procedures grouped by name */

@endphp

@push('head_styles')
    <link rel="stylesheet" type="text/css" href="@asset('assets/vendor/datatables/dataTables.bootstrap5.min.css')"/>
    <link rel="stylesheet" type="text/css" href="@asset('assets/vendor/codemirror/lib/codemirror.css')"/>
@endpush


@section('content')

    <?php # todo: remove inline style ?>
    <style>
        #procedure-source-modal .modal-dialog { max-width: 80vw; }
        #procedure-source-modal .modal-body { max-height: 75vh; overflow-y: auto; }
        #procedure-source-modal .CodeMirror { height: auto; }
    </style>

    <div class="container-fluid p-4">
        <div class="row">
            <div class="col px-2">
                <table class="table table-sm table-striped table-hover mb-0 table-procedures">
                    <thead>
                    <tr>
                        <th><?= $GLOBALS['lang'][4] ?></th>
                        <th><?= $GLOBALS['lang'][925] ?></th>
                        <th>Return</th>
                        <th>Language</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($procedures as $name => $group) { ?>
                    <tr>
                        <td>
                            <a href="#" class="procedure-link text-info" data-name="<?= e($name) ?>"><?= e($name) ?></a>
                                <?php if (count($group) > 1) { ?>
                            <span class="badge text-bg-secondary ms-1"><?= count($group) ?> definitions</span>
                            <?php } ?>
                        </td>
                        <td><?= e($column($group, 'type')) ?></td>
                        <td><?= e($column($group, 'returnType')) ?></td>
                        <td><?= e($column($group, 'language')) ?></td>
                    </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="procedure-source-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="procedure-title"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0 position-relative">
                    <div id="procedure-definitions"></div>
                    <div id="procedure-spinner" class="p-5 justify-content-center align-items-center" style="display: none;">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
@endsection

@push('scripts')
    <script type="text/javascript" src="@asset('assets/vendor/datatables/dataTables.min.js')"></script>
    <script type="text/javascript" src="@asset('assets/vendor/datatables/dataTables.bootstrap5.min.js')"></script>

    <script src="@asset('assets/vendor/codemirror/lib/codemirror.js')"></script>
    <script src="@asset('assets/vendor/codemirror/addon/edit/matchbrackets.js')"></script>
    <script src="@asset('assets/vendor/codemirror/mode/sql/sql.js')"></script>


    <script>
        $(document).ready(function () {
            $('.table-procedures').DataTable({paging: true, searching: true, info: true, order: [[0, 'asc']]});

            const listUrl = '<?= route('admin.procedures.index') ?>';
            const $modal = $('#procedure-source-modal');
            const $definitions = $('#procedure-definitions');
            const $spinner = $('#procedure-spinner');
            let editors = [];

            function refreshEditors() {
                editors.forEach(function (editor) {
                    editor.refresh();
                });
            }

            function showDefinitions(procedures) {
                $definitions.empty();
                editors = [];

                procedures.forEach(function (procedure, index) {
                    const label = procedures.length > 1 ? 'Definition ' + (index + 1) + ' of ' + procedures.length : '';
                    const meta = [procedure.type, procedure.returnType].filter(Boolean).join(' -> ');

                    const $header = $('<div class="d-flex justify-content-between align-items-center px-3 py-2 bg-body-secondary border-top">')
                        .append($('<span class="fw-semibold">').text(label))
                        .append($('<span class="text-muted small">').text(meta));

                    const $source = $('<div>');
                    $definitions.append($header).append($source);

                    editors.push(CodeMirror($source[0], {
                        value: procedure.source || '-- (no source available)',
                        mode: 'text/x-sql',
                        lineNumbers: true,
                        matchBrackets: true,
                        readOnly: true,
                        viewportMargin: Infinity
                    }));
                });

                refreshEditors();
            }

            $modal.on('shown.bs.modal', refreshEditors);

            $modal.on('hidden.bs.modal', function () {
                $definitions.empty();
                editors = [];
            });

            $('.table-procedures tbody').on('click', 'a.procedure-link', function (e) {
                e.preventDefault();
                const name = $(this).data('name');

                $definitions.empty();
                $('#procedure-title').text(name);
                $spinner.css('display', 'flex');
                $modal.modal('show');

                $.ajax({url: listUrl + '?name=' + encodeURIComponent(name), type: 'GET'}).then(function (response) {
                    const procedures = response.procedures || [];
                    if (procedures.length > 1) {
                        $('#procedure-title').text(name + ' (' + procedures.length + ' definitions)');
                    }
                    showDefinitions(procedures);
                }).catch(function (xhr) {
                    $definitions.html(
                        $('<div class="p-4 text-muted">').text(xhr.status === 404 ? 'This procedure does not exist anymore.' : 'Error loading definitions.')
                    );
                }).always(function () {
                    $spinner.css('display', 'none');
                });
            });
        });
    </script>
@endpush




