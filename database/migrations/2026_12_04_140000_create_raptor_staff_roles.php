<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('raptor_staff_roles',function(Blueprint $t){$t->id();$t->string('name',80)->unique();$t->json('permissions');$t->timestamps();});
  Schema::create('raptor_staff_assignments',function(Blueprint $t){$t->unsignedInteger('user_id')->primary();$t->unsignedBigInteger('role_id');$t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();$t->foreign('role_id')->references('id')->on('raptor_staff_roles')->cascadeOnDelete();});
  Schema::create('raptor_staff_audit',function(Blueprint $t){$t->id();$t->unsignedInteger('actor_id');$t->string('action');$t->json('details');$t->timestamp('created_at');});
 }
 public function down():void {throw new RuntimeException('Restore a backup to remove staff-role data.');}
};
