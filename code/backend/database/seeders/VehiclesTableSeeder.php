<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Faker\Factory as Faker;

class VehiclesTableSeeder extends Seeder
{
    public function run()
    {
        $faker = Faker::create();

        $vehicleClasses = ['Sedan', 'MPVSUV', 'Hatchback', 'Jeepney', 'Van', 'Ebike'];
        $vehicleModels = ['Ford', 'Honda', 'Hyundai', 'Isuzu', 'Mitsubishi', 'Nissan', 'Suzuki', 'Toyota', 'Kia', 'No Brand'];

        $vehicles = [];
        $vehicleMovements = [];

        for ($i = 0; $i < 500; $i++) {
            // Unique license plate generation (e.g. "ABC1234")
            $plate = strtoupper($faker->unique()->bothify('???####'));

            $vehicles[] = [
                'license_plate_number' => $plate,
                'vehicle_color' => $faker->safeColorName,
                'vehicle_class' => $faker->randomElement($vehicleClasses),
                'vehicle_make_model' => $faker->randomElement($vehicleModels),
                'with_UP_sticker' => $faker->boolean,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            // 1–3 movements per vehicle
            $movementCount = rand(1, 3);
            for ($j = 0; $j < $movementCount; $j++) {
                $vehicleMovements[] = [
                    'id' => Str::uuid(),
                    'license_plate_number' => $plate,
                    'timestamp' => $faker->dateTimeBetween('-30 days', 'now'),
                    'created_at' => now(),
                    'updated_at' => now(),
                    'deleted_at' => null,
                ];
            }
        }

        // Insert in chunks
        foreach (array_chunk($vehicles, 100) as $chunk) {
            DB::table('vehicles')->insert($chunk);
        }

        foreach (array_chunk($vehicleMovements, 100) as $chunk) {
            DB::table('vehicle_movements')->insert($chunk);
        }
    }
}
