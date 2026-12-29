<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Which photos were sent in a batch, so that failed ones can be found and retried.
        Schema::create('grading_batch_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grading_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grading_image_id')->constrained()->restrictOnDelete();
            $table->string('status', 32)->default('queued');
            $table->string('error')->nullable();
            $table->timestamps();

            $table->unique(['grading_batch_id', 'grading_image_id']);
            $table->index(['grading_batch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grading_batch_items');
    }
};
