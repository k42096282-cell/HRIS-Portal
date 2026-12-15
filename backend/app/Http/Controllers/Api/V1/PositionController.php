<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Position;
use App\Models\Department;
use App\Models\Company;
use App\Models\User;
use App\Models\JobDescription;
use App\Models\JobTitleRegistry;
use App\Http\Resources\JobDescriptionResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PositionController extends Controller
{
    /**
     * GET /api/v1/positions
     */
    public function index(Request $request): JsonResponse
    {
        $query = Position::with(['department.company', 'users', 'jobDescription', 'reportsTo']);

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->input('department_id'));
        }

        if ($request->filled('company_id') && $request->input('company_id') !== 'all') {
            $companyId = $request->input('company_id');
            $query->whereHas('department', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            });
        }

        return response()->json($query->get());
    }

    /**
     * GET /api/v1/positions/{id}
     */
    public function show(int $id): JsonResponse
    {
        $position = Position::with(['department.company', 'users', 'jobDescription', 'reportsTo', 'directReports.users'])->findOrFail($id);
        return response()->json($position);
    }

    /**
     * POST /api/v1/positions
     * Create a new position with immediate synchronization to job_titles_registry and optional JD
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'department_id' => 'nullable|exists:departments,id',
            'department_name' => 'nullable|string|max:255',
            'company_id' => 'nullable|exists:companies,id',
            'reports_to_position_id' => 'nullable|exists:positions,id',
            'user_id' => 'nullable|exists:users,id',
            'job_description' => 'nullable|array',
            'job_description.content_markdown' => 'nullable|string',
            'job_description.key_responsibilities' => 'nullable|array',
            'job_description.required_skills' => 'nullable|array',
        ]);

        $companyId = $validated['company_id'] ?? 1;

        if (!empty($validated['department_id'])) {
            $departmentId = $validated['department_id'];
            $dept = Department::find($departmentId);
        } elseif (!empty($validated['department_name'])) {
            $dept = Department::firstOrCreate(
                ['name' => $validated['department_name'], 'company_id' => $companyId]
            );
            $departmentId = $dept->id;
        } else {
            $dept = Department::where('company_id', $companyId)->first() ?? Department::first();
            $departmentId = $dept ? $dept->id : 1;
        }

        $position = Position::create([
            'title' => $validated['title'],
            'department_id' => $departmentId,
            'reports_to_position_id' => $validated['reports_to_position_id'] ?? null,
        ]);

        // Assign user if provided
        if (!empty($validated['user_id'])) {
            User::where('id', $validated['user_id'])->update(['position_id' => $position->id]);
        }

        // Create initial JD
        $jdData = $validated['job_description'] ?? [];
        $jd = JobDescription::create([
            'position_id' => $position->id,
            'content_markdown' => $jdData['content_markdown'] ?? ("### Role Purpose\nLead, manage, and coordinate functional workflows for {$position->title}.\n\n### Core Mission\nEnsure organizational excellence and compliance with The Bridge Holding Co. directives."),
            'key_responsibilities' => $jdData['key_responsibilities'] ?? [
                "Execute and monitor assigned functional duties for {$position->title}.",
                "Supervise daily deliverables and maintain department compliance standards.",
                "Collaborate with direct leadership and organizational stakeholders."
            ],
            'required_skills' => $jdData['required_skills'] ?? [
                "Functional Leadership",
                "Effective Communication",
                "Problem Solving & Execution"
            ],
        ]);

        // Auto-synchronize to JobTitleRegistry
        JobTitleRegistry::updateOrCreate(
            ['position_id' => $position->id],
            [
                'company_id'   => $companyId,
                'job_title_en' => $position->title,
                'job_title_ar' => $position->title,
                'division'     => $dept?->name ?? 'Corporate Operations',
                'department'   => $dept?->name ?? 'Corporate Operations',
                'section'      => 'General Section',
                'unit'         => 'General Unit',
                'job_level'    => 'Officer',
            ]
        );

        return response()->json([
            'message' => 'Position created and synchronized successfully.',
            'position' => $position->fresh(['department.company', 'users', 'jobDescription', 'reportsTo']),
        ], 201);
    }

    /**
     * PUT /api/v1/positions/{position}
     * Update position title, hierarchy, employee assignment, and full job description
     */
    public function update(Request $request, Position $position): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'department_id' => 'nullable|exists:departments,id',
            'department_name' => 'nullable|string|max:255',
            'company_id' => 'nullable|exists:companies,id',
            'reports_to_position_id' => 'nullable',
            'user_id' => 'nullable',
            'job_description' => 'nullable|array',
            'job_description.content_markdown' => 'nullable|string',
            'job_description.key_responsibilities' => 'nullable|array',
            'job_description.required_skills' => 'nullable|array',
        ]);

        // Prevent self-reporting
        if (isset($validated['reports_to_position_id']) && (int)$validated['reports_to_position_id'] === (int)$position->id) {
            return response()->json(['message' => 'Position cannot report to itself.'], 422);
        }

        // Update department if requested
        if (!empty($validated['department_id'])) {
            $position->department_id = $validated['department_id'];
        } elseif (!empty($validated['department_name'])) {
            $companyId = $validated['company_id'] ?? $position->department?->company_id ?? 1;
            $dept = Department::firstOrCreate(
                ['name' => $validated['department_name'], 'company_id' => $companyId]
            );
            $position->department_id = $dept->id;
        }

        if (isset($validated['title'])) {
            $position->title = $validated['title'];
        }

        if (array_key_exists('reports_to_position_id', $validated)) {
            $position->reports_to_position_id = $validated['reports_to_position_id'] ? (int)$validated['reports_to_position_id'] : null;
        }

        $position->save();

        // Manage assigned user
        if (array_key_exists('user_id', $validated)) {
            User::where('position_id', $position->id)->update(['position_id' => null]);
            if (!empty($validated['user_id'])) {
                User::where('id', $validated['user_id'])->update(['position_id' => $position->id]);
            }
        }

        // Update Job Description
        if (isset($validated['job_description'])) {
            $jdData = $validated['job_description'];
            $jd = $position->jobDescription ?: new JobDescription(['position_id' => $position->id]);
            if (isset($jdData['content_markdown'])) {
                $jd->content_markdown = $jdData['content_markdown'];
            }
            if (isset($jdData['key_responsibilities'])) {
                $jd->key_responsibilities = array_values(array_filter($jdData['key_responsibilities']));
            }
            if (isset($jdData['required_skills'])) {
                $jd->required_skills = array_values(array_filter($jdData['required_skills']));
            }
            $jd->save();
        }

        // Sync to JobTitleRegistry
        JobTitleRegistry::where('position_id', $position->id)->update([
            'job_title_en' => $position->title,
            'department'   => $position->department?->name ?? 'Corporate Operations',
        ]);

        return response()->json([
            'message' => 'Position and Job Description updated successfully.',
            'position' => $position->fresh(['department.company', 'users', 'jobDescription', 'reportsTo']),
        ]);
    }

    /**
     * POST /api/v1/positions/{id}/attach-file
     * Attach an uploaded Job Description document (PDF) to the position
     */
    public function attachFile(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:pdf|max:20480',
        ]);

        $position = Position::findOrFail($id);
        $file = $request->file('file');
        $fileName = $file->getClientOriginalName();
        $path = $file->store('job_descriptions', 'public');
        $fileUrl = '/storage/' . $path;

        $jd = $position->jobDescription ?: new JobDescription(['position_id' => $position->id]);
        $jd->file_url = $fileUrl;
        $jd->file_name = $fileName;
        $jd->save();

        JobTitleRegistry::where('position_id', $position->id)->update([
            'jd_file_url'  => $fileUrl,
            'jd_file_name' => $fileName,
        ]);

        return response()->json([
            'message'         => 'Job description file attached successfully.',
            'file_url'        => $fileUrl,
            'file_name'       => $fileName,
            'job_description' => new JobDescriptionResource($jd->load('position.department.company')),
        ]);
    }

    /**
     * GET /api/v1/positions/{id}/download-jd
     */
    public function downloadJd(Request $request, int $id): JsonResponse
    {
        $position = Position::with(['jobDescription', 'department.company'])->findOrFail($id);
        $jd = $position->jobDescription;

        $reg = JobTitleRegistry::where('position_id', $id)->first();
        $fileUrl = $jd?->file_url ?: $reg?->jd_file_url;
        $fileName = $jd?->file_name ?: $reg?->jd_file_name ?: ($position->title . '_JobDescription.pdf');

        return response()->json([
            'position_id'     => $position->id,
            'title'           => $position->title,
            'has_file'        => (bool)$fileUrl,
            'file_url'        => $fileUrl,
            'file_name'       => $fileName,
            'job_description' => $jd ? new JobDescriptionResource($jd) : null,
        ]);
    }

    /**
     * DELETE /api/v1/positions/{position}
     */
    public function destroy(Position $position): JsonResponse
    {
        // Re-parent direct reports to deleted position's parent
        Position::where('reports_to_position_id', $position->id)
            ->update(['reports_to_position_id' => $position->reports_to_position_id]);

        // Unlink users
        User::where('position_id', $position->id)->update(['position_id' => null]);

        // Delete JD & registry link
        $position->jobDescription()?->delete();
        JobTitleRegistry::where('position_id', $position->id)->delete();

        $position->delete();

        return response()->json(['message' => 'Position deleted successfully.']);
    }
}
