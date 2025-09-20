<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration{
    public function up(): void{
        Schema::table('sites', function(Blueprint $t){
            if (!Schema::hasColumn('sites','webhook_secret')) {
                $t->string('webhook_secret')->nullable()->after('consumer_secret');
            }
            if (!Schema::hasColumn('sites','company_name')) {
                $t->string('company_name')->nullable()->after('webhook_secret');
            }
            if (!Schema::hasColumn('sites','logo_url')) {
                $t->string('logo_url')->nullable()->after('company_name');
            }
            if (!Schema::hasColumn('sites','company_address')) {
                $t->text('company_address')->nullable()->after('logo_url');
            }
            if (!Schema::hasColumn('sites','company_phone')) {
                $t->string('company_phone',32)->nullable()->after('company_address');
            }
            if (!Schema::hasColumn('sites','invoice_footer')) {
                $t->string('invoice_footer')->nullable()->after('company_phone');
            }
        });
    }
    public function down(): void{
        Schema::table('sites', function(Blueprint $t){
            $t->dropColumn([
                'webhook_secret','company_name','logo_url','company_address','company_phone','invoice_footer'
            ]);
        });
    }
};
