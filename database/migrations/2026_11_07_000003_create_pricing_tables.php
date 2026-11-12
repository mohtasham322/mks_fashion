<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Quantity tiers. `min` is pieces, or LINEAR METRES for the "meter" tier set (hence decimal).
        Schema::create('pricing_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('tier_set', 30)->index();   // apparel | dtf | meter
            $table->string('tier_set_label')->nullable();
            $table->decimal('min', 10, 2);
            $table->decimal('discount_pct', 5, 2)->default(0);
            $table->string('label');
            $table->timestamps();
            $table->unique(['tier_set', 'min']);
        });

        Schema::create('size_surcharges', function (Blueprint $table) {
            $table->id();
            $table->string('size', 20)->unique();
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });

        Schema::create('print_areas', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();      // front, back, left-chest…
            $table->string('label');
            $table->string('view', 20)->default('front'); // which mockup side
            $table->string('max_size')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('print_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();      // dtf, screen
            $table->string('label');
            $table->string('short', 40)->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('min_qty')->default(1);
            $table->decimal('setup_fee_per_area', 12, 2)->default(0);
            $table->boolean('per_piece_sheet')->default(false);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('print_method_area_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('print_method_id')->constrained()->cascadeOnDelete();
            $table->foreignId('print_area_id')->constrained()->cascadeOnDelete();
            $table->decimal('price', 12, 2);
            $table->timestamps();
            $table->unique(['print_method_id', 'print_area_id']);
        });

        Schema::create('shipping_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();      // standard, express, pickup
            $table->string('label');
            $table->decimal('fee', 12, 2)->default(0);
            $table->string('note')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_methods');
        Schema::dropIfExists('print_method_area_prices');
        Schema::dropIfExists('print_methods');
        Schema::dropIfExists('print_areas');
        Schema::dropIfExists('size_surcharges');
        Schema::dropIfExists('pricing_tiers');
    }
};
