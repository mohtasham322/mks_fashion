<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Print-only services (no garment): DTF transfers / print stickers by the piece,
 * and printing by the LINEAR metre at a roll width. Scalar settings (min length,
 * steps, arrangement fees, instant limits) live in settings key "print_only".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('print_materials', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();      // dtf-film, uv-dtf
            $table->string('label');
            $table->string('kind', 20);                // transfer | sticker
            $table->boolean('is_adhesive')->default(false);
            $table->boolean('for_pieces')->default(true);
            $table->boolean('for_meter')->default(true);
            $table->decimal('piece_multiplier', 6, 3)->default(1);
            $table->string('note')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // A design is priced by the smallest band it fits (rotation allowed). Sizes in cm.
        Schema::create('print_size_bands', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('label');
            $table->decimal('max_w_cm', 8, 2);
            $table->decimal('max_h_cm', 8, 2);
            $table->decimal('price_per_piece', 12, 2);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('roll_widths', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();      // rw58, rw30
            $table->string('label');
            $table->decimal('width_cm', 8, 2);
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('meter_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('print_material_id')->constrained()->cascadeOnDelete();
            $table->foreignId('roll_width_id')->constrained()->cascadeOnDelete();
            $table->decimal('price_per_linear_m', 12, 2);
            $table->timestamps();
            $table->unique(['print_material_id', 'roll_width_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meter_prices');
        Schema::dropIfExists('roll_widths');
        Schema::dropIfExists('print_size_bands');
        Schema::dropIfExists('print_materials');
    }
};
