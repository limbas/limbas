/*
 * @copyright Limbas GmbH <https://limbas.com>
 * @license https://opensource.org/licenses/GPL-2.0 GPL-2.0
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

/** @type {KanbanBoard} */
let kanbanBoard;

$(function () {
    kanbanBoard = new KanbanBoard(kanban_routes, kanban_columns);
    kanbanBoard.init();
});


const KanbanApi = {
    request(method, url, data, settings = {}) {
        return $.ajax({type: method, url: url, dataType: 'json', data: data, ...settings});
    },

    get(url, data) {
        return KanbanApi.request('GET', url, data);
    },

    post(url, data) {
        return KanbanApi.request('POST', url, data);
    },

    patch(url, data) {
        return KanbanApi.request('PATCH', url, data);
    },

    put(url, data) {
        return KanbanApi.request('PUT', url, data);
    },

    delete(url) {
        return KanbanApi.request('DELETE', url);
    },

    putJson(url, payload) {
        return KanbanApi.request('PUT', url, JSON.stringify(payload), {contentType: 'application/json'});
    },

    showAlerts(data) {
        if (data && data.alerts && data.alerts.length) {
            lmbShowWarningMsg(data.alerts.join("\n"));
        }
    },
};

class KanbanCard {
    /**
     * @param {{id:number, status:number, title:string, tags:Array, assigned:Array, filters:Object}} data
     * @return {jQuery}
     */
    static render(data) {
        const $card = $('<div class="card cursor-pointer">').attr('data-id', data.id);

        if (data.tags.length) {
            const $tags = $('<div class="card-tags">').appendTo($card);
            data.tags.forEach((tag) => {
                $('<span class="card-tag">')
                    .css('background-color', tag.color)
                    .attr('title', tag.tag)
                    .appendTo($tags);
            });
        }

        $('<div class="card-title">').text(data.title).appendTo($card);

        if (data.assigned.length) {
            const $assigned = $('<div class="card-assigned">').appendTo($card);
            data.assigned.forEach((assignee) => {
                $('<div class="card-assigned-value">')
                    .attr('title', assignee.long)
                    .text(assignee.short)
                    .appendTo($assigned);
            });
        }

        const $meta = $('<div class="card-meta">').appendTo($card);
        $.each(data.filters, (name, value) => {
            const values = $.isArray(value) ? value : [value];
            values.forEach((one) => $('<span>').attr('data-f' + name, String(one ?? '')).appendTo($meta));
        });

        return $card;
    }
}

class KanbanFilter {
    constructor(board) {
        this.board = board;
        this.$activeFilters = $('#active-filters');
    }

    init() {
        $('.filter-list .filter-item[data-ftype="list"]').on('click', (e) => this.toggle(e.currentTarget));
        $('.filter-list .filter-item[data-ftype="text"]').on('keyup change', (e) => this.toggle(e.currentTarget));
        $('.filter-list .filter-item[data-ftype="text"] button').on('click', (e) => this.clearText(e.currentTarget));
    }

    $active() {
        return $('[data-factive="1"]');
    }

    count() {
        $('div.filter-list').each((i, list) => {
            const $list = $(list);
            const name = $list.data('filter');

            $list.children('div').each((j, item) => {
                const $item = $(item);
                const value = CSS.escape(String($item.data('fvalue')));
                $item.children('.counter').text($('[data-f' + name + '="' + value + '"]').length);
            });
        });
    }

    toggle(item) {
        const $item = $(item);
        const isText = $item.data('ftype') === 'text';
        const isActive = $item.data('factive') == 1;

        if (isActive && (!isText || $item.find('input').val() === '')) {
            $item.data('factive', 0).attr('data-factive', 0);
        } else if (!isActive) {
            $item.data('factive', 1).attr('data-factive', 1);
        }

        this.apply();
    }

    clearText(button) {
        $(button).closest('.filter-item').find('input').val('').change();
    }

