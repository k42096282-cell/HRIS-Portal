<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Ai\PolicyAssistantService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AiAssistantController extends Controller
{
    public function query(Request $request, PolicyAssistantService $service)
    {
        $validated = $request->validate(["question" => "required|string"]);
        return response()->json($service->query($validated["question"], $request->user()));
    }

    /**
     * Real-time streaming response (Server-Sent Events) for AI assistant.
     */
    public function stream(Request $request, PolicyAssistantService $service): StreamedResponse
    {
        $validated = $request->validate(["question" => "required|string"]);
        $result = $service->query($validated["question"], $request->user());
        $fullText = $result["answer"];
        $words = preg_split('/\s+/u', $fullText);

        return response()->stream(function () use ($words, $result) {
            foreach ($words as $word) {
                echo "data: " . json_encode(['chunk' => $word . ' ']) . "\n\n";
                ob_flush();
                flush();
                usleep(45000); // 45ms per chunk for natural streaming
            }
            echo "data: " . json_encode(['done' => true, 'citations' => $result['citations'] ?? []]) . "\n\n";
            ob_flush();
            flush();
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
