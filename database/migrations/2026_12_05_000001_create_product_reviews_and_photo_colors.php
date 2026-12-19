<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Product reviews: added by staff (Admin → Reviews) or written by buyers on the product page.
        // Buyer reviews start unpublished and appear once staff publish them.
        Schema::create('product_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('email', 190)->nullable();       // buyer submissions only — never shown publicly
            $table->unsignedTinyInteger('rating');           // 1–5
            $table->string('title', 120)->nullable();
            $table->text('body');
            $table->date('reviewed_on');
            $table->boolean('published')->default(false);
            $table->boolean('verified')->default(false);     // "Verified buyer" badge
            $table->string('source', 20)->default('admin');  // admin | customer
            $table->timestamps();
            $table->index(['product_id', 'published']);
        });

        // Colour per uploaded photo: {"products/abc.jpg": "navy"}. Untagged photos show for every colour.
        Schema::table('products', function (Blueprint $table) {
            $table->json('photo_colors')->nullable()->after('photo_labels');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('photo_colors');
        });
        Schema::dropIfExists('product_reviews');
    }
};
