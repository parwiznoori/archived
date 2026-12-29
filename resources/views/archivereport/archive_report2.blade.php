@extends('layouts.app')

@section('content')
    @php
        $studentReport = old('report_basis') === 'student';
        $statusChoices = __('archive_dashboard.record_statuses');
        $reviewChoices = __('archive_dashboard.review_statuses');
    @endphp

    <div class="archive-report-dashboard archive-report-builder" dir="rtl">
        @include('archivereport.partials.builder-header', [
            'heading' => __('archive_dashboard.simple_report'),
            'description' => __('archive_dashboard.simple_report_intro'),
            'otherReportUrl' => route('archive_report3'),
            'otherReportIcon' => 'fa-file-text-o',
            'otherReportLabel' => __('archive_dashboard.document_report'),
        ])

        <form class="card archive-report-section" id="archive-simple-report" action="{{ route('reportresult') }}" method="POST" target="new">
            @csrf
            <input type="hidden" name="reporttype" value="{{ $studentReport ? '2' : '1' }}">
            <input type="hidden" name="report_type" value="{{ $studentReport ? old('report_type', '1') : '1' }}">

            <fieldset class="archive-report-fieldset">
                <legend>{{ __('archive_dashboard.report_type') }}</legend>
                <div class="archive-report-fields">
                    <div class="archive-report-field">
                        <label for="report_basis">{{ __('archive_dashboard.report_basis') }}</label>
                        <select class="form-control" id="report_basis" name="report_basis">
                            <option value="book" @selected(! $studentReport)>{{ __('archive_dashboard.by_book') }}</option>
                            <option value="student" @selected($studentReport)>{{ __('archive_dashboard.by_student') }}</option>
                        </select>
                    </div>
                    <div class="archive-report-field" id="archive-report-format" @if (! $studentReport) hidden @endif>
                        <label for="report_format">{{ __('archive_dashboard.report_format') }}</label>
                        <select class="form-control" id="report_format" @disabled(! $studentReport)>
                            <option value="1" @selected(old('report_type', '1') === '1')>{{ __('archive_dashboard.summary_format') }}</option>
                            <option value="2" @selected(old('report_type') === '2')>{{ __('archive_dashboard.detail_format') }}</option>
                        </select>
                    </div>
                </div>
            </fieldset>

            <fieldset class="archive-report-fieldset">
                <legend>{{ __('archive_dashboard.report_filters') }}</legend>
                <div class="archive-report-fields">
                    <x-archive-report-select name="start_archive_year_id" :label="__('archive_dashboard.start_year')" :options="$archiveyears" selected="1" />
                    <x-archive-report-select name="end_archive_year_id" :label="__('archive_dashboard.end_year')" :options="$archiveyears" />
                    <x-archive-report-select name="university_id" :label="__('general.university')" :options="$universities" />
                </div>
            </fieldset>

            <fieldset class="archive-report-fieldset" id="archive-report-book-filters" @disabled($studentReport) @if ($studentReport) hidden @endif>
                <legend>{{ __('archive_dashboard.book_status') }}</legend>
                <div class="archive-report-fields">
                    <x-archive-report-select name="status_id" :label="__('general.status')" :options="$statusChoices" />
                    <x-archive-report-select name="qc_status_id" :label="__('general.accept_or_refuse')" :options="$reviewChoices" />
                </div>
            </fieldset>

            <fieldset class="archive-report-fieldset" id="archive-report-student-filters" @disabled(! $studentReport) @if (! $studentReport) hidden @endif>
                <legend>{{ __('archive_dashboard.student_filters') }}</legend>
                <div class="archive-report-fields">
                    <x-archive-report-select name="faculty_id" :label="__('general.faculty')" :options="$faculty" class="select2-ajax-faculty"
                        :remote-url="route('api.faculties')" remote-param="#university_id" />
                    <x-archive-report-select name="department_id" :label="__('general.department')" :options="$department" class="select2-d-ajax"
                        :data-remote-url="route('api.departmentByFacultyArchive')" />
                    <x-archive-report-select name="grade_id" :label="__('general.grade')" :options="$grades" />
                </div>
            </fieldset>

            <div class="archive-report-form-actions">
                <button class="btn btn-primary" type="submit">
                    <i class="fa fa-download" aria-hidden="true"></i>{{ __('archive_dashboard.download_excel') }}
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.getElementById('archive-simple-report');
            const basis = form.elements.report_basis;
            const formatField = document.getElementById('archive-report-format');
            const format = document.getElementById('report_format');
            const bookFilters = document.getElementById('archive-report-book-filters');
            const studentFilters = document.getElementById('archive-report-student-filters');

            function syncReportFields() {
                const student = basis.value === 'student';
                formatField.hidden = format.disabled = !student;
                bookFilters.hidden = bookFilters.disabled = student;
                studentFilters.hidden = studentFilters.disabled = !student;
                form.elements.reporttype.value = student ? '2' : '1';
                form.elements.report_type.value = student ? format.value : '1';
            }

            basis.addEventListener('change', syncReportFields);
            format.addEventListener('change', syncReportFields);
            syncReportFields();

            $(function () {
                const university = $('#university_id');
                const faculty = $('#faculty_id');
                const department = $('#department_id');
                const searchLabel = @json(__('archive_dashboard.search_university'));

                university.select2({
                    dir: 'rtl',
                    language: 'fa',
                    width: '100%',
                    placeholder: searchLabel,
                    minimumResultsForSearch: 0,
                    allowClear: true
                }).on('select2:open', () => {
                    $('.select2-container--open .select2-search__field').attr({
                        'aria-label': searchLabel,
                        placeholder: searchLabel
                    });
                });

                university.on('change', () => faculty.val('').trigger('change'));
                faculty.on('change', () => department.val('').trigger('change'));
            });
        })();
    </script>
@endpush
