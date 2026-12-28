<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_entries', function (Blueprint $table) {
            $table->id();
            $table->string('type', 16)->index();
            $table->string('category', 64);
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->date('occurred_on')->index();
            $table->string('source', 16)->default('manual');
            $table->foreignId('pirep_id')->nullable()->unique()->constrained('pireps')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_entries');
    }
};
