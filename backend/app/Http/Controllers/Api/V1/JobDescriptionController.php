<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\JobDescription\SaveJobDescriptionAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\JobDescription\StoreJobDescriptionRequest;
use App\Http\Resources\JobDescriptionResource;
use App\Models\JobDescription;
use App\Repositories\Contracts\JobDescriptionRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class JobDescriptionController extends Controller
{
    public function __construct(
        protected JobDescriptionRepositoryInterface $jobDescriptionRepository,
        protected SaveJobDescriptionAction $saveJobDescriptionAction
    ) {}

    /**
     * View Job Description by ID or Position
     * Strictly programmatically enforced by JobDescriptionPolicy
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $jd = $this->jobDescriptionRepository->findById($id);

        if (!$jd) {
            abort(404, 'Job description not found.');
        }

        Gate::authorize('view', $jd);

        return response()->json([
            'job_description' => new JobDescriptionResource($jd->load('position.department.company')),
        ]);
    }

    /**
     * View Job Description by Position ID
     * Strictly programmatically enforced by JobDescriptionPolicy
     */
    public function showByPosition(Request $request, int $positionId): JsonResponse
    {
        $jd = $this->jobDescriptionRepository->findByPositionId($positionId);

        if (!$jd) {
            return response()->json([
                'message' => 'Job description not found for this position.',
                'job_description' => null,
            ], 404);
        }

        Gate::authorize('view', $jd);

        return response()->json([
            'job_description' => new JobDescriptionResource($jd->load('position.department.company')),
        ]);
    }

    /**
     * View Current User's Own Job Description
     */
    public function myJobDescription(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user->position_id) {
            return response()->json([
                'message' => 'No position assigned to the authenticated user.',
                'job_description' => null,
            ], 200);
        }

        $jd = $this->jobDescriptionRepository->findByPositionId($user->position_id);

        if (!$jd) {
            return response()->json([
                'message' => 'Job description has not yet been authored for your position.',
                'job_description' => null,
            ], 200);
        }

        Gate::authorize('view', $jd);

        return response()->json([
            'job_description' => new JobDescriptionResource($jd->load('position.department.company')),
        ]);
    }

    /**
     * Save (Create / Update) Job Description (HR / Super Admin only)
     */
    public function storeOrUpdate(StoreJobDescriptionRequest $request): JsonResponse
    {
        Gate::authorize('create', JobDescription::class);

        $jd = $this->saveJobDescriptionAction->execute(
            positionId: (int)$request->input('position_id'),
            data: $request->validated()
        );

        return response()->json([
            'message' => 'Job description saved successfully.',
            'job_description' => new JobDescriptionResource($jd->load('position.department.company')),
        ], 201);
    }

    /**
     * Download or retrieve current user's job description file / spec
     */
    public function downloadMyJd(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user->position_id) {
            return response()->json([
                'message' => 'No position assigned to the authenticated user.',
                'has_file' => false,
                'job_description' => null,
            ], 404);
        }

        $jd = $this->jobDescriptionRepository->findByPositionId($user->position_id);
        $reg = \App\Models\JobTitleRegistry::where('position_id', $user->position_id)->first();

        $fileUrl = $jd?->file_url ?: $reg?->jd_file_url;
        $fileName = $jd?->file_name ?: $reg?->jd_file_name ?: ($user->position?->title . '_JobDescription.pdf');

        return response()->json([
            'position_id' => $user->position_id,
            'title' => $user->position?->title,
            'has_file' => (bool)$fileUrl,
            'file_url' => $fileUrl,
            'file_name' => $fileName,
            'job_description' => $jd ? new JobDescriptionResource($jd->load('position.department.company')) : null,
        ]);
    }
}
