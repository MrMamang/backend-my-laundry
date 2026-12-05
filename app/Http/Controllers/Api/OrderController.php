<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Jobs\SendOrderStatusPushNotification;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Order::with(['service', 'customer', 'statusLogs'])->latest('id');

        if ($user->role !== 'admin') {
            $query->where('customer_id', $user->id);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar pesanan berhasil dimuat.',
            'data' => OrderResource::collection($query->get()),
        ]);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $service = Service::findOrFail($validated['service_id']);
        $totalPrice = round((float) $validated['weight_or_qty'] * (float) $service->price_per_unit, 2);

        $order = DB::transaction(function () use ($validated, $user, $service, $totalPrice) {
            $today = now()->format('Ymd');
            $sequence = Order::where('order_code', 'like', "ML-{$today}-%")->count() + 1;
            $orderCode = sprintf('ML-%s-%03d', $today, $sequence);

            $order = Order::create([
                'order_code' => $orderCode,
                'customer_id' => $user->id,
                'service_id' => $service->id,
                'weight_or_qty' => $validated['weight_or_qty'],
                'total_price' => $totalPrice,
                'status' => 'queued',
                'is_delivery' => (bool) $validated['is_delivery'],
                'pickup_latitude' => $validated['pickup_latitude'] ?? null,
                'pickup_longitude' => $validated['pickup_longitude'] ?? null,
                'address_notes' => $validated['address_notes'] ?? null,
            ]);

            OrderStatusLog::create([
                'order_id' => $order->id,
                'status' => 'queued',
                'changed_by' => $user->id,
                'created_at' => now(),
            ]);

            return $order->load(['service', 'customer', 'statusLogs']);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Nota pesanan digital berhasil dibuat.',
            'data' => new OrderResource($order),
        ], 201);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if ($user->role !== 'admin' && $order->customer_id !== $user->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak diizinkan melihat pesanan ini.',
                'data' => null,
            ], 403);
        }

        $order->load(['service', 'customer', 'statusLogs']);

        return response()->json([
            'status' => 'success',
            'message' => 'Detail pesanan berhasil dimuat.',
            'data' => new OrderResource($order),
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $validated = $request->validated();
        $admin = $request->user();

        DB::transaction(function () use ($order, $validated, $admin) {
            $order->update(['status' => $validated['status']]);
            OrderStatusLog::create([
                'order_id' => $order->id,
                'status' => $validated['status'],
                'changed_by' => $admin->id,
                'created_at' => now(),
            ]);
        });

        $order->load(['service', 'customer', 'statusLogs']);
        SendOrderStatusPushNotification::dispatch(
            $order->id,
            $order->order_code,
            $order->status,
            $order->customer?->expo_push_token,
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Status pesanan diperbarui dan notifikasi dijadwalkan.',
            'data' => new OrderResource($order),
        ]);
    }
}
