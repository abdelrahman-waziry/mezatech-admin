<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A blank price means "nobody has set it", which sends the customer to a person. It is never read as zero.
        Schema::create('laptop_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->decimal('base_value', 12, 2)->nullable();
            $table->decimal('not_working_price', 12, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['brand_id', 'name']);
        });

        Schema::create('laptop_price_rules', function (Blueprint $table) {
            $table->id();
            $table->string('component', 32);
            $table->string('group', 64)->nullable();
            $table->string('key', 100);
            $table->string('label');
            $table->foreignId('brand_id')->nullable()->constrained()->restrictOnDelete();
            // Two NULLs never clash in a unique index, so shared prices are compared as brand 0.
            $table->unsignedBigInteger('brand_scope')->storedAs('coalesce(brand_id, 0)');
            $table->decimal('amount', 12, 2)->nullable();
            $table->boolean('needs_review')->default(false);
            $table->string('repair_key', 64)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['component', 'key', 'brand_scope']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laptop_price_rules');
        Schema::dropIfExists('laptop_models');
    }
};
