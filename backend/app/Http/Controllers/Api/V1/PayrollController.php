<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Payroll\RunPayrollAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\RunPayrollRequest;
use App\Http\Resources\PayrollResource;
use App\Models\Payroll;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Payroll::with(['user:id,name,employee_id,company_id,department']);

        if (!$user->isHrAdmin()) {
            $query->where('user_id', $user->id);
        }

        if ($request->has('month')) {
            $query->where('payroll_month', $request->month);
        }

        return PayrollResource::collection($query->latest()->paginate());
    }

    public function run(RunPayrollRequest $request, RunPayrollAction $action)
    {
        if (!$request->user()->isHrAdmin()) {
            abort(403, 'Unauthorized');
        }

        $count = $action->execute($request->validated('payroll_month'), $request->validated('company_id'), $request->user());

        return response()->json(['message' => 'Payroll processed', 'count' => $count]);
    }

    public function show(Request $request, Payroll $payroll)
    {
        if (!$request->user()->isHrAdmin() && $payroll->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized');
        }

        return new PayrollResource($payroll->load('user'));
    }
}
