<?php

namespace App\Http\Resources;

use App\Enums\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $staff = $request->user()?->role !== Role::Customer;

        return [
            'ticket_number' => $this->ticket_number,
            'status' => ['value' => $this->current_status->value, 'label' => $this->current_status->label(), 'progress' => $this->current_status->progress()],
            'channel' => $this->channel->value,
            'complaint' => $this->complaint,
            'device' => new DeviceResource($this->whenLoaded('device')),
            'service_type' => $this->whenLoaded('serviceType', fn () => $this->serviceType->name),
            'customer' => $this->when($staff && $this->relationLoaded('customer'), fn () => ['code' => $this->customer->customer_code, 'name' => $this->customer->name, 'phone' => $this->customer->phone]),
            'final_cost' => $this->final_cost,
            'received_at' => $this->received_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'picked_up_at' => $this->picked_up_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
