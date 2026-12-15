<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Announcements\AcknowledgeAnnouncementAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\AnnouncementResource;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        
        $query = Announcement::with([
            'company:id,name',
            'author:id,name,employee_id'
        ])
            ->where(function ($q) use ($user) {
                $q->whereNull('company_id')
                  ->orWhere('company_id', $user->company_id);
            })
            ->when($request->filled('category') && $request->category !== 'all', fn($q) => $q->where('category', $request->input('category')));

        return AnnouncementResource::collection($query->latest('published_at')->paginate(20));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && !$user->hasPermission('announcements.publish') && !$user->hasPermission('announcements.manage')) {
            abort(403, 'Unauthorized');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'summary' => 'nullable|string|max:500',
            'content' => 'required|string',
            'category' => 'nullable|string|in:policy,circular,article,newsletter,news',
            'priority' => 'nullable|string|in:normal,important,critical',
            'requires_acknowledgement' => 'nullable|boolean',
            'company_id' => 'nullable|exists:companies,id',
            'pdf_file' => 'nullable|file|mimes:pdf|max:15360',
            'image' => 'nullable|image|max:5120',
        ]);

        $pdfUrl = null;
        $pdfName = null;
        if ($request->hasFile('pdf_file')) {
            $file = $request->file('pdf_file');
            $path = $file->store('announcements/pdf', 'public');
            $pdfUrl = asset('storage/' . $path);
            $pdfName = $file->getClientOriginalName();
        }

        $imageUrl = null;
        if ($request->hasFile('image')) {
            $imageFile = $request->file('image');
            $imgPath = $imageFile->store('announcements/images', 'public');
            $imageUrl = asset('storage/' . $imgPath);
        }

        $announcement = Announcement::create([
            'created_by' => $user->id,
            'company_id' => $validated['company_id'] ?? null,
            'title' => $validated['title'],
            'summary' => $validated['summary'] ?? null,
            'content' => $validated['content'],
            'category' => $validated['category'] ?? 'circular',
            'priority' => $validated['priority'] ?? 'normal',
            'pdf_file_url' => $pdfUrl,
            'pdf_file_name' => $pdfName,
            'image_url' => $imageUrl,
            'requires_acknowledgement' => !empty($validated['requires_acknowledgement']),
            'published_at' => now(),
        ]);

        // Asynchronously dispatch notifications to all target company employees in the background
        $targetUserIds = \App\Models\User::query()
            ->when(!empty($validated['company_id']), fn($q) => $q->where('company_id', $validated['company_id']))
            ->where('status', 'active')
            ->pluck('id')
            ->toArray();

        if (!empty($targetUserIds)) {
            \App\Jobs\DispatchBulkNotificationJob::dispatch(
                $targetUserIds,
                'announcement',
                $announcement->title,
                $announcement->summary ?: substr(strip_tags($announcement->content), 0, 100),
                '/announcements',
                $announcement->priority,
                $user->id,
                'announcement'
            );
        }

        return new AnnouncementResource($announcement->load(['company', 'author']));
    }

    public function update(Request $request, Announcement $announcement)
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && !$user->hasPermission('announcements.publish') && !$user->hasPermission('announcements.manage')) {
            abort(403, 'Unauthorized');
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'summary' => 'nullable|string|max:500',
            'content' => 'sometimes|required|string',
            'category' => 'nullable|string|in:policy,circular,article,newsletter,news',
            'priority' => 'nullable|string|in:normal,important,critical',
            'requires_acknowledgement' => 'nullable|boolean',
            'pdf_file' => 'nullable|file|mimes:pdf|max:15360',
            'image' => 'nullable|image|max:5120',
        ]);

        if ($request->hasFile('pdf_file')) {
            $file = $request->file('pdf_file');
            $path = $file->store('announcements/pdf', 'public');
            $validated['pdf_file_url'] = asset('storage/' . $path);
            $validated['pdf_file_name'] = $file->getClientOriginalName();
        }

        if ($request->hasFile('image')) {
            $imageFile = $request->file('image');
            $imgPath = $imageFile->store('announcements/images', 'public');
            $validated['image_url'] = asset('storage/' . $imgPath);
        }

        $announcement->update($validated);

        return new AnnouncementResource($announcement->fresh(['company', 'author']));
    }

    public function destroy(Request $request, Announcement $announcement): JsonResponse
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && !$user->hasPermission('announcements.publish') && !$user->hasPermission('announcements.manage')) {
            abort(403, 'Unauthorized');
        }

        $announcement->delete();

        return response()->json(['message' => 'Announcement deleted successfully']);
    }

    public function show(Request $request, Announcement $announcement)
    {
        return new AnnouncementResource($announcement->load(['company', 'author']));
    }

    public function acknowledge(Request $request, Announcement $announcement, AcknowledgeAnnouncementAction $action)
    {
        if (!$announcement->requires_acknowledgement) {
            return response()->json(['message' => 'Acknowledgement not required for this announcement'], 400);
        }

        $action->execute($announcement, $request->user(), $request->ip());

        return response()->json(['message' => 'Announcement acknowledged']);
    }
}
