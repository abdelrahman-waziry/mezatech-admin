<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grading_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grading_image_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewed_set_id')->constrained('annotation_sets')->restrictOnDelete();
            $table->foreignId('result_set_id')->nullable()->constrained('annotation_sets')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('outcome', 32)->index();
            $table->unsignedInteger('seconds_spent')->nullable();
            $table->string('skip_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grading_reviews');
    }
};
