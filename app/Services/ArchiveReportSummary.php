<?php

namespace App\Services;

use App\Models\Archive;
use App\Models\Archivedata;
use App\Models\ArchiveDocType;
use App\User;
use DateTimeZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Morilog\Jalali\Jalalian;

class ArchiveReportSummary
{
    public function forPeriod(User $user, int $year, ?int $month): array
    {
        $months = $this->monthPeriods($year, $month);
        $archiveScope = $this->archiveScope($user);

        $archives = Archive::query();
        $archiveScope($archives);
        $students = Archivedata::whereHas('archive', $archiveScope);
        $documents = $this->documentsVisibleTo($user);

        $booksByMonth = $this->monthlyCounts($archives, 'archives.created_at', $months)
            ->selectRaw('COUNT(CASE WHEN status_id = 4 THEN 1 END) AS completed')
            ->selectRaw('COUNT(CASE WHEN status_id = 3 THEN 1 END) AS incomplete')
            ->selectRaw('COUNT(CASE WHEN qc_status_id = 2 THEN 1 END) AS processing')
            ->selectRaw('COUNT(CASE WHEN qc_status_id = 3 THEN 1 END) AS approved')
            ->selectRaw('COUNT(CASE WHEN qc_status_id = 4 THEN 1 END) AS rejected')
            ->toBase()->get()->keyBy('report_month');
        $studentsByMonth = $this->monthlyCounts($students, 'archivedatas.created_at', $months)
            ->selectRaw('COUNT(CASE WHEN qc_status_id = 3 THEN 1 END) AS approved')
            ->selectRaw('COUNT(CASE WHEN qc_status_id = 4 THEN 1 END) AS rejected')
            ->toBase()->get()->keyBy('report_month');

        $monthlyTotals = [];
        foreach (array_keys($months) as $number) {
            $monthlyTotals[$number] = [
                'books' => (int) ($booksByMonth->get($number)->total ?? 0),
                'students' => (int) ($studentsByMonth->get($number)->total ?? 0),
            ];
        }

        return [
            'bookStats' => $this->totals($booksByMonth, ['total', 'completed', 'incomplete', 'processing', 'approved', 'rejected']),
            'studentStats' => $this->totals($studentsByMonth, ['total', 'approved', 'rejected']),
            'studentsWithDocuments' => $documents
                ->where('archive_doc_types.created_at', '>=', reset($months)['start'])
                ->where('archive_doc_types.created_at', '<', end($months)['end'])
                ->distinct()->count('archive_doc_types.archivedata_id'),
            'monthlyTotals' => $monthlyTotals,
        ];
    }

    public function documentsVisibleTo(User $user): Builder
    {
        return ArchiveDocType::whereHas('archivedata.archive', $this->archiveScope($user));
    }

    public function documentCountsByMonth(Builder $documents, int $year): array
    {
        $months = $this->monthPeriods($year, dateFormat: 'Y-m-d');
        $counts = $this->monthlyCounts($documents, 'archive_doc_types.doc_date', $months)
            ->toBase()->pluck('total', 'report_month');
        $monthlyTotals = [];
        foreach (array_keys($months) as $month) {
            $monthlyTotals[$month] = (int) $counts->get($month, 0);
        }

        return $monthlyTotals;
    }

    private function archiveScope(User $user): \Closure
    {
        return function (Builder $query) use ($user): void {
            // The shared model scope uses university assignments. Also cover legacy single-university accounts.
            if (! $user->allUniversities() && $user->universities->isEmpty()) {
                $legacyUniversity = (int) $user->university_id;
                if ($legacyUniversity > 0 || in_array((int) $user->user_type, [2, 3], true)) {
                    $query->whereIn('archives.university_id', $legacyUniversity > 0 ? [$legacyUniversity] : []);
                }
            }
        };
    }

    private function monthPeriods(int $year, ?int $month = null, string $dateFormat = 'Y-m-d H:i:s'): array
    {
        $timezone = new DateTimeZone(config('app.timezone'));
        $months = [];
        foreach (range($month ?? 1, $month ?? 12) as $number) {
            $firstDay = new Jalalian($year, $number, 1, timezone: $timezone);
            $months[$number] = [
                'start' => $firstDay->toCarbon()->format($dateFormat),
                'end' => $firstDay->addMonths()->toCarbon()->format($dateFormat),
            ];
        }

        return $months;
    }

    private function monthlyCounts(Builder $query, string $dateColumn, array $months): Builder
    {
        $cases = [];
        $bindings = [];
        foreach ($months as $month => $period) {
            $cases[] = "WHEN {$dateColumn} < ? THEN {$month}";
            $bindings[] = $period['end'];
        }

        return $query
            ->where($dateColumn, '>=', reset($months)['start'])
            ->where($dateColumn, '<', end($months)['end'])
            ->selectRaw('CASE '.implode(' ', $cases).' END AS report_month, COUNT(*) AS total', $bindings)
            ->groupBy('report_month');
    }

    private function totals(Collection $monthlyCounts, array $columns): array
    {
        $totals = [];
        foreach ($columns as $column) {
            $totals[$column] = (int) $monthlyCounts->sum($column);
        }

        return $totals;
    }
}
