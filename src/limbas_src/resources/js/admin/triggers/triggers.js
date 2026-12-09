/*
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

const triggerEditors = {};

$(function () {
    $('[data-trigger-toggle]').click(function () {
        toggleDefinition($(this).data('trigger-toggle'));
    });
    $('[data-trigger-active]').change(function () {
        markChanged($(this).data('trigger-active'));
    });
    $('[data-trigger-delete]').click(deleteTrigger);
    $('[data-trigger-move]').click(moveTrigger);
    $('#btn-trigger-save').click(saveChangedTriggers);
    $('#btn-trigger-sync').click(syncTriggers);
    $('#btn-trigger-add').click(addTrigger);
    $('#showsystr').change(function () {
        window.location.search = triggerQuery({showsystr: this.checked ? 1 : null});
    });

    $('.trigger-definition:visible').each(function () {
        ensureEditor($(this).data('id'));
    });
});

function ensureEditor(id) {
    if (triggerEditors[id]) {
        return triggerEditors[id];
    }

    const textarea = $('#definition_' + id).find('textarea')[0];
    if (!textarea) {
        return null;
    }

    const editor = CodeMirror.fromTextArea(textarea, {
        mode: $(textarea).data('mode'),
        lineNumbers: true,
        matchBrackets: true,
        readOnly: $(textarea).is('[readonly]'),
        lineWrapping: true
    });
    editor.on('change', function () {
        markChanged(id);
    });
    if (window.ResizeObserver) {
        new ResizeObserver(() => editor.refresh()).observe(editor.getWrapperElement());
    }

    triggerEditors[id] = editor;
    return editor;
}

function toggleDefinition(id) {
    const $row = $('#definition_' + id);
    const visible = $row.is(':visible');
    $row.toggle(!visible);

    if (visible) {
        return;
    }

    ensureEditor(id)?.refresh();
}

function markChanged(id) {
    $('#trigger_' + id).attr('data-changed', '1');
}

function saveChangedTriggers() {
    const $changed = $('tr[data-changed]');
    if (!$changed.length) {
        return;
    }

    const warnings = [];

    const requests = $changed.map(function () {
        const $row = $(this);
        const id = $row.data('id');
        const editor = triggerEditors[id];
        const data = {active: $('#active_' + id).is(':checked') ? 1 : 0};

        if (editor) {
            data.definition = editor.getValue();
        }

        return sendTriggerRequest('PUT', $row.data('url'), data).then((response) => {
            $row.removeAttr('data-changed');
            applyTriggerStatus(id, response.trigger);
            if (response.warning) {
                warnings.push(response.trigger.description + ': ' + response.warning);
            }
        });
    }).get();

    Promise.all(requests)
        .then(() => {
            if (warnings.length) {
                lmbShowWarningMsg(warnings.join(' | '));
            } else {
                lmbShowSuccessMsg('Saved');
            }
        })
        .catch(showTriggerError);
}

function deleteTrigger() {
    const $button = $(this);
    confirmDelete($button, function () {
        sendTriggerRequest('DELETE', $button.data('url'))
            .then(() => {
                const id = $button.data('trigger-delete');
                $('#trigger_' + id + ', #definition_' + id).remove();
                lmbShowSuccessMsg('Deleted');
            })
            .catch(showTriggerError);
    });
}

function moveTrigger() {
    const $button = $(this);
    sendTriggerRequest('POST', $button.data('url'), {direction: $button.data('trigger-move')})
        .then(() => window.location.reload())
        .catch(showTriggerError);
}

function syncTriggers() {
    sendTriggerRequest('POST', $(this).data('url'))
        .then((response) => {
            lmbShowSuccessMsg('Imported ' + response.imported);
            window.location.reload();
        })
        .catch(showTriggerError);
}

function addTrigger() {
    sendTriggerRequest('POST', $(this).data('url'), {
        kind: $('#add_trigger_kind').val(),
        description: $('#add_trigger_name').val(),
        table: $('#add_trigger_table').val(),
        event: $('#add_trigger_type').val(),
        position: $('#add_trigger_pos').val()
    })
        .then((response) => {
            if (response.warning) {
                lmbShowWarningMsg(response.warning);
            }
            window.location.reload();
        })
        .catch(showTriggerError);
}

function applyTriggerStatus(id, trigger) {
    if (!trigger || !trigger.status) {
        return;
    }
    const classes = {
        valid: 'text-bg-success',
        syntax_error: 'text-bg-danger',
        database_error: 'text-bg-danger',
        empty: 'text-bg-secondary',
        unchecked: 'text-bg-secondary'
    };
    $('#status_' + id)
        .removeClass('text-bg-success text-bg-danger text-bg-secondary')
        .addClass(classes[trigger.status] || 'text-bg-secondary')
        .text(trigger.statusName || trigger.status);
}

function triggerQuery(overrides) {
    const params = new URLSearchParams(window.location.search);
    Object.keys(overrides).forEach(function (key) {
        if (overrides[key] === null) {
            params.delete(key);
        } else {
            params.set(key, overrides[key]);
        }
    });
    return params.toString();
}

function showTriggerError(error) {
    const body = error && error.responseJSON;
    if (body && body.errors) {
        lmbShowErrorMsg(Object.keys(body.errors).map((f) => f + ' ' + body.errors[f]).join(', '));
        return;
    }
    lmbShowErrorMsg((body && body.error) || 'Request failed');
}

function sendTriggerRequest(method, url, data = {}) {
    return new Promise((resolve, reject) => {
        $.ajax({
            url: url,
            type: method.toUpperCase(),
            data: data,
            dataType: 'json',
            headers: {Accept: 'application/json'},
            success: (response) => resolve(response),
            error: (error) => reject(error)
        });
    });
}
