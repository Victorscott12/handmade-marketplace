<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Handmade products. Prices are stored as integers (VND) to avoid rounding errors.
 * avg_rating / review_count / sold_count are aggregate columns, updated when a review is posted or an order is completed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name')->index();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price')->index();
            $table->unsignedInteger('stock')->default(0);
            $table->string('material')->nullable();           // material
            $table->string('dimensions')->nullable();         // dimensions
            $table->unsignedSmallInteger('processing_days')->default(1); // days needed to prepare the item
            $table->enum('status', ['pending', 'active', 'hidden', 'rejected'])
                  ->default('pending')->index();              // approved by admin / hidden by seller
            $table->string('reject_reason')->nullable();
            $table->unsignedInteger('sold_count')->default(0);
            $table->decimal('avg_rating', 3, 2)->default(0);
            $table->unsignedInteger('review_count')->default(0);
            $table->timestamps();
            $table->softDeletes();                            // soft delete to preserve order history
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->boolean('is_primary')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('products');
    }
};
