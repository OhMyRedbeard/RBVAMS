<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bookings always had a passenger/cargo flag in fare_type. Keep that
        // information as flight_type; the fare columns go away with prices.
        if (! Schema::hasColumn('bookings', 'flight_type')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->string('flight_type', 16)->default('passenger')->after('airframe_name')->index();
            });
        }

        if (Schema::hasColumn('bookings', 'fare_type')) {
            DB::table('bookings')->update(['flight_type' => DB::raw('fare_type')]);
        }

        // The old per-class capacity limit was already replaced by the total
        // airframe capacity. Keep that snapshot and its weight unit in plain
        // capacity columns before the fare columns are dropped.
        foreach (['bookings', 'pireps'] as $table) {
            if (! Schema::hasColumn($table, 'capacity')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->unsignedInteger('capacity')->nullable();
                });
            }

            if (Schema::hasColumn($table, 'class_capacity')) {
                DB::table($table)
                    ->whereNotNull('class_capacity')
                    ->update(['capacity' => DB::raw('class_capacity')]);
            }

            if (! Schema::hasColumn($table, 'capacity_unit')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->string('capacity_unit', 8)->nullable();
                });
            }

            if (Schema::hasColumn($table, 'fare_unit')) {
                DB::table($table)
                    ->whereIn('fare_unit', ['kg', 'lbs'])
                    ->update(['capacity_unit' => DB::raw('fare_unit')]);
                DB::table($table)
                    ->where('fare_unit', '100lbs')
                    ->update(['capacity_unit' => 'lbs']);
            }
        }

        $this->dropColumns('bookings', [
            'airframe_class_id',
            'schedule_fare_id',
            'fare_code',
            'fare_name',
            'fare_price',
            'fare_unit',
            'class_capacity',
            'fare_type',
        ]);

        $this->dropColumns('pireps', [
            'airframe_class_id',
            'schedule_fare_id',
            'fare_code',
            'fare_name',
            'fare_price',
            'fare_unit',
            'class_capacity',
        ]);

        $this->dropColumns('schedules', ['base_fare']);

        Schema::dropIfExists('airframe_classes');
        Schema::dropIfExists('schedule_fares');
    }

    public function down(): void
    {
        // Pricing classes and schedule fares were removed from the application.
    }

    /**
     * Drop each legacy column after removing indexes that point at it.
     *
     * @param  array<int, string>  $columns
     */
    private function dropColumns(string $table, array $columns): void
    {
        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                continue;
            }

            foreach (Schema::getIndexes($table) as $index) {
                if (! empty($index['primary']) || empty($index['name'])) {
                    continue;
                }

                if (in_array($column, $index['columns'] ?? [], true)) {
                    Schema::table($table, function (Blueprint $blueprint) use ($index) {
                        $blueprint->dropIndex($index['name']);
                    });
                }
            }

            Schema::table($table, function (Blueprint $blueprint) use ($column) {
                $blueprint->dropColumn($column);
            });
        }
    }
};
