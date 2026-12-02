<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Faz 31.8 (K283): mekânın haritadaki yeri. `map_url` kalır (misafirin "Yol tarifi" bağlantısı, eski kayıtlar).
 * Ayrıntı: docs/rehber/database/migrations/2026_12_03_100000_add_venue_location_to_invitations_table.md
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->string('venue_address', 255)->nullable();
            $table->decimal('venue_lat', 9, 6)->nullable();
            $table->decimal('venue_lng', 9, 6)->nullable();
            $table->string('venue_place_id', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropColumn(['venue_address', 'venue_lat', 'venue_lng', 'venue_place_id']);
        });
    }
};
