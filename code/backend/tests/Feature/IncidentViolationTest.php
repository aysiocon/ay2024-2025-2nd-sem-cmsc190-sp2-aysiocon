<?php

namespace Tests\Feature;

use App\Models\IncidentViolation;
use App\Models\Violation;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Str;
use Tests\TestCase;

class IncidentViolationTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    protected function setUp(): void
	{
		parent::setUp();
		$this->artisan('migrate:fresh');
	}

    public function test_index_empty()
    {
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->getJson('/api/incident_violations');
        $response->assertStatus(200)
            ->assertJson([
                'success' => false,
                'message' => 'No incidents found',
            ]);
    }

    public function test_store_success()
    {
        $licensePlate = 'TEST-' . uniqid();
        \App\Models\Vehicle::create([
            'license_plate_number' => $licensePlate,
            'vehicle_color' => 'Red',
            'vehicle_class' => 'Sedan',
            'vehicle_make_model' => 'Toyota',
            'with_UP_sticker' => true,
        ]);
        $violation = Violation::create([
            'license_plate_number' => $licensePlate,
            'classification' => 'overspeeding',
            'is_resolved' => false,
            'date_identified' => now(),
        ]);
        $data = [
            'violation_id' => $violation->id,
            'snapshot' => 'snapshot.jpg',
            'location' => 'main gate',
        ];
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->postJson('/api/incident_violations', $data);
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Incident created successfully',
            ])
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'violation_id',
                    'snapshot',
                    'location',
                ]
            ]);
        $this->assertDatabaseHas('incident_violations', [
            'violation_id' => $violation->id,
            'snapshot' => 'snapshot.jpg',
            'location' => 'main gate',
        ]);
    }

    public function test_store_validation_error()
    {
        $data = [
            // missing violation_id
            'snapshot' => 'snapshot.jpg',
            'location' => 'main gate',
        ];
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->postJson('/api/incident_violations', $data);
        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Validation failed',
            ])
            ->assertJsonStructure([
                'errors'
            ]);
    }

    public function test_show_success()
    {
        $licensePlate = 'TEST-' . uniqid();
        \App\Models\Vehicle::create([
            'license_plate_number' => $licensePlate,
            'vehicle_color' => 'Red',
            'vehicle_class' => 'Sedan',
            'vehicle_make_model' => 'Toyota',
            'with_UP_sticker' => true,
        ]);
        $violation = Violation::create([
            'license_plate_number' => $licensePlate,
            'classification' => 'overspeeding',
            'is_resolved' => false,
            'date_identified' => now(),
        ]);
        $incident = IncidentViolation::create([
            'violation_id' => $violation->id,
            'snapshot' => 'snap.jpg',
            'location' => 'main gate',
        ]);
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->postJson('/api/incident_violations/show', [
            'id' => $incident->id
        ]);
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Incident found successfully',
            ])
            ->assertJsonFragment([
                'id' => $incident->id,
            ]);
    }

    public function test_show_validation_error()
    {
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->postJson('/api/incident_violations/show', [
            // missing id
        ]);
        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Validation failed',
            ])
            ->assertJsonStructure([
                'errors'
            ]);
    }

    public function test_show_not_found()
    {
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->postJson('/api/incident_violations/show', [
            'id' => Str::uuid()->toString()
        ]);
        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Incident does not exist',
            ]);
    }

    public function test_update_success()
    {
        $licensePlate = 'TEST-' . uniqid();
        \App\Models\Vehicle::create([
            'license_plate_number' => $licensePlate,
            'vehicle_color' => 'Red',
            'vehicle_class' => 'Sedan',
            'vehicle_make_model' => 'Toyota',
            'with_UP_sticker' => true,
        ]);
        $violation = Violation::create([
            'license_plate_number' => $licensePlate,
            'classification' => 'overspeeding',
            'is_resolved' => false,
            'date_identified' => now(),
        ]);
        $incident = IncidentViolation::create([
            'violation_id' => $violation->id,
            'snapshot' => 'snap.jpg',
            'location' => 'main gate',
        ]);
        $updateData = [
            'id' => $incident->id,
            'location' => 'raymundo',
        ];
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->patchJson('/api/incident_violations/update', $updateData);
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Incident updated successfully',
            ])
            ->assertJsonFragment([
                'location' => 'raymundo',
            ]);
    }

    public function test_update_validation_error()
    {
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->patchJson('/api/incident_violations/update', [
            // missing id
        ]);
        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Validation failed',
            ])
            ->assertJsonStructure([
                'errors'
            ]);
    }

    public function test_update_not_found()
    {
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->patchJson('/api/incident_violations/update', [
            'id' => Str::uuid()->toString(),
            'location' => 'raymundo',
        ]);
        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Incident does not exist',
            ]);
    }

    public function test_destroy_success()
    {
        $licensePlate = 'TEST-' . uniqid();
        \App\Models\Vehicle::create([
            'license_plate_number' => $licensePlate,
            'vehicle_color' => 'Red',
            'vehicle_class' => 'Sedan',
            'vehicle_make_model' => 'Toyota',
            'with_UP_sticker' => true,
        ]);
        $violation = Violation::create([
            'license_plate_number' => $licensePlate,
            'classification' => 'overspeeding',
            'is_resolved' => false,
            'date_identified' => now(),
        ]);
        $incident = IncidentViolation::create([
            'violation_id' => $violation->id,
            'snapshot' => 'snap.jpg',
            'location' => 'main gate',
        ]);
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->deleteJson('/api/incident_violations/' . $incident->id);
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Incident deleted successfully',
            ]);
        $this->assertSoftDeleted('incident_violations', ['id' => $incident->id]);
    }

    public function test_destroy_not_found()
    {
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->deleteJson('/api/incident_violations/' . Str::uuid()->toString());
        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Incident does not exist',
            ]);
    }

    public function test_get_count_by_location()
    {
        $licensePlate = 'TEST-' . uniqid();
        \App\Models\Vehicle::create([
            'license_plate_number' => $licensePlate,
            'vehicle_color' => 'Red',
            'vehicle_class' => 'Sedan',
            'vehicle_make_model' => 'Toyota',
            'with_UP_sticker' => true,
        ]);
        $violation = Violation::create([
            'license_plate_number' => $licensePlate,
            'classification' => 'overspeeding',
            'is_resolved' => false,
            'date_identified' => now(),
        ]);
        IncidentViolation::create([
            'violation_id' => $violation->id,
            'snapshot' => 'snap1.jpg',
            'location' => 'main gate',
        ]);
        IncidentViolation::create([
            'violation_id' => $violation->id,
            'snapshot' => 'snap2.jpg',
            'location' => 'raymundo',
        ]);
        IncidentViolation::create([
            'violation_id' => $violation->id,
            'snapshot' => 'snap3.jpg',
            'location' => 'pili drive',
        ]);
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->getJson('/api/incident_violations/count_by_location');
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Data found successfully',
                'main_gate_count' => 1,
                'raymundo_count' => 1,
                'pili_drive_count' => 1,
            ]);
    }

    public function test_authorization_without_api_key()
    {
        // Try to access a protected endpoint without the X-API-KEY header
        $response = $this->getJson('/api/incident_violations');
        $response->assertStatus(403);
    }
}
