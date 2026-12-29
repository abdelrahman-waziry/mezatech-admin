<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // EXIF orientation, 1 to 8, from the dataset: it was removed from the photos themselves. Null: read it from the photo.
        Schema::table('grading_images', function (Blueprint $table) {
            $table->unsignedTinyInteger('orientation')->nullable()->after('height');
        });
    }

    public function down(): void
    {
        Schema::table('grading_images', function (Blueprint $table) {
            $table->dropColumn('orientation');
        });
    }
};
