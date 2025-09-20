<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration{
    public function up(): void{
        Schema::create('order_tasks', function(Blueprint $t){
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('assign_to')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title');
            $t->text('note')->nullable();
            $t->string('status')->default('open'); // open, in_progress, done, cancelled
            $t->timestamp('due_at')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void{
        Schema::dropIfExists('order_tasks');
    }
};
