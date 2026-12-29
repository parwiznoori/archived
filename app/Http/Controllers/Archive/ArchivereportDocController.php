<?php

namespace App\Http\Controllers\Archive;

use App\Exports\ArchiveDocumentReportExport;
use App\Http\Controllers\Controller;
use App\Services\ArchiveReportSummary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Morilog\Jalali\CalendarUtils;
use Morilog\Jalali\Jalalian;

class ArchivereportDocController extends Controller
{
    public function __construct(private readonly ArchiveReportSummary $summary)
    {
        $this->middleware('auth');
        $this->middleware('permission:archive_report');
    }

    public function report3(Request $request)
    {
        [$filters, $start, $end] = $this->filters($request);
        $referenceDate = $filters['start_date_shamsi'] ?? $filters['end_date_shamsi'] ?? null;
        $year = (int) ($filters['chart_year'] ?? ($referenceDate ? substr($referenceDate, 0, 4) : Jalalian::now()->getYear()));
        $documents = $this->documents($request, $filters, $start, $end);

        return view('archivereport.archive_report3', [
            'filters' => $filters,
            'chartYear' => $year,
            'monthlyTotals' => $this->summary->documentCountsByMonth($documents, $year),
        ]);
    }

    public function reportresult3(Request $request)
    {
        [$filters, $start, $end] = $this->filters($request);

        if ($request->input('preview') === '1') {
            return redirect()->route('archive_report3', array_filter($filters, static fn ($value) => $value !== null));
        }

        $types = __('archive_dashboard.document_types');
        $documents = $this->documents($request, $filters, $start, $end)
            ->join('archivedatas', 'archive_doc_types.archivedata_id', '=', 'archivedatas.id')
            ->toBase()
            ->get([
                'archive_doc_types.doc_date',
                'archive_doc_types.doc_number',
                'archivedatas.name as student_name',
                'archive_doc_types.doc_type',
            ])
            ->map(static fn ($document) => [
                $document->doc_date,
                $document->doc_number,
                $document->student_name,
                $types[$document->doc_type] ?? __('archive_dashboard.unknown_document_type'),
            ]);

        return Excel::download(new ArchiveDocumentReportExport($documents), 'filtered-archives.xlsx');
    }

    private function filters(Request $request): array
    {
        $chartYear = $request->input('chart_year');
        if (is_string($chartYear)) {
            $request->merge(['chart_year' => $this->latinDigits($chartYear)]);
        }

        $filters = $request->validate([
            'start_date_shamsi' => ['nullable', 'string', 'max:10'],
            'end_date_shamsi' => ['nullable', 'string', 'max:10'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
            'doc_type' => ['nullable', Rule::in(array_keys(__('archive_dashboard.document_types')))],
            'chart_year' => ['nullable', 'integer', 'between:1000,2999'],
        ], [
            'start_date_shamsi.*' => __('archive_dashboard.invalid_document_date'),
            'end_date_shamsi.*' => __('archive_dashboard.invalid_document_date'),
            'chart_year.*' => __('archive_dashboard.invalid_year'),
        ]);

        foreach (['start_date_shamsi', 'end_date_shamsi'] as $field) {
            if (isset($filters[$field])) {
                $filters[$field] = $this->latinDigits($filters[$field]);
            }
        }

        $start = $this->gregorianDate($filters['start_date_shamsi'] ?? null, 'start_date_shamsi') ?? ($filters['start_date'] ?? null);
        $end = $this->gregorianDate($filters['end_date_shamsi'] ?? null, 'end_date_shamsi') ?? ($filters['end_date'] ?? null);
        if ($start !== null && $end !== null && $start > $end) {
            throw ValidationException::withMessages([
                isset($filters['end_date_shamsi']) ? 'end_date_shamsi' : 'end_date' => __('archive_dashboard.invalid_document_range'),
            ]);
        }

        return [$filters, $start, $end];
    }

    private function latinDigits(string $value): string
    {
        return CalendarUtils::convertNumbers(
            str_replace(mb_str_split('٠١٢٣٤٥٦٧٨٩'), str_split('0123456789'), $value),
            true
        );
    }

    private function gregorianDate(?string $value, string $field): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! preg_match('~\A([1-2][0-9]{3})[/-]([0-9]{1,2})[/-]([0-9]{1,2})\z~', $value, $parts)
            || ! CalendarUtils::isValidateJalaliDate((int) $parts[1], (int) $parts[2], (int) $parts[3])) {
            throw ValidationException::withMessages([$field => __('archive_dashboard.invalid_document_date')]);
        }

        return sprintf('%04d-%02d-%02d', ...CalendarUtils::toGregorian((int) $parts[1], (int) $parts[2], (int) $parts[3]));
    }

    private function documents(Request $request, array $filters, ?string $start, ?string $end): Builder
    {
        return $this->summary->documentsVisibleTo($request->user())
            ->when($start !== null, fn (Builder $query) => $query->where('archive_doc_types.doc_date', '>=', $start))
            ->when($end !== null, fn (Builder $query) => $query->where('archive_doc_types.doc_date', '<=', $end))
            ->when(isset($filters['doc_type']), fn (Builder $query) => $query->where('archive_doc_types.doc_type', $filters['doc_type']));
    }
}
