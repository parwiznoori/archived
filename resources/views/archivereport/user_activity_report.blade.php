@extends('layouts.app')

@section('title', 'گزارش فعالیت کاربران')

@push('styles')
    <link href="{{ asset('css/archive-activity-report.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugins/persiandatepicker/css/persianDatepicker-default.css') }}" rel="stylesheet">
@endpush

@section('content')
@php
    $pLabels = ['today'=>'امروز','week'=>'این هفته','month'=>'این ماه','year'=>'امسال','custom'=>'دوره سفارشی'];
@endphp

<div class="rpt-wrap archive-report">

    {{-- ══ Top bar ══ --}}
    <div class="rpt-title">
        <h1>گزارش فعالیت کاربران</h1>
        <span class="period-tag">{{ $pLabels[$dateFilter] ?? $dateFilter }}</span>
    </div>

    {{-- ══ Filters ══ --}}
    <form method="GET" action="{{ route('archiveuser_activity_report') }}" class="tabler-card filter-card" id="filterForm">
        <div class="fg">
            <label for="dateFilterSel">تاریخ</label>
            <select name="date_filter" id="dateFilterSel" onchange="toggleCustomDates(this.value)">
                <option value="today"  {{ $dateFilter=='today'  ?'selected':'' }}>امروز</option>
                <option value="week"   {{ $dateFilter=='week'   ?'selected':'' }}>این هفته</option>
                <option value="month"  {{ $dateFilter=='month'  ?'selected':'' }}>این ماه</option>
                <option value="year"   {{ $dateFilter=='year'   ?'selected':'' }}>امسال</option>
                <option value="custom" {{ $dateFilter=='custom' ?'selected':'' }}>سفارشی</option>
            </select>
        </div>

        <div class="fg" id="startDateWrap" style="{{ $dateFilter=='custom' ? '' : 'display:none' }}">
            <label for="start_date_shamsi">از تاریخ (شمسی)</label>
            <div class="activity-report-date">
                <input type="text" id="start_date_shamsi" placeholder="مثال: 1403/07/01" autocomplete="off"
                    value="{{ $startDate ? app(\App\Http\Controllers\Archive\ArchiveUserActivityReportController::class)->toShamsiPublic($startDate, false) : '' }}">
                <i class="fa fa-calendar" aria-hidden="true"></i>
            </div>
            <input type="hidden" name="start_date" id="start_date_gregorian" value="{{ $startDate }}">
        </div>

        <div class="fg" id="endDateWrap" style="{{ $dateFilter=='custom' ? '' : 'display:none' }}">
            <label for="end_date_shamsi">تا تاریخ (شمسی)</label>
            <div class="activity-report-date">
                <input type="text" id="end_date_shamsi" placeholder="مثال: 1403/07/30" autocomplete="off"
                    value="{{ $endDate ? app(\App\Http\Controllers\Archive\ArchiveUserActivityReportController::class)->toShamsiPublic($endDate, false) : '' }}">
                <i class="fa fa-calendar" aria-hidden="true"></i>
            </div>
            <input type="hidden" name="end_date" id="end_date_gregorian" value="{{ $endDate }}">
        </div>

        <div class="fg">
            <label for="userTypeSel">نوعیت کاربر</label>
            <select name="user_type" id="userTypeSel" onchange="this.form.requestSubmit()">
                <option value="all" {{ ($userType??'all')=='all' ? 'selected' : '' }}>— همه —</option>
                <option value="de"  {{ ($userType??'')=='de'    ? 'selected' : '' }}>درج‌کننده</option>
                <option value="qc"  {{ ($userType??'')=='qc'    ? 'selected' : '' }}>کنترول‌کننده</option>
            </select>
        </div>

        <div class="fg">
            <label for="report-user">کاربر</label>
            <select name="user_id" id="report-user">
                <option value="">— همه کاربران —</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" {{ $userId==$u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn-filter btn-blue"><i class="fa fa-search" aria-hidden="true"></i> جستجو</button>
            <a href="{{ route('archiveuser_activity_report') }}" class="btn-filter btn-gray">پاک‌کردن فیلترها</a>
            <button type="button" class="btn-filter btn-green" id="exportExcelBtn"><i class="fa fa-file-excel-o" aria-hidden="true"></i> خروجی اکسل</button>
        </div>
    </form>

    {{-- ══ Stat cards ══ --}}
    <div class="stats-row">
        <div class="tabler-card stat-card blue">
            <div class="stat-icon"><i class="fa fa-book" aria-hidden="true"></i></div>
            <div class="stat-info">
                <div class="val">{{ number_format($deUserReport['total_books']) }}</div>
                <div class="lbl">کتاب‌های درج‌شده</div>
            </div>
        </div>
        <div class="tabler-card stat-card green">
            <div class="stat-icon"><i class="fa fa-graduation-cap" aria-hidden="true"></i></div>
            <div class="stat-info">
                <div class="val">{{ number_format($deUserReport['total_students']) }}</div>
                <div class="lbl">محصلان درج‌شده</div>
            </div>
        </div>
        <div class="tabler-card stat-card orange">
            <div class="stat-icon"><i class="fa fa-check-square-o" aria-hidden="true"></i></div>
            <div class="stat-info">
                <div class="val">{{ number_format($qcUserReport['total_books']) }}</div>
                <div class="lbl">کتاب‌های کنترول‌شده</div>
            </div>
        </div>
        <div class="tabler-card stat-card purple">
            <div class="stat-icon"><i class="fa fa-users" aria-hidden="true"></i></div>
            <div class="stat-info">
                <div class="val">{{ number_format($qcUserReport['total_students']) }}</div>
                <div class="lbl">محصلان کنترول‌شده</div>
            </div>
        </div>
    </div>

    {{-- ══ Panels ══ --}}
    <div class="panels-row">

        {{-- DE Panel --}}
        <section class="tabler-card">
            <div class="tabler-card-header report-panel-header">
                <h2 id="activity-entry-title">درج‌کنندگان</h2>
                <span class="report-count">{{ $deUserReport['total_users'] }} کاربر</span>
            </div>
            <div class="tabler-card-body user-list" tabindex="0" role="region" aria-labelledby="activity-entry-title">
                @if(count($deUserReport['users']) > 0)
                <table class="user-table">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">نام کاربر</th>
                            <th scope="col">ایمیل</th>
                            <th scope="col">تعداد کتاب</th>
                            <th scope="col">تعداد محصل</th>
                            <th scope="col">تکمیل</th>
                            <th scope="col">صرف نظر</th>
                            <th scope="col">ناتکمیل</th>
                            <th scope="col">معمولی</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($deUserReport['users'] as $index => $user)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td style="text-align:right; padding-right:14px;">{{ $user['user_name'] }}</td>
                            <td><bdi>{{ $user['user_email'] }}</bdi></td>
                            <td>{{ number_format($user['total_books']) }}</td>
                            <td>{{ number_format($user['total_students']) }}</td>
                            <td style="color:#10b981; font-weight:700;">{{ number_format($user['books_complete'] ?? 0) }}</td>
                            <td style="color:#3b82f6; font-weight:700;">{{ number_format($user['books_skip'] ?? 0) }}</td>
                            <td style="color:#f59e0b; font-weight:700;">{{ number_format($user['books_incomplete'] ?? 0) }}</td>
                            <td style="color:#6b7280; font-weight:700;">{{ number_format($user['books_normal'] ?? 0) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @else
                <p class="empty-state">در این دوره فعالیتی ثبت نشده است</p>
                @endif
            </div>
        </section>

        {{-- QC Panel --}}
        <section class="tabler-card">
            <div class="tabler-card-header report-panel-header">
                <h2 id="activity-review-title">کنترول‌کنندگان</h2>
                <span class="report-count">{{ $qcUserReport['total_users'] }} کاربر</span>
            </div>
            <div class="tabler-card-body user-list" tabindex="0" role="region" aria-labelledby="activity-review-title">
                @if(count($qcUserReport['users']) > 0)
                <table class="user-table">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">نام کاربر</th>
                            <th scope="col">کتاب‌های معرفی‌شده (کل)</th>
                            <th scope="col">کتاب‌های کنترول‌شده در دوره</th>
                            <th scope="col">محصلین کنترول‌شده در دوره</th>
                            <th scope="col">محصلین رد شده</th>
                            <th scope="col">محصلین تایید شده</th>
                            <th scope="col">رد شده</th>
                            <th scope="col">تایید شده</th>
                            <th scope="col">کار نشده</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($qcUserReport['users'] as $index => $user)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td style="text-align:right; padding-right:14px;">{{ $user['user_name'] }}</td>
                            <td>{{ number_format($user['total_books_assigned']) }}</td>
                            <td>{{ number_format($user['total_books_controlled']) }}</td>
                            <td>{{ number_format($user['total_students_controlled']) }}</td>
                            <td style="color:#ef4444; font-weight:700;">{{ number_format($user['students_rejected'] ?? 0) }}</td>
                            <td style="color:#10b981; font-weight:700;">{{ number_format($user['students_approved'] ?? 0) }}</td>
                            <td style="color:#ef4444; font-weight:700;">{{ number_format($user['books_rejected'] ?? 0) }}</td>
                            <td style="color:#10b981; font-weight:700;">{{ number_format($user['books_approved'] ?? 0) }}</td>
                            <td style="color:#6b7280; font-weight:700;">{{ number_format($user['books_not_checked'] ?? 0) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @else
                <p class="empty-state">در این دوره فعالیتی ثبت نشده است</p>
                @endif
            </div>
        </section>

    </div>{{-- /.panels-row --}}
</div>{{-- /.rpt-wrap --}}
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/persiandatepicker/js/persianDatepicker.min.js') }}"></script>
<script>
// داده JSON برای Excel
const REPORT_DATA = {
    de: {
        users: @json($deUserReport['users']),
        total_books: {{ $deUserReport['total_books'] }},
        total_students: {{ $deUserReport['total_students'] }}
    },
    qc: {
        users: @json($qcUserReport['users']),
        total_books: {{ $qcUserReport['total_books'] }},
        total_students: {{ $qcUserReport['total_students'] }}
    },
    period: "{{ $pLabels[$dateFilter] ?? $dateFilter }}",
    date: "{{ now()->format('Y-m-d') }}",
    start_date: "{{ $startDate }}",
    end_date: "{{ $endDate }}"
};
</script>

{{-- کتابخانه Excel --}}
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

<script>
/* ─── فیلتر تاریخ سفارشی ─── */
function toggleCustomDates(val) {
    document.getElementById('startDateWrap').style.display = val === 'custom' ? '' : 'none';
    document.getElementById('endDateWrap').style.display   = val === 'custom' ? '' : 'none';
}

/* ─── تبدیل شمسی → میلادی ─── */
function shamsiToGregorian(jy, jm, jd) {
    jy = parseInt(jy); jm = parseInt(jm); jd = parseInt(jd);
    var jy2 = jy - 979;
    var j_day_no = 365 * jy2 + Math.floor(jy2 / 33) * 8 + Math.floor((jy2 % 33 + 3) / 4);
    var jmd = [31,31,31,31,31,31,30,30,30,30,30,29];
    for (var i = 0; i < jm - 1; i++) j_day_no += jmd[i];
    j_day_no += jd - 1;
    var g = j_day_no + 79;
    var gy = 1600 + 400 * Math.floor(g / 146097); g %= 146097;
    var leap = true;
    if (g >= 36525) { g--; gy += 100 * Math.floor(g / 36524); g %= 36524; if (g >= 365) g++; else leap = false; }
    gy += 4 * Math.floor(g / 1461); g %= 1461;
    if (g >= 366) { leap = false; g--; gy += Math.floor(g / 365); g %= 365; }
    var gmd = [31, leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    var gm = 0;
    for (gm = 0; gm < 12; gm++) { if (g < gmd[gm]) break; g -= gmd[gm]; }
    return gy + '-' + String(gm + 1).padStart(2,'0') + '-' + String(g + 1).padStart(2,'0');
}

function parseShamsiInput(val) {
    if (!val) return '';
    val = val.replace(/[۰-۹]/g, function(d){ return d.charCodeAt(0) - 1776; })
             .replace(/[٠-٩]/g, function(d){ return d.charCodeAt(0) - 1632; })
             .trim();
    var parts = val.split(/[\/\-\.]/);
    if (parts.length === 3 && parts[0].length === 4) return shamsiToGregorian(parts[0], parts[1], parts[2]);
    return '';
}

(() => {
    function julianDay(year, month, day) {
        const [gy, gm, gd] = shamsiToGregorian(year, month, day).split('-').map(Number);
        return Date.UTC(gy, gm - 1, gd) / 86400000 + 2440587.5;
    }

    const dateFields = ['start', 'end'];
    dateFields.forEach(field => {
        const input = document.getElementById(field + '_date_shamsi');
        const submittedDate = document.getElementById(field + '_date_gregorian');
        const syncDate = () => { submittedDate.value = parseShamsiInput(input.value); };

        input.addEventListener('blur', syncDate);
        document.getElementById('filterForm').addEventListener('submit', syncDate);

        if (!window.jQuery?.fn.persianDatepicker) return;

        const picker = $(input);
        picker.persianDatepicker({
            months: @json(array_values(__('archive_dashboard.months'))),
            formatDate: 'YYYY/MM/DD',
            isRTL: true,
            persianNumbers: true,
            cellWidth: 30,
            cellHeight: 29,
            onSelect: syncDate,
            onShow(calendar) {
                requestAnimationFrame(() => {
                    const maxLeft = document.documentElement.clientWidth - calendar.outerWidth() - 8;
                    calendar.css('left', Math.max(8, Math.min(input.getBoundingClientRect().left, maxLeft)) + window.scrollX);
                });
            }
        });
        // Use the report's date conversion for the calendar's weekday and leap-day placement.
        const calendar = picker.persianDatepicker(true);
        const monthLength = calendar.jDateFunctions.getLastDayOfPersianMonth.bind(calendar.jDateFunctions);
        calendar.jDateFunctions.getJulianDayFromPersian = date => julianDay(date.year, date.month, date.date);
        calendar.jDateFunctions.getLastDayOfPersianMonth = date => date.month === 12
            ? julianDay(date.year + 1, 1, 1) - julianDay(date.year, 12, 1)
            : monthLength(date);
        calendar.render();
        picker.on('keydown', event => {
            if (event.key === 'Escape') calendar.hide();
        });
    });
})();

/* ─── اکسل (فقط خلاصه بدون جزئیات کتاب‌ها) ─── */
document.getElementById('exportExcelBtn').addEventListener('click', function () {
    const wb = XLSX.utils.book_new();
    
    // تنظیم عنوان گزارش
    var title = 'گزارش فعالیت کاربران';
    var periodText = '';
    if (REPORT_DATA.period === 'دوره سفارشی' && REPORT_DATA.start_date && REPORT_DATA.end_date) {
        periodText = ` (از ${REPORT_DATA.start_date} تا ${REPORT_DATA.end_date})`;
    } else {
        periodText = ` (${REPORT_DATA.period})`;
    }
    
    // ==================== شیت ۱: درج‌کنندگان ====================
    const deRows = [];
    
    // عنوان
    deRows.push(['گزارش فعالیت کاربران - درج‌کنندگان']);
    deRows.push(['تاریخ تهیه:', REPORT_DATA.date]);
    deRows.push([' تاریخ:', REPORT_DATA.period + periodText]);
    deRows.push([]);
    
    // هدر جدول
    deRows.push(['ردیف', 'نام کاربر', 'ایمیل', 'تعداد کتاب درج شده', 'تعداد محصل درج شده', 'تکمیل', 'صرف نظر', 'ناتکمیل', 'معمولی']);

    // داده‌ها
    REPORT_DATA.de.users.forEach(function(user, index) {
        deRows.push([
            index + 1,
            user.user_name,
            user.user_email,
            user.total_books,
            user.total_students,
            user.books_complete || 0,
            user.books_skip || 0,
            user.books_incomplete || 0,
            user.books_normal || 0
        ]);
    });

    // جمع کل
    deRows.push([]);
    deRows.push(['جمع کل', '', '', REPORT_DATA.de.total_books, REPORT_DATA.de.total_students]);

    const wsDE = XLSX.utils.aoa_to_sheet(deRows);
    wsDE['!cols'] = [{wch:8}, {wch:25}, {wch:30}, {wch:18}, {wch:18}, {wch:12}, {wch:12}, {wch:12}, {wch:12}];
    XLSX.utils.book_append_sheet(wb, wsDE, 'درج کنندگان');
    
    // ==================== شیت ۲: کنترول‌کنندگان ====================
    const qcRows = [];
    
    // عنوان
    qcRows.push(['گزارش فعالیت کاربران - کنترول‌کنندگان']);
    qcRows.push(['تاریخ تهیه:', REPORT_DATA.date]);
    qcRows.push(['تاریخ :', REPORT_DATA.period + periodText]);
    qcRows.push([]);
    
    // هدر جدول
    qcRows.push(['ردیف', 'نام کاربر', 'کتاب‌های معرفی‌شده (کل)', 'کتاب‌های کنترول‌شده در دوره', 'محصلین کنترول‌شده در دوره', 'محصلین رد شده', 'محصلین تایید شده', 'رد شده', 'تایید شده', 'کار نشده']);

    // داده‌ها
    REPORT_DATA.qc.users.forEach(function(user, index) {
        qcRows.push([
            index + 1,
            user.user_name,
            user.total_books_assigned,
            user.total_books_controlled,
            user.total_students_controlled,
            user.students_rejected || 0,
            user.students_approved || 0,
            user.books_rejected || 0,
            user.books_approved || 0,
            user.books_not_checked || 0
        ]);
    });
    
    // جمع کل
    const qsRejected = REPORT_DATA.qc.users.reduce(function (s, u) { return s + (u.students_rejected || 0); }, 0);
    const qsApproved = REPORT_DATA.qc.users.reduce(function (s, u) { return s + (u.students_approved || 0); }, 0);
    qcRows.push([]);
    qcRows.push(['جمع کل', '', REPORT_DATA.qc.total_books_assigned, REPORT_DATA.qc.total_books, REPORT_DATA.qc.total_students, qsRejected, qsApproved]);
    
    const wsQC = XLSX.utils.aoa_to_sheet(qcRows);
    wsQC['!cols'] = [{wch:8}, {wch:25}, {wch:18}, {wch:18}, {wch:18}, {wch:14}, {wch:14}, {wch:12}, {wch:12}, {wch:12}];
    XLSX.utils.book_append_sheet(wb, wsQC, 'کنترول کنندگان');
    
    // ذخیره فایل
    XLSX.writeFile(wb, `گزارش_فعالیت_کاربران_${REPORT_DATA.date}.xlsx`);
});
</script>
@endpush
