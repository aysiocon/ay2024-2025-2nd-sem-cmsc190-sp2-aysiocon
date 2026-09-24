<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FaceEncodingResource extends JsonResource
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
            'encoding' => $this->encoding,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
