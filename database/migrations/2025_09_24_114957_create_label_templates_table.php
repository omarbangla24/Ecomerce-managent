<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration{
    public function up(): void{
        Schema::create('label_templates', function(Blueprint $t){
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // per-user template (optional)
            $t->string('name');
            $t->string('size')->default('4x6'); // 4x6 | a6 | custom
            $t->unsignedInteger('width_mm')->nullable();  // for custom
            $t->unsignedInteger('height_mm')->nullable(); // for custom
            $t->json('config')->nullable(); // fields, font sizes etc.
            $t->boolean('is_default')->default(false);
            $t->timestamps();
        });
    }
    public function down(): void{
        Schema::dropIfExists('label_templates');
    }
};
