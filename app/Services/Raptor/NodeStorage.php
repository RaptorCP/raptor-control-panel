<?php
namespace Pterodactyl\Services\Raptor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Pterodactyl\Models\Backup;
use Pterodactyl\Models\Server;
final class NodeStorage {
 public function selection(Server $server, string $default): array {
  $row=DB::table('raptor_node_storage')->where('node_id',$server->node_id)->first();
  return $row ? [$row->driver,$row->profile_id] : [$default,null];
 }
 public function pin(Backup $backup, ?int $profile): void {
  if ($profile!==null) DB::table('raptor_backup_storage')->insert(['backup_id'=>$backup->id,'profile_id'=>$profile]);
 }
 public function config(Backup $backup): ?array {
  $id=DB::table('raptor_backup_storage')->where('backup_id',$backup->id)->value('profile_id');
  return $id===null ? null : $this->profile((int)$id);
 }
 public function profile(int $id): array {
  $encrypted=DB::table('raptor_storage_profiles')->where('id',$id)->value('configuration');
  if (!$encrypted) throw new \RuntimeException('Backup storage profile is missing. Restore the profile before continuing.');
  return json_decode(Crypt::decryptString($encrypted),true,512,JSON_THROW_ON_ERROR);
 }
}
