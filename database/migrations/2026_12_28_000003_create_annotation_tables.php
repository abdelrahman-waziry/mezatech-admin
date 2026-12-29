<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('annotation_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grading_image_id')->constrained()->restrictOnDelete();
            $table->foreignId('grading_batch_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('source', 16);
            $table->foreignId('parent_id')->nullable()->constrained('annotation_sets')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_current')->default(false);
            $table->timestamps();

            // A labelling job that runs twice cannot add a second set. Human sets have no batch, so they are not limited.
            $table->unique(['grading_image_id', 'grading_batch_id']);
            $table->index(['grading_image_id', 'is_current']);
        });

        Schema::create('annotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annotation_set_id')->constrained()->cascadeOnDelete();
            $table->string('defect_type', 64)->index();
            // 0 to 1, relative to the upright image, from the top left corner.
            $table->double('x');
            $table->double('y');
            $table->double('width');
            $table->double('height');
            $table->json('polygon')->nullable();
            $table->double('confidence')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('annotations');
        Schema::dropIfExists('annotation_sets');
    }
};
