<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Resignations\CalculateEosgAction;
use App\Actions\Resignations\FileResignationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Resignations\FileResignationRequest;
use App\Http\Resources\ResignationResource;
use App\Models\Asset;
use App\Models\Resignation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ResignationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Resignation::with('user');

        if (!$user->isHrAdmin()) {
            $query->where('user_id', $user->id);
        }

        return ResignationResource::collection($query->latest()->paginate());
    }

    public function store(FileResignationRequest $request, FileResignationAction $action)
    {
        $resignation = $action->execute($request->user(), $request->validated());

        return new ResignationResource($resignation->load('user'));
    }

    public function show(Request $request, Resignation $resignation)
    {
        if (!$request->user()->isHrAdmin() && $resignation->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized');
        }

        return new ResignationResource($resignation->load('user'));
    }

    /**
     * Employee confirms returning entrusted company assets
     */
    public function confirmAssetReturn(Request $request, Resignation $resignation): JsonResponse
    {
        $user = $request->user();
        if ($resignation->user_id !== $user->id && !$user->isHrAdmin()) {
            abort(403, 'Unauthorized');
        }

        $validated = $request->validate([
            'returned_assets' => 'required|array',
            'notes' => 'nullable|string|max:500',
        ]);

        $resignation->update([
            'assets_returned_json' => [
                'items' => $validated['returned_assets'],
                'notes' => $validated['notes'] ?? null,
                'confirmed_by' => $user->id,
            ],
            'assets_confirmed_at' => now(),
        ]);

        return response()->json([
            'message' => 'Asset return confirmed successfully and logged for department clearance.',
            'resignation' => new ResignationResource($resignation->fresh('user')),
        ]);
    }

    public function updateClearance(Request $request, Resignation $resignation)
    {
        if (!$request->user()->isHrAdmin()) {
            abort(403, 'Unauthorized');
        }

        $data = $request->validate([
            'department' => 'required|in:it,finance,hr,assets,operations',
            'cleared' => 'required|boolean'
        ]);

        $checklist = $resignation->clearance_checklist_json ?? [];
        $checklist[$data['department']] = $data['cleared'];
        
        $resignation->clearance_checklist_json = $checklist;
        
        // If all cleared, update status to completed
        $allCleared = collect(['it', 'finance', 'hr', 'assets', 'operations'])
            ->every(fn($dept) => !empty($checklist[$dept]));

        if ($allCleared) {
            $resignation->status = 'completed';
        } else {
            $resignation->status = 'in_clearance';
        }

        $resignation->save();

        return new ResignationResource($resignation->load('user'));
    }

    public function calculateEosg(Request $request, User $user, CalculateEosgAction $action)
    {
        if (!$request->user()->isHrAdmin() && $request->user()->id !== $user->id) {
            abort(403, 'Unauthorized');
        }

        $amount = $action->execute($user);

        return response()->json(['eosg_amount' => $amount]);
    }
}
