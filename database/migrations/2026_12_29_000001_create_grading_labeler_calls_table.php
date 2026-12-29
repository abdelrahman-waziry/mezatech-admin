<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row for every paid request, written before it is sent, so spending is never undercounted.
        Schema::create('grading_labeler_calls', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 64);
            $table->string('model');
            // The most the request can cost, until the real cost is known.
            $table->decimal('cost_usd', 12, 6);
            $table->boolean('cost_is_final')->default(false);
            $table->unsignedInteger('prompt_tokens')->nullable();
            $table->unsignedInteger('completion_tokens')->nullable();
            $table->unsignedInteger('milliseconds')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grading_labeler_calls');
    }
};
