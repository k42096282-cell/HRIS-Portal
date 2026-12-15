<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Ats\ConvertCandidateToEmployeeAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\AtsCandidateResource;
use App\Models\AtsCandidate;
use Illuminate\Http\Request;

class AtsCandidateController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->user()->isHrAdmin()) {
            abort(403, 'Unauthorized');
        }

        return AtsCandidateResource::collection(AtsCandidate::latest()->paginate());
    }

    public function convert(Request $request, AtsCandidate $candidate, ConvertCandidateToEmployeeAction $action)
    {
        if (!$request->user()->isHrAdmin()) {
            abort(403, 'Unauthorized');
        }

        $data = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'department_id' => 'nullable|exists:departments,id',
            'position_id' => 'required|exists:positions,id',
            'role_id' => 'required|exists:roles,id',
            'employee_id' => 'required|string|unique:users,employee_id',
            'basic_salary' => 'required|numeric',
            'hire_date' => 'required|date',
        ]);

        if ($candidate->status === 'converted') {
            return response()->json(['message' => 'Candidate is already converted'], 400);
        }

        $result = $action->execute($candidate, $request->user(), $data);

        return response()->json([
            'message' => 'Candidate converted successfully',
            'user' => $result['user'],
            'temporary_password' => $result['temporary_password'],
            'temp_password' => $result['temporary_password'],
        ]);
    }
}
