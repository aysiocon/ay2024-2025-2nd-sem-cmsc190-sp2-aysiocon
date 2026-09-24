<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LogResource extends JsonResource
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
            'student_number' => $this->student_number,
            'has_id' => $this->has_id,
            'entry_time' => $this->entry_time,
            'status' => $this->status,
            'remarks' => $this->remarks,
        ];
    }
}
