<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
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
            'license_plate_number' =>  $this->license_plate_number,
            'vehicle_color' =>  $this->vehicle_color,
            'vehicle_class' =>  $this->vehicle_class,
            'vehicle_make_model' =>  $this->vehicle_make_model,
            'with_UP_sticker' =>  $this->with_UP_sticker,
            'created_at' =>  $this->created_at,
        ];
    }
}
