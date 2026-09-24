<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ViolationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // return parent::toArray($request)
        return [
            'id' => $this->id,
            'license_plate_number' => $this->license_plate_number,
            'classification' => $this->classification,
            'is_resolved' => $this->is_resolved,
            'date_identified' => $this->date_identified,
        ];
    }
}
