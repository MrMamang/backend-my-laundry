<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Jobs\SendOrderStatusPushNotification;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Service;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    use ApiResponseTrait;

    /**
     * Urutan transisi status yang diizinkan (FR-05.1 & FR-05.4).
     */
    private const STATUS_TRANSITIONS = [
        'queued' => 'processing',
        'processing' => 'ready',
        'ready' => 'completed',
    ];

    public function index(Request $request)
    {
        $user = $request->user();

        $query = Order::with(['customer', 'service'])
            ->latest('created_at');

        // Isolasi data: Customer hanya melihat pesanannya sendiri
        if ($user->role !== 'admin') {
            $query->where('customer_id', $user->id);
        }

        // Filter status opsional (?status=queued|processing|ready|completed)
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $orders = $query->get();

        return $this->successResponse(
            OrderResource::collection($orders),
            'Daftar pesanan berhasil diambil'
        );
    }

    public function store(StoreOrderRequest $request)
    {
        $user = $request->user();
        $validated = $request->validated();

        $order = DB::transaction(function () use ($user, $validated) {
            $service = Service::findOrFail($validated['service_id']);
            $totalPrice = round((float) $validated['weight_or_qty'] * (float) $service->price_per_unit, 2);
            $orderCode = $this->generateOrderCode();

            $order = Order::create([
                'order_code' => $orderCode,
                'customer_id' => $user->id,
                'service_id' => $service->id,
                'weight_or_qty' => $validated['weight_or_qty'],
                'total_price' => $totalPrice,
                'status' => 'queued',
                'is_delivery' => $validated['is_delivery'],
                'pickup_latitude' => $validated['is_delivery'] ? $validated['pickup_latitude'] : null,
                'pickup_longitude' => $validated['is_delivery'] ? $validated['pickup_longitude'] : null,
                'address_notes' => $validated['is_delivery'] ? $validated['address_notes'] : null,
            ]);

            OrderStatusLog::create([
                'order_id' => $order->id,
                'status' => 'queued',
                'changed_by' => $user->id,
                'created_at' => now(),
            ]);

            return $order->load(['customer', 'service', 'statusLogs.admin']);
        });

        return $this->successResponse(
            new OrderResource($order),
            'Pesanan berhasil dibuat',
            201
        );
    }

    public function show(Request $request, Order $order)
    {
        $user = $request->user();

        // Cegah customer melihat pesanan milik pengguna lain
        if ($user->role !== 'admin' && $order->customer_id !== $user->id) {
            return $this->errorResponse('Anda tidak memiliki akses ke pesanan ini.', 403);
        }

        $order->load(['customer', 'service', 'statusLogs.admin']);

        return $this->successResponse(
            new OrderResource($order),
            'Detail pesanan berhasil diambil'
        );
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order)
    {
        $newStatus = $request->validated()['status'];
        $currentStatus = $order->status;

        $expectedNext = self::STATUS_TRANSITIONS[$currentStatus] ?? null;
        if ($expectedNext !== $newStatus) {
            return $this->errorResponse(
                "Transisi status dari '{$currentStatus}' ke '{$newStatus}' tidak valid.",
                422
            );
        }

        DB::transaction(function () use ($request, $order, $newStatus) {
            $order->update(['status' => $newStatus]);

            OrderStatusLog::create([
                'order_id' => $order->id,
                'status' => $newStatus,
                'changed_by' => $request->user()->id,
                'created_at' => now(),
            ]);
        });
        SendOrderStatusPushNotification::dispatch($order, $newStatus);

        $order->load(['customer', 'service', 'statusLogs.admin']);

        return $this->successResponse(
            new OrderResource($order),
            'Status pesanan berhasil diperbarui'
        );
    }

    /**
     * Generator kode nota unik harian berformat ML-YYYYMMDD-XXX.
     */
    private function generateOrderCode(): string
    {
        $datePrefix = 'ML-' . now()->format('Ymd') . '-';

        $lastOrder = Order::where('order_code', 'like', $datePrefix . '%')
            ->lockForUpdate()
            ->orderByDesc('order_code')
            ->first();

        $nextNumber = $lastOrder
            ? ((int) substr($lastOrder->order_code, -3)) + 1
            : 1;

        return $datePrefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }
}
