<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('departure_airport_id')->constrained('airports')->restrictOnDelete();
            $table->foreignId('arrival_airport_id')->constrained('airports')->restrictOnDelete();
            $table->unsignedInteger('distance_nm');
            $table->decimal('base_fare', 10, 2);
            $table->timestamps();

            // One row per departure/arrival pairing, forever.
            $table->unique(['departure_airport_id', 'arrival_airport_id'], 'schedules_route_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
