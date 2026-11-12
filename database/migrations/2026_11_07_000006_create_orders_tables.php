<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Orders, quotes and their lines. Created in one migration because of the
 * quotes.order_id ↔ order_items.quote_id relationship:
 *   orders → quotes (order_id = order it was converted/checked out into) → order_items (quote_id).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();          // MKS-1049
            $table->foreignId('user_id')->constrained()->restrictOnDelete(); // customer

            // Three INDEPENDENT status tracks. Artwork approval lives on artwork_files.
            $table->string('status', 30)->index();           // App\Enums\OrderStatus
            $table->string('payment_status', 30)->index();   // App\Enums\PaymentStatus
            $table->string('payment_method', 30);            // App\Enums\PaymentMethod
            $table->string('payment_reference')->nullable(); // bank transfer ref supplied by customer / staff

            $table->string('shipping_method', 40);           // shipping_methods.code (snapshot)
            $table->json('contact');                          // {name, email, phone}
            $table->json('shipping_address')->nullable();     // {address, city, postcode, country}

            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_total', 12, 2)->default(0);
            $table->decimal('shipping_total', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->string('coupon_code', 40)->nullable();

            $table->text('customer_note')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();          // Q-2035
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 30)->index();           // App\Enums\QuoteStatus
            $table->json('contact');                          // {name, email, phone, company, city, preferred}
            $table->date('deadline')->nullable();
            $table->text('instructions')->nullable();
            $table->string('source', 60)->default('website'); // website | bulk form | print-only builder
            $table->boolean('layout_review')->default(false);

            // Draft quote (header). Lines live in quote_lines.
            $table->timestamp('draft_started_at')->nullable();
            $table->decimal('draft_discount', 12, 2)->default(0);
            $table->decimal('draft_shipping', 12, 2)->default(0);
            $table->unsignedSmallInteger('valid_days')->nullable();
            $table->text('draft_message')->nullable();
            $table->json('layout')->nullable();               // {lengthM, rollWidth} confirmed by staff
            $table->timestamp('quoted_at')->nullable();

            $table->timestamps();
        });

        // What the customer asked for (keeps order_type / unit / config shape).
        Schema::create('quote_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('order_type', 20)->default('custom'); // App\Enums\OrderType
            $table->string('unit', 10)->default('pcs');
            $table->decimal('qty', 10, 2)->default(0);
            $table->json('config')->nullable();      // color, sizes, areas, method, options, dimensions, personalization, material…
            $table->json('mockup')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // Staff-priced draft lines.
        Schema::create('quote_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->decimal('qty', 10, 2);
            $table->decimal('unit_price', 12, 2);
            $table->string('unit_label', 20)->nullable();    // pcs | linear m | job
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('quote_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20)->nullable();          // design | gang-sheet
            $table->string('file_name');
            $table->string('file_path')->nullable();         // private disk
            $table->string('preview_path')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('design_name')->nullable();
            $table->decimal('width', 8, 2)->nullable();
            $table->decimal('height', 8, 2)->nullable();
            $table->string('dim_unit', 5)->nullable();
            $table->unsignedInteger('qty')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('quote_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');                           // snapshot
            $table->string('purchase_type', 20);              // App\Enums\PurchaseType (snapshot)
            $table->string('order_type', 20)->index();        // App\Enums\OrderType
            $table->string('unit', 10);                       // pcs | m | job
            $table->decimal('qty', 10, 2);                    // decimal: linear metres
            $table->json('config')->nullable();               // structured spec preserved builder → cart → order → production
            $table->json('breakdown')->nullable();            // price audit trail (band, tier, fees…)
            $table->json('quote_items')->nullable();          // snapshot of the quote request for quoted jobs
            $table->string('batch_id', 40)->nullable();       // lines added together from the print-only builder
            $table->decimal('unit_price', 12, 2);
            $table->decimal('line_total', 12, 2);
            $table->boolean('requires_artwork_approval')->default(false);
            $table->text('notes')->nullable();
            $table->json('mockup')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('quote_files');
        Schema::dropIfExists('quote_lines');
        Schema::dropIfExists('quote_items');
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('orders');
    }
};
