<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lengths are short on purpose: MySQL allows at most 3072 bytes per index.
        Schema::create('grading_images', function (Blueprint $table) {
            $table->id();
            $table->string('disk', 64);
            $table->string('path', 1024);
            $table->char('path_hash', 64)->unique();
            $table->string('etag')->nullable();
            $table->unsignedBigInteger('bytes')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('device_model', 191)->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('angle', 64)->nullable();
            $table->string('device_key', 191)->nullable()->index();
            $table->string('split', 16)->nullable();
            $table->string('status', 32)->default('new');
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('locked_until')->nullable();
            $table->timestamps();

            $table->index(['status', 'device_model', 'angle']);
            $table->index(['split', 'status']);
            $table->index(['device_model', 'angle']);
            $table->index('angle');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grading_images');
    }
};
