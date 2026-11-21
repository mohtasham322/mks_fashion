<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Angle / caption per uploaded product photo: {"products/abc.jpg": "Back"}. */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('photo_labels')->nullable()->after('photos');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('photo_labels');
        });
    }
};
