<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration{
    public function up(): void{
        Schema::create('saved_views', function(Blueprint $t){
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('context')->default('orders'); // ভবিষ্যতে products ইত্যাদি
            $t->json('filters');   // query params
            $t->json('columns');   // visible columns map
            $t->timestamps();
            $t->unique(['user_id','context','name']);
        });
    }
    public function down(): void{
        Schema::dropIfExists('saved_views');
    }
};
