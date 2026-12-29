<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

class ArchiveDocumentReportExport extends StringValueBinder implements FromCollection, WithCustomValueBinder, WithHeadings
{
    public function __construct(private readonly Collection $documents) {}

    public function collection(): Collection
    {
        return $this->documents;
    }

    public function headings(): array
    {
        return __('archive_dashboard.document_export_headings');
    }
}
