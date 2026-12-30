<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('finance_entries');

        if (Schema::hasTable('settings')) {
            DB::table('settings')->where('key', 'currency.symbol')->delete();
        }
    }

    public function down(): void
    {
        // The company ledger was removed from the application.
    }
};
