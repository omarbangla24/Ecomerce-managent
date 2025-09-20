<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration{
    public function up(): void{
        Schema::create('order_notes', function(Blueprint $t){
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->enum('type', ['internal','customer'])->default('internal');
            $t->text('note');
            $t->timestamps();
            $t->index(['order_id','type']);
        });
    }
    public function down(): void{
        Schema::dropIfExists('order_notes');
    }
};
