<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendOrderStatusPushNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Maksimal percobaan ulang jika pengiriman gagal (FR-06.7).
     */
    public int $tries = 3;

    /**
     * Jeda antar percobaan ulang dalam detik.
     */
    public int $backoff = 5;

    private const STATUS_LABELS = [
        'queued' => 'Antre',
        'processing' => 'Diproses',
        'ready' => 'Siap Diambil / Diantar',
        'completed' => 'Selesai',
    ];

    public function __construct(
        public Order $order,
        public string $newStatus
    ) {}

    public function handle(): void
    {
        $customer = $this->order->customer;

        // FR-06.4: Lewati jika pelanggan belum memberi izin notifikasi atau sudah logout
        if (! $customer || empty($customer->expo_push_token)) {
            Log::info("Push notification dilewati: token kosong untuk order {$this->order->order_code}");
            return;
        }

        $statusLabel = self::STATUS_LABELS[$this->newStatus] ?? $this->newStatus;

        $payload = [
            'to' => $customer->expo_push_token,
            'sound' => 'default',
            'title' => "Status Pesanan {$this->order->order_code}",
            'body' => "Cucian Anda sekarang berstatus: {$statusLabel}.",
            'data' => [
                'order_id' => $this->order->id,
                'order_code' => $this->order->order_code,
                'status' => $this->newStatus,
            ],
        ];

        $response = Http::timeout(10)
            ->when(app()->environment('local'), fn ($http) => $http->withoutVerifying())
            ->post('https://exp.host/--/api/v2/push/send', $payload);

        if ($response->failed()) {
            Log::warning("Gagal mengirim Expo Push Notification untuk order {$this->order->order_code}", [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            $response->throw(); // Picu mekanisme retry otomatis
        }

        // Bersihkan token jika Expo melaporkan perangkat sudah tidak terdaftar
        $ticket = $response->json('data');
        if (
            is_array($ticket)
            && ($ticket['status'] ?? null) === 'error'
            && ($ticket['details']['error'] ?? null) === 'DeviceNotRegistered'
        ) {
            $customer->update(['expo_push_token' => null]);
            Log::info("expo_push_token dikosongkan karena DeviceNotRegistered (user_id: {$customer->id})");
        }
    }
}
