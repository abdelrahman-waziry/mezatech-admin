<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_in_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trade_in_request_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16);
            $table->string('path');
            $table->timestamps();
        });

        Schema::table('laptop_price_rules', function (Blueprint $table) {
            // What Arabic customers read. The English label is shown when it is blank.
            $table->string('label_ar')->nullable()->after('label');
        });
    }

    public function down(): void
    {
        Schema::table('laptop_price_rules', fn (Blueprint $table) => $table->dropColumn('label_ar'));
        Schema::dropIfExists('trade_in_photos');
    }
};
