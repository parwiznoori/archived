<?php

namespace Tests\Feature;

use App\Models\Department;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ArchiveReportDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'archive_dashboard_test',
            'database.connections.archive_dashboard_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);

        require_once database_path('migrations/2018_08_16_145802_create_permission_tables.php');
        (new \CreatePermissionTables)->up();
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->morphs('notifiable');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('universities', function (Blueprint $table) {
            $table->id();
            $table->softDeletes();
        });
        Schema::create('university_users', function (Blueprint $table) {
            $table->unsignedBigInteger('university_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });
        Schema::create('archives', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('university_id');
            $table->integer('status_id');
            $table->integer('qc_status_id');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('archive_departments', function (Blueprint $table) {
            $table->unsignedBigInteger('archive_id');
            $table->unsignedBigInteger('department_id');
        });
        Schema::create('archivedatas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('archive_id');
            $table->string('name')->nullable();
            $table->integer('qc_status_id');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('archive_doc_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('archivedata_id');
            $table->date('doc_date')->nullable();
            $table->string('doc_number')->nullable();
            $table->string('doc_type')->nullable();
            $table->timestamps();
        });
    }

    public function test_monthly_report_scopes_records_and_respects_jalali_month_boundaries(): void
    {
        $this->signInForReport();
        DB::table('universities')->insert([['id' => 1], ['id' => 2]]);
        DB::table('university_users')->insert(['university_id' => 1, 'user_id' => 10]);

        // 1404/01/01 and 1404/02/01 start on 2025-03-21 and 2025-04-21 in Kabul.
        $archiveRows = [
            [1, 1, 11, '2025-03-20 23:59:59'],
            [2, 1, 11, '2025-03-21 00:00:00'],
            [3, 1, 11, '2025-04-21 00:00:00'],
            [4, 2, 11, '2025-03-21 00:00:00'],
            [5, 1, 12, '2025-03-21 00:00:00'],
            [6, 1, 11, '2025-03-21 00:00:00'],
        ];
        foreach ($archiveRows as [$id, $university, $department, $date]) {
            DB::table('archives')->insert([
                'id' => $id, 'university_id' => $university, 'status_id' => 4, 'qc_status_id' => 3,
                'created_at' => $date, 'deleted_at' => $id === 6 ? $date : null,
            ]);
            DB::table('archive_departments')->insert(['archive_id' => $id, 'department_id' => $department]);
            DB::table('archivedatas')->insert([
                'id' => $id, 'archive_id' => $id, 'qc_status_id' => 3, 'created_at' => $date,
            ]);
            DB::table('archive_doc_types')->insert([
                ['archivedata_id' => $id, 'created_at' => $date],
                ['archivedata_id' => $id, 'created_at' => $date],
            ]);
        }

        $response = $this->get(route('archive_report', ['year' => '۱۴۰۴']));
        $response->assertOk()
            ->assertSeeInOrder(['حمل', 'ثور', 'جوزا', 'سرطان', 'اسد', 'سنبله', 'میزان', 'عقرب', 'قوس', 'جدی', 'دلو', 'حوت'])
            ->assertSee('href="'.route('archive_report2').'"', false)
            ->assertSee('href="'.route('archive_report3').'"', false)
            ->assertViewHas('studentsWithDocuments', 2);
        $monthly = $response->viewData('monthlyTotals');
        $this->assertCount(12, $monthly);
        $this->assertSame(['books' => 1, 'students' => 1], $monthly[1]);
        $this->assertSame(['books' => 1, 'students' => 1], $monthly[2]);
        $this->assertSame(['books' => 0, 'students' => 0], $monthly[3]);
        $this->assertSame(2, $response->viewData('bookStats')['approved']);

        $this->get(route('archive_report', ['year' => '١٤٠٤', 'month' => 1]))
            ->assertOk()
            ->assertViewHas('monthlyTotals', [1 => ['books' => 1, 'students' => 1]])
            ->assertViewHas('studentsWithDocuments', 1);
    }

    public function test_report_rejects_invalid_filters_and_requires_permission(): void
    {
        $this->signInForReport(allowed: false);
        $this->get(route('archive_report'))->assertForbidden();

        $this->signInForReport();
        $this->from(route('archive_report'))
            ->get(route('archive_report', ['year' => 'invalid', 'month' => 13]))
            ->assertRedirect(route('archive_report'))
            ->assertSessionHasErrors(['year', 'month']);
    }

    public function test_document_chart_and_excel_share_jalali_dates_and_authorized_rows(): void
    {
        $this->signInForReport();
        DB::table('universities')->insert([['id' => 1], ['id' => 2]]);
        DB::table('university_users')->insert(['university_id' => 1, 'user_id' => 10]);
        foreach ([[1, 1, 11], [2, 2, 11], [3, 1, 12]] as [$id, $university, $department]) {
            DB::table('archives')->insert(['id' => $id, 'university_id' => $university, 'status_id' => 4, 'qc_status_id' => 3]);
            DB::table('archive_departments')->insert(['archive_id' => $id, 'department_id' => $department]);
            DB::table('archivedatas')->insert(['id' => $id, 'archive_id' => $id, 'qc_status_id' => 3, 'name' => 'Synthetic student']);
        }
        DB::table('archive_doc_types')->insert([
            ['archivedata_id' => 1, 'doc_date' => '2025-03-20', 'doc_type' => '1', 'doc_number' => 'Before'],
            ['archivedata_id' => 1, 'doc_date' => '2025-03-21', 'doc_type' => '1', 'doc_number' => '=2+2'],
            ['archivedata_id' => 1, 'doc_date' => '2025-04-21', 'doc_type' => '1', 'doc_number' => 'Next month'],
            ['archivedata_id' => 1, 'doc_date' => '2025-03-21', 'doc_type' => '2', 'doc_number' => 'Different type'],
            ['archivedata_id' => 2, 'doc_date' => '2025-03-21', 'doc_type' => '1', 'doc_number' => 'Other university'],
            ['archivedata_id' => 3, 'doc_date' => '2025-03-21', 'doc_type' => '1', 'doc_number' => 'Other department'],
        ]);

        $filters = ['start_date_shamsi' => '۱۴۰۴/۰۱/۰۱', 'end_date_shamsi' => '١٤٠٤/٠١/٣١', 'doc_type' => '1'];
        $chart = $this->get(route('archive_report3', $filters));
        $chart->assertOk()->assertViewHas('chartYear', 1404)
            ->assertViewHas('monthlyTotals', [1 => 1] + array_fill(2, 11, 0))
            ->assertSeeInOrder(['حمل', 'ثور', 'جوزا', 'سرطان', 'اسد', 'سنبله', 'میزان', 'عقرب', 'قوس', 'جدی', 'دلو', 'حوت']);

        $this->post(route('reportresult3'), $filters + ['preview' => '1'])
            ->assertRedirect(route('archive_report3', ['start_date_shamsi' => '1404/01/01', 'end_date_shamsi' => '1404/01/31', 'doc_type' => '1']));

        $download = $this->post(route('reportresult3'), $filters)->assertOk()->assertDownload('filtered-archives.xlsx');
        $workbook = IOFactory::load($download->baseResponse->getFile()->getPathname());
        $sheet = $workbook->getActiveSheet();
        $this->assertSame(2, $sheet->getHighestDataRow());
        $this->assertSame('2025-03-21', $sheet->getCell('A2')->getValue());
        $this->assertSame('=2+2', $sheet->getCell('B2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B2')->getDataType());
        $workbook->disconnectWorksheets();
    }

    public function test_document_report_rejects_invalid_jalali_dates_and_requires_permission(): void
    {
        $this->signInForReport(allowed: false);
        $this->get(route('archive_report3'))->assertForbidden();
        $this->post(route('reportresult3'))->assertForbidden();

        $this->signInForReport();
        $this->from(route('archive_report3'))
            ->post(route('reportresult3'), ['start_date_shamsi' => '1404/12/30'])
            ->assertRedirect(route('archive_report3'))->assertSessionHasErrors('start_date_shamsi');
        $this->from(route('archive_report3'))
            ->post(route('reportresult3'), ['start_date_shamsi' => '1404/02/01', 'end_date_shamsi' => '1404/01/01'])
            ->assertRedirect(route('archive_report3'))->assertSessionHasErrors('end_date_shamsi');
    }

    private function signInForReport(bool $allowed = true): void
    {
        $user = new User;
        $user->id = 10;
        $user->user_type = 3;
        $user->setRelation('roles', collect());
        $user->setRelation('permissions', $allowed
            ? collect([Permission::findOrCreate('archive_report', 'user')])
            : collect());
        $user->setRelation('grades', collect());
        $user->setRelation('departments', Department::hydrate([['id' => 11, 'department_type_id' => null]]));
        $this->actingAs($user);
    }
}
