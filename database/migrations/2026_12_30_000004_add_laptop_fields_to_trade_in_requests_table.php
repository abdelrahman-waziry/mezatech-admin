<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trade_in_requests', function (Blueprint $table) {
            // A laptop has no variant, and has no price until a person sets one when it goes to review.
            $table->unsignedBigInteger('variant_id')->nullable()->change();
            $table->decimal('trade_in_quote', 10, 2)->nullable()->change();
        });

        Schema::table('trade_in_requests', function (Blueprint $table) {
            $table->string('device_type', 16)->default('phone')->index();
            $table->foreignId('laptop_model_id')->nullable()->constrained()->nullOnDelete();
            // Copies, so later changes to models and prices never alter an old request.
            $table->string('device_name')->nullable();
            $table->json('laptop_answers')->nullable();
            $table->json('price_lines')->nullable();
            // Kept when a person changes the price. Null means the calculation is incomplete.
            $table->decimal('calculated_price', 10, 2)->nullable();
            $table->json('review_reasons')->nullable();
            $table->string('quote_state', 32)->nullable()->index();
            $table->timestamp('quote_expires_at')->nullable();
            $table->char('access_token_hash', 64)->nullable();
            $table->text('price_note')->nullable();
            $table->foreignId('priced_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('priced_at')->nullable();
        });
    }

    /** variant_id and trade_in_quote stay nullable: laptop requests could not be kept otherwise. */
    public function down(): void
    {
        Schema::table('trade_in_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('laptop_model_id');
            $table->dropConstrainedForeignId('priced_by');
            $table->dropIndex(['device_type']);
            $table->dropIndex(['quote_state']);
            $table->dropColumn([
                'device_type', 'device_name', 'laptop_answers', 'price_lines', 'calculated_price', 'review_reasons', 'quote_state',
                'quote_expires_at', 'access_token_hash', 'price_note', 'priced_at',
            ]);
        });
    }
};
