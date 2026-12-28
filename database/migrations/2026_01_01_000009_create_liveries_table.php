<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('liveries', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('airframe_type_id')->nullable()->constrained('airframe_types')->nullOnDelete();
            $table->string('version', 32)->nullable();
            $table->text('description')->nullable();
            $table->string('url', 2048);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('liveries');
    }
};
