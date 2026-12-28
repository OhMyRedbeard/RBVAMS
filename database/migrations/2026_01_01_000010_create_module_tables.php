<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('slug', 180)->unique();
            $table->string('summary', 300)->nullable();
            $table->text('description')->nullable();
            $table->string('location', 150)->nullable();
            $table->foreignId('departure_airport_id')->nullable()->constrained('airports')->nullOnDelete();
            $table->foreignId('arrival_airport_id')->nullable()->constrained('airports')->nullOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'starts_at']);
        });

        Schema::create('event_rsvps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->string('pilot_name', 100);
            $table->string('pilot_email');
            $table->timestamps();

            // One RSVP per email address per event.
            $table->unique(['event_id', 'pilot_email']);
        });

        Schema::create('tours', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('slug', 180)->unique();
            $table->string('summary', 300)->nullable();
            $table->text('description')->nullable();
            $table->string('difficulty', 20)->default('standard');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'is_featured']);
        });

        Schema::create('tour_legs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->foreignId('departure_airport_id')->constrained('airports')->restrictOnDelete();
            $table->foreignId('arrival_airport_id')->constrained('airports')->restrictOnDelete();
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['tour_id', 'position']);
        });

        Schema::create('awards', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('slug', 180)->unique();
            $table->text('description')->nullable();
            $table->string('icon', 60)->default('bi-trophy-fill');
            $table->string('criteria', 20)->default('flights');
            $table->unsignedInteger('threshold');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('awards');
        Schema::dropIfExists('tour_legs');
        Schema::dropIfExists('tours');
        Schema::dropIfExists('event_rsvps');
        Schema::dropIfExists('events');
    }
};
