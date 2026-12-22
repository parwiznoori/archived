<?php

namespace App\DataTables;

use App\Models\Archive;
use Yajra\DataTables\Services\DataTable;

class ArchiveDataTable extends DataTable
{
    public function dataTable($query)
    {
        $datatables = datatables($query)
            ->setRowClass(function ($archive) {
                $className = '';

                if (isset($archive->deleted_at)) {
                    $className .= 'row_deleted ';
                }

                if ($archive->qc_status_id == 4 && $archive->status_id == 4) {
                    $className .= 'qc_status2 ';
                } elseif ($archive->status_id == 3) {
                    $className .= 'qc_status3 ';
                } elseif ($archive->qc_status_id == 3 && $archive->status_id == 4) {
                    $className .= 'qc_status ';
                } elseif ($archive->qc_user_id != null) {
                    $className .= 'row_qc_assigned ';
                } elseif ($archive->de_user_id != null) {
                    $className .= 'row_de_assigned ';
                } elseif ($archive->status_id == 1 && $archive->qc_status_id == 1) {
                    // حالت معمولی: سفید
                } elseif ($archive->de_user_id == null) {
                    $className .= 'qc_status4 ';
                }

                return trim($className);
            })

            // فقط این بخش اضافه شده برای فیلتر کردن faculty و department
           ->filterColumn('faculty', function($query, $keyword) {
                // اینجا کاری نکنید چون در query هندل شده
                return $query;
            })
            ->filterColumn('department', function($query, $keyword) {
                // اینجا کاری نکنید چون در query هندل شده
                return $query;
            })

            ->addColumn('created_at_jalali', function ($archive) {

                if (isset($archive->created_at)) {

                    if (class_exists('Morilog\Jalali\Jalalian')) {

                        return \Morilog\Jalali\Jalalian::fromDateTime($archive->created_at)
                            ->format('Y/m/d');
                    }

                    return $archive->created_at->format('Y-m-d');
                }

                return '-';
            })

            ->editColumn('images_count', function ($archive) {
                    return $archive->images_count;
                })

            ->editColumn('students_count', function ($archive) {
                    return $archive->students_count;
                })
                        


            ->addColumn('action', function ($archive) {

                $html = '<div class="btn-group">
                        <a class="btn btn-default btn-xs dropdown-toggle" data-toggle="dropdown" href="javascript:;" aria-expanded="false">'
                        . trans('general.action') .
                        '<i class="fa fa-angle-down"></i>
                        </a>
                        <ul class="dropdown-menu pull-right">';

                if (auth()->user()->can('edit-archive')) {
                    $html .= '<li><a href="' . route('archive.edit', $archive) . '" target="new">
                        <i class="fa fa-pencil"></i> ' . trans("general.edit") . '</a></li>';
                }

                if (auth()->user()->can('csv-archive')) {
                    $html .= '<li><a href="' . route('archive.view', $archive) . '" target="_blank">
                        <i class="fa fa-pencil"></i> ' . trans("general.upload_csv") . '</a></li>';
                }

                if (auth()->user()->can('view-archiveimage')) {
                    $html .= '<li><a href="' . route('archive.show', $archive) . '" target="new">
                        <i class="fa fa-pencil"></i> ' . trans("general.photo") . '</a></li>';
                }

                if (auth()->user()->can('view-archivedata')) {
                    $html .= '<li><a href="' . route("archiveBookDataEntry", ['id' => $archive->id]) . '" target="new">
                        <i class="fa fa-pencil"></i> ' . trans("general.archivedata") . '</a></li>';
                }

                $html .= '<li><a href="' . route('archivedata.index') . '?archive_id=' . $archive->id . '" target="new">
                    <i class="fa fa-users"></i> نمایش محصلین کتاب</a></li>';

                if (auth()->user()->can('reset-qc-user') && !empty($archive->qc_user_id)) {

                    $html .= '<li>
                        <form action="' . route('archive.reset-qc-user', $archive) . '" method="POST" style="display:inline;">
                            ' . csrf_field() . '
                            <button onclick="return confirm(\'Are you sure you want to reset the QC user?\');"
                                type="submit" class="btn btn-link">
                                <i class="fa fa-pencil"></i> ' . trans("general.reset-qc-user") . '
                            </button>
                        </form>
                    </li>';
                }

                if (auth()->user()->can('reset-de-user') && (!empty($archive->de_user_id) && empty($archive->qc_user_id))) {

                    $html .= '<li>
                        <form action="' . route('archive.reset-de-user', $archive) . '" method="POST" style="display:inline;">
                            ' . csrf_field() . '
                            <button type="submit" class="btn btn-link">
                                <i class="fa fa-pencil"></i> ' . trans("general.reset-de-user") . '
                            </button>
                        </form>
                    </li>';
                }

                if (auth()->user()->can('delete-archive')) {

                    $html .= '<li>
                        <form action="' . route('archive.destroy', $archive) . '" method="post" style="display:inline">
                            <input type="hidden" name="_method" value="DELETE" />
                            <input type="hidden" name="_token" value="' . csrf_token() . '" />
                            <button type="submit" class="btn btn-link" style="color:red" onClick="doConfirm()">
                                <i class="fa fa-trash" style="color:#ff0000"></i> ' . trans("general.delete") . '
                            </button>
                        </form>
                    </li>';
                }

                $html .= '</ul></div>';

                return $html;
            })

            ->rawColumns(['action']);

        return $datatables;
    }

