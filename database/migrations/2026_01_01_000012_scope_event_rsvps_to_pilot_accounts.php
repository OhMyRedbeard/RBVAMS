<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Event RSVPs now belong to pilot accounts (pilot_id), not email addresses.
     * Dropping the old email unique index lets legacy email-only rows coexist
     * with account-linked RSVPs without any email lookup.
     */
    public function up(): void
    {
        // MySQL keeps the foreign key on event_id tied to the old unique index,
        // so give it a plain index to use before dropping that unique index.
        Schema::table('event_rsvps', function (Blueprint $table) {
            $table->index('event_id');
        });

        Schema::table('event_rsvps', function (Blueprint $table) {
            $table->dropUnique(['event_id', 'pilot_email']);
            $table->unique(['event_id', 'pilot_id']);
        });
    }

    public function down(): void
    {
        Schema::table('event_rsvps', function (Blueprint $table) {
            $table->dropUnique(['event_id', 'pilot_id']);
            $table->unique(['event_id', 'pilot_email']);
        });

        Schema::table('event_rsvps', function (Blueprint $table) {
            $table->dropIndex(['event_id']);
        });
    }
};
