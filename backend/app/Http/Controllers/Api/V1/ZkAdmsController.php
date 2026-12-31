<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\BiometricDevice;
use App\Models\BiometricRawLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * ZKTeco ADMS (Cloud Push) Controller
 * Supports UA300 Pro and other ZKTeco ADMS-enabled devices.
 *
 * Device setup:
 *   Menu -> Comm. -> Cloud Server Setting
 *   Server Mode: ADMS
 *   Server Address: <your-domain-or-vps-ip>
 *   Server Port: 80
 */
class ZkAdmsController extends Controller
{
    /** Minimum seconds between two punches to ignore accidental double-taps */
    private const DUPLICATE_COOLDOWN_SECONDS = 120;

    /** Default shift start time for delay calculation */
    private const SHIFT_START_TIME = '09:00:00';

    /**
     * GET /iclock/cdata?SN=XXXX&options=all
     * Handshake & configuration pull from ZKTeco device.
     */
    public function handshake(Request $request): Response
    {
        $sn = trim((string) $request->query('SN', ''));
        $device = BiometricDevice::where('serial_number', $sn)->where('is_active', true)->first();

        if (!$device) {
            return response("ERROR: DEVICE_NOT_AUTHORIZED\n", 403)
                ->header('Content-Type', 'text/plain');
        }

        $device->update([
            'last_seen_at' => now(),
            'last_ip' => $request->ip(),
        ]);

        $body = implode("\n", [
            "GET OPTION FROM: {$device->serial_number}",
            "ATTLOGStamp=None",
            "OPERLOGStamp=9999",
            "ATTPHOTOStamp=None",
            "ErrorDelay=30",
            "Delay=10",
            "TransTimes=00:00;14:05",
            "TransInterval=1",
            "TransFlag=1111000000",
            "Realtime=1",
            "Encrypt=0",
            "",
        ]);

        return response($body, 200)->header('Content-Type', 'text/plain');
    }

    /**
     * GET /iclock/getrequest?SN=XXXX
     * Keep-alive polling endpoint.
     */
    public function getRequest(Request $request): Response
    {
        $sn = trim((string) $request->query('SN', ''));
        $device = BiometricDevice::where('serial_number', $sn)->where('is_active', true)->first();

        if (!$device) {
            return response("ERROR: DEVICE_NOT_AUTHORIZED\n", 403)
                ->header('Content-Type', 'text/plain');
        }

        $device->update([
            'last_seen_at' => now(),
            'last_ip' => $request->ip(),
        ]);

        return response("OK\n", 200)->header('Content-Type', 'text/plain');
    }

