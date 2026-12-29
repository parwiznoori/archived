@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/plugins/persiandatepicker/css/persianDatepicker-default.css') }}">
@endpush

@section('content')
    @php
        $months = __('archive_dashboard.months');
        $maxMonthlyCount = max(1, max($monthlyTotals));
    @endphp

    <div class="archive-report-dashboard archive-report-builder" dir="rtl">
        @include('archivereport.partials.builder-header', [
            'heading' => __('archive_dashboard.document_report'),
            'description' => __('archive_dashboard.document_report_intro'),
            'otherReportUrl' => route('archive_report2'),
            'otherReportIcon' => 'fa-bar-chart',
            'otherReportLabel' => __('archive_dashboard.simple_report'),
        ])

        <form class="card archive-report-section" action="{{ route('reportresult3') }}" method="POST">
            @csrf

            <fieldset class="archive-report-fieldset">
                <legend>{{ __('archive_dashboard.report_filters') }}</legend>
                <div class="archive-report-fields">
                    @foreach (['start_date_shamsi' => __('archive_dashboard.document_date_from'), 'end_date_shamsi' => __('archive_dashboard.document_date_to')] as $name => $label)
                        <div class="archive-report-field">
                            <label for="{{ $name }}">{{ $label }}</label>
                            @php $dateInput = old($name, $filters[$name] ?? ''); @endphp
                            <input type="text" class="form-control archive-report-jalali-date" name="{{ $name }}" id="{{ $name }}" dir="ltr"
                                autocomplete="off" placeholder="1405/01/01" value="{{ is_string($dateInput) ? $dateInput : '' }}"
                                @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                            @error($name)
                                <p class="archive-report-error" id="{{ $name }}-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                    <x-archive-report-select name="doc_type" :label="__('archive_dashboard.document_type')"
                        :options="__('archive_dashboard.document_types')" :selected="$filters['doc_type'] ?? null" />
                    <div class="archive-report-field">
                        <label for="chart_year">{{ __('archive_dashboard.document_chart_year') }}</label>
                        @php $chartYearInput = old('chart_year', $filters['chart_year'] ?? ''); @endphp
                        <input type="text" class="form-control" id="chart_year" name="chart_year" dir="ltr" inputmode="numeric" maxlength="4"
                            placeholder="{{ $chartYear }}" value="{{ is_scalar($chartYearInput) ? $chartYearInput : '' }}"
                            @error('chart_year') aria-invalid="true" aria-describedby="chart_year-error" @enderror>
                        @error('chart_year')
                            <p class="archive-report-error" id="chart_year-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </fieldset>

            <div class="archive-report-form-actions">
                <button class="btn btn-primary" type="submit" name="preview" value="1">
                    <i class="fa fa-bar-chart" aria-hidden="true"></i>{{ __('archive_dashboard.apply') }}
                </button>
                <button class="btn btn-default" type="submit">
                    <i class="fa fa-download" aria-hidden="true"></i>{{ __('archive_dashboard.download_excel') }}
                </button>
            </div>
        </form>

        <section class="card archive-report-section" aria-labelledby="document-report-chart-title">
            <div class="archive-report-chart-heading">
                <div>
                    <h2 id="document-report-chart-title">{{ __('archive_dashboard.document_monthly_chart') }}</h2>
                    <p>{{ __('archive_dashboard.by_document_date') }} · <bdi dir="ltr">{{ $chartYear }}</bdi></p>
                </div>
                <strong><bdi dir="ltr">{{ number_format(array_sum($monthlyTotals)) }}</bdi> {{ __('archive_dashboard.documents_count') }}</strong>
            </div>

            @if (array_sum($monthlyTotals) === 0)
                <p class="archive-report-empty">{{ __('archive_dashboard.no_documents_in_period') }}</p>
            @endif

            <div class="archive-report-chart" aria-hidden="true">
                @foreach ($monthlyTotals as $month => $count)
                    <div class="archive-report-month">
                        <div class="archive-report-bars" title="{{ number_format($count) }}">
                            <span class="archive-report-books" style="--bar-height: {{ $count / $maxMonthlyCount * 100 }}%"></span>
                        </div>
                        <span>{{ $months[$month] }}</span>
                    </div>
                @endforeach
            </div>

            <details class="archive-report-chart-table">
                <summary>{{ __('archive_dashboard.monthly_table') }}</summary>
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('archive_dashboard.month') }}</th>
                            <th scope="col">{{ __('archive_dashboard.documents_count') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($monthlyTotals as $month => $count)
                            <tr>
                                <th scope="row">{{ $months[$month] }}</th>
                                <td><bdi dir="ltr">{{ number_format($count) }}</bdi></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        </section>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/plugins/persiandatepicker/js/persianDatepicker.min.js') }}"></script>
    <script>
        $(function () {
            if (!$.fn.persianDatepicker) return;

            $('.archive-report-jalali-date').persianDatepicker({
                months: @json(array_values(__('archive_dashboard.months'))),
                formatDate: 'YYYY/MM/DD',
                isRTL: true,
                persianNumbers: true,
                cellWidth: 30,
                cellHeight: 29
            });
        });
    </script>
@endpush
