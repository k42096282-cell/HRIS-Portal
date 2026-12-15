<?php

namespace App\Services\Ai;

use App\Models\AiKnowledgeDocument;
use App\Models\Announcement;
use App\Models\AiConversation;
use App\Models\User;

class PolicyAssistantService
{
    /**
     * Intelligent hybrid search & RAG query engine
     */
    public function query(string $question, ?User $user = null): array
    {
        $normalized = mb_strtolower(trim($question), 'UTF-8');
        $tokens = preg_split('/[\s,\?؟\.\-_]+/u', $normalized);
        $tokens = array_filter($tokens, fn($t) => mb_strlen($t, 'UTF-8') >= 2);

        // 1. Search in AI Knowledge Base
        $knowledgeQuery = AiKnowledgeDocument::where('is_active', true);
        if ($user && $user->company_id) {
            $knowledgeQuery->where(function ($q) use ($user) {
                $q->whereNull('company_id')->orWhere('company_id', $user->company_id);
            });
        }

        $docs = $knowledgeQuery->get();
        $scoredDocs = [];

        foreach ($docs as $doc) {
            $score = 0;
            $haystack = mb_strtolower($doc->title . ' ' . $doc->content . ' ' . implode(' ', $doc->keywords_json ?? []), 'UTF-8');

            foreach ($tokens as $token) {
                if (mb_strpos($haystack, $token) !== false) {
                    $score += 3;
                }
                if ($doc->keywords_json && in_array($token, array_map('mb_strtolower', $doc->keywords_json))) {
                    $score += 5;
                }
            }

            if ($score > 0) {
                $scoredDocs[] = ['doc' => $doc, 'score' => $score];
            }
        }

        // 2. Also search in published Announcements & Circulars
        $announcements = Announcement::whereNotNull('published_at')->get();
        foreach ($announcements as $ann) {
            $score = 0;
            $haystack = mb_strtolower($ann->title . ' ' . $ann->summary . ' ' . $ann->content, 'UTF-8');
            foreach ($tokens as $token) {
                if (mb_strpos($haystack, $token) !== false) {
                    $score += 2;
                }
            }
            if ($score > 0) {
                $scoredDocs[] = [
                    'doc' => (object)[
                        'title' => $ann->title,
                        'source_reference' => 'تعميم إداري رسمي: ' . $ann->title,
                        'content' => $ann->summary ?: mb_substr(strip_tags($ann->content), 0, 500),
                    ],
                    'score' => $score
                ];
            }
        }

        // Sort by relevance score
        usort($scoredDocs, fn($a, $b) => $b['score'] <=> $a['score']);

        if (!empty($scoredDocs)) {
            $bestMatch = $scoredDocs[0]['doc'];
            $citations = array_unique(array_filter([
                $bestMatch->source_reference ?? $bestMatch->title,
                $scoredDocs[1]['doc']->source_reference ?? null
            ]));

            $answer = "وفقاً للسياسات واللوائح المعتمدة في شركة ذا بريدج ({$bestMatch->title}):\n\n" . $bestMatch->content;

            if ($user) {
                $answer .= "\n\n(ملاحظة وظيفية: بياناتك مسجلة بالقسم: " . ($user->department ?? 'العام') . "، وتنطبق عليك شروط هذه اللائحة بدقة).";
            }

            // Save conversation log
            if ($user) {
                AiConversation::create([
                    'user_id' => $user->id,
                    'question' => $question,
                    'answer' => $answer,
                    'citations_json' => array_values($citations),
                ]);
            }

            return [
                'answer' => $answer,
                'citations' => array_values($citations),
                'confidence' => 'high',
                'matched_doc' => $bestMatch->title
            ];
        }

        // Fallback when no direct policy is found
        $fallback = "عذراً، لم أجد نصاً صريحاً أو لائحة مباشرة مطابقة لاستفسارك في قاعدة السياسات والتعاميم المعتمدة حتى الآن.\n\n" .
                    "حرصاً على دقة المعلومات وعدم تقديم أي استنتاج غير موثق، يمكنك استخدام زر 'تحويل لتذكرة رسمية' لرفع استفسارك مباشرةً إلى إدارة الموارد البشرية والشؤون الإدارية للبت فيه رسمياً.";

        if ($user) {
            AiConversation::create([
                'user_id' => $user->id,
                'question' => $question,
                'answer' => $fallback,
                'citations_json' => ['بوابة الموارد البشرية - استفسارات استثنائية'],
            ]);
        }

        return [
            'answer' => $fallback,
            'citations' => ['دليل سياسات شركة ذا بريدج 2026'],
            'confidence' => 'low',
            'matched_doc' => null
        ];
    }
}