    badge($item) {
        const label = $item.data('ftype') === 'text'
            ? $item.find('input').val()
            : $item.children('.name').text().trim();

        return $('<span class="badge rounded-pill bg-primary cursor-pointer me-1 mb-1">')
            .text(label)
            .on('click', () => {
                $item.data('factive', 0).attr('data-factive', 0);
                this.apply();
            });
    }

    updateIndicators() {
        let total = 0;

        $('#kanban-filter-acc .accordion-item').each((i, section) => {
            const $section = $(section);
            const active = $section.find('.filter-list [data-factive="1"]').length;
            total += active;

            $section.find('.filter-active-count').text(active).toggleClass('d-none', !active);
        });

        $('#kanban-filter-toggle')
            .toggleClass('btn-warning', total > 0)
            .toggleClass('btn-primary', total === 0);
        $('#kanban-filter-toggle-count').text(total).toggleClass('d-none', !total);
    }

    apply() {
        const $active = this.$active();
        this.$activeFilters.empty();
        this.updateIndicators();

        if (!$active.length) {
            $('.kanban-body .card').show();
            return;
        }

        $('.kanban-body .card').hide();

        $active.each((i, item) => {
            const $item = $(item);
            const name = $item.parent().data('filter');

            if ($item.data('ftype') === 'list') {
                const value = CSS.escape(String($item.data('fvalue')).toLowerCase());
                $('[data-f' + name + '="' + value + '"]').closest('.card').show();
            } else {
                const value = CSS.escape($item.find('input').val().toLowerCase());
                $('[data-f' + name + '*="' + value + '"]').closest('.card').show();
            }

            if (jsvar['kan_showactive']) {
                this.badge($item).appendTo(this.$activeFilters);
            }
        });
    }

    reset() {
        $('.kanban-body .card').show();
        this.$active().data('factive', 0).attr('data-factive', 0);
        this.$activeFilters.empty();
        $('#extsearchtab input, #extsearchtab select').filter('.gtabHeaderInputINP').val('');

        this.updateIndicators();
        this.board.reload(1);
    }
}

class KanbanCardModal {
    static LEGACY_DEFAULT_SIZE = {width: 550, height: 380};

    constructor(board) {
        this.board = board;
        this.$modal = $('#kanban-card-modal');
        this.$default = $('#kanban-card-form');
        this.$legacy = $('#kanban-card-legacy');
        this.$footer = $('#kanban-card-modal-footer');
        this.cardId = 0;
    }

    init() {
        this.$modal.on('hidden.bs.modal', () => this.clearHistoryFields());

        $('#kanban-card-save').on('click', () => this.save());
        $('#kanban-card-open').on('click', () => lmb_popupDetails(jsvar['gtabid'], this.cardId));
        $('#kanban-card-delete').on('click', () => this.delete());
        $('#kanban-card-archive').on('click', () => this.archive());
    }

    instance() {
        return bootstrap.Modal.getOrCreateInstance(this.$modal[0]);
    }

    hide() {
        this.instance().hide();
    }

    clearHistoryFields() {
        document.form1.history_fields.value = '';
    }

    open(id) {
        this.cardId = id;

        if (jsvar['fformid']) {
            this.openLegacy(id);
        } else {
            this.openDefault(id);
        }
    }

    showBody($body) {
        const isDefault = $body === this.$default;

        this.$default.toggleClass('d-none', !isDefault);
        this.$legacy.toggleClass('d-none', isDefault);
        this.$footer.toggleClass('d-none', !isDefault);

        this.instance().show();
    }

    static fillSelect($select, options, selected, valueKey, labelKey) {
        $select.empty();
        $.each(options, (i, option) => {
            $select.append($('<option>', {value: option[valueKey], text: option[labelKey]}));
        });
        $select.val($.isArray(selected) ? $.map(selected, String) : String(selected));
    }

