<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Attendance\SyncAttendanceAction;
use App\Models\IntegrationSetting;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class BiometricWebhookController extends Controller
{
    public function __construct(private SyncAttendanceAction $syncAction) {}

    /**
     * POST /api/v1/integrations/biometric/sync
     * Public webhook — validates X-Biometric-Product-Key header against stored config
     */
    public function sync(Request $request): JsonResponse
    {
        $incomingKey = $request->header('X-Biometric-Product-Key');

        if (!$incomingKey) {
            return response()->json(['error' => 'Missing X-Biometric-Product-Key header.'], 401);
        }

        $setting = IntegrationSetting::where('provider', 'biometric')->first();

        if (!$setting) {
            return response()->json(['error' => 'Biometric integration not configured.'], 503);
        }

        $configuredKey = $setting->getConfigValue('product_key');

        if (empty($configuredKey) || $incomingKey !== $configuredKey) {
            return response()->json(['error' => 'Invalid Product Key. Access denied.'], 403);
        }

        $validated = $request->validate([
            'records' => 'required|array|min:1',
            'records.*.employee_id' => 'required|string|exists:users,employee_id',
            'records.*.date' => 'required|date',
            'records.*.clock_in' => 'required|date_format:H:i',
            'records.*.clock_out' => 'required|date_format:H:i',
        ]);

        $processed = $this->syncAction->execute($validated['records']);

        return response()->json([
            'message' => 'Biometric punch sync completed successfully.',
            'records_processed' => $processed,
        ]);
    }
}
