<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('raptor_email_templates', function(Blueprint $t){$t->string('key')->primary();$t->longText('settings');$t->timestamps();}); }
 public function down(): void { Schema::dropIfExists('raptor_email_templates'); }
};