    openDefault(id) {
        KanbanApi.get(this.board.url('kanban.cards.edit', id)).done((data) => {
            if (!data.success) {
                return;
            }

            $('#kanban-card-id').val(data.id);
            $('#kanban-card-title').val(data.values.title);
            $('#kanban-card-description').val(data.values.description);

            KanbanCardModal.fillSelect($('#kanban-card-status'), data.options.status, data.values.status, 'label', 'label');
            KanbanCardModal.fillSelect($('#kanban-card-tags'), data.options.tags, data.values.tags, 'id', 'label');
            KanbanCardModal.fillSelect($('#kanban-card-assigned'), data.options.assigned, data.values.assigned, 'key', 'name');

            $('#kanban-card-delete').toggleClass('d-none', !data.permissions.delete);
            $('#kanban-card-archive').toggleClass('d-none', !data.permissions.archive);

            this.showBody(this.$default);
        });
    }

    save() {
        const id = parseInt($('#kanban-card-id').val(), 10);

        return KanbanApi.putJson(this.board.url('kanban.cards.update', id), {
            title: $('#kanban-card-title').val(),
            description: $('#kanban-card-description').val(),
            status: $('#kanban-card-status').val(),
            tags: $('#kanban-card-tags').val() || [],
            assigned: $('#kanban-card-assigned').val() || [],
        }).done((data) => {
            KanbanApi.showAlerts(data);
            if (!data.success) {
                return;
            }

            this.hide();
            this.board.reloadCard(id);
        });
    }

    resize(dimension) {
        let size = KanbanCardModal.LEGACY_DEFAULT_SIZE;

        if (dimension) {
            const parts = dimension.split('x');
            size = {width: parseFloat(parts[0]) + 40, height: parseFloat(parts[1]) + 80};
        }

        this.$modal.find('.modal-dialog').css('--bs-modal-width', size.width + 'px');
        this.$legacy.css('min-height', size.height + 'px');
    }

    openLegacy(id) {
        this.clearHistoryFields();

        $.ajax({
            type: 'GET',
            url: this.board.url('kanban.cards.form', id),
            dataType: 'html',
            data: {act: 'gtab_change', form_id: jsvar['fformid']},
        }).done((html) => {
            this.$legacy[0].innerHTML = html;
            ajaxEvalScript(html);

            this.resize(jsvar['form_dimension']);
            this.showBody(this.$legacy);
        });
    }

    saveLegacy(ajax, need) {

        if(needfieldMsg(need)){
            return;
        }

        const id = this.cardId;

        return KanbanApi.put(this.board.url('kanban.cards.update', id), ajaxFormToURL('form1').replace(/^&/, ''))
            .done((data) => {
                KanbanApi.showAlerts(data);
                if (!ajax) {
                    this.hide();
                }
                this.board.reloadCard(id);
            });
    }

    delete() {
        divclose();
        this.destroy('', jsvar['lng_84'], true);
    }

    archive() {
        this.destroy('?archive=1', jsvar['lng_49'], false);
    }

    destroy(query, confirmText, resetHistoryFields) {
        if (!confirm(confirmText)) {
            return;
        }

        const id = this.cardId;

        KanbanApi.delete(this.board.url('kanban.cards.delete', id) + query).done((data) => {
            KanbanApi.showAlerts(data);

            if (data.success && id > 0) {
                this.board.removeCard(id);
                this.hide();
            }
            if (resetHistoryFields) {
                this.clearHistoryFields();
            }
        });
    }
}

class KanbanBoard {
    /**
     * @param {Object} routes route name => URL template, emitted by index.php;
     *                        card routes carry an __ID__ placeholder
     * @param {string} columnsSelector '#kanban0,#kanban1,...'
     */
    constructor(routes, columnsSelector) {
        this.routes = routes;
        this.columnsSelector = columnsSelector;
        this.filter = new KanbanFilter(this);
        this.modal = new KanbanCardModal(this);
    }

    init() {
        this.loadCards();

        $('.col-add').on('click', (e) => this.addCard($(e.currentTarget).data('status')));

        this.filter.init();
        this.modal.init();

        $(this.columnsSelector).sortable({
            connectWith: '.kanban-sort',
            placeholder: 'kanban-drop',
            cursor: 'move',
            helper: 'clone',
            stop: (event, ui) => this.onDrop(ui),
        }).disableSelection();
    }

