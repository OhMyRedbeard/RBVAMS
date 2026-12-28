<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pireps', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 16)->unique();
            $table->string('pilot_name');
            $table->string('pilot_email');
            $table->string('flight_number', 16);
            $table->foreignId('airframe_type_id')->nullable()->constrained('airframe_types')->nullOnDelete();
            $table->string('airframe_name');
            $table->foreignId('departure_airport_id')->constrained('airports')->restrictOnDelete();
            $table->foreignId('arrival_airport_id')->constrained('airports')->restrictOnDelete();
            $table->date('flight_date');
            $table->unsignedSmallInteger('flight_time_minutes');
            $table->unsignedInteger('distance_nm');
            $table->unsignedSmallInteger('passengers');
            $table->unsignedInteger('cruise_altitude_ft')->nullable();
            $table->text('remarks')->nullable();
            $table->string('status', 16)->default('pending')->index();
            $table->text('admin_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['departure_airport_id', 'arrival_airport_id'], 'pireps_route_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pireps');
    }
};
