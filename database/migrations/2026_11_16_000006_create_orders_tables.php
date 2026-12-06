<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Orders: ONE order PER SHOP so each seller manages its own status.
 * One checkout with several shops => several orders sharing the same checkout_code.
 * Recipient info and product name/price are stored as a SNAPSHOT and don't change if the product is edited later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code')->unique();           // order code shown to customers
            $table->string('checkout_code')->index();         // groups orders from the same checkout
            $table->foreignId('user_id')->constrained()->restrictOnDelete();   // buyer
            $table->foreignId('shop_id')->constrained()->restrictOnDelete();   // seller

            // Shipping address snapshot
            $table->string('receiver_name');
            $table->string('receiver_phone', 20);
            $table->string('shipping_address', 500);

            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('shipping_fee')->default(0);
            $table->unsignedBigInteger('total');

            $table->enum('payment_method', ['cod', 'bank_transfer', 'vnpay'])->default('cod');
            $table->enum('payment_status', ['unpaid', 'paid', 'failed', 'refunded'])->default('unpaid');
            $table->enum('status', ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'])
                  ->default('pending')->index();

            $table->text('note')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');                   // snapshot
            $table->string('product_image')->nullable();      // snapshot
            $table->unsignedBigInteger('price');              // snapshot of unit price at purchase
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('subtotal');
            $table->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('note')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('method', 20);
            $table->unsignedBigInteger('amount');
            $table->enum('status', ['pending', 'success', 'failed'])->default('pending');
            $table->string('transaction_code')->nullable()->index(); // VNPay / bank transaction code
            $table->json('payload')->nullable();                     // raw callback data
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
