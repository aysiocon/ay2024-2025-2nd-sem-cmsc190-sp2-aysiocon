<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Faker\Factory as Faker;

class ViolationsTableSeeder extends Seeder
{
    public function run()
    {
        $faker = Faker::create();

        $classifications = ['parking', 'not yielding to stop sign', 'illegal turning', 'stopping on pedestrian lane'];
        $locations = ['main gate', 'pili drive', 'raymundo'];
        $violatorTypes = ['student', 'alumni', 'visitor'];

        // Admin employee IDs (should exist in 'admins' table)
        $adminIds = DB::table('admins')->pluck('employee_id')->toArray();
        if (empty($adminIds)) {
            $adminIds = ['EMP001']; // fallback dummy
        }

        // Get vehicle plates
        $plates = DB::table('vehicles')->pluck('license_plate_number')->toArray();
        if (empty($plates)) {
            throw new \Exception("No vehicles found. Run VehiclesTableSeeder first.");
        }

        $violations = [];
        $incidentViolations = [];
        $parkingViolations = [];

        for ($i = 0; $i < 300; $i++) {
            $plate = $faker->randomElement($plates);
            $violationId = Str::uuid();
            $classification = $faker->randomElement($classifications);
            $date = $faker->dateTimeBetween('-30 days', 'now');

            $violations[] = [
                'id' => $violationId,
                'license_plate_number' => $plate,
                'classification' => $classification,
                'is_resolved' => $faker->boolean(30), // 30% resolved
                'date_identified' => $date,
                'created_at' => now(),
                'updated_at' => now(),
                'deleted_at' => null,
            ];

            $incidentViolations[] = [
                'id' => Str::uuid(),
                'violation_id' => $violationId,
                'snapshot' => $faker->imageUrl(640, 480, 'transport', true),
                'location' => $faker->randomElement($locations),
                'deleted_at' => null,
            ];

            if ($classification === 'parking') {
                $parkingViolations[] = [
                    'id' => Str::uuid(),
                    'violation_id' => $violationId,
                    'reported_by' => $faker->randomElement($adminIds),
                    'violator_classification' => $faker->randomElement($violatorTypes),
                    'image_url_front' => $faker->imageUrl(640, 480, 'vehicles', true),
                    'image_url_back' => $faker->imageUrl(640, 480, 'vehicles', true),
                    'location_latitude' => $faker->latitude(14.65, 14.66),
                    'location_longitude' => $faker->longitude(121.06, 121.07),
                    'deleted_at' => null,
                ];
            }
        }

        // Insert in chunks
        foreach (array_chunk($violations, 100) as $chunk) {
            DB::table('violations')->insert($chunk);
        }
        foreach (array_chunk($incidentViolations, 100) as $chunk) {
            DB::table('incident_violations')->insert($chunk);
        }
        foreach (array_chunk($parkingViolations, 100) as $chunk) {
            DB::table('parking_violations')->insert($chunk);
        }
    }
}
