<?php

namespace App\Actions\Ats;

use App\Models\AtsCandidate;

class ReceiveCandidateAction
{
    public function execute(array $data): AtsCandidate
    {
        // For webhook, we may not have an authenticated user to log audit
        // but we can just create the candidate.
        
        $candidate = AtsCandidate::create([
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'position_applied' => $data['position_applied'],
            'resume_url' => $data['resume_url'] ?? null,
            'source' => $data['source'],
            'status' => 'new',
            'metadata_json' => $data['metadata'] ?? null,
        ]);

        return $candidate;
    }
}
