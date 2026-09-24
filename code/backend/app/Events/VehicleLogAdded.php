<?php

namespace App\Events;

use App\Jobs\ProcessNewVehicleLog;
use App\Models\VehicleMovement;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class VehicleLogAdded implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $vehicleMovementId;
    public $licensePlateNumber;
    public $vehicleClass;
    public $vehicleMakeModel;
    public $vehicleColor;
    public $timestamp;
    public $withUpSticker;

    /**
     * Create a new event instance.
     */
    public function __construct(VehicleMovement $vehicleMovement)
    {
        // Store the relevant fields instead of the entire object
        $this->vehicleMovementId = $vehicleMovement->id;
        $this->licensePlateNumber = $vehicleMovement->vehicle->license_plate_number;
        $this->vehicleClass = $vehicleMovement->vehicle->vehicle_class->value; // <- convert Enum to string
        $this->vehicleMakeModel = $vehicleMovement->vehicle->vehicle_make_model->value; // <- convert Enum to string
        $this->vehicleColor = $vehicleMovement->vehicle->vehicle_color;
        $this->timestamp = $vehicleMovement->timestamp->toISOString(); // <- convert Carbon to string
        $this->withUpSticker = $vehicleMovement->vehicle->with_UP_sticker;

        // Dispatch the job to process the new vehicle log
        // ProcessNewVehicleLog::dispatch($vehicleMovement);
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        error_log("Broadcating eventsss");
        return [
            new Channel('vehicle-logs'),
        ];
    }

    /**
     * Get the event name for broadcasting.
     */
    public function broadcastAs(): string
    {
        error_log("return broadcast res");
        return 'vehicle_movement.created';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array
     */
    public function broadcastWith(): array
    {
        error_log("returning broadcast log res");
        return [
            'id' => $this->vehicleMovementId,
            'vehicle_class' => $this->vehicleClass,
            'vehicle_make_model' => $this->vehicleMakeModel,
            'vehicle_color' => $this->vehicleColor,
            'license_plate_number' => $this->licensePlateNumber,
            'timestamp' => $this->timestamp,
            'with_UP_sticker' => $this->withUpSticker,
        ];
    }
}
