<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

class SendOrderStatusPushNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $orderId,
        public readonly string $orderCode,
        public readonly string $status,
        public readonly ?string $expoPushToken,
    ) {}

    public function handle(): void
    {
        if (empty($this->expoPushToken)) {
            return;
        }

        $labels = [
            'queued' => 'Antre',
            'processing' => 'Sedang Diproses',
            'ready' => 'Siap Diambil / Diantar',
            'completed' => 'Selesai',
        ];
        $statusLabel = $labels[$this->status] ?? $this->status;

        Http::timeout(5)->post('https://exp.host/--/api/v2/push/send', [
            'to' => $this->expoPushToken,
            'title' => "Update Pesanan {$this->orderCode}",
            'body' => "Status cucian Anda kini: {$statusLabel}.",
            'data' => [
                'order_id' => $this->orderId,
                'order_code' => $this->orderCode,
                'status' => $this->status,
            ],
        ]);
    }
}
