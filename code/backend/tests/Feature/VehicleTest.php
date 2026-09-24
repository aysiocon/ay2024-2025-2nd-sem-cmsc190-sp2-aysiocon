<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;

class VehicleTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate:fresh');
    }

    public function test_get_all_active_vehicles(): void
    {
        $response = $this->getJson('/api/vehicles', [
            'X-API-KEY' => env('API_KEY'),
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'data'
            ]);
    }

    public function test_create_vehicle_success() {
        $uniquePlate = 'TEST-' . uniqid();
        $data = [
            'license_plate_number' => $uniquePlate,
            'vehicle_color' => 'Red',
            'vehicle_class' => 'Sedan',
            'vehicle_make_model' => 'Toyota',
            'with_UP_sticker' => 1,
        ];
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->postJson('/api/vehicles', $data);
        
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Vehicle created successfully',
            ])
            ->assertJsonFragment([
                'license_plate_number' => $uniquePlate,
                'vehicle_color' => 'Red',
                'vehicle_class' => 'Sedan',
                'vehicle_make_model' => 'Toyota',
                'with_UP_sticker' => 1,
            ])
            ->assertJsonStructure([
                'data' => [
                    'license_plate_number',
                    'vehicle_color',
                    'vehicle_class',
                    'vehicle_make_model',
                    'with_UP_sticker',
                    'created_at',
                ]
            ]);
        $this->assertDatabaseHas('vehicles', ['license_plate_number' => $uniquePlate]);
    }

    public function test_create_vehicle_validation_error() {
        $data = [
            // missing license_plate_number
            'vehicle_color' => 'Red',
            'vehicle_class' => 'Sedan',
            'vehicle_make_model' => 'Toyota',
            'with_UP_sticker' => 1,
        ];
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->postJson('/api/vehicles', $data);
        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Validation failed',
            ])
            ->assertJsonStructure([
                'errors'
            ]);
    }

    public function test_show_vehicle_success() {
        $uniquePlate = 'TEST-' . uniqid();
        $vehicle = \App\Models\Vehicle::create([
            'license_plate_number' => $uniquePlate,
            'vehicle_color' => 'Blue',
            'vehicle_class' => 'Sedan',
            'vehicle_make_model' => 'Toyota',
            'with_UP_sticker' => 1,
        ]);
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->postJson('/api/vehicles/show', [
            'license_plate_number' => $uniquePlate
        ]);
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Vehicle found successfully',
            ])
            ->assertJsonFragment([
                'license_plate_number' => $uniquePlate,
            ]);
    }

    public function test_show_vehicle_not_found() {
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->postJson('/api/vehicles/show', [
            'license_plate_number' => 'NONEXISTENT-PLATE'
        ]);
        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Vehicle does not exist',
            ]);
    }

    public function test_update_vehicle_success() {
        $uniquePlate = 'TEST-' . uniqid();
        $vehicle = \App\Models\Vehicle::create([
            'license_plate_number' => $uniquePlate,
            'vehicle_color' => 'Blue',
            'vehicle_class' => 'Sedan',
            'vehicle_make_model' => 'Toyota',
            'with_UP_sticker' => true,
        ]);
        $updateData = [
            'vehicle_color' => 'Green',
        ];
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->putJson('/api/vehicles/' . $uniquePlate, $updateData);
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Vehicle updated successfully',
            ])
            ->assertJsonFragment([
                'vehicle_color' => 'Green',
            ]);
    }

    public function test_update_vehicle_validation_error() {
        $uniquePlate = 'TEST-' . uniqid();
        $vehicle = \App\Models\Vehicle::create([
            'license_plate_number' => $uniquePlate,
            'vehicle_color' => 'Blue',
            'vehicle_class' => 'Sedan',
            'vehicle_make_model' => 'Toyota',
            'with_UP_sticker' => true,
        ]);
        $updateData = [
            'vehicle_class' => 'INVALID_CLASS',
        ];
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->putJson('/api/vehicles/' . $uniquePlate, $updateData);
        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Validation failed',
            ])
            ->assertJsonStructure([
                'errors'
            ]);
    }

    public function test_update_vehicle_not_found() {
        $updateData = [
            'vehicle_color' => 'Green',
        ];
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->putJson('/api/vehicles/NONEXISTENT-PLATE', $updateData);
        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Vehicle does not exist',
            ]);
    }

    public function test_delete_vehicle_success() {
        $uniquePlate = 'TEST-' . uniqid();
        $vehicle = \App\Models\Vehicle::create([
            'license_plate_number' => $uniquePlate,
            'vehicle_color' => 'Blue',
            'vehicle_class' => 'Sedan',
            'vehicle_make_model' => 'Toyota',
            'with_UP_sticker' => true,
        ]);
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->deleteJson('/api/vehicles/' . $uniquePlate);
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Vehicle deleted successfully',
            ]);
        $this->assertSoftDeleted('vehicles', ['license_plate_number' => $uniquePlate]);
    }

    public function test_delete_vehicle_not_found() {
        $response = $this->withHeaders([
            'X-API-KEY' => env('API_KEY'),
        ])->deleteJson('/api/vehicles/NONEXISTENT-PLATE');
        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Vehicle does not exist',
            ]);
    }

    public function test_authorization_without_api_key()
    {
        // Try to access a protected endpoint without the X-API-KEY header
        $response = $this->getJson('/api/vehicles');
        $response->assertStatus(403);
    }

}
