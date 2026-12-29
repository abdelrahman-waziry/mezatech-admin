<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL cannot undo half a migration, so the first two steps are skipped when an earlier try finished them.
        if (! Schema::hasColumn('price_sources', 'website')) {
            Schema::table('price_sources', function (Blueprint $table) {
                $table->string('website', 32)->nullable()->unique();
                $table->boolean('sync_weekly')->default(false);
                $table->string('terms_note', 1000)->nullable();
                $table->timestamp('terms_checked_at')->nullable();
                $table->foreignId('terms_checked_by')->nullable()->constrained('users')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('price_sync_runs')) {
            Schema::create('price_sync_runs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('price_source_id')->constrained()->restrictOnDelete();
                $table->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status', 32);
                $table->json('pages')->nullable();
                $table->unsignedInteger('position')->default(0);
                $table->unsignedInteger('pages_total')->default(0);
                $table->unsignedInteger('products_found')->default(0);
                $table->unsignedInteger('pages_unreadable')->default(0);
                $table->unsignedInteger('unreadable_in_a_row')->default(0);
                $table->unsignedInteger('prices_saved')->default(0);
                $table->string('error', 500)->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();
                $table->index(['price_source_id', 'status']);
            });
        }

        Schema::create('source_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('price_source_id')->constrained()->restrictOnDelete();
            $table->string('external_id', 100);
            $table->string('url', 500);
            $table->string('title', 500);
            $table->json('devices');
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3);
            $table->boolean('in_stock');
            $table->string('status', 32);
            $table->string('hint', 32);
            $table->json('suggested_part_ids');
            $table->string('suggested_quality', 32)->nullable();
            $table->string('matched_title', 500)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('last_run_id')->constrained('price_sync_runs')->restrictOnDelete();
            // Not a timestamp: MariaDB refuses a required one without a default.
            $table->dateTime('last_seen_at');
            $table->timestamps();
            $table->unique(['price_source_id', 'external_id']);
            $table->index(['status', 'hint']);
        });

        // One listing can fit several devices.
        Schema::create('source_listing_items', function (Blueprint $table) {
            $table->foreignId('source_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('market_item_id')->constrained()->restrictOnDelete();
            $table->primary(['source_listing_id', 'market_item_id']);
        });

        Schema::table('price_observations', function (Blueprint $table) {
            $table->foreignId('source_listing_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('price_observations', fn (Blueprint $table) => $table->dropConstrainedForeignId('source_listing_id'));
        Schema::dropIfExists('source_listing_items');
        Schema::dropIfExists('source_listings');
        Schema::dropIfExists('price_sync_runs');
        Schema::table('price_sources', function (Blueprint $table) {
            $table->dropConstrainedForeignId('terms_checked_by');
            $table->dropUnique(['website']);
            $table->dropColumn(['website', 'sync_weekly', 'terms_note', 'terms_checked_at']);
        });
    }
};
