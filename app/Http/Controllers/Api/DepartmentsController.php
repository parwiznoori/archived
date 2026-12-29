<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;

class DepartmentsController extends Controller
{
    public function __invoke(Request $request, ?string $universities = null)
    {
        $departments = Department::forSelection()->orderBy('departments.name');

        if ($universities !== null) {
            $universityIds = explode(',', $universities);
            if (! in_array('-1', $universityIds, true)) {
                $departments->whereIn('departments.university_id', array_filter($universityIds, 'ctype_digit'));
            }
        }

        if ($request->q != '') {
            $departments->where('departments.name', 'like', '%'.$request->q.'%');
        }

        return $departments->get();
    }
}
