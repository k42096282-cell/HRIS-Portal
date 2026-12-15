<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\EmployeeDocument;
use App\Models\EmployeeMedicalRecord;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EmployeeDossierController extends Controller
{
    /**
     * Get 360 employee card details including documents and medical info
     */
    public function show(Request $request, User $user): JsonResponse
    {
        $this->authorizeAccess($request, $user);

        $user->load([
            'company',
            'position.department',
            'directManager',
            'jobTitleRegistry',
            'documents.uploader:id,name',
            'medicalRecord.updater:id,name',
        ]);

        return response()->json([
            'user' => new UserResource($user),
            'documents' => $user->documents,
            'medical_record' => $user->medicalRecord,
        ]);
    }

    /**
     * Upload an employee document
     */
    public function uploadDocument(Request $request, User $user): JsonResponse
    {
        $this->authorizeManage($request, $user);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'document_type' => 'required|string|max:100',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp,docx|max:20480', // strictly allowed document and image types up to 20MB
            'expiry_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        $file = $request->file('file');
        $fileName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '-' . time() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs("employee_documents/{$user->id}", $fileName, 'public');

        $document = EmployeeDocument::create([
            'user_id' => $user->id,
            'title' => $validated['title'],
            'document_type' => $validated['document_type'],
            'file_name' => $file->getClientOriginalName(),
            'file_path' => Storage::url($path),
            'file_size' => round($file->getSize() / 1024, 2) . ' KB',
            'file_mime' => $file->getMimeType(),
            'expiry_date' => $validated['expiry_date'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'uploaded_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'تم رفع المستند بنجاح وحفظه في ملف الموظف.',
            'document' => $document->load('uploader:id,name'),
        ], 201);
    }

    /**
     * Delete an employee document
     */
    public function deleteDocument(Request $request, User $user, EmployeeDocument $document): JsonResponse
    {
        $this->authorizeManage($request, $user);

        if ($document->user_id !== $user->id) {
            abort(404);
        }

        $document->delete();

        return response()->json([
            'message' => 'تم حذف المستند بنجاح من ملف الموظف.',
        ]);
    }

    /**
     * Update employee medical and health profile
     */
    public function updateMedicalRecord(Request $request, User $user): JsonResponse
    {
        $this->authorizeManage($request, $user);

        $validated = $request->validate([
            'blood_group' => 'nullable|string|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'chronic_diseases' => 'nullable|string',
            'allergies' => 'nullable|string',
            'regular_medications' => 'nullable|string',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:50',
            'emergency_contact_relation' => 'nullable|string|max:100',
            'medical_notes' => 'nullable|string',
        ]);

        $record = EmployeeMedicalRecord::updateOrCreate(
            ['user_id' => $user->id],
            array_merge($validated, ['last_updated_by' => $request->user()->id])
        );

        return response()->json([
            'message' => 'تم تحديث الملف الطبي والحالة الصحية للموظف بنجاح.',
            'medical_record' => $record->load('updater:id,name'),
        ]);
    }

    /**
     * Check view authorization
     */
    private function authorizeAccess(Request $request, User $targetUser): void
    {
        $currentUser = $request->user();
        if (!$currentUser) abort(401);

        if ($currentUser->isSuperAdmin()) return;
        if ($currentUser->id === $targetUser->id) return;
        if ($currentUser->hasPermission('users.view_profile') || $currentUser->hasPermission('users.edit_profile_only') || $currentUser->isHrAdmin()) return;
        if ($targetUser->direct_manager_id === $currentUser->id) return;

        abort(403, 'غير مصرح لك بالاطلاع على هذا الملف.');
    }

    /**
     * Check edit authorization (Super Admin or Delegated HR with edit_profile_only)
     */
    private function authorizeManage(Request $request, User $targetUser): void
    {
        $currentUser = $request->user();
        if (!$currentUser) abort(401);

        if ($currentUser->isSuperAdmin()) return;
        if ($currentUser->hasPermission('users.edit_profile_only') || $currentUser->hasPermission('users.manage') || $currentUser->isHrAdmin()) return;

        abort(403, 'غير مصرح لك بتعديل بيانات أو مستندات هذا الموظف.');
    }
}
