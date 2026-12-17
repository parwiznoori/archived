@extends('layouts.app')

@section('content')
<style>
    .security-page { text-align: start; }
    .security-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; margin-bottom: 18px; }
    .security-stat-card { background: #fff; border: 1px solid #e3e8ef; border-radius: 8px; padding: 16px; box-shadow: 0 1px 3px rgba(0,0,0,.04); }
    .security-stat-card .label { font-size: 13px; color: #5b6b82; margin-bottom: 6px; }
    .security-stat-card .value { font-size: 28px; font-weight: 700; color: #1f2d3d; line-height: 1.2; }
    .security-stat-card .split { font-size: 12px; color: #5b6b82; margin-top: 8px; display: flex; gap: 12px; flex-wrap: wrap; }
    .security-stat-card .split strong { color: #1f2d3d; }
    .security-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 14px; border-bottom: 1px solid #e3e8ef; padding-bottom: 10px; }
    .security-tab-btn { border: 1px solid #d5dce6; background: #fff; color: #334155; border-radius: 6px; padding: 8px 14px; font-weight: 600; cursor: pointer; }
    .security-tab-btn.active { background: #2563eb; border-color: #2563eb; color: #fff; }
    .security-filters { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; margin-bottom: 14px; align-items: end; }
    .security-field label { display: block; font-size: 12px; color: #475569; margin-bottom: 4px; font-weight: 600; }
    .security-field input, .security-field select { width: 100%; padding: 7px 9px; border: 1px solid #cbd5e1; border-radius: 5px; background: #fff; font-size: 13px; }
    .security-filter-actions { display: flex; gap: 8px; align-items: end; }
    .security-table-wrap { overflow-x: auto; }
    #security-table { width: 100%; border-collapse: collapse; font-size: 13px; background: #fff; }
    #security-table th, #security-table td { border: 1px solid #e2e8f0; padding: 8px 9px; vertical-align: middle; white-space: nowrap; }
    #security-table th { background: #f1f5f9; font-weight: 700; color: #334155; }
    #security-table th.sortable { cursor: pointer; user-select: none; }
    #security-table th .sort-indicator { font-size: 10px; margin-left: 4px; color: #64748b; }
    #security-table tbody tr { cursor: pointer; }
    #security-table tbody tr:hover { background: #f8fafc; }
    .security-pagination { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 12px; flex-wrap: wrap; }
    .security-pagination .pages { display: flex; align-items: center; gap: 8px; }
    .security-pagination button { border: 1px solid #cbd5e1; background: #fff; padding: 6px 12px; border-radius: 5px; cursor: pointer; }
    .security-pagination button:disabled { opacity: .5; cursor: not-allowed; }
    .security-info { font-size: 13px; color: #475569; }
    .security-modal-backdrop { position: fixed; inset: 0; background: rgba(15, 23, 42, .55); z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 20px; }
    .security-modal-backdrop[hidden] { display: none; }
    .security-modal { background: #fff; border-radius: 8px; max-width: 760px; width: 100%; max-height: 88vh; overflow-y: auto; box-shadow: 0 12px 36px rgba(0,0,0,.25); }
    .security-modal-header { display: flex; align-items: center; justify-content: space-between; padding: 14px 18px; border-bottom: 1px solid #e2e8f0; }
    .security-modal-header h3 { margin: 0; font-size: 17px; }
    .security-modal-body { padding: 16px 18px; }
    .security-detail-grid { display: grid; grid-template-columns: 170px 1fr; gap: 8px 14px; font-size: 13px; }
    .security-detail-grid dt { font-weight: 700; color: #475569; }
    .security-detail-grid dd { margin: 0; word-break: break-word; }
    .security-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 700; }
    .security-badge.archive { background: #e0f2fe; color: #075985; }
    .security-badge.system { background: #ede9fe; color: #5b21b6; }
</style>

<div class="security-page">
    <div class="security-stats" id="security-stats">
        <div class="security-stat-card">
            <div class="label">{{ trans('general.security_total_failed_attempts') }}</div>
            <div class="value" id="stat-failed">—</div>
            <div class="split">
                <span>{{ trans('general.security_archive_users') }}: <strong id="stat-failed-archive">—</strong></span>
                <span>{{ trans('general.security_system_users') }}: <strong id="stat-failed-system">—</strong></span>
            </div>
        </div>
        <div class="security-stat-card">
            <div class="label">{{ trans('general.security_total_blocked_accesses') }}</div>
            <div class="value" id="stat-blocked">—</div>
            <div class="split">
                <span>{{ trans('general.security_archive_users') }}: <strong id="stat-blocked-archive">—</strong></span>
                <span>{{ trans('general.security_system_users') }}: <strong id="stat-blocked-system">—</strong></span>
            </div>
        </div>
        <div class="security-stat-card">
            <div class="label">{{ trans('general.security_total_successful_logins') }}</div>
            <div class="value" id="stat-successful">—</div>
            <div class="split">
                <span>{{ trans('general.security_archive_users') }}: <strong id="stat-successful-archive">—</strong></span>
                <span>{{ trans('general.security_system_users') }}: <strong id="stat-successful-system">—</strong></span>
            </div>
        </div>
        <div class="security-stat-card">
            <div class="label">{{ trans('general.security_total_disabled_accounts') }}</div>
            <div class="value" id="stat-disabled">—</div>
            <div class="split">
                <span>{{ trans('general.security_archive_users') }}: <strong id="stat-disabled-archive">—</strong></span>
                <span>{{ trans('general.security_system_users') }}: <strong id="stat-disabled-system">—</strong></span>
            </div>
        </div>
    </div>

    <div class="portlet light bordered">
        <div class="portlet-body">
            <div class="security-tabs" role="tablist">
                <button type="button" class="security-tab-btn active" data-tab="failed" role="tab">{{ trans('general.security_tab_failed') }}</button>
                <button type="button" class="security-tab-btn" data-tab="blocked" role="tab">{{ trans('general.security_tab_blocked') }}</button>
                <button type="button" class="security-tab-btn" data-tab="successful" role="tab">{{ trans('general.security_tab_successful') }}</button>
            </div>

            <div class="security-filters">
                <div class="security-field">
                    <label for="filter-name">{{ trans('general.security_filter_user_name') }}</label>
                    <input type="text" id="filter-name" placeholder="{{ trans('general.security_search_user_name_placeholder') }}">
                </div>
                <div class="security-field">
                    <label for="filter-email">{{ trans('general.security_filter_email') }}</label>
                    <input type="text" id="filter-email" placeholder="{{ trans('general.security_search_email_placeholder') }}">
                </div>
                <div class="security-field">
                    <label for="filter-ip">{{ trans('general.security_filter_ip') }}</label>
                    <input type="text" id="filter-ip" placeholder="{{ trans('general.security_search_ip_placeholder') }}">
                </div>
                <div class="security-field">
                    <label for="filter-user-type">{{ trans('general.security_filter_user_type') }}</label>
                    <select id="filter-user-type">
                        <option value="">{{ trans('general.security_all') }}</option>
                        <option value="archive">{{ trans('general.security_archive_users') }}</option>
                        <option value="system">{{ trans('general.security_system_users') }}</option>
                    </select>
                </div>
                <div class="security-field">
                    <label for="filter-country">{{ trans('general.security_filter_country') }}</label>
                    <input type="text" id="filter-country" placeholder="{{ trans('general.security_filter_country_placeholder') }}">
                </div>
                <div class="security-field">
                    <label for="filter-browser">{{ trans('general.security_filter_browser') }}</label>
                    <input type="text" id="filter-browser" placeholder="{{ trans('general.security_filter_browser_placeholder') }}">
                </div>
                <div class="security-field">
                    <label for="filter-date-from">{{ trans('general.security_filter_date_from') }}</label>
                    <input type="date" id="filter-date-from">
                </div>
                <div class="security-field">
                    <label for="filter-date-to">{{ trans('general.security_filter_date_to') }}</label>
                    <input type="date" id="filter-date-to">
                </div>
                <div class="security-field">
                    <label for="filter-per-page">{{ trans('general.security_rows_per_page') }}</label>
                    <select id="filter-per-page">
                        <option value="10">10</option>
                        <option value="15" selected>15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div class="security-filter-actions">
                    <button type="button" class="btn btn-primary btn-sm" id="filter-apply">{{ trans('general.security_apply_filters') }}</button>
                    <button type="button" class="btn btn-default btn-sm" id="filter-reset">{{ trans('general.security_reset') }}</button>
                </div>
            </div>

            <div id="security-error" class="alert alert-danger" hidden></div>

            <div class="security-table-wrap">
                <table id="security-table">
                    <thead id="security-table-head"></thead>
                    <tbody id="security-table-body">
                        <tr><td colspan="20" style="text-align:center;color:#64748b;">{{ trans('general.security_loading') }}</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="security-pagination">
                <div class="security-info" id="security-info"></div>
                <div class="pages">
                    <button type="button" id="page-prev">{{ trans('general.security_previous') }}</button>
                    <span id="page-label">{{ trans('general.security_page_of', ['current' => 1, 'last' => 1]) }}</span>
                    <button type="button" id="page-next">{{ trans('general.security_next') }}</button>
                </div>
            </div>
        </div>
    </div>

    <div class="security-modal-backdrop" id="security-modal-backdrop" hidden>
        <div class="security-modal" role="dialog" aria-modal="true" aria-labelledby="security-modal-title">
            <div class="security-modal-header">
                <h3 id="security-modal-title">{{ trans('general.security_record_details') }}</h3>
                <button type="button" class="btn btn-default btn-sm" id="security-modal-close">{{ trans('general.security_close') }}</button>
            </div>
            <div class="security-modal-body">
                <dl class="security-detail-grid" id="security-detail-grid"></dl>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    var routes = {
        failed: @json(route('api.security.failed-login-attempts')),
        blocked: @json(route('api.security.blocked-accesses')),
        successful: @json(route('api.security.successful-logins')),
        statistics: @json(route('api.security.statistics'))
    };

    var messages = {
        noRecords: @json(trans('general.security_no_records')),
        showing: @json(trans('general.security_showing_records')),
        pageOf: @json(trans('general.security_page_of')),
        archiveUser: @json(trans('general.security_archive_user')),
        systemUser: @json(trans('general.security_system_user')),
        errorLoad: @json(trans('general.security_error_load')),
        errorRateLimit: @json(trans('general.security_error_rate_limit')),
        errorNetwork: @json(trans('general.security_error_network')),
        errorStats: @json(trans('general.security_error_stats')),
        yes: @json(trans('general.security_yes')),
        no: @json(trans('general.security_no'))
    };

    var columns = {
        failed: [
            { key: 'index', label: @json(trans('general.security_col_index')) },
            { key: 'username', label: @json(trans('general.security_col_user_name')), sort: 'username' },
            { key: 'user_type', label: @json(trans('general.security_col_user_type')), sort: 'user_type' },
            { key: 'email', label: @json(trans('general.security_col_email')), sort: 'email' },
            { key: 'ip_address', label: @json(trans('general.security_col_ip')), sort: 'ip_address' },
            { key: 'country', label: @json(trans('general.security_col_country')), sort: 'country' },
            { key: 'city', label: @json(trans('general.security_col_city')), sort: 'city' },
            { key: 'browser', label: @json(trans('general.security_col_browser')), sort: 'browser' },
            { key: 'operating_system', label: @json(trans('general.security_col_os')), sort: 'operating_system' },
            { key: 'attempt_count', label: @json(trans('general.security_col_failed_attempts')), sort: 'attempt_count' },
            { key: 'lockout_level', label: @json(trans('general.security_col_lockout_stage')), sort: 'lockout_level' },
            { key: 'blocked_until', label: @json(trans('general.security_col_blocked_until')), sort: 'blocked_until', type: 'date' },
            { key: 'created_at', label: @json(trans('general.security_col_datetime')), sort: 'created_at', type: 'date' }
        ],
        blocked: [
            { key: 'index', label: @json(trans('general.security_col_index')) },
            { key: 'username', label: @json(trans('general.security_col_user_name')), sort: 'username' },
            { key: 'user_type', label: @json(trans('general.security_col_user_type')), sort: 'user_type' },
            { key: 'email', label: @json(trans('general.security_col_email')), sort: 'email' },
            { key: 'ip_address', label: @json(trans('general.security_col_ip')), sort: 'ip_address' },
            { key: 'country', label: @json(trans('general.security_col_country')), sort: 'country' },
            { key: 'city', label: @json(trans('general.security_col_city')), sort: 'city' },
            { key: 'browser', label: @json(trans('general.security_col_browser')), sort: 'browser' },
            { key: 'access_type', label: @json(trans('general.security_col_block_type')), sort: 'access_type' },
            { key: 'block_reason', label: @json(trans('general.security_col_block_reason')) },
            { key: 'created_at', label: @json(trans('general.security_col_datetime')), sort: 'created_at', type: 'date' }
        ],
        successful: [
            { key: 'index', label: @json(trans('general.security_col_index')) },
            { key: 'username', label: @json(trans('general.security_col_user_name')), sort: 'username' },
            { key: 'user_type', label: @json(trans('general.security_col_user_type')), sort: 'user_type' },
            { key: 'email', label: @json(trans('general.security_col_email')), sort: 'email' },
            { key: 'ip_address', label: @json(trans('general.security_col_ip')), sort: 'ip_address' },
            { key: 'country', label: @json(trans('general.security_col_country')), sort: 'country' },
            { key: 'city', label: @json(trans('general.security_col_city')), sort: 'city' },
            { key: 'browser', label: @json(trans('general.security_col_browser')), sort: 'browser' },
            { key: 'operating_system', label: @json(trans('general.security_col_os')), sort: 'operating_system' },
            { key: 'device', label: @json(trans('general.security_col_device_type')), sort: 'device' },
            { key: 'login_at', label: @json(trans('general.security_col_login_datetime')), sort: 'login_at', type: 'date' }
        ]
    };

    var detailLabels = {
        id: @json(trans('general.security_detail_id')),
        user_id: @json(trans('general.security_detail_user_id')),
        username: @json(trans('general.security_detail_username')),
        user_type: @json(trans('general.security_detail_user_type')),
        email: @json(trans('general.security_detail_email')),
        ip_address: @json(trans('general.security_detail_ip')),
        browser: @json(trans('general.security_detail_browser')),
        browser_version: @json(trans('general.security_detail_browser_version')),
        operating_system: @json(trans('general.security_detail_os')),
        device: @json(trans('general.security_detail_device')),
        country: @json(trans('general.security_detail_country')),
        country_code: @json(trans('general.security_detail_country_code')),
        city: @json(trans('general.security_detail_city')),
        region: @json(trans('general.security_detail_region')),
        isp: @json(trans('general.security_detail_isp')),
        is_vpn: @json(trans('general.security_detail_vpn')),
        is_proxy: @json(trans('general.security_detail_proxy')),
        is_tor: @json(trans('general.security_detail_tor')),
        is_hosting: @json(trans('general.security_detail_hosting')),
        latitude: @json(trans('general.security_detail_latitude')),
        longitude: @json(trans('general.security_detail_longitude')),
        attempt_count: @json(trans('general.security_detail_attempt_count')),
        failure_reason: @json(trans('general.security_detail_failure_reason')),
        lockout_level: @json(trans('general.security_detail_lockout_stage')),
        blocked_until: @json(trans('general.security_detail_blocked_until')),
        access_type: @json(trans('general.security_detail_access_type')),
        block_reason: @json(trans('general.security_detail_block_reason')),
        login_at: @json(trans('general.security_detail_login_at')),
        created_at: @json(trans('general.security_detail_created_at')),
        updated_at: @json(trans('general.security_detail_updated_at'))
    };

    var tabs = {
        failed: { api: routes.failed, sortBy: 'created_at', sortDir: 'desc', page: 1, perPage: 15, filters: {}, meta: {}, rows: [] },
        blocked: { api: routes.blocked, sortBy: 'created_at', sortDir: 'desc', page: 1, perPage: 15, filters: {}, meta: {}, rows: [] },
        successful: { api: routes.successful, sortBy: 'login_at', sortDir: 'desc', page: 1, perPage: 15, filters: {}, meta: {}, rows: [] }
    };

    var activeTab = 'failed';
    var loading = false;

    var els = {
        name: document.getElementById('filter-name'),
        email: document.getElementById('filter-email'),
        ip: document.getElementById('filter-ip'),
        userType: document.getElementById('filter-user-type'),
        country: document.getElementById('filter-country'),
        browser: document.getElementById('filter-browser'),
        dateFrom: document.getElementById('filter-date-from'),
        dateTo: document.getElementById('filter-date-to'),
        perPage: document.getElementById('filter-per-page'),
        apply: document.getElementById('filter-apply'),
        reset: document.getElementById('filter-reset'),
        thead: document.getElementById('security-table-head'),
        tbody: document.getElementById('security-table-body'),
        info: document.getElementById('security-info'),
        pageLabel: document.getElementById('page-label'),
        prev: document.getElementById('page-prev'),
        next: document.getElementById('page-next'),
        error: document.getElementById('security-error'),
        modal: document.getElementById('security-modal-backdrop'),
        modalGrid: document.getElementById('security-detail-grid'),
        modalClose: document.getElementById('security-modal-close')
    };

    function formatDate(value) {
        if (!value) return '-';
        var d = new Date(value);
        if (isNaN(d.getTime())) return String(value);
        var pad = function (n) { return n < 10 ? '0' + n : String(n); };
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
    }

    function formatUserType(value) {
        if (value === 'archive') return messages.archiveUser;
        if (value === 'system') return messages.systemUser;
        return '-';
    }

    function formatBoolean(value) {
        if (value === true || value === 1 || value === '1') return messages.yes;
        if (value === false || value === 0 || value === '0') return messages.no;
        return value === null || value === undefined || value === '' ? '-' : String(value);
    }

    function formatCell(column, row, index) {
        if (column.key === 'index') return String(index);
        var value = row[column.key];
        if (column.key === 'user_type') return formatUserType(value);
        if (column.key === 'browser') {
            var version = row.browser_version ? ' ' + row.browser_version : '';
            return (value || '-') + version;
        }
        if (column.type === 'date') return formatDate(value);
        if (['is_vpn', 'is_proxy', 'is_tor', 'is_hosting'].indexOf(column.key) !== -1) return formatBoolean(value);
        if (value === null || value === undefined || value === '') return '-';
        return String(value);
    }

    function readFilters() {
        var filters = {};
        var map = {
            name: els.name.value,
            email: els.email.value,
            ip: els.ip.value,
            user_type: els.userType.value,
            country: els.country.value,
            browser: els.browser.value,
            date_from: els.dateFrom.value,
            date_to: els.dateTo.value
        };
        Object.keys(map).forEach(function (key) {
            var v = (map[key] || '').trim();
            if (v !== '') filters[key] = v;
        });
        return filters;
    }

    function applyFiltersToInputs(filters) {
        els.name.value = filters.name || '';
        els.email.value = filters.email || '';
        els.ip.value = filters.ip || '';
        els.userType.value = filters.user_type || '';
        els.country.value = filters.country || '';
        els.browser.value = filters.browser || '';
        els.dateFrom.value = filters.date_from || '';
        els.dateTo.value = filters.date_to || '';
    }

    function renderHeader() {
        var state = tabs[activeTab];
        var cols = columns[activeTab];
        var tr = document.createElement('tr');
        cols.forEach(function (col) {
            var th = document.createElement('th');
            if (col.sort) {
                th.className = 'sortable';
                th.appendChild(document.createTextNode(col.label));
                var indicator = document.createElement('span');
                indicator.className = 'sort-indicator';
                indicator.textContent = state.sortBy === col.sort ? (state.sortDir === 'asc' ? '▲' : '▼') : '⇅';
                th.appendChild(indicator);
                th.addEventListener('click', function () {
                    if (state.sortBy === col.sort) {
                        state.sortDir = state.sortDir === 'asc' ? 'desc' : 'asc';
                    } else {
                        state.sortBy = col.sort;
                        state.sortDir = 'desc';
                    }
                    state.page = 1;
                    loadActive();
                });
            } else {
                th.textContent = col.label;
            }
            tr.appendChild(th);
        });
        els.thead.innerHTML = '';
        els.thead.appendChild(tr);
    }

    function renderRows() {
        var state = tabs[activeTab];
        var cols = columns[activeTab];
        var rows = state.rows || [];
        els.tbody.innerHTML = '';

        if (!rows.length) {
            var emptyTr = document.createElement('tr');
            var emptyTd = document.createElement('td');
            emptyTd.colSpan = cols.length;
            emptyTd.style.textAlign = 'center';
            emptyTd.style.color = '#64748b';
            emptyTd.textContent = messages.noRecords;
            emptyTr.appendChild(emptyTd);
            els.tbody.appendChild(emptyTr);
        } else {
            rows.forEach(function (row, i) {
                var tr = document.createElement('tr');
                var index = ((state.meta.current_page || 1) - 1) * (state.meta.per_page || state.perPage) + i + 1;
                cols.forEach(function (col) {
                    var td = document.createElement('td');
                    if (col.key === 'email' || col.key === 'ip_address') td.dir = 'ltr';
                    if (col.key === 'user_type' && (row.user_type === 'archive' || row.user_type === 'system')) {
                        var badge = document.createElement('span');
                        badge.className = 'security-badge ' + row.user_type;
                        badge.textContent = formatUserType(row.user_type);
                        td.appendChild(badge);
                    } else {
                        td.textContent = formatCell(col, row, index);
                    }
                    tr.appendChild(td);
                });
                tr.addEventListener('click', function () { openDetails(row); });
                els.tbody.appendChild(tr);
            });
        }

        var meta = state.meta || {};
        els.info.textContent = meta.total
            ? messages.showing.replace(':from', meta.from || 0).replace(':to', meta.to || 0).replace(':total', meta.total)
            : messages.noRecords;
        els.pageLabel.textContent = messages.pageOf
            .replace(':current', meta.current_page || 1)
            .replace(':last', meta.last_page || 1);
        els.prev.disabled = !meta.current_page || meta.current_page <= 1 || loading;
        els.next.disabled = !meta.current_page || meta.current_page >= (meta.last_page || 1) || loading;
    }

    function loadActive() {
        if (loading) return;
        loading = true;
        var state = tabs[activeTab];
        els.error.hidden = true;
        els.prev.disabled = true;
        els.next.disabled = true;

        var params = new URLSearchParams();
        params.set('page', String(state.page || 1));
        params.set('per_page', String(state.perPage || 15));
        params.set('sort_by', state.sortBy);
        params.set('sort_dir', state.sortDir);
        Object.keys(state.filters || {}).forEach(function (key) {
            params.set(key, state.filters[key]);
        });

        fetch(state.api + '?' + params.toString(), {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (resp) {
            return resp.json().catch(function () { return {}; }).then(function (data) {
                return { ok: resp.ok, status: resp.status, data: data };
            });
        })
        .then(function (result) {
            loading = false;
            if (!result.ok) {
                var message = result.data && result.data.message
                    ? result.data.message
                    : messages.errorLoad.replace(':status', result.status);
                if (result.status === 429) message = messages.errorRateLimit;
                els.error.textContent = message;
                els.error.hidden = false;
                state.rows = [];
                state.meta = {};
                renderRows();
                return;
            }
            state.rows = result.data.data || [];
            state.meta = result.data.meta || {};
            renderHeader();
            renderRows();
        })
        .catch(function () {
            loading = false;
            els.error.textContent = messages.errorNetwork;
            els.error.hidden = false;
            renderRows();
        });
    }

    function loadStatistics() {
        fetch(routes.statistics, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (resp) { if (!resp.ok) throw new Error('stats'); return resp.json(); })
        .then(function (data) {
            var totals = data.totals || {};
            var byType = data.by_type || {};
            var archive = byType.archive || {};
            var system = byType.system || {};

            document.getElementById('stat-failed').textContent = totals.failed_login_attempts ?? 0;
            document.getElementById('stat-failed-archive').textContent = archive.failed_login_attempts ?? 0;
            document.getElementById('stat-failed-system').textContent = system.failed_login_attempts ?? 0;

            document.getElementById('stat-blocked').textContent = totals.blocked_accesses ?? 0;
            document.getElementById('stat-blocked-archive').textContent = archive.blocked_accesses ?? 0;
            document.getElementById('stat-blocked-system').textContent = system.blocked_accesses ?? 0;

            document.getElementById('stat-successful').textContent = totals.successful_logins ?? 0;
            document.getElementById('stat-successful-archive').textContent = archive.successful_logins ?? 0;
            document.getElementById('stat-successful-system').textContent = system.successful_logins ?? 0;

            document.getElementById('stat-disabled').textContent = totals.security_disabled_accounts ?? 0;
            document.getElementById('stat-disabled-archive').textContent = archive.security_disabled_accounts ?? 0;
            document.getElementById('stat-disabled-system').textContent = system.security_disabled_accounts ?? 0;
        })
        .catch(function () {
            document.getElementById('security-error').textContent = messages.errorStats;
            document.getElementById('security-error').hidden = false;
        });
    }

    function openDetails(row) {
        els.modalGrid.innerHTML = '';
        Object.keys(detailLabels).forEach(function (key) {
            if (!(key in row)) return;
            var value = row[key];
            if (key === 'user_type') value = formatUserType(value);
            if (key === 'blocked_until' || key === 'login_at' || key === 'created_at' || key === 'updated_at') {
                value = formatDate(value);
            }
            if (key === 'browser') value = (row.browser || '-') + (row.browser_version ? ' ' + row.browser_version : '');
            if (['is_vpn', 'is_proxy', 'is_tor', 'is_hosting'].indexOf(key) !== -1) value = formatBoolean(value);
            var dt = document.createElement('dt');
            dt.textContent = detailLabels[key];
            var dd = document.createElement('dd');
            dd.textContent = (value === null || value === undefined || value === '') ? '-' : String(value);
            els.modalGrid.appendChild(dt);
            els.modalGrid.appendChild(dd);
        });
        els.modal.hidden = false;
    }

    function closeDetails() {
        els.modal.hidden = true;
    }

    document.querySelectorAll('.security-tab-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var newTab = btn.getAttribute('data-tab');
            if (newTab === activeTab) return;

            var current = tabs[activeTab];
            current.filters = readFilters();
            current.perPage = parseInt(els.perPage.value, 10) || current.perPage;

            document.querySelectorAll('.security-tab-btn').forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');

            activeTab = newTab;
            applyFiltersToInputs(tabs[activeTab].filters);
            els.perPage.value = String(tabs[activeTab].perPage || 15);
            renderHeader();
            loadActive();
        });
    });

    els.apply.addEventListener('click', function () {
        var state = tabs[activeTab];
        state.filters = readFilters();
        state.perPage = parseInt(els.perPage.value, 10) || 15;
        state.page = 1;
        loadActive();
    });

    els.reset.addEventListener('click', function () {
        var state = tabs[activeTab];
        state.filters = {};
        state.perPage = 15;
        state.page = 1;
        state.sortBy = activeTab === 'successful' ? 'login_at' : 'created_at';
        state.sortDir = 'desc';
        applyFiltersToInputs({});
        els.perPage.value = '15';
        loadActive();
    });

    els.perPage.addEventListener('change', function () {
        var state = tabs[activeTab];
        state.filters = readFilters();
        state.perPage = parseInt(els.perPage.value, 10) || 15;
        state.page = 1;
        loadActive();
    });

    els.prev.addEventListener('click', function () {
        var state = tabs[activeTab];
        if (state.page > 1) {
            state.page -= 1;
            loadActive();
        }
    });

    els.next.addEventListener('click', function () {
        var state = tabs[activeTab];
        var last = (state.meta && state.meta.last_page) || 1;
        if (state.page < last) {
            state.page += 1;
            loadActive();
        }
    });

    els.modalClose.addEventListener('click', closeDetails);
    els.modal.addEventListener('click', function (e) {
        if (e.target === els.modal) closeDetails();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !els.modal.hidden) closeDetails();
    });

    renderHeader();
    loadStatistics();
    loadActive();
})();
</script>
@endpush
