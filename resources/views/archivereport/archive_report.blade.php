@extends('layouts.app')

@section('content')
    @php
        $labels = __('archive_dashboard.months');
        $overview = [
            ['books', $bookStats['total'], 'fa-book'],
            ['students', $studentStats['total'], 'fa-users'],
            ['document_students', $studentsWithDocuments, 'fa-file-text-o'],
        ];
        $statusPanels = [
            'book_status' => [__('archive_dashboard.book_status_labels'), $bookStats],
            'student_status' => [__('archive_dashboard.student_status_labels'), $studentStats],
        ];
        $maxMonthlyCount = max(1, max(array_column($monthlyTotals, 'books')), max(array_column($monthlyTotals, 'students')));
    @endphp

    <div class="archive-report-dashboard" dir="rtl">
        <header class="card archive-report-hero">
            <div>
                <h1>{{ __('archive_dashboard.title') }}</h1>
                <p>{{ __('archive_dashboard.intro') }}</p>
            </div>
            <nav class="archive-report-links" aria-label="{{ __('archive_dashboard.more_reports') }}">
                <a href="{{ route('archive_report2') }}">
                    <i class="fa fa-bar-chart" aria-hidden="true"></i> {{ __('archive_dashboard.simple_report') }}
                </a>
                <a href="{{ route('archive_report3') }}">
                    <i class="fa fa-file-text-o" aria-hidden="true"></i> {{ __('archive_dashboard.document_report') }}
                </a>
            </nav>
        </header>

        <section class="card archive-report-section" aria-labelledby="archive-report-period">
            <h2 id="archive-report-period">{{ __('archive_dashboard.period') }}</h2>
            <form action="{{ route('archive_report') }}" method="GET" class="archive-report-filter">
                @php
                    $yearInput = old('year', $year);
                    $monthInput = old('month', $month);
                @endphp
                <div>
                    <label for="archive-report-year">{{ __('archive_dashboard.year') }}</label>
                    <input id="archive-report-year" name="year" class="form-control" type="text" dir="ltr"
                        value="{{ is_scalar($yearInput) ? $yearInput : $year }}" inputmode="numeric" maxlength="4"
                        @error('year') aria-invalid="true" aria-describedby="archive-report-year-error" @enderror>
                    @error('year') <p id="archive-report-year-error" class="archive-report-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="archive-report-month">{{ __('archive_dashboard.month') }}</label>
                    <select id="archive-report-month" class="form-control" name="month"
                        @error('month') aria-invalid="true" aria-describedby="archive-report-month-error" @enderror>
                        <option value="">{{ __('archive_dashboard.all_months') }}</option>
                        @foreach ($labels as $number => $label)
                            <option value="{{ $number }}" @selected(is_scalar($monthInput) && (string) $monthInput === (string) $number)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('month') <p id="archive-report-month-error" class="archive-report-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <button class="btn btn-primary archive-report-apply" type="submit">
                    <i class="fa fa-filter" aria-hidden="true"></i> {{ __('archive_dashboard.apply') }}
                </button>
            </form>
        </section>

        <div class="archive-report-overview">
            @foreach ($overview as [$label, $total, $icon])
                <article class="card archive-report-stat">
                    <span class="archive-report-icon" aria-hidden="true"><i class="fa {{ $icon }}"></i></span>
                    <div>
                        <h2>{{ __('archive_dashboard.'.$label) }}</h2>
                        <strong><bdi dir="ltr">{{ number_format($total) }}</bdi></strong>
                    </div>
                </article>
            @endforeach
        </div>

        <section class="card archive-report-section" aria-labelledby="archive-report-chart-title">
            <div class="archive-report-chart-heading">
                <div>
                    <h2 id="archive-report-chart-title">{{ __('archive_dashboard.monthly_chart') }}</h2>
                    <p>{{ __('archive_dashboard.by_registration_date') }} · <bdi dir="ltr">{{ $year }}</bdi></p>
                </div>
                <ul class="archive-report-legend">
                    <li><span class="archive-report-books" aria-hidden="true"></span>{{ __('archive_dashboard.books_series') }}</li>
                    <li><span class="archive-report-students" aria-hidden="true"></span>{{ __('archive_dashboard.students_series') }}</li>
                </ul>
            </div>

            @if ($bookStats['total'] === 0 && $studentStats['total'] === 0)
                <p class="archive-report-empty">{{ __('archive_dashboard.no_activity') }}</p>
            @endif
            <div class="archive-report-chart" aria-hidden="true">
                @foreach ($monthlyTotals as $number => $totals)
                    <div class="archive-report-month">
                        <div class="archive-report-bars" title="{{ __('archive_dashboard.books_series') }} {{ $totals['books'] }} · {{ __('archive_dashboard.students_series') }} {{ $totals['students'] }}">
                            @foreach ($totals as $series => $total)
                                <span class="archive-report-{{ $series }}" style="--bar-height: {{ $total / $maxMonthlyCount * 100 }}%"></span>
                            @endforeach
                        </div>
                        <span>{{ $labels[$number] }}</span>
                    </div>
                @endforeach
            </div>

            <details class="archive-report-chart-table">
                <summary>{{ __('archive_dashboard.monthly_table') }}</summary>
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('archive_dashboard.month') }}</th>
                            <th scope="col">{{ __('archive_dashboard.books_series') }}</th>
                            <th scope="col">{{ __('archive_dashboard.students_series') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($monthlyTotals as $number => $totals)
                            <tr>
                                <th scope="row">{{ $labels[$number] }}</th>
                                <td><bdi dir="ltr">{{ number_format($totals['books']) }}</bdi></td>
                                <td><bdi dir="ltr">{{ number_format($totals['students']) }}</bdi></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        </section>

        <div class="archive-report-status-panels">
            @foreach ($statusPanels as $panel => [$statuses, $totals])
                <section class="card archive-report-section" aria-labelledby="archive-report-{{ $panel }}">
                    <h2 id="archive-report-{{ $panel }}">{{ __('archive_dashboard.'.$panel) }}</h2>
                    <dl class="archive-report-status-list">
                        @foreach ($statuses as $status => $label)
                            <div>
                                <dt><span class="archive-report-status-{{ $status }}" aria-hidden="true"></span>{{ $label }}</dt>
                                <dd><bdi dir="ltr">{{ number_format($totals[$status]) }}</bdi></dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
        </div>
    </div>
@endsection
