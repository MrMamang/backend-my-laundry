<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\JsonResponse;

class ServiceController extends Controller
{
    public function index(): JsonResponse
    {
        $services = Service::orderBy('id')->get();
        return response()->json([
            'status' => 'success',
            'message' => 'Daftar layanan berhasil dimuat.',
            'data' => ServiceResource::collection($services),
        ]);
    }

    public function store(StoreServiceRequest $request): JsonResponse
    {
        $service = Service::create($request->validated());
        return response()->json([
            'status' => 'success',
            'message' => 'Layanan berhasil ditambahkan.',
            'data' => new ServiceResource($service),
        ], 201);
    }

    public function update(StoreServiceRequest $request, Service $service): JsonResponse
    {
        $service->update($request->validated());
        return response()->json([
            'status' => 'success',
            'message' => 'Layanan berhasil diperbarui.',
            'data' => new ServiceResource($service->fresh()),
        ]);
    }

    public function destroy(Service $service): JsonResponse
    {
        $service->delete();
        return response()->json([
            'status' => 'success',
            'message' => 'Layanan berhasil dihapus.',
            'data' => null,
        ]);
    }
}