    /**
     * @param {string} name a route name from routes/general.php, e.g. 'kanban.cards.show'
     * @param {number} [id] fills the __ID__ placeholder of the card routes
     */
    url(name, id) {
        return this.routes[name].replace('__ID__', id);
    }

    /**
     * @param {number|string} statusId LMB_SELECT_W.ID, the value board.php puts in data-status
     */
    column(statusId) {
        return $('.kanban-body div[data-status="' + statusId + '"]');
    }

    $card(id) {
        return $('.kanban-body .card[data-id="' + id + '"]');
    }

    bindCards($cards) {
        $cards.on('click', (e) => this.modal.open($(e.currentTarget).data('id')));
    }

    loadCards(filterReset = 0) {
        const search = lmb_getFormData(['formKanban', 'form11']);

        return KanbanApi.get(this.url('kanban.cards.index'), $.extend(true, search, {filter_reset: filterReset}))
            .done((cards) => {
                cards.forEach((card) => this.column(card.status).append(KanbanCard.render(card)));

                this.bindCards($('.kanban-body .card'));
                this.filter.count();
                this.filter.apply();
            });
    }

    reload(filterReset = 0) {
        $('.kanban-body .card').remove();
        this.loadCards(filterReset);
    }

    removeCard(id) {
        this.$card(id).remove();
    }

    reloadCard(id) {
        if (!id) {
            return;
        }

        KanbanApi.get(this.url('kanban.cards.show', id)).done((card) => {
            if (!card) {
                return;
            }

            const $existing = this.$card(id);

            if (!$existing.length) {
                this.column(card.status).append(KanbanCard.render(card));
            } else if ($existing.parent().data('status') != card.status) {
                $existing.remove();
                this.column(card.status).append(KanbanCard.render(card));
            } else {
                $existing.replaceWith(KanbanCard.render(card));
            }

            this.bindCards(this.$card(id));
            this.filter.count();
        });
    }

    addCard(statusId) {
        if (!confirm(jsvar['lng_24'])) {
            return;
        }

        KanbanApi.post(this.url('kanban.cards.store'), {status: statusId}).done((data) => {
            KanbanApi.showAlerts(data);
            if (!data.success) {
                return;
            }

            this.reloadCard(data.id);
            this.modal.open(data.id);
        });
    }

    onDrop(ui) {
        const $column = ui.item.parent();
        const order = $column.children().map((i, card) => $(card).data('id')).get();

        KanbanApi.patch(this.url('kanban.cards.move', ui.item.data('id')), {
            status: $column.data('status'),
            order: order.toString(),
        }).done((data) => {
            KanbanApi.showAlerts(data);

            ui.item.find('[data-fstatus]').attr('data-fstatus', String($column.data('statustitle')).toLowerCase());

            this.filter.count();
            this.filter.apply();
        });
    }
}

function send_form(ajax, need) {
    return kanbanBoard.modal.saveLegacy(ajax, need);
}

function kanban_reload() {
    kanbanBoard.reload();
}

function kanban_filter_reset() {
    kanbanBoard.filter.reset();
}

function LmGs_sendForm(reset) {
    if (reset) {
        kanbanBoard.filter.reset();
    } else {
        // sync searchtab with detail searchform
        $('#extsearchtab input, #extsearchtab select').filter('.gtabHeaderInputINP').each(function () {
            const name = $(this).attr('name');
            if (document.form11.elements[name]) {
                $(this).val(document.form11.elements[name].value);
            }
        });

        kanbanBoard.reload();
    }

    kanbanBoard.modal.hide();
}

// open formular
function lmb_popupDetails(gtabid, ID) {
    divclose();
    open("main.php?&action=gtab_change&ID=" + ID + "&gtabid=" + gtabid + "", "details", "toolbar=0,location=0,status=0,menubar=0,scrollbars=1,resizable=1,width=650,height=600");
}
