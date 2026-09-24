<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiKeyAuthorizationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate:fresh');
    }

    private array $endpoints = [
        // Vehicles
        ['method' => 'getJson', 'uri' => '/api/vehicles'],
        ['method' => 'postJson', 'uri' => '/api/vehicles'],
        ['method' => 'putJson', 'uri' => '/api/vehicles/TEST-PLATE'],
        ['method' => 'postJson', 'uri' => '/api/vehicles/show'],

        // Violations
        ['method' => 'getJson', 'uri' => '/api/violations'],
        ['method' => 'postJson', 'uri' => '/api/violations'],
        ['method' => 'postJson', 'uri' => '/api/violations/num_per_classification'],
        ['method' => 'getJson', 'uri' => '/api/violations/logs'],
        ['method' => 'postJson', 'uri' => '/api/violations/search'],
        ['method' => 'postJson', 'uri' => '/api/violations/filter_type_is_resolved'],
        ['method' => 'postJson', 'uri' => '/api/violations/filter_by_date'],
        ['method' => 'postJson', 'uri' => '/api/violations/top10_violators'],
        ['method' => 'postJson', 'uri' => '/api/violations/frequent_time'],
        ['method' => 'postJson', 'uri' => '/api/violations/vehicle'],
        ['method' => 'postJson', 'uri' => '/api/violations/num_by_vehicle'],

        // Students
        ['method' => 'getJson', 'uri' => '/api/students'],
        ['method' => 'postJson', 'uri' => '/api/students'],
        ['method' => 'postJson', 'uri' => '/api/students/show'],
        ['method' => 'patchJson', 'uri' => '/api/students/update'],

        // Incident Violations
        ['method' => 'getJson', 'uri' => '/api/incident_violations'],
        ['method' => 'postJson', 'uri' => '/api/incident_violations'],
        ['method' => 'postJson', 'uri' => '/api/incident_violations/show'],
        ['method' => 'getJson', 'uri' => '/api/incident_violations/count_by_location'],
        ['method' => 'patchJson', 'uri' => '/api/incident_violations/update'],

        // Parking Violations
        ['method' => 'getJson', 'uri' => '/api/parking_violations'],
        ['method' => 'postJson', 'uri' => '/api/parking_violations'],
        ['method' => 'postJson', 'uri' => '/api/parking_violations/show'],
        ['method' => 'patchJson', 'uri' => '/api/parking_violations/update'],
        ['method' => 'postJson', 'uri' => '/api/parking_violations/destroy'],
        ['method' => 'postJson', 'uri' => '/api/parking_violations/user'],
        ['method' => 'postJson', 'uri' => '/api/parking_violations/license_plate'],

        // Admins
        ['method' => 'getJson', 'uri' => '/api/admins'],
        ['method' => 'postJson', 'uri' => '/api/admins'],
        ['method' => 'postJson', 'uri' => '/api/admins/show'],
        ['method' => 'patchJson', 'uri' => '/api/admins/update'],
        ['method' => 'postJson', 'uri' => '/api/admins/reporter'],
        ['method' => 'postJson', 'uri' => '/api/admins/by_email'],
        ['method' => 'getJson', 'uri' => '/api/admins/parking'],
        ['method' => 'getJson', 'uri' => '/api/admins/face_encoding'],

        // Face Encodings
        ['method' => 'getJson', 'uri' => '/api/face_encodings'],
        ['method' => 'postJson', 'uri' => '/api/face_encodings'],
        ['method' => 'postJson', 'uri' => '/api/face_encodings/show'],
        ['method' => 'postJson', 'uri' => '/api/face_encodings/recognize'],

        // Logs
        ['method' => 'getJson', 'uri' => '/api/logs'],
        ['method' => 'postJson', 'uri' => '/api/logs'],
        ['method' => 'postJson', 'uri' => '/api/logs/history'],
        ['method' => 'getJson', 'uri' => '/api/logs/recent'],

        // Vehicle Movements
        ['method' => 'getJson', 'uri' => '/api/vehicle_movements'],
        ['method' => 'postJson', 'uri' => '/api/vehicle_movements'],
        ['method' => 'postJson', 'uri' => '/api/vehicle_movements/show'],
        ['method' => 'postJson', 'uri' => '/api/vehicle_movements/search'],
        ['method' => 'postJson', 'uri' => '/api/vehicle_movements/num_by_date'],
        ['method' => 'postJson', 'uri' => '/api/vehicle_movements/filter'],
        ['method' => 'postJson', 'uri' => '/api/vehicle_movements/num_by_vehicle_class'],
        ['method' => 'postJson', 'uri' => '/api/vehicle_movements/num_by_sticker'],
        ['method' => 'postJson', 'uri' => '/api/vehicle_movements/top10'],
        ['method' => 'postJson', 'uri' => '/api/vehicle_movements/filter_by_date'],
        ['method' => 'postJson', 'uri' => '/api/vehicle_movements/vehicle'],
    ];

    public function test_protected_endpoints_without_api_key()
    {
        echo "\n[TEST] test_protected_endpoints_without_api_key\n";
        foreach ($this->endpoints as $endpoint) {
            echo "Testing {$endpoint['method']} {$endpoint['uri']} WITHOUT API key...\n";
            $response = $this->{$endpoint['method']}($endpoint['uri']);
            dump($response->json());
            $response->assertStatus(403);
        }
    }

    public function test_protected_endpoints_with_invalid_api_key()
    {
        echo "\n[TEST] test_protected_endpoints_with_invalid_api_key\n";
        foreach ($this->endpoints as $endpoint) {
            echo "Testing {$endpoint['method']} {$endpoint['uri']} WITH INVALID API key...\n";
            $response = $this->withHeaders([
                'X-API-KEY' => 'invalid-key',
            ])->{$endpoint['method']}($endpoint['uri']);
            dump($response->json());
            $response->assertStatus(403);
        }
    }

    public function test_protected_endpoints_with_valid_api_key()
    {
        echo "\n[TEST] test_protected_endpoints_with_valid_api_key\n";
        $apiKey = env('API_KEY');

        foreach ($this->endpoints as $endpoint) {
            echo "Testing {$endpoint['method']} {$endpoint['uri']} WITH VALID API key...\n";
            $response = $this->withHeaders([
                'X-API-KEY' => $apiKey,
            ])->{$endpoint['method']}($endpoint['uri']);
            dump($response->json());

            if (!in_array($response->status(), [200, 404, 422])) {
                fwrite(STDERR, "⚠️ Endpoint {$endpoint['method']} {$endpoint['uri']} returned unexpected status {$response->status()}\n");
            }

            $this->assertContains(
                $response->status(),
                [200, 404, 422],
                "❌ Endpoint {$endpoint['method']} {$endpoint['uri']} returned status {$response->status()} with body: " . $response->getContent()
            );
        }
    }
} 