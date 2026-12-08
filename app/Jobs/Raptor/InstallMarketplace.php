<?php
namespace Pterodactyl\Jobs\Raptor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;
use Pterodactyl\Services\Raptor\Marketplace;
use Pterodactyl\Services\Raptor\ReportStore;
use Pterodactyl\Repositories\Wings\DaemonFileRepository;
use Pterodactyl\Repositories\Wings\DaemonServerRepository;
final class InstallMarketplace implements ShouldQueue {
 use Dispatchable,InteractsWithQueue,Queueable;
 public int $tries=1;public int $timeout=180;
 public function __construct(public int $serverId,public int $userId,public array $artifact,public string $receipt){}
 public function handle(Marketplace $market,ReportStore $reports): void {
  $lock=Cache::lock('raptor-install-'.$this->serverId,240);$file=null;
  try {
   if(!$lock->get())throw new \RuntimeException('Another installation is running on this server.');
   $user=User::findOrFail($this->userId);if(!$user->root_admin)throw new \RuntimeException('Administrator permission is required.');
   $server=Server::findOrFail($this->serverId);$daemon=app(DaemonServerRepository::class)->setServer($server);
   $check=function()use($server,$daemon){$server->refresh();if($server->status!==null||($daemon->getDetails()['state']??'')!=='offline')throw new \RuntimeException('Stop the server and finish any installation or transfer before adding a plugin.');};$check();
   $a=$this->artifact;$name=Marketplace::filename($a['file']);if(!in_array($a['directory'],['mods','plugins'],true))throw new \RuntimeException('Invalid installation directory.');
   $file=tmpfile();if(!$file)throw new \RuntimeException('Cannot create download temporary file.');
   $market->download($a,$file);$path=stream_get_meta_data($file)['uri'];
   if($a['hash']!==''&&!hash_equals(strtolower($a['hash']),hash_file($a['algorithm'],$path)))throw new \RuntimeException('Checksum verification failed. Nothing installed.');
   $zip=new \ZipArchive();if($zip->open($path)!==true)throw new \RuntimeException('The download is not a valid JAR archive.');$valid=$zip->locateName('META-INF/MANIFEST.MF')!==false||$zip->locateName('plugin.yml')!==false||$zip->locateName('fabric.mod.json')!==false;$zip->close();if(!$valid)throw new \RuntimeException('The archive has no recognised Java plugin or mod metadata.');
   $check();$files=app(DaemonFileRepository::class)->setServer($server);$root=$files->getDirectory('/');$exists=false;foreach($root as $entry){if($entry['name']===$a['directory']){if($entry['is_file']||($entry['is_symlink']??false))throw new \RuntimeException('Installation directory is not a regular directory.');$exists=true;}}
   if(!$exists)$files->createDirectory($a['directory'],'/');
   foreach($files->getDirectory('/'.$a['directory']) as $entry)if($entry['name']===$name)throw new \RuntimeException('That file already exists. Remove or rename it yourself before retrying.');
   rewind($file);$files->getHttpClient()->post('/api/servers/'.$server->uuid.'/files/write',['query'=>['file'=>'/'.$a['directory'].'/'.$name],'body'=>$file,'timeout'=>60]);
   $reports->put($this->receipt,['status'=>'ok','at'=>time(),'detail'=>'Installed '.$name.' to /'.$a['directory'].'. Install required dependencies before starting the server.','sha256'=>hash_file('sha256',$path),'provider'=>$a['provider'],'version'=>$a['version']]);
  } catch (\Throwable $e) {$message=$e instanceof \RuntimeException&&get_class($e)===\RuntimeException::class?$e->getMessage():'Installation failed. Check Wings connectivity, disk space and provider availability. No automatic retry was made.';$reports->put($this->receipt,['status'=>'error','at'=>time(),'detail'=>$message]);}
  finally {if(is_resource($file))fclose($file);$lock->release();}
 }
}
