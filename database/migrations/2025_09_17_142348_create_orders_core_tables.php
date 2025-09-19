<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // orders
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();

            $table->string('remote_id')->index();              // Woo order id অথবা manual-xxxx
            $table->string('number')->nullable()->index();     // Woo order number (human)
            $table->string('status')->index();                 // pending/processing/on-hold/...

            $table->string('currency', 10)->nullable();

            // customer quick search fields
            $table->string('customer_name')->nullable()->index();
            $table->string('customer_phone', 32)->nullable()->index();
            $table->string('customer_email')->nullable()->index();

            // money
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('shipping_total', 12, 2)->default(0);
            $table->decimal('discount_total', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->string('payment_method')->nullable();

            // addresses
            $table->text('shipping_address')->nullable();
            $table->text('billing_address')->nullable();

            // courier meta
            $table->string('consignment_id')->nullable()->index();
            $table->string('tracking_code')->nullable()->index();
            $table->string('courier_slug')->nullable()->index();

            // timestamps (remote)
            $table->timestamp('placed_at')->nullable()->index();
            $table->timestamp('updated_remote_at')->nullable()->index();

            // full raw json
            $table->json('raw')->nullable();

            $table->unique(['site_id', 'remote_id']);
            $table->timestamps();
        });

        // order_items
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('product_id')->nullable();          // site_products.id বা live remote id
            $table->string('sku')->nullable()->index();
            $table->string('name');
            $table->integer('quantity')->default(1);
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->json('raw')->nullable();
            $table->timestamps();
        });

        // order_notes (inline notes)
        Schema::create('order_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('note');
            $table->timestamps();
        });

        // order_activities (audit trail)
        Schema::create('order_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');            // status_changed, note_added, courier_sent, printed, exported, manual_created
            $table->json('meta')->nullable();  // arbitrary
            $table->timestamps();
        });

        // couriers (pluggable providers)
        Schema::create('couriers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();   // steadfast, pathao, etc.
            $table->boolean('is_active')->default(true);
            $table->json('config')->nullable(); // {api_key, secret_key, ...}
            $table->timestamps();
        });

        // shipments (send history)
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->constrained()->cascadeOnDelete();
            $table->string('consignment_id')->nullable()->index();
            $table->string('tracking_code')->nullable()->index();
            $table->string('status')->nullable()->index(); // in_review, delivered, ...
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('couriers');
        Schema::dropIfExists('order_activities');
        Schema::dropIfExists('order_notes');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
