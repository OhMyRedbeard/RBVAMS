<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('airframe_types', function (Blueprint $table) {
            $table->string('weight_unit', 3)->default('lbs')->after('type');
        });

        // The previous global weight setting becomes a per-airframe preference.
        if (Schema::hasTable('settings')) {
            $previous = DB::table('settings')->where('key', 'weight.unit')->value('value');
            $unit = in_array($previous, ['kg', 'lbs'], true) ? $previous : 'lbs';

            DB::table('airframe_types')->update(['weight_unit' => $unit]);
            DB::table('settings')->where('key', 'weight.unit')->delete();
        }

        if (Schema::hasColumn('airframe_classes', 'capacity')) {
            Schema::table('airframe_classes', function (Blueprint $table) {
                $table->dropColumn('capacity');
            });
        }

        // Capacity snapshots held per-class limits before this migration.
        // Replace them with the airframe's total capacity.
        if (Schema::hasTable('airframe_types')) {
            $airframes = DB::table('airframe_types')->get(['id', 'type', 'passenger_capacity', 'cargo_capacity_lbs']);

            foreach ($airframes as $airframe) {
                $capacity = $airframe->type === 'cargo'
                    ? $airframe->cargo_capacity_lbs
                    : $airframe->passenger_capacity;

                if ($capacity === null || (int) $capacity < 1) {
                    continue;
                }

                foreach (['bookings', 'pireps'] as $table) {
                    if (Schema::hasTable($table)
                        && Schema::hasColumn($table, 'airframe_type_id')
                        && Schema::hasColumn($table, 'class_capacity')) {
                        DB::table($table)
                            ->where('airframe_type_id', $airframe->id)
                            ->update(['class_capacity' => (int) $capacity]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('airframe_classes', 'capacity')) {
            Schema::table('airframe_classes', function (Blueprint $table) {
                $table->unsignedInteger('capacity')->default(0)->after('code');
            });
        }

        if (Schema::hasColumn('airframe_types', 'weight_unit')) {
            Schema::table('airframe_types', function (Blueprint $table) {
                $table->dropColumn('weight_unit');
            });
        }
    }
};
