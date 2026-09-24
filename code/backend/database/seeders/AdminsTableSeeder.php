<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdminsTableSeeder extends Seeder
{
    public function run()
    {
        $path = database_path('../../dummy_data/admins.csv');
        
        if (!file_exists($path)) {
            throw new \Exception("CSV file not found at path: $path");
        }

        if (($handle = fopen($path, 'r')) !== false) {
            $header = fgetcsv($handle, 1000, ','); // Read header

            while (($row = fgetcsv($handle, 1000, ',')) !== false) {
                $rowData = array_combine($header, $row);

                // Cast specific fields explicitly if needed
                $rowData['created_at'] = $this->formatTimestamp($rowData['created_at']);
                $rowData['updated_at'] = $this->formatTimestamp($rowData['updated_at']);
                $rowData['deleted_at'] = $this->formatTimestamp($rowData['deleted_at']);

                try {
                    DB::table('admins')->insert($rowData);
                } catch (\Exception $e) {
                    Log::error("Failed to insert admin row: " . json_encode($rowData) . " - " . $e->getMessage());
                }
            }

            fclose($handle);
        }
    }

    private function formatTimestamp($value)
    {
        if ($value === null || strtolower($value) === 'null' || trim($value) === '') {
            return null;
        }

        // Optional: Add more format handling if needed
        return date('Y-m-d H:i:s', strtotime($value));
    }
}
