<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            if (!Schema::hasColumn('sites', 'default_delivery_charge')) {
                $table->decimal('default_delivery_charge', 12, 2)->default(0)->after('consumer_secret');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            if (Schema::hasColumn('sites', 'default_delivery_charge')) {
                $table->dropColumn('default_delivery_charge');
            }
        });
    }
};
