<?php

namespace App\Http\Controllers;

use App\Models\AiKnowledgeDocument;
use App\Models\AiConversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiKnowledgeAdminController extends Controller
{
    /**
     * List all knowledge documents for Super Admin
     */
    public function index(Request $request): JsonResponse
    {
        $query = AiKnowledgeDocument::with('creator:id,name');

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('content', 'like', "%{$s}%")
                  ->orWhere('source_reference', 'like', "%{$s}%");
            });
        }

        $docs = $query->latest()->paginate(20);

        $stats = [
            'total_documents' => AiKnowledgeDocument::count(),
            'active_documents' => AiKnowledgeDocument::where('is_active', true)->count(),
            'total_queries_answered' => AiConversation::count(),
        ];

        return response()->json([
            'documents' => $docs,
            'stats' => $stats,
        ]);
    }

    /**
     * Store new policy knowledge doc
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string',
            'source_reference' => 'nullable|string|max:255',
            'content' => 'required|string',
            'keywords' => 'nullable|string', // comma separated
            'is_active' => 'nullable|boolean',
        ]);

        $keywords = [];
        if (!empty($validated['keywords'])) {
            $keywords = array_map('trim', explode(',', $validated['keywords']));
        }

        $doc = AiKnowledgeDocument::create([
            'title' => $validated['title'],
            'category' => $validated['category'],
            'source_reference' => $validated['source_reference'] ?? null,
            'content' => $validated['content'],
            'keywords_json' => $keywords,
            'is_active' => $validated['is_active'] ?? true,
            'created_by' => $request->user()->id,
            'company_id' => $request->user()->company_id,
        ]);

        return response()->json([
            'message' => 'تمت إضافة الوثيقة إلى قاعدة معارف الذكاء الاصطناعي بنجاح.',
            'document' => $doc,
        ], 201);
    }

    /**
     * Update knowledge doc
     */
    public function update(Request $request, AiKnowledgeDocument $doc): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'category' => 'sometimes|required|string',
            'source_reference' => 'nullable|string|max:255',
            'content' => 'sometimes|required|string',
            'keywords' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        if (isset($validated['keywords'])) {
            $validated['keywords_json'] = array_map('trim', explode(',', $validated['keywords']));
            unset($validated['keywords']);
        }

        $doc->update($validated);

        return response()->json([
            'message' => 'تم تحديث الوثيقة بنجاح.',
            'document' => $doc,
        ]);
    }

    /**
     * Delete document
     */
    public function destroy(AiKnowledgeDocument $doc): JsonResponse
    {
        $doc->delete();
        return response()->json(['message' => 'تم حذف الوثيقة من قاعدة المعارف.']);
    }

    /**
     * View AI conversation log & audit
     */
    public function conversations(Request $request): JsonResponse
    {
        $logs = AiConversation::with('user:id,name,employee_id,department')
            ->latest()
            ->paginate(30);

        return response()->json($logs);
    }
}
