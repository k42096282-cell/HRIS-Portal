<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BiometricDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BiometricDeviceController extends Controller
{
    public function index(): JsonResponse
    {
        $devices = BiometricDevice::withCount('rawLogs')
            ->latest()
            ->get();

        return response()->json(['data' => $devices]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'serial_number' => 'required|string|max:100|unique:biometric_devices,serial_number',
            'name' => 'required|string|max:150',
            'location' => 'nullable|string|max:150',
            'is_active' => 'boolean',
        ]);

        $device = BiometricDevice::create([
            'serial_number' => trim($validated['serial_number']),
            'name' => trim($validated['name']),
            'location' => $validated['location'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'message' => 'تم تسجيل جهاز البصامة بنجاح.',
            'device' => $device,
        ], 201);
    }

    public function update(Request $request, BiometricDevice $biometricDevice): JsonResponse
    {
        $validated = $request->validate([
            'serial_number' => 'sometimes|required|string|max:100|unique:biometric_devices,serial_number,' . $biometricDevice->id,
            'name' => 'sometimes|required|string|max:150',
            'location' => 'nullable|string|max:150',
            'is_active' => 'boolean',
        ]);

        $biometricDevice->update($validated);

        return response()->json([
            'message' => 'تم تحديث بيانات الجهاز بنجاح.',
            'device' => $biometricDevice,
        ]);
    }

    public function destroy(BiometricDevice $biometricDevice): JsonResponse
    {
        $biometricDevice->delete();

        return response()->json([
            'message' => 'تم حذف جهاز البصامة بنجاح.',
        ]);
    }
}
