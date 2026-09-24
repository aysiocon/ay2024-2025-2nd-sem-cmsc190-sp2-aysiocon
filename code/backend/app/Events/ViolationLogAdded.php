<?php

namespace App\Events;

use App\Models\Violation;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ViolationLogAdded implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $violationId;
    public $licensePlateNumber;
    public $classification;
    public $is_resolved;
    public $date_identified;

    /**
     * Create a new event instance.
     */
    public function __construct(Violation $violation)
    {
        // Store the relevant fields instead of the entire object
        $this->violationId = $violation->id;
        $this->licensePlateNumber = $violation->license_plate_number;
        $this->classification = $violation->classification; 
        $this->is_resolved = $violation->is_resolved; 
        $this->date_identified = $violation->date_identified;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        error_log("Broadcating events");
        return [
            new Channel('violation-logs'),
        ];
    }

    /**
     * Get the event name for broadcasting.
     */
    public function broadcastAs(): string
    {
        error_log("return broadcast res");
        return 'violation.created';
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
            'id' => $this->violationId,
            'license_plate_number' => $this->licensePlateNumber,
            'classification' => $this->classification,
            'date_identified' => $this->date_identified,
            'is_resolved' => $this->is_resolved,
        ];
    }
}
