<header class="card archive-report-hero">
    <div>
        <h1>{{ $heading }}</h1>
        <p>{{ $description }}</p>
    </div>
    <nav class="archive-report-links" aria-label="{{ __('archive_dashboard.more_reports') }}">
        <a href="{{ route('archive_report') }}">
            <i class="fa fa-arrow-right" aria-hidden="true"></i>{{ __('archive_dashboard.title') }}
        </a>
        <a href="{{ $otherReportUrl }}">
            <i class="fa {{ $otherReportIcon }}" aria-hidden="true"></i>{{ $otherReportLabel }}
        </a>
    </nav>
</header>
