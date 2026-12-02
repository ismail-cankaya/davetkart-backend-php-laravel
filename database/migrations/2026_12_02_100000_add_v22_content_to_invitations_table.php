<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Faz 31 (K280): v2.2 bölümleri — bayrak sütunları (K6) ve küçük jsonb içerikler.
 * Sütunlar tek tek yazılı: Larastan şemayı migration'dan statik okur.
 * Ayrıntı: docs/rehber/database/migrations/2026_12_02_100000_add_v22_content_to_invitations_table.md
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->boolean('show_venue_features')->default(false);
            $table->boolean('show_event_features')->default(false);
            $table->boolean('show_menu')->default(false);
            $table->boolean('show_events')->default(false);
            $table->boolean('show_faq')->default(false);
            $table->boolean('show_contacts')->default(false);
            $table->boolean('show_accommodation')->default(false);

            $table->jsonb('venue_features')->nullable();
            $table->jsonb('event_features')->nullable();
            $table->jsonb('menu')->nullable();
            $table->jsonb('events')->nullable();
            $table->jsonb('faq')->nullable();
            $table->jsonb('contacts')->nullable();
            $table->jsonb('accommodation')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropColumn(['show_venue_features', 'show_event_features', 'show_menu', 'show_events', 'show_faq', 'show_contacts', 'show_accommodation', 'venue_features', 'event_features', 'menu', 'events', 'faq', 'contacts', 'accommodation']);
        });
    }
};
