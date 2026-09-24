<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ParkingViolationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // return parent::toArray($request);
        return [
            'id' => $this->id,
            'violation_id' => $this->violation_id,
            'reported_by' => $this->reported_by,
            'violator_classification' =>$this->violator_classification,
            'image_url_front' => $this->image_url_front,
            'image_url_back' => $this->image_url_back,
            'location_latitude' => $this->location_latitude,
            'location_longitude' => $this->location_longitude,
        ];
    }
}
