<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_code' => $this->order_code,
            'customer_id' => $this->customer_id,
            'service_id' => $this->service_id,
            'weight_or_qty' => (float) $this->weight_or_qty,
            'total_price' => (float) $this->total_price,
            'status' => $this->status,
            'is_delivery' => (bool) $this->is_delivery,
            'pickup_latitude' => $this->pickup_latitude !== null ? (float) $this->pickup_latitude : null,
            'pickup_longitude' => $this->pickup_longitude !== null ? (float) $this->pickup_longitude : null,
            'address_notes' => $this->address_notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'service' => $this->whenLoaded('service', fn () => new ServiceResource($this->service)),
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                'phone_number' => $this->customer->phone_number,
                'role' => $this->customer->role,
            ]),
            'status_logs' => $this->whenLoaded('statusLogs', fn () => $this->statusLogs->map(fn ($log) => [
                'id' => $log->id,
                'order_id' => $log->order_id,
                'status' => $log->status,
                'changed_by' => $log->changed_by,
                'created_at' => is_string($log->created_at)
                    ? date(DATE_ATOM, strtotime($log->created_at))
                    : $log->created_at?->toIso8601String(),
            ])),
        ];
    }
}
