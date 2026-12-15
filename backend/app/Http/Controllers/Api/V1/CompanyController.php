<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class CompanyController extends Controller
{
    public function index(): JsonResponse
    {
        // High-frequency query cached for 60 minutes
        $companies = Cache::remember('core:companies_list', 3600, function () {
            return Company::select(['id', 'name', 'name_ar', 'short_code', 'industry', 'created_at'])
                ->orderBy('name')
                ->get();
        });

        return response()->json($companies);
    }

    public function store(\Illuminate\Http\Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:255|unique:companies,name',
            'name_ar'    => 'nullable|string|max:255',
            'short_code' => 'nullable|string|max:20|unique:companies,short_code',
            'address'    => 'nullable|string|max:500',
            'phone'      => 'nullable|string|max:50',
            'email'      => 'nullable|email|max:255',
            'cr_number'  => 'nullable|string|max:100',
            'industry'   => 'nullable|string|max:150',
            'logo_url'   => 'nullable|url|max:500',
        ]);
        $company = Company::create($validated);
        Cache::forget('core:companies_list');
        return response()->json(['message' => 'Company created.', 'data' => $company], 201);
    }

    public function update(\Illuminate\Http\Request $request, Company $company): JsonResponse
    {
        $validated = $request->validate([
            'name'       => 'sometimes|required|string|max:255|unique:companies,name,' . $company->id,
            'name_ar'    => 'nullable|string|max:255',
            'short_code' => 'nullable|string|max:20|unique:companies,short_code,' . $company->id,
            'address'    => 'nullable|string|max:500',
            'phone'      => 'nullable|string|max:50',
            'email'      => 'nullable|email|max:255',
            'cr_number'  => 'nullable|string|max:100',
            'industry'   => 'nullable|string|max:150',
            'logo_url'   => 'nullable|url|max:500',
        ]);
        $company->update($validated);
        Cache::forget('core:companies_list');
        return response()->json(['message' => 'Company updated.', 'data' => $company]);
    }

    public function destroy(Company $company): JsonResponse
    {
        $company->delete();
        Cache::forget('core:companies_list');
        return response()->json(['message' => 'Company deleted.']);
    }
}
