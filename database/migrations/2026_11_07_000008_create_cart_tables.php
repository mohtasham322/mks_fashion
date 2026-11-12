<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Guests get a cart keyed by session id; it is merged into the user's cart on login.
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->string('session_id', 100)->nullable()->index();
            $table->string('coupon_code', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('saved_designs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->json('state');
            $table->timestamps();
        });

        // Prices on cart lines are ALWAYS recalculated server-side from the product + config.
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('quote_id')->nullable()->constrained()->cascadeOnDelete(); // accepted quote → "quoted job"
            $table->foreignId('saved_design_id')->nullable()->constrained()->nullOnDelete();
            $table->string('batch_id', 40)->nullable();
            $table->string('order_type', 20);                 // App\Enums\OrderType
            $table->string('unit', 10);                       // pcs | m | job
            $table->decimal('qty', 10, 2);
            $table->json('config')->nullable();
            $table->json('breakdown')->nullable();
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('line_total', 12, 2)->default(0);
            $table->boolean('priced')->default(true);
            $table->boolean('requires_quote')->default(false); // cannot be checked out
            $table->json('quote_reasons')->nullable();
            $table->boolean('layout_review')->default(false);
            $table->boolean('requires_artwork_approval')->default(false);
            $table->boolean('artwork_later')->default(false);
            $table->json('artwork')->nullable();              // uploaded files (temp paths on private disk) + print spec
            $table->text('notes')->nullable();
            $table->json('mockup')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('saved_designs');
        Schema::dropIfExists('carts');
    }
};