    public function query(Archive $archive)
    {
        $query = $archive->allUniversities()->select(
            'archives.id',
            \DB::raw('(SELECT COUNT(*) FROM archiveimages WHERE archiveimages.archive_id = archives.id) as images_count'),
            \DB::raw('(SELECT COUNT(*) FROM archivedatas WHERE archivedatas.archive_id = archives.id AND archivedatas.deleted_at IS NULL) as students_count'),

            'archives.qc_user_id',
            'archives.de_user_id',
            'archives.status_id',
            'archives.qc_status_id',
            'archives.created_at',

            'universities.name as university',

            \DB::raw('GROUP_CONCAT(DISTINCT faculties.name SEPARATOR ", ") as faculty'),
            \DB::raw('GROUP_CONCAT(DISTINCT departments.name SEPARATOR ", ") as department'),

            'cur_de_user.name as current_de_user',
            'cur_qc_user.name as current_qc_user',

            // 'archiveyears.year as archiveyears',
            \DB::raw('GROUP_CONCAT(DISTINCT archiveyears.year ORDER BY archiveyears.year ASC) as archiveyears'),


            'archives.book_pagenumber',
            'archives.book_description',
            'archives.book_name',

            'archivedatastatus.status as archivedatastatus',
            'archiveqcstatus.qc_status as archiveqcstatus'
        )

            ->leftJoin('universities', 'universities.id', '=', 'archives.university_id')

            ->leftJoin('archive_departments', 'archive_departments.archive_id', '=', 'archives.id')
            ->leftJoin('faculties', 'faculties.id', '=', 'archive_departments.faculty_id')
            ->leftJoin('departments', 'departments.id', '=', 'archive_departments.department_id')

            ->leftJoin('users as cur_de_user', 'cur_de_user.id', '=', 'archives.de_user_id')
            ->leftJoin('users as cur_qc_user', 'cur_qc_user.id', '=', 'archives.qc_user_id')

            ->leftJoin('archivedatastatus', 'archivedatastatus.id', '=', 'archives.status_id')
            ->leftJoin('archiveqcstatus', 'archiveqcstatus.id', '=', 'archives.qc_status_id')
            ->leftJoin('archive_archive_year', 'archives.id', '=', 'archive_archive_year.archive_id')
            ->leftJoin('archiveyears', 'archiveyears.id', '=', 'archive_archive_year.archive_year_id')
            ->groupBy('archives.id')
            ->orderBy('archives.id', 'desc');


            // اضافه کردن جستجوی دستی برای faculty و department
    // این بخش را اضافه کنید
    if (request()->has('search') && request()->get('search')['value']) {
        $searchTerm = request()->get('search')['value'];
        $query->havingRaw('(faculty LIKE ? OR department LIKE ?)', ["%{$searchTerm}%", "%{$searchTerm}%"]);
    }

    // جستجوی ستون خاص برای faculty
    if (request()->has('columns') && isset(request()->get('columns')[3]['search']['value'])) {
        $facultySearch = request()->get('columns')[3]['search']['value'];
        if (!empty($facultySearch)) {
            $query->having('faculty', 'LIKE', "%{$facultySearch}%");
        }
    }

    // جستجوی ستون خاص برای department
    if (request()->has('columns') && isset(request()->get('columns')[4]['search']['value'])) {
        $departmentSearch = request()->get('columns')[4]['search']['value'];
        if (!empty($departmentSearch)) {
            $query->having('department', 'LIKE', "%{$departmentSearch}%");
        }
    }
    
        // filter universities of user
        $universityList = \DB::table('university_users')
            ->where('user_id', auth()->user()->id)
            ->whereNull('deleted_at')
            ->pluck('university_id')
            ->toArray();

        if (!empty($universityList)) {
            $query->whereIn('archives.university_id', $universityList);
        }

        // type == 2 data entry
        if (auth()->user()->type == 2) {

            $userList = \DB::table('archive_entry_users')
                ->where('user_id', auth()->user()->id)
                ->pluck('archive_id')
                ->toArray();

            if (!empty($userList)) {
                $query->whereIn('archives.id', $userList);
            }

            if (auth()->user()->user_type == 2 || auth()->user()->user_type == 3) {

                $query->whereNotNull('archives.de_user_id')
                    ->where('archives.de_user_id', auth()->user()->id);
            }
        }

        return $query;
    }

