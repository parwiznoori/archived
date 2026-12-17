@php
    $canManageDisabledAccounts = auth()->user() && auth()->user()->hasAnyRole(['super-admin', 'system-developer']);
@endphp

@if ($canManageDisabledAccounts && isset($securityDisabledUsers))
    <div class="portlet light bordered" style="margin-top: 20px;">
        <div class="portlet-title">
            <div class="caption">
                <i class="icon-shield"></i>
                <span class="caption-subject bold uppercase">
                    {{ trans('general.security_disabled_accounts_title') }} ({{ $securityUserType === 'archive' ? trans('general.security_archive_users') : trans('general.security_system_users') }})
                </span>
            </div>
            <div class="actions">
                <span class="badge bg-danger">{{ $securityDisabledUsers->total() }}</span>
            </div>
        </div>
        <div class="portlet-body">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <form id="security-bulk-enable-form" method="POST" action="{{ route('security.accounts.enable-bulk') }}">
                @csrf
                <input type="hidden" name="user_type" value="{{ $securityUserType }}">
            </form>

            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th style="width: 36px;">
                                <input type="checkbox" id="security-select-all" aria-label="{{ trans('general.security_enable') }}">
                            </th>
                            <th>{{ trans('general.security_col_id') }}</th>
                            <th>{{ trans('general.security_col_name') }}</th>
                            <th>{{ trans('general.security_col_email') }}</th>
                            <th>{{ trans('general.security_col_type') }}</th>
                            <th>{{ trans('general.security_col_reason') }}</th>
                            <th>{{ trans('general.security_col_disabled_at') }}</th>
                            <th>{{ trans('general.security_col_status') }}</th>
                            <th style="width: 120px;">{{ trans('general.security_col_action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($securityDisabledUsers as $disabledUser)
                            <tr>
                                <td>
                                    <input type="checkbox" name="ids[]" value="{{ $disabledUser->id }}"
                                           form="security-bulk-enable-form" class="security-row-checkbox"
                                           aria-label="{{ trans('general.security_col_id') }} {{ $disabledUser->id }}">
                                </td>
                                <td>{{ $disabledUser->id }}</td>
                                <td>{{ $disabledUser->name }}</td>
                                <td dir="ltr">{{ $disabledUser->email }}</td>
                                <td>
                                    <span class="badge {{ (int) $disabledUser->type === 2 ? 'bg-info' : 'bg-primary' }}">
                                        {{ (int) $disabledUser->type === 2 ? trans('general.security_archive_user') : trans('general.security_system_user') }}
                                    </span>
                                </td>
                                <td>{{ $disabledUser->security_disabled_reason ?: '-' }}</td>
                                <td>{{ $disabledUser->security_disabled_at ? $disabledUser->security_disabled_at->format('Y-m-d H:i:s') : '-' }}</td>
                                <td>
                                    <span class="badge bg-danger">{{ trans('general.security_status_disabled') }}</span>
                                    @if ((int) $disabledUser->lockout_level > 0)
                                        <span class="badge bg-warning text-dark">{{ trans('general.security_level') }} {{ (int) $disabledUser->lockout_level }}</span>
                                    @endif
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('security.accounts.enable', $disabledUser->id) }}" style="display:inline;">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-success"
                                                onclick="return confirm(@json(trans('general.security_confirm_enable_account')));">
                                            {{ trans('general.security_enable') }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted">{{ trans('general.security_no_disabled_accounts') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($securityDisabledUsers->hasPages())
                <div style="margin-bottom: 10px;">
                    {{ $securityDisabledUsers->links() }}
                </div>
            @endif

            @if ($securityDisabledUsers->count() > 0)
                <button type="submit" form="security-bulk-enable-form" class="btn btn-success"
                        onclick="return confirm(@json(trans('general.security_confirm_enable_selected')));">
                    {{ trans('general.security_bulk_enable') }}
                </button>
            @endif
        </div>
    </div>
@endif

@push('scripts')
<script>
    (function () {
        var selectAll = document.getElementById('security-select-all');
        if (!selectAll) return;
        selectAll.addEventListener('change', function () {
            document.querySelectorAll('.security-row-checkbox').forEach(function (cb) {
                cb.checked = selectAll.checked;
            });
        });
    })();
</script>
@endpush
