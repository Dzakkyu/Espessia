<?php

namespace App\Http\Controllers;

use App\Models\FreezerCommand;
use App\Models\FreezerDevice;
use App\Models\FreezerReading;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FreezerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', FreezerDevice::class);

        $devices = FreezerDevice::where('user_id', $request->user()->id)
            ->with(['readings' => fn ($query) => $query->latest()->limit(30)])
            ->latest('last_seen_at')
            ->get();

        return response()->json([
            'devices' => $devices->map(fn (FreezerDevice $device): array => $this->deviceStatus($device)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', FreezerDevice::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'serial_number' => ['required', 'string', 'min:4', 'max:100', 'unique:freezer_devices,serial_number'],
        ]);

        $rawToken = 'esp_'.$request->user()->id.'_'.Str::random(40);
        $device = FreezerDevice::create([
            ...$data,
            'user_id' => $request->user()->id,
            'api_token_hash' => hash('sha256', $rawToken),
        ]);

        return response()->json([
            'device' => $this->deviceStatus($device),
            'api_token' => $rawToken,
        ], 201);
    }

    public function status(FreezerDevice $freezerDevice): JsonResponse
    {
        Gate::authorize('view', $freezerDevice);

        return response()->json($this->deviceStatus($freezerDevice));
    }

    public function updateConfig(Request $request, FreezerDevice $freezerDevice): JsonResponse
    {
        Gate::authorize('update', $freezerDevice);

        $data = $request->validate([
            'target_temperature' => ['sometimes', 'numeric', 'between:-30,20'],
            'hysteresis' => ['sometimes', 'numeric', 'between:0.1,10'],
            'peltier_state' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('peltier_state', $data)) {
            $this->queueCommand(
                $freezerDevice,
                $request,
                'set_peltier',
                ['enabled' => (bool) $data['peltier_state']],
            );
        }

        if (array_key_exists('target_temperature', $data)) {
            $this->queueCommand(
                $freezerDevice,
                $request,
                'set_target',
                ['target_temperature' => (float) $data['target_temperature']],
            );
            $freezerDevice->target_temperature = (float) $data['target_temperature'];
        }

        if (array_key_exists('hysteresis', $data)) {
            $freezerDevice->hysteresis = (float) $data['hysteresis'];
        }

        $freezerDevice->save();

        return response()->json($this->deviceStatus($freezerDevice));
    }

    public function telemetry(Request $request): JsonResponse
    {
        $device = $this->deviceForToken($request);
        $data = $request->validate([
            'temperature' => ['required', 'numeric', 'between:-50,100'],
            'humidity' => ['nullable', 'numeric', 'between:0,100'],
            'voltage' => ['nullable', 'numeric', 'between:0,50'],
            'current' => ['nullable', 'numeric', 'between:0,100'],
            'peltier_state' => ['required', 'boolean'],
            'firmware_version' => ['nullable', 'string', 'max:30'],
        ]);

        $reading = FreezerReading::create([
            'freezer_device_id' => $device->id,
            'temperature' => (float) $data['temperature'],
            'humidity' => isset($data['humidity']) ? (float) $data['humidity'] : null,
            'voltage' => isset($data['voltage']) ? (float) $data['voltage'] : null,
            'current' => isset($data['current']) ? (float) $data['current'] : null,
            'peltier_state' => (bool) $data['peltier_state'],
        ]);

        $device->update([
            'temperature' => $reading->temperature,
            'humidity' => $reading->humidity,
            'voltage' => $reading->voltage,
            'current' => $reading->current,
            'peltier_state' => $reading->peltier_state,
            'is_online' => true,
            'last_seen_at' => now(),
            'firmware_version' => $data['firmware_version'] ?? $device->firmware_version,
        ]);

        FreezerReading::where('freezer_device_id', $device->id)
            ->where('created_at', '<', now()->subDays(30))
            ->delete();

        return response()->json([
            'accepted' => true,
            'target_temperature' => (float) $device->target_temperature,
            'hysteresis' => (float) $device->hysteresis,
        ]);
    }

    public function pendingCommands(Request $request): JsonResponse
    {
        $device = $this->deviceForToken($request);

        $commands = FreezerCommand::where('freezer_device_id', $device->id)
            ->where('status', 'pending')
            ->latest()
            ->limit(20)
            ->get();

        return response()->json([
            'commands' => $commands,
        ]);
    }

    public function acknowledge(Request $request, FreezerCommand $freezerCommand): JsonResponse
    {
        $device = $this->deviceForToken($request);

        abort_unless($freezerCommand->freezer_device_id === $device->id, 404);

        $request->validate([
            'status' => ['required', Rule::in(['executed', 'failed'])],
        ]);

        $freezerCommand->update([
            'status' => $request->string('status')->toString(),
            'executed_at' => now(),
        ]);

        $device->update(['is_online' => true, 'last_seen_at' => now()]);

        return response()->json(['accepted' => true]);
    }

    public function restart(Request $request, FreezerDevice $freezerDevice): JsonResponse
    {
        Gate::authorize('update', $freezerDevice);
        $this->queueCommand($freezerDevice, $request, 'restart', []);

        return response()->json($this->deviceStatus($freezerDevice));
    }

    public function destroy(Request $request, FreezerDevice $freezerDevice): JsonResponse
    {
        Gate::authorize('delete', $freezerDevice);
        $freezerDevice->delete();

        return response()->json(['deleted' => true]);
    }

    public function rotateToken(Request $request, FreezerDevice $freezerDevice): JsonResponse
    {
        Gate::authorize('update', $freezerDevice);

        $rawToken = 'esp_'.$request->user()->id.'_'.Str::random(40);
        $freezerDevice->update([
            'api_token_hash' => hash('sha256', $rawToken),
        ]);

        return response()->json([
            'device' => $this->deviceStatus($freezerDevice),
            'api_token' => $rawToken,
        ]);
    }

    private function queueCommand(
        FreezerDevice $freezerDevice,
        Request $request,
        string $action,
        array $payload,
    ): FreezerCommand {
        return FreezerCommand::create([
            'freezer_device_id' => $freezerDevice->id,
            'created_by' => $request->user()?->id,
            'action' => $action,
            'payload' => $payload,
            'status' => 'pending',
        ]);
    }

    private function deviceForToken(Request $request): FreezerDevice
    {
        $token = $request->bearerToken();

        if (! $token) {
            throw ValidationException::withMessages(['authorization' => 'Bearer token perangkat diperlukan.']);
        }

        $device = FreezerDevice::where('api_token_hash', hash('sha256', $token))->first();
        abort_unless($device !== null, 401);

        return $device;
    }

    private function deviceStatus(FreezerDevice $device): array
    {
        $device->loadMissing(['readings' => fn ($query) => $query->latest()->limit(30)]);
        $readings = $device->readings;
        $online = $device->last_seen_at !== null
            && $device->last_seen_at->gt(now()->subMinutes(2));

        return [
            'id' => $device->id,
            'name' => $device->name,
            'serial_number' => $device->serial_number,
            'target_temperature' => (float) $device->target_temperature,
            'hysteresis' => (float) $device->hysteresis,
            'temperature' => $device->temperature !== null ? (float) $device->temperature : null,
            'humidity' => $device->humidity !== null ? (float) $device->humidity : null,
            'voltage' => $device->voltage !== null ? (float) $device->voltage : null,
            'current' => $device->current !== null ? (float) $device->current : null,
            'peltier_state' => (bool) $device->peltier_state,
            'is_online' => $online,
            'last_seen_at' => $device->last_seen_at?->toIso8601String(),
            'firmware_version' => $device->firmware_version,
            'readings' => $readings->reverse()->values()->map(fn (FreezerReading $reading): array => [
                'temperature' => (float) $reading->temperature,
                'humidity' => $reading->humidity !== null ? (float) $reading->humidity : null,
                'peltier_state' => (bool) $reading->peltier_state,
                'recorded_at' => $reading->created_at?->toIso8601String(),
            ]),
        ];
    }
}