    /**
     * POST /iclock/cdata?SN=XXXX&table=ATTLOG
     * Real-time attendance log ingestion from ZKTeco device.
     *
     * Rules:
     * - Only registered & active serial numbers are accepted.
     * - Every punch is saved in biometric_raw_logs (full audit).
     * - Accidental double-punches within 120 seconds are ignored.
     * - First punch of the day = clock_in, latest punch of the day = clock_out.
     */
    public function receiveData(Request $request): Response
    {
        $sn = trim((string) $request->query('SN', ''));
        $table = strtoupper(trim((string) $request->query('table', '')));

        $device = BiometricDevice::where('serial_number', $sn)->where('is_active', true)->first();
        if (!$device) {
            return response("ERROR: DEVICE_NOT_AUTHORIZED\n", 403)
                ->header('Content-Type', 'text/plain');
        }

        $device->update([
            'last_seen_at' => now(),
            'last_ip' => $request->ip(),
        ]);

        if ($table !== 'ATTLOG') {
            return response("OK\n", 200)->header('Content-Type', 'text/plain');
        }

        $rawContent = (string) $request->getContent();
        $lines = preg_split('/\r\n|\r|\n/', trim($rawContent)) ?: [];
        $processedCount = 0;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            // Standard ZKTeco ATTLOG tab-separated format:
            // PIN \t YYYY-MM-DD HH:MM:SS \t Status \t VerifyMode \t WorkCode ...
            $parts = preg_split('/\t+/', $line);
            if (count($parts) < 2) {
                continue;
            }

            $pin = trim($parts[0]);
            $timestamp = trim($parts[1]);
            $statusCode = $parts[2] ?? null;
            $verifyMode = $parts[3] ?? null;

            try {
                $punchedAt = Carbon::parse($timestamp);
            } catch (\Throwable $e) {
                continue;
            }

            $user = User::where('biometric_user_id', $pin)->first();

            // Store raw punch (skip exact duplicates)
            $rawLog = BiometricRawLog::firstOrCreate(
                [
                    'pin' => $pin,
                    'punched_at' => $punchedAt->toDateTimeString(),
                ],
                [
                    'biometric_device_id' => $device->id,
                    'user_id' => $user?->id,
                    'verify_mode' => $verifyMode,
                    'status_code' => $statusCode,
                    'processed' => false,
                ]
            );

            if (!$rawLog->wasRecentlyCreated) {
                continue;
            }

            if (!$user) {
                $rawLog->update(['note' => 'Unmapped biometric_user_id']);
                continue;
            }

            // Ignore accidental double-tap within cooldown window
            $recentPunch = BiometricRawLog::where('user_id', $user->id)
                ->where('id', '!=', $rawLog->id)
                ->where('processed', true)
                ->whereBetween('punched_at', [
                    $punchedAt->copy()->subSeconds(self::DUPLICATE_COOLDOWN_SECONDS),
                    $punchedAt->copy()->addSeconds(self::DUPLICATE_COOLDOWN_SECONDS),
                ])
                ->exists();

            if ($recentPunch) {
                $rawLog->update(['note' => 'Ignored: duplicate punch within cooldown window']);
                continue;
            }

            $dateStr = $punchedAt->toDateString();
            $timeStr = $punchedAt->format('H:i:s');

            $attendance = Attendance::firstOrNew([
                'user_id' => $user->id,
                'date' => $dateStr,
            ]);

            if (!$attendance->exists || empty($attendance->clock_in)) {
                $attendance->clock_in = $timeStr;
                $shiftStart = Carbon::parse("{$dateStr} " . self::SHIFT_START_TIME);
                $delayMinutes = $punchedAt->greaterThan($shiftStart)
                    ? (int) $shiftStart->diffInMinutes($punchedAt)
                    : 0;
                $attendance->delay_minutes = $delayMinutes;
                $attendance->status = $delayMinutes > 0 ? 'late' : 'present';
                $attendance->work_hours = $attendance->work_hours ?? 0;
                $attendance->notes = "ADMS ({$device->name})";
            } else {
                // Compare with existing clock_in / clock_out
                $existingIn = Carbon::parse("{$dateStr} {$attendance->clock_in}");
                if ($punchedAt->lessThan($existingIn)) {
                    $attendance->clock_out = $attendance->clock_out ?: $existingIn->format('H:i:s');
                    $attendance->clock_in = $timeStr;
                } else {
                    $attendance->clock_out = $timeStr;
                }

                $finalIn = Carbon::parse("{$dateStr} {$attendance->clock_in}");
                $finalOut = Carbon::parse("{$dateStr} {$attendance->clock_out}");
                $attendance->work_hours = $finalOut->greaterThan($finalIn)
                    ? round($finalIn->diffInMinutes($finalOut) / 60, 2)
                    : 0;

                $shiftStart = Carbon::parse("{$dateStr} " . self::SHIFT_START_TIME);
                $attendance->delay_minutes = $finalIn->greaterThan($shiftStart)
                    ? (int) $shiftStart->diffInMinutes($finalIn)
                    : 0;
                $attendance->status = $attendance->delay_minutes > 0 ? 'late' : 'present';
            }

            $attendance->save();
            $rawLog->update(['processed' => true, 'note' => "Synced to attendance #{$attendance->id}"]);
            $processedCount++;
        }

        return response("OK: {$processedCount}\n", 200)->header('Content-Type', 'text/plain');
    }
}
