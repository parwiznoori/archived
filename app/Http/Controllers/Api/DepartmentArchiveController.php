<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;

class DepartmentArchiveController extends Controller
{
    public function __invoke(Request $request, $university = null)
    {
        $departments = Department::forSelection()->orderBy('departments.name');

        if ($university) {
            $departments->where('departments.university_id', $university->id);
        }

        if ($request->q != '') {
            $departments->where('departments.name', 'like', '%'.$request->q.'%');
        }

        return $departments->get();
    }
}
