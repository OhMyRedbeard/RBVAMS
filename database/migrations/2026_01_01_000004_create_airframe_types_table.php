<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('airframe_types', function (Blueprint $table) {
            $table->id();
            $table->string('icao_code', 8)->unique();
            $table->string('manufacturer');
            $table->string('name');
            $table->unsignedSmallInteger('passenger_capacity');
            $table->unsignedInteger('range_nm');
            $table->unsignedSmallInteger('cruise_speed_kts');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('airframe_types');
    }
};
