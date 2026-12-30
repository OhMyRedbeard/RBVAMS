<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('bookings', 'departure_airport_id')) {
                $table->unsignedBigInteger('departure_airport_id')->nullable()->index()->after('schedule_id');
            }

            if (! Schema::hasColumn('bookings', 'arrival_airport_id')) {
                $table->unsignedBigInteger('arrival_airport_id')->nullable()->index()->after('departure_airport_id');
            }

            if (! Schema::hasColumn('bookings', 'distance_nm')) {
                $table->unsignedInteger('distance_nm')->nullable()->after('arrival_airport_id');
            }
        });

        // Copy route data from schedules so existing bookings keep their route.
        $schedules = DB::table('schedules')
            ->get(['id', 'departure_airport_id', 'arrival_airport_id', 'distance_nm'])
            ->keyBy('id');

        DB::table('bookings')
            ->whereNotNull('schedule_id')
            ->select(['id', 'schedule_id'])
            ->orderBy('id')
            ->chunkById(500, function ($bookings) use ($schedules): void {
                foreach ($bookings as $booking) {
                    $schedule = $schedules->get($booking->schedule_id);

                    if ($schedule === null) {
                        continue;
                    }

                    DB::table('bookings')
                        ->where('id', $booking->id)
                        ->update([
                            'departure_airport_id' => $schedule->departure_airport_id,
                            'arrival_airport_id' => $schedule->arrival_airport_id,
                            'distance_nm' => $schedule->distance_nm,
                        ]);
                }
            });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedBigInteger('schedule_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('bookings')->whereNull('schedule_id')->exists()) {
            throw new \RuntimeException('Remove custom bookings before rolling back this migration.');
        }

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['departure_airport_id']);
            $table->dropIndex(['arrival_airport_id']);
            $table->dropColumn(['departure_airport_id', 'arrival_airport_id', 'distance_nm']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('schedule_id')->nullable(false)->change();
        });
    }
};
