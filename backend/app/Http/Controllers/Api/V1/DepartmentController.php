<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DepartmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Department::query();
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->input('company_id'));
        }
        return response()->json($query->get());
    }
}
