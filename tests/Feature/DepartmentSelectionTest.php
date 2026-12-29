<?php

namespace Tests\Feature;

use App\Models\Department;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DepartmentSelectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'department_selection_test',
            'database.connections.department_selection_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);

        foreach (['universities', 'faculties', 'department_types', 'departments'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) use ($tableName) {
                $table->increments('id');
                $table->string('name');
                $table->softDeletes();

                if ($tableName === 'departments') {
                    $table->unsignedInteger('university_id');
                    $table->unsignedInteger('faculty_id')->nullable();
                    $table->unsignedInteger('department_type_id')->nullable();
                }
            });
        }

        Schema::create('university_users', function (Blueprint $table) {
            $table->unsignedInteger('university_id');
            $table->unsignedInteger('user_id');
            $table->timestamps();
        });

        DB::table('universities')->insert([
            ['id' => 1, 'name' => 'پوهنتون آزمایشی 1'],
            ['id' => 2, 'name' => 'پوهنتون آزمایشی 2'],
        ]);
        DB::table('university_users')->insert(['university_id' => 1, 'user_id' => 10]);
        DB::table('faculties')->insert(['id' => 1, 'name' => 'علوم']);
        DB::table('department_types')->insert([
            ['id' => 1, 'name' => 'روزانه'],
            ['id' => 2, 'name' => ' '],
        ]);
        DB::table('departments')->insert([
            ['id' => 11, 'name' => 'آزمایش A1', 'university_id' => 1, 'faculty_id' => 1, 'department_type_id' => null, 'deleted_at' => null],
            ['id' => 12, 'name' => 'آزمایش A2', 'university_id' => 1, 'faculty_id' => 1, 'department_type_id' => 1, 'deleted_at' => null],
            ['id' => 13, 'name' => 'آزمایش A3', 'university_id' => 1, 'faculty_id' => 1, 'department_type_id' => 2, 'deleted_at' => null],
            ['id' => 14, 'name' => 'آزمایش A4', 'university_id' => 2, 'faculty_id' => null, 'department_type_id' => null, 'deleted_at' => null],
            ['id' => 15, 'name' => 'آزمایش A5', 'university_id' => 1, 'faculty_id' => 1, 'department_type_id' => null, 'deleted_at' => '2024-01-01 00:00:00'],
            ['id' => 16, 'name' => 'آزمایش A6', 'university_id' => 1, 'faculty_id' => null, 'department_type_id' => null, 'deleted_at' => null],
        ]);

        $user = new User;
        $user->id = 10;
        $user->user_type = 3;
        $user->setRelation('roles', collect());
        $user->setRelation('departments', collect());
        $this->actingAs($user);
    }

    public function test_department_lookups_show_labels_when_the_type_is_missing(): void
    {
        $filter = ['q' => 'آزمایش'];
        $expected = [
            ['id' => 11, 'text' => 'آزمایش A1 [ پوهنځی : علوم]'],
            ['id' => 12, 'text' => 'آزمایش A2 [ پوهنځی : علوم] (روزانه)'],
            ['id' => 13, 'text' => 'آزمایش A3 [ پوهنځی : علوم]'],
        ];

        $this->getJson(route('api.departments', ['faculties' => '1,2'] + $filter))
            ->assertOk()->assertExactJson([...$expected, ['id' => 16, 'text' => 'آزمایش A6']]);
        $this->getJson(route('api.departmentArchive', ['university' => 1] + $filter))
            ->assertOk()->assertExactJson([...$expected, ['id' => 16, 'text' => 'آزمایش A6']]);
        $this->getJson(route('api.departmentByFacultyArchive', ['university_id' => 1, 'faculty_id' => [1]] + $filter))
            ->assertOk()->assertExactJson($expected);

        $this->assertSame($expected[0]['text'], Department::forSelection()->where('departments.id', 11)->pluck('text', 'id')->get(11));
    }

    public function test_department_lookups_reject_departments_outside_the_users_university(): void
    {
        $this->getJson(route('api.departments', ['faculties' => 2]))->assertOk()->assertExactJson([]);
        $this->getJson(route('api.departmentArchive', ['university' => 2]))->assertOk()->assertExactJson([]);
        $this->getJson(route('api.departmentByFacultyArchive', ['university_id' => 2]))->assertOk()->assertExactJson([]);
    }
}
