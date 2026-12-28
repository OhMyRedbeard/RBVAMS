<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pilots', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('email')->unique();
            $table->string('password');
            $table->string('api_key', 64)->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('schedule_fares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('schedules')->cascadeOnDelete();
            $table->string('code', 24);
            $table->string('name', 80);
            $table->string('type', 16)->default('passenger');
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['schedule_id', 'code']);
            $table->index(['schedule_id', 'type', 'sort_order']);
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->string('flight_type', 16)->default('passenger')->index();
        });

        Schema::table('airframe_types', function (Blueprint $table) {
            $table->unsignedInteger('cargo_capacity_lbs')->nullable();
        });

        Schema::table('airports', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedBigInteger('pilot_id')->nullable()->index();
            $table->unsignedBigInteger('schedule_fare_id')->nullable()->index();
            $table->string('fare_name', 80)->nullable();
            $table->decimal('fare_price', 10, 2)->nullable();
            $table->string('fare_type', 16)->default('passenger');
            $table->unsignedBigInteger('pirep_id')->nullable()->index();
            $table->string('simbrief_id', 32)->nullable();
            $table->string('simbrief_url', 500)->nullable();
            $table->timestamp('simbrief_generated_at')->nullable();
        });

        Schema::table('pireps', function (Blueprint $table) {
            $table->unsignedBigInteger('pilot_id')->nullable()->index();
            $table->unsignedBigInteger('booking_id')->nullable()->index();
            $table->unsignedBigInteger('schedule_id')->nullable()->index();
            $table->unsignedBigInteger('schedule_fare_id')->nullable()->index();
            $table->string('fare_name', 80)->nullable();
            $table->decimal('fare_price', 10, 2)->nullable();
            $table->string('flight_type', 16)->default('passenger');
            $table->unsignedInteger('cargo_lbs')->nullable();
            $table->string('source', 24)->default('manual');
            $table->string('source_name', 64)->nullable();
            $table->string('acars_status', 8)->nullable();
            $table->text('route')->nullable();
            $table->unsignedInteger('planned_distance_nm')->nullable();
            $table->unsignedSmallInteger('planned_flight_time_minutes')->nullable();
            $table->unsignedInteger('block_fuel')->nullable();
            $table->unsignedInteger('fuel_used')->nullable();
            $table->string('block_off_time', 40)->nullable();
            $table->string('block_on_time', 40)->nullable();
            $table->integer('landing_rate')->nullable();
            $table->timestamp('submitted_at')->nullable();
        });

        Schema::table('event_rsvps', function (Blueprint $table) {
            $table->unsignedBigInteger('pilot_id')->nullable()->index();
        });

        Schema::create('pirep_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pirep_id')->constrained('pireps')->cascadeOnDelete();
            $table->string('client_id', 40)->nullable();
            $table->unsignedInteger('sequence')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->integer('altitude_msl')->nullable();
            $table->integer('altitude_agl')->nullable();
            $table->unsignedSmallInteger('heading')->nullable();
            $table->unsignedSmallInteger('ground_speed')->nullable();
            $table->integer('vertical_speed')->nullable();
            $table->unsignedInteger('fuel')->nullable();
            $table->string('sim_time', 40)->nullable();
            $table->string('status', 12)->nullable();
            $table->decimal('distance_nm', 10, 2)->nullable();
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();

            $table->index(['pirep_id', 'sequence']);
        });

        // Backfill one Economy fare for every schedule that already exists.
        $now = now();
        $schedules = DB::table('schedules')->orderBy('id')->get(['id', 'base_fare']);

        foreach ($schedules as $schedule) {
            $fareId = DB::table('schedule_fares')->insertGetId([
                'schedule_id' => $schedule->id,
                'code' => 'ECON',
                'name' => 'Economy',
                'type' => 'passenger',
                'price' => $schedule->base_fare,
                'sort_order' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('bookings')
                ->where('schedule_id', $schedule->id)
                ->whereNull('schedule_fare_id')
                ->update([
                    'schedule_fare_id' => $fareId,
                    'fare_name' => 'Economy',
                    'fare_price' => $schedule->base_fare,
                    'fare_type' => 'passenger',
                ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pirep_positions');

        Schema::table('event_rsvps', function (Blueprint $table) {
            $table->dropIndex(['pilot_id']);
            $table->dropColumn('pilot_id');
        });

        Schema::table('pireps', function (Blueprint $table) {
            $table->dropIndex(['pilot_id']);
            $table->dropIndex(['booking_id']);
            $table->dropIndex(['schedule_id']);
            $table->dropIndex(['schedule_fare_id']);
            $table->dropColumn([
                'pilot_id',
                'booking_id',
                'schedule_id',
                'schedule_fare_id',
                'fare_name',
                'fare_price',
                'flight_type',
                'cargo_lbs',
                'source',
                'source_name',
                'acars_status',
                'route',
                'planned_distance_nm',
                'planned_flight_time_minutes',
                'block_fuel',
                'fuel_used',
                'block_off_time',
                'block_on_time',
                'landing_rate',
                'submitted_at',
            ]);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['pilot_id']);
            $table->dropIndex(['schedule_fare_id']);
            $table->dropIndex(['pirep_id']);
            $table->dropColumn([
                'pilot_id',
                'schedule_fare_id',
                'fare_name',
                'fare_price',
                'fare_type',
                'pirep_id',
                'simbrief_id',
                'simbrief_url',
                'simbrief_generated_at',
            ]);
        });

        Schema::table('airports', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });

        Schema::table('airframe_types', function (Blueprint $table) {
            $table->dropColumn('cargo_capacity_lbs');
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropIndex(['flight_type']);
            $table->dropColumn('flight_type');
        });

        Schema::dropIfExists('schedule_fares');
        Schema::dropIfExists('pilots');
    }
};
