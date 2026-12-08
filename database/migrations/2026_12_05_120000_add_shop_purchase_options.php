<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('raptor_shop_products',function(Blueprint $t){
   $t->boolean('fixed_enabled')->default(true);
   $t->boolean('setup_required')->default(false);
   $t->text('import_notes')->nullable();
  });
  Schema::create('raptor_shop_options',function(Blueprint $t){
   $t->bigIncrements('id');$t->unsignedBigInteger('product_id');
   $t->foreign('product_id')->references('id')->on('raptor_shop_products')->cascadeOnDelete();
   $t->string('basis',16);$t->boolean('enabled')->default(false);
   $t->unsignedInteger('minimum');$t->unsignedInteger('maximum');$t->unsignedInteger('step')->default(1);
   $t->string('slot_variable',100)->nullable();
   $t->char('currency',3);$t->json('prices');$t->timestamps();
   $t->unique(['product_id','basis']);
  });
 }
 public function down(): void { throw new RuntimeException('Restore a verified backup; purchased option snapshots must be retained.'); }
};