    public function html()
    {
        return $this->builder()
                    ->columns($this->getColumns())
                    ->minifiedAjax()
                    ->addAction(['title' => trans('general.action'), 'width' => '80px'])
                    ->parameters(array_merge($this->getBuilderParameters(), [
                        'dom'          => '<"top"Bl>rt<"bottom"ip>',
                        'initComplete' => "function (settings, data) {   
                            emptyValue = '';                                     
                            table = this      
                            state = table.api().state.loaded()                        
                            
                            $('.dt-button.buttons-reset').click(function () {
                                $('.nav-tabs li').removeClass('active')
                                $('a[data-status-id=\"all\"]').parent().addClass('active');
                                 $('tfoot input').val('');
                                $('tfoot select').val('');
                            })

                            if(!state || state.columns[0].search.search == '')        
                                $('a[data-status-id=\"all\"]').parent().addClass('active')
                            else
                                $('a[data-status-id=\"'+state.columns[0].search.search+'\"]').parent().addClass('active')

                            table.api().columns().every(function () {
                                var column = this;
                                var onEvent = 'change';
                                                                                                                    
                                if(this.index() >= 0 && this.index() <= 13) { 
                                    if (this.index() == 0 || this.index() == 11 || this.index() == 12 ) {
                                        $('<input class=\"datatable-footer-input ltr \" placeholder=\"'+$(column.header()).text()+'\" name=\"'+ column.index() + '\" value=\"'+ (state ? state.columns[this.index()].search.search : emptyValue) +'\" />').attr('size',10).appendTo($(column.footer()).empty())                                        
                                        .on(onEvent, function () {
                                            column.search($(this).val(), false, false, true).draw();
                                        });
                                    } else {
                                        $('<input class=\"datatable-footer-input \"  placeholder=\"'+$(column.header()).text()+'\" name=\"'+ column.index() + '\" value=\"'+ (state ? state.columns[this.index()].search.search : emptyValue) +'\" />') .attr('size',10).appendTo($(column.footer()).empty())                                        
                                        .on(onEvent, function () {
                                            column.search($(this).val(), false, false, true).draw();
                                        });
                                    }
                                }
                            });

                            $('#dataTableBuilder').wrap('<div class=\"table-responsive\"></div>');
                        }"

                    ]));
    }

   protected function getColumns()
{
    return [
        'id' => ['name' => 'archives.id', 'title' => trans('general.id')],

        'book_name' => ['name' => 'book_name', 'title' => trans('general.book_name')],

        'university' => ['name' => 'universities.name', 'title' => trans('general.university')],

        // فقط این دو خط را تغییر دهید
        'faculty' => ['name' => 'faculty', 'title' => trans('general.faculty'), 'searchable' => true],
        'department' => ['name' => 'department', 'title' => trans('general.department'), 'searchable' => true],

        'archiveyears' => ['name' => 'archiveyears.year', 'title' => trans('general.book_year')],

        'archivedatastatus' => ['name' => 'archivedatastatus.status', 'title' => trans('general.status')],

        'archiveqcstatus' => ['name' => 'archiveqcstatus.qc_status', 'title' => trans('general.accept_or_refuse')],

        'created_at_jalali' => ['name' => 'archives.created_at', 'title' => trans('general.created_at')],

        'current_de_user' => ['name' => 'cur_de_user.name', 'title' => 'درج‌کننده'],

        'current_qc_user' => ['name' => 'cur_qc_user.name', 'title' => 'کنترول‌کننده'],

        'images_count' => ['name' => 'images_count', 'title' => trans('general.book_pagenumber'), 'searchable' => false, 'orderable' => false],

        'students_count' => ['name' => 'students_count', 'title' => trans('general.book_students_count'), 'searchable' => false, 'orderable' => false],

        'book_description' => ['name' => 'book_description', 'title' => trans('general.book_description')],
    ];
}

    protected function filename(): string
    {
        return 'Archive_' . date('YmdHis');
    }
}