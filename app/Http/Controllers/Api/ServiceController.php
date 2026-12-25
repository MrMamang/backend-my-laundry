<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    use ApiResponseTrait;

    public function index()
    {
        $services = Service::orderBy('id', 'asc')->get();

        return $this->successResponse(
            ServiceResource::collection($services),
            'Daftar layanan berhasil diambil'
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'service_name' => 'required|string|max:100',
            'unit' => 'required|in:kg,pcs',
            'price_per_unit' => 'required|numeric|min:1',
            'estimated_hours' => 'required|integer|min:1',
        ]);

        $service = Service::create($validated);

        return $this->successResponse(
            new ServiceResource($service),
            'Layanan berhasil ditambahkan',
            201
        );
    }

    public function update(Request $request, Service $service)
    {
        $validated = $request->validate([
            'service_name' => 'sometimes|required|string|max:100',
            'unit' => 'sometimes|required|in:kg,pcs',
            'price_per_unit' => 'sometimes|required|numeric|min:1',
            'estimated_hours' => 'sometimes|required|integer|min:1',
        ]);

        $service->update($validated);

        return $this->successResponse(
            new ServiceResource($service),
            'Layanan berhasil diperbarui'
        );
    }

    public function destroy(Service $service)
    {
        if ($service->orders()->exists()) {
            return $this->errorResponse(
                'Layanan tidak dapat dihapus karena sudah digunakan pada pesanan.',
                409
            );
        }

        $service->delete();

        return $this->successResponse(null, 'Layanan berhasil dihapus');
    }
}
