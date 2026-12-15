<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Ats\ReceiveCandidateAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ats\IncomingCandidateRequest;

class AtsWebhookController extends Controller
{
    public function receiveCandidate(IncomingCandidateRequest $request, ReceiveCandidateAction $action)
    {
        $action->execute($request->validated());

        return response()->json(['message' => 'Candidate received successfully'], 201);
    }
}
