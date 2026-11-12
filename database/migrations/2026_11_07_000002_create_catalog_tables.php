<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('colors', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();   // e.g. "white", "teal" — used in configs & variant keys
            $table->string('name', 100);
            $table->string('hex', 9);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('icon', 50)->nullable();
            $table->string('purchase_type', 20);    // App\Enums\PurchaseType
            $table->string('summary', 500)->nullable();
            $table->text('intro')->nullable();
            $table->json('mockup')->nullable();     // { kind, color, graphic }
            $table->unsignedSmallInteger('sort')->default(0);
            $table->string('status', 20)->default('active')->index(); // App\Enums\CatalogStatus
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('purchase_type', 20)->index();  // App\Enums\PurchaseType
            $table->string('pricing_model', 20);           // App\Enums\PricingModel
            $table->decimal('base_price', 12, 2)->default(0);
            $table->string('tier_set', 30)->nullable();    // pricing_tiers.tier_set
            $table->string('status', 20)->default('draft')->index(); // App\Enums\CatalogStatus
            $table->boolean('featured')->default(false)->index();
            $table->string('availability', 30)->nullable(); // e.g. made_to_order (overrides stock status)
            $table->string('graphic', 60)->nullable();      // studio design key for ready-made tees
            $table->string('summary', 500)->nullable();
            $table->text('description')->nullable();
            $table->json('badges')->nullable();             // ["Most popular"]
            $table->json('sizes')->nullable();              // ["S","M","L"] in display order
            $table->json('options')->nullable();            // [{id,label,values:[{id,label,priceDelta}]}]
            $table->json('customization')->nullable();      // {mode, mockup, areas[], methods[]} — null for ready-made
            $table->json('limits')->nullable();             // {min, bulkFrom}
            $table->json('specs')->nullable();              // [[label, value], …]
            $table->json('photos')->nullable();             // image paths
            $table->timestamps();
        });

        Schema::create('color_product', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('color_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->primary(['product_id', 'color_id']);
        });

        // Stock for ready-made / variant products only. variant_key = "color|size" or an option value id.
        // Print-only products never have rows here.
        Schema::create('inventory_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('variant_key', 100);
            $table->integer('qty')->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'variant_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_levels');
        Schema::dropIfExists('color_product');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('colors');
    }
};
