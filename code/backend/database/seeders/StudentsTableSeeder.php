<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StudentsTableSeeder extends Seeder
{
    public function run()
    {
        // $this->seedFromCSV('students', database_path('../../dummy_data/students.csv'));
        $this->seedFromCSV('face_encodings', database_path('../../dummy_data/face_encodings.csv'));
        // $this->seedFromCSV('logs', database_path('../../dummy_data/logs.csv'));
    }

    private function seedFromCSV(string $table, string $path)
    {
        if (!file_exists($path)) {
            Log::warning("CSV file not found for table '$table' at path: $path");
            return;
        }

        if (($handle = fopen($path, 'r')) !== false) {
            $header = fgetcsv($handle, 1000, ',');

            while (($row = fgetcsv($handle, 1000, ',')) !== false) {
                $rowData = array_combine($header, $row);

                // Normalize timestamps
                foreach (['created_at', 'updated_at', 'deleted_at'] as $tsField) {
                    if (isset($rowData[$tsField])) {
                        $rowData[$tsField] = $this->formatTimestamp($rowData[$tsField]);
                    }
                }

                try {
                    Log::debug("Seeding row into '$table':", $rowData);
                    DB::table($table)->insert($rowData);
                } catch (\Exception $e) {
                    Log::error("Failed to insert row into '$table': " . json_encode($rowData) . " - " . $e->getMessage());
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

        return date('Y-m-d H:i:s', strtotime($value));
    }
}
