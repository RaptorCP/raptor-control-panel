<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if(!Schema::hasColumn('raptor_shop_products','sort_order'))Schema::table('raptor_shop_products',function(Blueprint $table){$table->integer('sort_order')->default(0);});
    }
    public function down(): void { Schema::table('raptor_shop_products',function(Blueprint $table){$table->dropColumn('sort_order');}); }
};
