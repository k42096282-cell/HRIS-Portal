<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\JobTitleRegistry;
use App\Models\Company;
use App\Models\Position;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class JobTitleRegistryController extends Controller
{
    /**
     * List all job title registry entries.
     * Supports optional ?company_id filter.
     */
    public function index(Request $request): JsonResponse
    {
        $query = JobTitleRegistry::with(['company', 'position'])
            ->when($request->company_id, fn($q) => $q->where('company_id', $request->company_id))
            ->when($request->search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('job_title_en', 'like', "%{$search}%")
                        ->orWhere('job_title_ar', 'like', "%{$search}%")
                        ->orWhere('division', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%")
                        ->orWhere('section', 'like', "%{$search}%")
                        ->orWhere('unit', 'like', "%{$search}%");
                });
            })
            ->orderBy('company_id')
            ->orderBy('division')
            ->orderBy('department')
            ->orderBy('job_title_en');

        return response()->json($query->paginate(50));
    }

    /**
     * Store a new job title registry entry with optional PDF upload.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_id'                      => 'required|exists:companies,id',
            'division'                        => 'nullable|string|max:150',
            'department'                      => 'nullable|string|max:150',
            'section'                         => 'nullable|string|max:150',
            'unit'                            => 'nullable|string|max:150',
            'job_title_en'                    => 'required|string|max:255',
            'job_title_ar'                    => 'nullable|string|max:255',
            'job_level'                       => 'nullable|string|max:50',
            'default_direct_manager_title_id' => 'nullable|integer',
            'jd_pdf'                          => 'nullable|file|mimes:pdf|max:10240', // max 10MB
        ]);

        if ($request->hasFile('jd_pdf')) {
            $file = $request->file('jd_pdf');
            $path = $file->store('job_descriptions', 'public');
            $validated['jd_file_url'] = '/storage/' . $path;
            $validated['jd_file_name'] = $file->getClientOriginalName();
        }

        // Also ensure a corresponding Position exists or link it
        $position = Position::firstOrCreate(
            ['title' => $validated['job_title_en']],
            ['department_id' => null]
        );
        $validated['position_id'] = $position->id;

        $entry = JobTitleRegistry::create($validated);

        return response()->json([
            'message' => 'Job title created successfully.',
            'data'    => $entry->load('company', 'position'),
        ], 201);
    }

    /**
     * Show a single entry.
     */
    public function show(JobTitleRegistry $jobTitleRegistry): JsonResponse
    {
        return response()->json($jobTitleRegistry->load('company', 'position'));
    }

    /**
     * Update a job title registry entry.
     */
    public function update(Request $request, JobTitleRegistry $jobTitleRegistry): JsonResponse
    {
        $validated = $request->validate([
            'company_id'                      => 'sometimes|exists:companies,id',
            'division'                        => 'nullable|string|max:150',
            'department'                      => 'nullable|string|max:150',
            'section'                         => 'nullable|string|max:150',
            'unit'                            => 'nullable|string|max:150',
            'job_title_en'                    => 'sometimes|required|string|max:255',
            'job_title_ar'                    => 'nullable|string|max:255',
            'job_level'                       => 'nullable|string|max:50',
            'default_direct_manager_title_id' => 'nullable|integer',
            'jd_pdf'                          => 'nullable|file|mimes:pdf|max:10240',
        ]);

        if ($request->hasFile('jd_pdf')) {
            // Delete old file if exists
            if ($jobTitleRegistry->jd_file_url) {
                $oldPath = str_replace('/storage/', '', $jobTitleRegistry->jd_file_url);
                Storage::disk('public')->delete($oldPath);
            }
            $file = $request->file('jd_pdf');
            $path = $file->store('job_descriptions', 'public');
            $validated['jd_file_url'] = '/storage/' . $path;
            $validated['jd_file_name'] = $file->getClientOriginalName();
        }

        if (isset($validated['job_title_en'])) {
            $position = Position::firstOrCreate(
                ['title' => $validated['job_title_en']],
                ['department_id' => null]
            );
            $validated['position_id'] = $position->id;
        }

        $jobTitleRegistry->update($validated);

        return response()->json([
            'message' => 'Job title updated successfully.',
            'data'    => $jobTitleRegistry->load('company', 'position'),
        ]);
    }

    /**
     * Delete a job title registry entry.
     */
    public function destroy(JobTitleRegistry $jobTitleRegistry): JsonResponse
    {
        if ($jobTitleRegistry->jd_file_url) {
            $oldPath = str_replace('/storage/', '', $jobTitleRegistry->jd_file_url);
            Storage::disk('public')->delete($oldPath);
        }
        $jobTitleRegistry->delete();
        return response()->json(['message' => 'Job title deleted.']);
    }

    /**
     * Cascade endpoint: returns taxonomy data for a specific company or all companies
     * to auto-fill the Add/Edit Employee modal.
     */
    public function cascade(Request $request): JsonResponse
    {
        $companyId = $request->query('company_id');

        $divisions = JobTitleRegistry::when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->whereNotNull('division')->where('division', '!=', '')->distinct()->pluck('division');

        $departments = JobTitleRegistry::when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->whereNotNull('department')->where('department', '!=', '')->distinct()->pluck('department');

        $sections = JobTitleRegistry::when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->whereNotNull('section')->where('section', '!=', '')->distinct()->pluck('section');

        $units = JobTitleRegistry::when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->whereNotNull('unit')->where('unit', '!=', '')->distinct()->pluck('unit');

        $titles = JobTitleRegistry::when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->select(
                'id',
                'company_id',
                'job_title_en',
                'job_title_ar',
                'division',
                'department',
                'section',
                'unit',
                'job_level',
                'position_id',
                'jd_file_url',
                'jd_file_name'
            )
            ->orderBy('job_title_en')
            ->get();

        return response()->json([
            'divisions'   => $divisions,
            'departments' => $departments,
            'sections'    => $sections,
            'units'       => $units,
            'titles'      => $titles,
        ]);
    }

    /**
     * POST /api/v1/job-titles-registry/import-csv
     * Bulk import job titles from CSV file or rows array.
     * Expected columns: Job Title, Company, Division, Department, Section, Unit, Job Grade
     */
    public function importCsv(Request $request): JsonResponse
    {
        $rows = [];

        if ($request->hasFile('csv_file')) {
            $file = $request->file('csv_file');
            $handle = fopen($file->getRealPath(), 'r');
            if ($handle !== false) {
                $header = fgetcsv($handle);
                $cleanHeaders = array_map(function ($h) {
                    return strtolower(trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', (string)$h)));
                }, $header ?: []);

                while (($data = fgetcsv($handle)) !== false) {
                    if (empty(array_filter($data))) continue;
                    $row = [];
                    foreach ($cleanHeaders as $idx => $key) {
                        $row[$key] = trim($data[$idx] ?? '');
                    }
                    $rows[] = $row;
                }
                fclose($handle);
            }
        } elseif ($request->has('rows') && is_array($request->input('rows'))) {
            $rows = $request->input('rows');
        } else {
            return response()->json(['message' => 'No CSV file or rows provided.'], 422);
        }

        if (empty($rows)) {
            return response()->json(['message' => 'The uploaded CSV file is empty or formatted incorrectly.'], 422);
        }

        $allCompanies = Company::all()->keyBy(fn($c) => strtolower(trim($c->name)));
        $firstCompany = Company::first();

        $importedCount = 0;

        foreach ($rows as $item) {
            $title = $item['job title'] ?? $item['job_title'] ?? $item['title'] ?? $item['المسمى الوظيفي'] ?? $item['job_title_en'] ?? '';
            if (empty($title)) continue;

            $companyName = strtolower(trim($item['company'] ?? $item['الشركة'] ?? ''));
            $company = $allCompanies[$companyName] ?? $firstCompany;
            $companyId = $company ? $company->id : 1;

            $division = $item['division'] ?? $item['الإدارة'] ?? $item['division / administration'] ?? '';
            $department = $item['department'] ?? $item['القسم'] ?? 'Corporate Operations';
            $section = $item['section'] ?? $item['الشعبة'] ?? 'General Section';
            $unit = $item['unit'] ?? $item['الوحدة'] ?? 'General Unit';
            $jobGrade = $item['job grade'] ?? $item['job_grade'] ?? $item['grade'] ?? $item['المرتبة'] ?? $item['job_level'] ?? 'Officer';

            $deptModel = \App\Models\Department::firstOrCreate(
                ['name' => $department ?: 'Corporate Operations', 'company_id' => $companyId]
            );

            $position = Position::firstOrCreate(
                ['title' => $title],
                ['department_id' => $deptModel->id]
            );

            JobTitleRegistry::updateOrCreate(
                ['position_id' => $position->id],
                [
                    'company_id'   => $companyId,
                    'job_title_en' => $title,
                    'job_title_ar' => $item['job_title_ar'] ?? $item['المسمى بالعربية'] ?? $title,
                    'division'     => $division,
                    'department'   => $department,
                    'section'      => $section,
                    'unit'         => $unit,
                    'job_level'    => $jobGrade,
                ]
            );

            $importedCount++;
        }

        return response()->json([
            'message' => "Successfully imported {$importedCount} job titles.",
            'imported_count' => $importedCount,
        ]);
    }
}
