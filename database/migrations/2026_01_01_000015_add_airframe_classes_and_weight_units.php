<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('airframe_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('airframe_type_id')->constrained('airframe_types')->cascadeOnDelete();
            $table->string('code', 1);
            $table->unsignedInteger('capacity');
            $table->decimal('price', 10, 2);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['airframe_type_id', 'code']);
        });

        Schema::table('airframe_types', function (Blueprint $table) {
            $table->string('type', 16)->default('passenger')->index();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedBigInteger('airframe_class_id')->nullable()->index();
            $table->string('fare_code', 1)->nullable();
            $table->string('fare_unit', 8)->nullable();
            $table->unsignedInteger('class_capacity')->nullable();
        });

        Schema::table('pireps', function (Blueprint $table) {
            $table->unsignedBigInteger('airframe_class_id')->nullable()->index();
            $table->string('fare_code', 1)->nullable();
            $table->string('fare_unit', 8)->nullable();
            $table->unsignedInteger('class_capacity')->nullable();
        });

        // Seed one sensible standard class per existing airframe so current
        // fleets keep working until an administrator edits their classes.
        $now = now();

        $passengerFare = DB::table('schedule_fares')
            ->where('type', 'passenger')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->value('price');

        if ($passengerFare === null) {
            $passengerFare = DB::table('schedules')->orderBy('id')->value('base_fare');
        }

        $passengerPrice = number_format(max(0.01, (float) ($passengerFare ?? 49)), 2, '.', '');

        $cargoFare = DB::table('schedule_fares')
            ->where('type', 'cargo')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->value('price');

        // Legacy cargo fares were priced per 100 lb. Store the new C class
        // price per pound (the default standard unit).
        $cargoPrice = number_format(max(0.01, ((float) ($cargoFare ?? 250)) / 100), 2, '.', '');

        $airframes = DB::table('airframe_types')->orderBy('id')->get();

        foreach ($airframes as $airframe) {
            $isCargo = (int) ($airframe->cargo_capacity_lbs ?? 0) > 0;
            $seats = max(1, (int) $airframe->passenger_capacity);

            DB::table('airframe_types')->where('id', $airframe->id)->update([
                'type' => $isCargo ? 'cargo' : 'passenger',
                'passenger_capacity' => $isCargo ? 0 : $seats,
            ]);

            if ($isCargo) {
                DB::table('airframe_classes')->insert([
                    'airframe_type_id' => $airframe->id,
                    'code' => 'C',
                    'capacity' => (int) $airframe->cargo_capacity_lbs,
                    'price' => $cargoPrice,
                    'sort_order' => 4,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('airframe_classes')->insert([
                    'airframe_type_id' => $airframe->id,
                    'code' => 'Y',
                    'capacity' => $seats,
                    'price' => $passengerPrice,
                    'sort_order' => 3,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Existing fare snapshots were passenger per-seat or cargo per 100 lb.
        DB::table('bookings')->whereNull('fare_unit')->where('fare_type', 'cargo')->update(['fare_unit' => '100lbs']);
        DB::table('bookings')->whereNull('fare_unit')->update(['fare_unit' => 'seat']);

        DB::table('pireps')->whereNull('fare_unit')->where('flight_type', 'cargo')->update(['fare_unit' => '100lbs']);
        DB::table('pireps')->whereNull('fare_unit')->update(['fare_unit' => 'seat']);

        // Fill missing legacy snapshots from the old schedule fare rows so
        // deleted schedule fares cannot change pending reports.
        $legacyPireps = DB::table('pireps')
            ->whereNotNull('schedule_fare_id')
            ->whereNull('fare_price')
            ->get(['id', 'schedule_fare_id']);

        foreach ($legacyPireps as $pirep) {
            $fare = DB::table('schedule_fares')->where('id', $pirep->schedule_fare_id)->first();

            if ($fare !== null) {
                DB::table('pireps')->where('id', $pirep->id)->update([
                    'fare_name' => $fare->name,
                    'fare_price' => $fare->price,
                ]);
            }
        }

        $legacyBookings = DB::table('bookings')
            ->whereNotNull('schedule_fare_id')
            ->whereNull('fare_price')
            ->get(['id', 'schedule_fare_id']);

        foreach ($legacyBookings as $booking) {
            $fare = DB::table('schedule_fares')->where('id', $booking->schedule_fare_id)->first();

            if ($fare !== null) {
                DB::table('bookings')->where('id', $booking->id)->update([
                    'fare_name' => $fare->name,
                    'fare_price' => $fare->price,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('pireps', function (Blueprint $table) {
            $table->dropIndex(['airframe_class_id']);
            $table->dropColumn(['airframe_class_id', 'fare_code', 'fare_unit', 'class_capacity']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['airframe_class_id']);
            $table->dropColumn(['airframe_class_id', 'fare_code', 'fare_unit', 'class_capacity']);
        });

        Schema::table('airframe_types', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn('type');
        });

        Schema::dropIfExists('airframe_classes');
    }
};
