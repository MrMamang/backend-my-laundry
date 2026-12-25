<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('service_name', 100);
            $table->string('unit', 10);
            $table->decimal('price_per_unit', 12, 2);
            $table->integer('estimated_hours');
            $table->timestamps();
        });

        DB::statement("ALTER TABLE services ADD CONSTRAINT services_unit_check CHECK (unit IN ('kg', 'pcs'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
