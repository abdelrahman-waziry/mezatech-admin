<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('type', 32);
            $table->char('currency', 3)->default('EGP');
            $table->string('location')->nullable();
            $table->string('notes', 1000)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Names are copied, so the history stays readable after a part or product is deleted.
        Schema::create('market_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('device_name');
            $table->string('part_name');
            $table->string('quality', 32);
            $table->timestamps();
            $table->unique(['part_id', 'quality']);
        });

        Schema::create('price_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('market_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('price_source_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3);
            $table->string('kind', 32);
            $table->date('observed_on');
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('receipt_path')->nullable();
            $table->string('note')->nullable();
            $table->uuid('upload_id')->nullable()->index();
            $table->timestamp('excluded_at')->nullable();
            $table->foreignId('excluded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('excluded_reason')->nullable();
            // The same price from the same source on the same day counts once.
            $table->char('fingerprint', 64)->unique();
            $table->timestamps();
            $table->index(['market_item_id', 'observed_on']);
            $table->index(['entered_by', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_observations');
        Schema::dropIfExists('market_items');
        Schema::dropIfExists('price_sources');
    }
};
