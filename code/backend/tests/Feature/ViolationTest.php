<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class ViolationTest extends TestCase
{
	/**
	 * A basic feature test example.
	 */

	protected function setUp(): void
	{
		parent::setUp();
		$this->artisan('migrate:fresh');
	}

	public function test_index_violations_empty() {
		$response = $this->getJson('/api/violations', [
			'X-API-KEY' => env('API_KEY'),
		]);
		$response->assertStatus(200)
			->assertJson([
				'success' => false,
				'message' => 'No violations found',
			]);
	}

	public function test_store_violation_success() {
		$data = [
			'license_plate_number' => 'TEST-' . uniqid(),
			'classification' => 'overspeeding',
			'snapshot' => 'snapshot.jpg',
			'location' => 'main gate',
		];
		$response = $this->withHeaders([
			'X-API-KEY' => env('API_KEY'),
		])->postJson('/api/violations', $data);
		$response->assertStatus(200)
			->assertJson([
				'success' => true,
				'message' => 'Violation created successfully',
			])
			->assertJsonStructure([
				'data' => [
					'id',
					'license_plate_number',
					'classification',
					'is_resolved',
					'date_identified',
				]
			]);
	}

	public function test_store_violation_validation_error() {
		$data = [
			// missing license_plate_number
			'classification' => 'overspeeding',
			'snapshot' => 'snapshot.jpg',
			'location' => 'main gate',
		];
		$response = $this->withHeaders([
			'X-API-KEY' => env('API_KEY'),
		])->postJson('/api/violations', $data);
		$response->assertStatus(422)
			->assertJson([
				'success' => false,
				'message' => 'Validation failed',
			])
			->assertJsonStructure([
				'errors'
			]);
	}

	
}
