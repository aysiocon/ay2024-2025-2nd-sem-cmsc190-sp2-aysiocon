<?php

namespace App\Jobs;

use App\Models\VehicleMovement;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessNewVehicleLog implements ShouldQueue
{
    use Queueable;

    protected $vehicleMovement;

    /**
     * Create a new job instance.
     */
    public function __construct(VehicleMovement $vehicleMovement)
    {
        error_log("processing new vehicle logs yeeey");
        $this->vehicleMovement = $vehicleMovement;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Process the vehicle log, such as updating records, logging, or any other task
        Log::info("Processing new vehicle log: " . $this->vehicleMovement->license_plate_number);

        // For example: Add your business logic for processing the vehicle log here
        // Example: Store the vehicle movement in a separate table, send notifications, etc.
    }
}
