<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('raptor_storage_profiles',function(Blueprint $t){$t->id();$t->string('name');$t->text('configuration');$t->timestamps();});
  Schema::create('raptor_node_storage',function(Blueprint $t){$t->unsignedInteger('node_id')->primary();$t->unsignedBigInteger('profile_id')->nullable();$t->string('driver');});
  Schema::create('raptor_backup_storage',function(Blueprint $t){$t->unsignedInteger('backup_id')->primary();$t->unsignedBigInteger('profile_id');});
 }
 public function down(): void { Schema::dropIfExists('raptor_backup_storage');Schema::dropIfExists('raptor_node_storage');Schema::dropIfExists('raptor_storage_profiles'); }
};
