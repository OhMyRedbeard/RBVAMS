<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('airframe_types', 'simbrief_airframe_id')) {
            Schema::table('airframe_types', function (Blueprint $table) {
                $table->string('simbrief_airframe_id', 64)->nullable()->after('icao_code');
            });
        }

        $this->dropColumns('airframe_types', ['passenger_capacity', 'cargo_capacity_lbs']);
        $this->dropColumns('bookings', ['capacity', 'capacity_unit']);
        $this->dropColumns('pireps', ['capacity', 'capacity_unit']);
    }

    public function down(): void
    {
        // Capacity snapshots and SimBrief variant IDs are not restored.
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function dropColumns(string $table, array $columns): void
    {
        foreach ($columns as $column) {
            if (Schema::hasColumn($table, $column)) {
                Schema::table($table, function (Blueprint $blueprint) use ($column) {
                    $blueprint->dropColumn($column);
                });
            }
        }
    }
};
