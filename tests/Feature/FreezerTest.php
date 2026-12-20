<?php

use App\Models\FreezerDevice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('seller can register and control a freezer device', function () {
    $seller = User::create([
        'name' => 'Penjual',
        'email' => 'freezer-seller@example.com',
        'password' => 'password123',
        'role' => 'penjual',
    ]);

    $response = $this->actingAs($seller)->postJson('/api/iot/devices', [
        'name' => 'Freezer Depan',
        'serial_number' => 'ESP32-FREEZER-TEST',
    ])->assertCreated();

    $device = FreezerDevice::where('serial_number', 'ESP32-FREEZER-TEST')->firstOrFail();
    expect($response->json('api_token'))->toStartWith('esp_');

    $this->actingAs($seller)->patchJson('/api/iot/devices/'.$device->id, [
        'target_temperature' => -15,
        'hysteresis' => 2,
    ])->assertOk();

    $this->assertDatabaseHas('freezer_devices', [
        'id' => $device->id,
        'target_temperature' => -15,
        'hysteresis' => 2,
    ]);
    $this->assertDatabaseHas('freezer_commands', [
        'freezer_device_id' => $device->id,
        'action' => 'set_target',
        'status' => 'pending',
    ]);
});

test('ESP32 bearer token can submit telemetry and fetch commands', function () {
    $seller = User::create([
        'name' => 'Penjual',
        'email' => 'freezer-seller2@example.com',
        'password' => 'password123',
        'role' => 'penjual',
    ]);
    $token = 'esp32-test-token';
    $device = FreezerDevice::create([
        'user_id' => $seller->id,
        'name' => 'Freezer Test',
        'serial_number' => 'ESP32-FREEZER-TELEMETRY',
        'api_token_hash' => hash('sha256', $token),
        'target_temperature' => -12,
        'hysteresis' => 1.5,
    ]);

    $this->withToken($token)->postJson('/api/iot/telemetry', [
        'temperature' => -11.4,
        'humidity' => 72.5,
        'voltage' => 12.1,
        'current' => 3.2,
        'peltier_state' => true,
        'firmware_version' => '1.0.0',
    ])->assertOk()->assertJson([
        'accepted' => true,
        'target_temperature' => -12,
    ]);

    $this->assertDatabaseHas('freezer_readings', [
        'freezer_device_id' => $device->id,
        'peltier_state' => 1,
    ]);
    $this->assertDatabaseHas('freezer_devices', [
        'id' => $device->id,
        'is_online' => 1,
    ]);
});

test('invalid ESP32 bearer token is rejected', function () {
    $this->withToken('invalid-token')
        ->postJson('/api/iot/telemetry', [
            'temperature' => -10,
            'peltier_state' => false,
        ])
        ->assertUnauthorized();
});

test('seller admin freezer route creates a device', function () {
    $seller = User::create([
        'name' => 'Penjual',
        'email' => 'freezer-admin-route@example.com',
        'password' => 'password123',
        'role' => 'penjual',
    ]);

    $this->actingAs($seller)->postJson('/api/admin/iot/devices', [
        'name' => 'Freezer Admin',
        'serial_number' => 'ESP32-ADMIN-ROUTE',
    ])->assertCreated();
});

test('seller can rotate and delete a freezer device', function () {
    $seller = User::create([
        'name' => 'Penjual',
        'email' => 'freezer-reset@example.com',
        'password' => 'password123',
        'role' => 'penjual',
    ]);
    $device = FreezerDevice::create([
        'user_id' => $seller->id,
        'name' => 'Freezer Lama',
        'serial_number' => 'ESP32-RESET-TEST',
        'api_token_hash' => hash('sha256', 'old-token'),
        'target_temperature' => -12,
        'hysteresis' => 1.5,
    ]);

    $response = $this->actingAs($seller)
        ->postJson('/api/admin/iot/devices/'.$device->id.'/rotate-token')
        ->assertOk();

    expect($response->json('api_token'))->toStartWith('esp_'.$seller->id.'_');
    $this->assertDatabaseMissing('freezer_devices', [
        'api_token_hash' => hash('sha256', 'old-token'),
    ]);

    $this->actingAs($seller)
        ->deleteJson('/api/admin/iot/devices/'.$device->id)
        ->assertOk()
        ->assertJson(['deleted' => true]);

    $this->assertDatabaseMissing('freezer_devices', ['id' => $device->id]);
});

test('buyer cannot register or control freezer devices', function () {
    $buyer = User::create([
        'name' => 'Pembeli',
        'email' => 'freezer-buyer@example.com',
        'password' => 'password123',
        'role' => 'pembeli',
    ]);

    $this->actingAs($buyer)->getJson('/api/iot/devices')->assertForbidden();
    $this->actingAs($buyer)->postJson('/api/iot/devices', [
        'name' => 'Freezer Illegal',
        'serial_number' => 'ESP32-ILLEGAL',
    ])->assertForbidden();
});
