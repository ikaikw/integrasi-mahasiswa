<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MembershipResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'order_id' => $this->order_id,
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'mahasiswa' => new MahasiswaResource($this->whenLoaded('mahasiswa')),
            'plan' => new MembershipPlanResource($this->whenLoaded('plan')),
        ];
    }
}
