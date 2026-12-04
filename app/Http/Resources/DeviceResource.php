<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeviceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category?->name,
            'brand' => $this->brand?->name,
            'model' => $this->model,
            'serial_number' => $this->serial_number,
            'description' => $this->description,
        ];
    }
}
