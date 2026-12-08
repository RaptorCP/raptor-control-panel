<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
  $db=DB::connection();
  if($db->getDriverName()==='mysql') {
   $table=str_replace('`','``',$db->getTablePrefix().'settings');
   $db->statement("ALTER TABLE `".$table."` MODIFY `value` LONGTEXT NOT NULL");
  }
 }
 public function down(): void { /* Keep expanded storage to avoid truncating saved announcements. */ }
};
