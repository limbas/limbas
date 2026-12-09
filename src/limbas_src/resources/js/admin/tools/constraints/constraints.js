$(document).ready(function () {
    $('#constraints-nav-tab a').on('click', function () {
        const url = $(this).data('url');
        const tabHtmlId = $(this).attr('href');

        sendConstraintRequest('GET', url).then((response) => {
            if (response.success) {
                renderTabPane(tabHtmlId, response.html);
            } else {
                lmbShowErrorMsg('Failed to load tab content');
            }
        }).catch(() => {
            lmbShowErrorMsg('Error loading tab content');
        });
    });

    $('#constraints-nav-tab a:first').tab('show').trigger('click');
});

function handleCheckAll(event) {
    const checkbox = event.currentTarget;
    const checkboxes = $(checkbox).closest('.tab-pane')
        .find('input[type="checkbox"]').not(checkbox).not(':disabled');
    checkboxes.prop('checked', checkbox.checked);
}

function handleDeleteConstraint(event) {
    const btn = event.currentTarget;
    const tabPane = $(btn).closest('.tab-pane');
    const tabString = tabPane.attr('id');
    const isIntegrityTab = tabString === 'integrity_check';
    const checked = tabPane.find('input[type="checkbox"]:checked');
    if (!checked.length) return;

    const constraintsToDelete = [];
    const constraintRows = [];
    checked.each(function () {
        constraintsToDelete.push(this.dataset);
        constraintRows.push($(this).closest('tr'));
    });

    sendConstraintRequest('POST', $(btn).data('url'), {
        constraints: constraintsToDelete,
        tab: tabString
    }).then((response) => {
        if (response.success) {
            if (isIntegrityTab) {
                constraintRows.forEach($row => {
                    $row.find('.constraint-checkall').prop('checked', false);
                    const $cb = $row.find('input[type="checkbox"]').not('.constraint-checkall');
                    $cb.prop('checked', false).prop('disabled', true);
                    const $ind = $row.find('td.violation-indicator');
                    $ind.find('.d-none').text('0');
                    $ind.find('i.fa-solid')
                        .removeClass('fa-circle-xmark text-danger')
                        .addClass('fa-circle-check text-success');
                });
            } else {
                constraintRows.forEach($row => $row.remove());
            }
        } else {
            lmbShowErrorMsg('Failed to delete constraints');
        }
    }).catch(() => {
        lmbShowErrorMsg('Error deleting constraints');
    });
}

function handleDtControl(table) {
    return function (event) {
        const td = event.currentTarget;
        const tr = $(td).closest('tr');
        const row = table.row(tr);
        const url = $(td).data('url');

        if (row.child.isShown()) {
            row.child.hide();
            tr.removeClass('shown');
            return;
        }

        row.child('<div class="p-3 text-muted"><i class="fa fa-spinner fa-spin"></i> Fetching violations...</div>').show();
        tr.addClass('shown');

        sendConstraintRequest('GET', url).then((response) => {
            if (response.success) {
                const $child = $(response.html);
                row.child($child).show();
                $child.DataTable({paging: true, searching: true, info: true, lengthChange: false, order: [[0, 'asc']]});
            } else {
                row.child('<div class="text-danger p-3">Failed to load data.</div>').show();
            }
        }).catch(() => {
            row.child('<div class="text-danger p-3">Error loading violations.</div>').show();
        });
    };
}

function renderTabPane(tabHtmlId, html) {
    const isIntegrityCheck = tabHtmlId === '#integrity_check';
    const $tab = $(tabHtmlId).html(html);

    const dtConfig = isIntegrityCheck
        ? {paging: false, columns: [{className: 'dt-control', orderable: false, data: null, defaultContent: ''}, {}, {}, {}, {}, {orderable: false}]}
        : {scrollY: 600, scrollX: true, scrollCollapse: true, paging: false, fixedColumns: true, colReorder: true};

    const table = $tab.find('.table-constraint').DataTable(dtConfig);

    $tab.find('.constraint-checkall').on('change', handleCheckAll);
    $tab.find('#btn-delete-constraint').on('click', handleDeleteConstraint);

    if (isIntegrityCheck) {
        $tab.find('.table-constraint tbody').on('click', 'td.dt-control', handleDtControl(table));
    }
}

function sendConstraintRequest(method, url, data = {}) {
    return $.ajax({url, type: method.toUpperCase(), data});
}