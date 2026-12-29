@extends('layouts.app')

@push('styles')
    <link href="{{ asset('css/archive-book-report.css') }}" rel="stylesheet">
@endpush

@section('content')
    @php
        $years = $archiveYears->mapWithKeys(fn ($year) => [$year => $year]);
        $summary = [
            ['مجموع کتاب‌ها', 'total_books', 'fa-book'],
            ['تکمیل‌شده', 'complete', 'fa-check-circle-o'],
            ['باقی‌مانده', 'remaining', 'fa-hourglass-half'],
        ];
        $fromYear = request('year_from');
        $toYear = request('year_to');
    @endphp

    <div class="archive-report-dashboard archive-report-builder book-report" dir="rtl">
        <header class="card archive-report-hero book-report-screen">
            <div>
                <h1>آمار و احصائیه کتاب‌های آرشیف</h1>
                <p>وضعیت کتاب‌های ثبت‌شده به تفکیک پوهنتون، پوهنځی و دیپارتمنت</p>
            </div>
            <nav class="archive-report-links" aria-label="{{ __('archive_dashboard.more_reports') }}">
                @can('archive_report')
                    <a href="{{ route('archive_report') }}">
                        <i class="fa fa-arrow-right" aria-hidden="true"></i>{{ __('archive_dashboard.title') }}
                    </a>
                @endcan
            </nav>
        </header>

        <form class="card archive-report-section book-report-screen" id="book-report-filters"
            method="GET" action="{{ route('archivebook_report') }}">
            <fieldset class="archive-report-fieldset">
                <legend>{{ __('archive_dashboard.report_filters') }}</legend>
                <div class="archive-report-fields book-report-fields">
                    <x-archive-report-select name="year_from" :label="__('archive_dashboard.start_year')"
                        :options="$years" :selected="$fromYear" />
                    <x-archive-report-select name="year_to" :label="__('archive_dashboard.end_year')"
                        :options="$years" :selected="$toYear" />
                    <x-archive-report-select name="province_id" :label="__('general.province')"
                        :options="$provinces" :selected="request('province_id')" placeholder="همه ولایت‌ها" />
                    <x-archive-report-select name="university_id" :label="__('general.university')"
                        :options="$universitiesList" :selected="request('university_id')" placeholder="همه پوهنتون‌ها" />
                    <x-archive-report-select name="faculty_id" :label="__('general.faculty')"
                        :options="$faculties" :selected="request('faculty_id')" placeholder="همه پوهنځی‌ها" />
                    <x-archive-report-select name="department_id" :label="__('general.department')"
                        :options="$departments" :selected="request('department_id')" placeholder="همه دیپارتمنت‌ها" />
                    <x-archive-report-select name="grade_id" label="مقطع تحصیلی"
                        :options="$grades" :selected="request('grade_id')" placeholder="همه مقاطع" />
                    <x-archive-report-select name="status" :label="__('general.status')"
                        :options="['registered' => 'حالت معمولی', 'complete' => 'تکمیل‌شده']"
                        :selected="request('status')" placeholder="همه وضعیت‌ها" />
                </div>
            </fieldset>
            <div class="archive-report-form-actions">
                <a class="btn btn-default" href="{{ route('archivebook_report') }}">پاک‌کردن فیلترها</a>
                <button class="btn btn-primary" type="submit">
                    <i class="fa fa-filter" aria-hidden="true"></i>{{ __('archive_dashboard.apply') }}
                </button>
            </div>
        </form>

        <div class="archive-report-overview book-report-screen">
            @foreach ($summary as [$label, $key, $icon])
                <article class="card archive-report-stat">
                    <span class="archive-report-icon" aria-hidden="true"><i class="fa {{ $icon }}"></i></span>
                    <div>
                        <h2>{{ $label }}</h2>
                        <strong><bdi dir="ltr">{{ number_format($cardTotals[$key]) }}</bdi></strong>
                    </div>
                </article>
            @endforeach
        </div>

        <section class="card archive-report-section book-report-results" aria-labelledby="book-report-title">
            <div class="archive-report-chart-heading book-report-screen">
                <h2 id="book-report-title">جدول وضعیت کتاب‌ها</h2>
                <div class="book-report-exports" role="group" aria-label="چاپ و دریافت گزارش">
                    <button class="btn btn-default" type="button" id="printBookReport">
                        <i class="fa fa-print" aria-hidden="true"></i> چاپ
                    </button>
                    <button class="btn btn-default" type="button" id="exportExcelBtn">
                        <i class="fa fa-file-excel-o" aria-hidden="true"></i> دریافت Excel
                    </button>
                    <button class="btn btn-default" type="button" id="exportPdfBtn">
                        <i class="fa fa-file-pdf-o" aria-hidden="true"></i> دریافت PDF
                    </button>
                </div>
                <p id="book-report-export-status" class="sr-only" role="status"></p>
            </div>

            <div id="pdfContent" dir="rtl">
                <div class="book-report-letterhead">
                    <img src="{{ asset('img/emarat-logo.jpg') }}" width="64" height="64" alt="نشان امارت">
                    <div>
                        <strong>وزارت تحصیلات عالی</strong>
                        <div>آرشیف محصلان دولتی</div>
                        <h2>آمار و احصائیه کتاب‌های آرشیف</h2>
                    </div>
                    <img src="{{ asset('img/wezarat-logo.jpg') }}" width="64" height="64" alt="نشان وزارت تحصیلات عالی">
                </div>

                <p class="book-report-period">
                    @if ($fromYear || $toYear)
                        از <bdi>{{ $fromYear ?: 'ابتدا' }}</bdi> تا <bdi>{{ $toYear ?: 'اکنون' }}</bdi>
                    @else
                        همه سال‌های آرشیف
                    @endif
                </p>
                <div class="book-report-table-wrap" role="region" aria-label="جدول وضعیت کتاب‌ها" tabindex="0">
                    <table class="book-report-table">
                        <thead>
                            <tr>
                                <th scope="col">شماره</th>
                                <th scope="col">اسم نهاد</th>
                                <th scope="col">ولایت</th>
                                <th scope="col">مقطع تحصیلی</th>
                                <th scope="col">پوهنځی</th>
                                <th scope="col">دیپارتمنت</th>
                                <th scope="col">ثبت‌شده</th>
                                <th scope="col">تکمیل‌شده</th>
                                <th scope="col">باقی‌مانده</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($reportRows as $row)
                                <tr>
                                    <td><bdi dir="ltr">{{ $loop->iteration }}</bdi></td>
                                    <th scope="row"><bdi>{{ $row['university_name'] }}</bdi></th>
                                    <td><bdi>{{ $row['province'] }}</bdi></td>
                                    <td><bdi>{{ $row['grade'] }}</bdi></td>
                                    <td><bdi>{{ $row['faculty'] }}</bdi></td>
                                    <td><bdi>{{ $row['department'] }}</bdi></td>
                                    <td data-t="n" data-v="{{ $row['total_books'] }}"><bdi dir="ltr">{{ number_format($row['total_books']) }}</bdi></td>
                                    <td data-t="n" data-v="{{ $row['complete'] }}"><bdi dir="ltr">{{ number_format($row['complete']) }}</bdi></td>
                                    <td data-t="n" data-v="{{ $row['remaining'] }}"><bdi dir="ltr">{{ number_format($row['remaining']) }}</bdi></td>
                                </tr>
                            @empty
                                <tr><td class="book-report-empty" colspan="9">برای این فیلترها کتابی یافت نشد.</td></tr>
                            @endforelse
                        </tbody>
                        @if ($reportRows->isNotEmpty())
                            <tfoot>
                                <tr>
                                    <th scope="row" colspan="6">جمع ردیف‌ها</th>
                                    @foreach (['total_books', 'complete', 'remaining'] as $key)
                                        <td data-t="n" data-v="{{ $totals[$key] }}"><bdi dir="ltr">{{ number_format($totals[$key]) }}</bdi></td>
                                    @endforeach
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
                <div class="book-report-confirmation">قرار شرح فوق جدول هذا صحت است<br>با احترام</div>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        (() => {
            const form = document.getElementById('book-report-filters');
            const university = form.elements.university_id;
            const faculty = form.elements.faculty_id;
            const department = form.elements.department_id;
            const facultyUniversities = @json($facultiesWithUniversity);
            const departmentFaculties = @json($departmentsWithFaculty);
            const facultyOptions = Array.from(faculty.options);
            const departmentOptions = Array.from(department.options);

            function filterOptions(select, options, matches) {
                const previousValue = select.value;
                select.replaceChildren(...options.filter(option => !option.value || matches(option.value)));
                select.value = Array.from(select.options).some(option => option.value === previousValue) ? previousValue : '';
            }

            function syncInstitutionFilters() {
                filterOptions(faculty, facultyOptions, id => !university.value || String(facultyUniversities[id]) === university.value);
                filterOptions(department, departmentOptions, id => {
                    const facultyId = departmentFaculties[id];
                    return (!faculty.value || String(facultyId) === faculty.value)
                        && (!university.value || String(facultyUniversities[facultyId]) === university.value);
                });
            }

            function normalizeSearch(text) {
                return text.trim().toLowerCase()
                    .replace(/ك/g, 'ک').replace(/ي/g, 'ی')
                    .replace(/[۰-۹]/g, digit => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(digit)))
                    .replace(/[٠-٩]/g, digit => String('٠١٢٣٤٥٦٧٨٩'.indexOf(digit)));
            }

            syncInstitutionFilters();

            if (window.jQuery?.fn.select2) {
                $(form).find('select').each(function () {
                    const searchText = @json(__('general.search')) + ' ' + this.labels[0].textContent.trim();
                    $(this).select2({
                        dir: 'rtl',
                        language: 'fa',
                        width: '100%',
                        minimumResultsForSearch: 0,
                        placeholder: this.options[0].text,
                        allowClear: true,
                        matcher(params, option) {
                            return normalizeSearch(option.text).includes(normalizeSearch(params.term || '')) ? option : null;
                        }
                    }).on('select2:open', () => {
                        $('.select2-container--open .select2-search__field').attr({
                            'aria-label': searchText,
                            placeholder: searchText
                        });
                    });
                });

                $(university).add(faculty).on('change', () => {
                    syncInstitutionFilters();
                    $(faculty).add(department).trigger('change.select2');
                });
            } else {
                university.addEventListener('change', syncInstitutionFilters);
                faculty.addEventListener('change', syncInstitutionFilters);
            }

            const content = document.getElementById('pdfContent');
            const table = content.querySelector('table');
            const status = document.getElementById('book-report-export-status');
            const filename = () => 'rapor_ketabha_' + new Date().toISOString().slice(0, 10);

            document.getElementById('printBookReport').addEventListener('click', () => window.print());
            document.getElementById('exportExcelBtn').addEventListener('click', () => {
                if (!window.XLSX) {
                    status.textContent = 'دریافت فایل Excel ممکن نشد.';
                    status.classList.remove('sr-only');
                    return;
                }

                const workbook = XLSX.utils.book_new();
                const sheet = XLSX.utils.table_to_sheet(table, { raw: true });
                table.querySelectorAll('[data-v]').forEach(cell => {
                    const column = Array.from(cell.parentElement.cells).slice(0, cell.cellIndex)
                        .reduce((index, precedingCell) => index + precedingCell.colSpan, 0);
                    const address = XLSX.utils.encode_cell({ r: cell.parentElement.rowIndex, c: column });
                    sheet[address] = { t: 'n', v: Number(cell.dataset.v) };
                });
                sheet['!cols'] = [8, 25, 15, 15, 18, 20, 12, 12, 12].map(wch => ({ wch }));
                XLSX.utils.book_append_sheet(workbook, sheet, 'راپور کتاب‌ها');
                XLSX.writeFile(workbook, filename() + '.xlsx');
            });

            document.getElementById('exportPdfBtn').addEventListener('click', async event => {
                const button = event.currentTarget;
                button.disabled = true;
                status.classList.add('sr-only');
                status.textContent = 'فایل PDF در حال آماده‌شدن است.';
                try {
                    await html2pdf().set({
                        margin: 0.5,
                        filename: filename() + '.pdf',
                        image: { type: 'jpeg', quality: 0.98 },
                        html2canvas: { scale: 2 },
                        jsPDF: { unit: 'in', format: 'a4', orientation: 'landscape' }
                    }).from(content).toContainer().get('container', container => {
                        container.querySelector('#pdfContent').classList.add('book-report-export');
                    }).save();
                    status.textContent = 'فایل PDF آماده شد.';
                } catch {
                    status.textContent = 'دریافت فایل PDF ممکن نشد.';
                    status.classList.remove('sr-only');
                } finally {
                    button.disabled = false;
                }
            });
        })();
    </script>
@endpush
