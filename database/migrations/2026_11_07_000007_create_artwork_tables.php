<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One record per artwork file on an order line. Files live on the PRIVATE disk
        // and are served via signed routes. Print-only artwork keeps its print spec.
        Schema::create('artwork_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // customer
            $table->string('area', 40);                       // front, back, design, gang-sheet…
            $table->string('kind', 20)->nullable();           // design | gang-sheet (print-only)
            $table->string('design_name')->nullable();
            $table->string('reference', 60)->nullable();
            $table->decimal('width', 8, 2)->nullable();
            $table->decimal('height', 8, 2)->nullable();
            $table->string('dim_unit', 5)->nullable();        // cm | in
            $table->unsignedInteger('qty')->nullable();
            $table->string('file_name')->nullable();          // original name; null = awaiting upload
            $table->string('file_path')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('mime', 100)->nullable();
            $table->string('preview_path')->nullable();
            $table->string('status', 30)->index();            // App\Enums\ArtworkStatus
            $table->text('customer_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('artwork_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artwork_file_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // staff
            $table->string('author_name')->nullable();
            $table->string('file_name')->nullable();
            $table->string('file_path')->nullable();
            $table->string('preview_path')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        // Status history for orders, quotes and artwork (polymorphic).
        Schema::create('status_histories', function (Blueprint $table) {
            $table->id();
            $table->morphs('subject');
            $table->string('status', 30);
            $table->text('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_name')->nullable();          // "Customer", "System", staff name
            $table->timestamp('created_at')->useCurrent();
        });

        // Staff-only notes on orders, quotes and customers (polymorphic).
        Schema::create('internal_notes', function (Blueprint $table) {
            $table->id();
            $table->morphs('notable');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('author_name')->nullable();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internal_notes');
        Schema::dropIfExists('status_histories');
        Schema::dropIfExists('artwork_proofs');
        Schema::dropIfExists('artwork_files');
    }
};
