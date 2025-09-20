<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('site_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('remote_id')->index();   // Woo product id
            $table->string('name');
            $table->string('sku')->nullable()->index();
            $table->decimal('price', 12, 2)->default(0);       // regular/active price
            $table->json('raw')->nullable();                   // পুরো product json ক্যাশ
            $table->timestamps();

            $table->unique(['site_id','remote_id']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('site_products');
    }
};
