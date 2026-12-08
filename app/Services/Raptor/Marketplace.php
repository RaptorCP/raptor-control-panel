<?php
namespace Pterodactyl\Services\Raptor;
class Marketplace {
 const HOSTS=['api.modrinth.com','cdn.modrinth.com','hangar.papermc.io','hangarcdn.papermc.io','api.spiget.org','cdn.spiget.org'];
 public static function allowed(string $url): bool {
  $u=parse_url($url);return is_array($u)&&($u['scheme']??'')==='https'&&in_array(strtolower($u['host']??''),self::HOSTS,true)&&!isset($u['user'])&&!isset($u['pass'])&&(!isset($u['port'])||$u['port']===443);
 }
 public function fetch(string $url, int $limit=4194304, $sink=null): string {
  $deadline=time()+90;
  for ($hop=0;$hop<5;$hop++) {
   if (time()>=$deadline) throw new \RuntimeException('Provider request timed out.');
   if (!self::allowed($url)) throw new \RuntimeException('The provider returned an unsupported download host. Use the publisher’s manual installation instructions.');
   $host=parse_url($url,PHP_URL_HOST);$ips=gethostbynamel($host)?:[];
   $ips=array_values(array_filter($ips,fn($ip)=>filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)));
   if (!$ips) throw new \RuntimeException('Provider DNS could not be resolved safely.');
   $body='';$size=0;$location=null;$ch=curl_init($url);
   curl_setopt_array($ch,[CURLOPT_RESOLVE=>[$host.':443:'.$ips[0]],CURLOPT_PROXY=>'',CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>max(1,$deadline-time()),CURLOPT_USERAGENT=>'RaptorPanel/0.3 (+https://www.raptorcp.dev/)',CURLOPT_HEADERFUNCTION=>function($c,$line)use(&$location){if(stripos($line,'Location:')===0)$location=trim(substr($line,9));return strlen($line);},CURLOPT_WRITEFUNCTION=>function($c,$chunk)use(&$body,&$size,$limit,$sink){$size+=strlen($chunk);if($size>$limit)return 0;if($sink){$written=fwrite($sink,$chunk);return $written===false?0:$written;}$body.=$chunk;return strlen($chunk);}]);
   $ok=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);
   if (!$ok) throw new \RuntimeException('Provider download failed, timed out or exceeded the size limit.');
   if ($status>=300&&$status<400&&$location) {if($sink){ftruncate($sink,0);rewind($sink);} $url=(string)\GuzzleHttp\Psr7\UriResolver::resolve(new \GuzzleHttp\Psr7\Uri($url),new \GuzzleHttp\Psr7\Uri($location));continue;}
   if ($status!==200) throw new \RuntimeException('Provider returned HTTP '.$status.'. Try again later.');
   return $body;
  }
  throw new \RuntimeException('Too many provider redirects.');
 }
 private function json(string $url): array {return json_decode($this->fetch($url),true,512,JSON_THROW_ON_ERROR);}
 public function search(string $provider,string $q): array {
  $q=rawurlencode($q);
  if($provider==='modrinth'){$data=$this->json('https://api.modrinth.com/v2/search?limit=20&query='.$q.'&facets='.rawurlencode('[["project_type:mod","project_type:plugin"],["server_side:required","server_side:optional"]]'));return array_map(fn($x)=>['id'=>$x['project_id'],'name'=>$x['title']],$data['hits']);}
  if($provider==='hangar'){$data=$this->json('https://hangar.papermc.io/api/v1/projects?limit=20&query='.$q);return array_map(fn($x)=>['id'=>$x['namespace']['owner'].'/'.$x['namespace']['slug'],'name'=>$x['name']],$data['result']);}
  $data=$this->json('https://api.spiget.org/v2/search/resources/'.$q.'?size=20');return array_map(fn($x)=>['id'=>(string)$x['id'],'name'=>html_entity_decode($x['name'])],$data);
 }
 public function versions(string $provider,string $project,string $loader,string $game): array {
  $id=implode('/',array_map('rawurlencode',explode('/',$project)));$rows=[];
  if($provider==='modrinth') {
   $projectData=$this->json('https://api.modrinth.com/v2/project/'.$id);
   if(($projectData['server_side']??'')==='unsupported')throw new \RuntimeException('This project does not support servers.');
   $data=$this->json('https://api.modrinth.com/v2/project/'.$id.'/version?loaders='.rawurlencode(json_encode([$loader])).'&game_versions='.rawurlencode(json_encode([$game])));
   foreach(array_slice($data,0,20) as $v){$files=array_values(array_filter($v['files'],fn($f)=>str_ends_with(strtolower($f['filename']),'.jar')));usort($files,fn($a,$b)=>($b['primary']??false)<=>($a['primary']??false));if(!$files)continue;$f=$files[0];$rows[]=['version'=>$v['version_number'],'url'=>$f['url'],'file'=>$f['filename'],'hash'=>$f['hashes']['sha512']??'','algorithm'=>'sha512','dependencies'=>json_encode($v['dependencies']),'warning'=>'Review required dependencies; they are not installed automatically.'];}
  } elseif($provider==='hangar') {
   $platform=strtoupper($loader);if(!in_array($platform,['PAPER','VELOCITY','WATERFALL']))throw new \RuntimeException('Select Paper, Velocity or Waterfall for Hangar.');
   $data=$this->json('https://hangar.papermc.io/api/v1/projects/'.$id.'/versions?limit=25');
   foreach($data['result'] as $v){if(!in_array($game,$v['platformDependencies'][$platform]??[],true))continue;$f=$v['downloads'][$platform]??null;if(!$f||!empty($f['externalUrl'])||empty($f['fileInfo']))continue;$rows[]=['version'=>$v['name'],'url'=>$f['downloadUrl'],'file'=>$f['fileInfo']['name'],'hash'=>$f['fileInfo']['sha256Hash'],'algorithm'=>'sha256','dependencies'=>json_encode($v['pluginDependencies'][$platform]??[]),'warning'=>'Review dependencies and release channel before installation.'];}
  } else {
   if(!ctype_digit($project)||!in_array($loader,['paper','spigot','bukkit']))throw new \RuntimeException('Spiget requires a numeric resource ID and a Bukkit-compatible server.');
   $r=$this->json('https://api.spiget.org/v2/resources/'.$id);if(!empty($r['premium'])||!empty($r['external']))throw new \RuntimeException('This resource requires a paid or external download. Install it manually from its publisher.');
   $versions=$this->json('https://api.spiget.org/v2/resources/'.$id.'/versions?size=1&sort=-releaseDate');
   foreach($versions as $v)$rows[]=['version'=>'Latest hosted release: '.$v['name'],'spiget_version'=>(int)$v['id'],'url'=>'https://api.spiget.org/v2/resources/'.$id.'/download','file'=>'spiget-'.$id.'-'.$v['id'].'.jar','hash'=>'','algorithm'=>'sha256','dependencies'=>'Not supplied by Spiget. Check the publisher’s resource page.','warning'=>'Latest hosted JAR only. Spiget does not supply a publisher checksum or a guaranteed per-version CDN artifact. Tested versions: '.implode(', ',$r['testedVersions']??[]).'. Confirm compatibility yourself.'];
  }
  foreach($rows as &$row){if($provider!=='spiget'&&(!preg_match('/^[a-f0-9]{'.($row['algorithm']==='sha512'?128:64).'}$/i',$row['hash'])))throw new \RuntimeException('Provider checksum missing or invalid.');$row['directory']=in_array($loader,['fabric','forge','neoforge','quilt'])?'mods':'plugins';$row['provider']=$provider;$row['project']=$project;}
  return $rows;
 }
 public function download(array $artifact, $sink): void {
  $check=function()use($artifact){
   if($artifact['provider']!=='spiget')return;
   $current=$this->json('https://api.spiget.org/v2/resources/'.rawurlencode($artifact['project']).'/versions?size=1&sort=-releaseDate');
   if((int)($current[0]['id']??0)!==($artifact['spiget_version']??-1))throw new \RuntimeException('The Spiget release changed. Search again before installing.');
  };
  $check();$this->fetch($artifact['url'],104857600,$sink);$check();
 }
 public static function filename(string $name): string {
  if(!preg_match('/^[A-Za-z0-9][A-Za-z0-9._+() -]{0,180}\.jar$/i',$name)||str_contains($name,'..'))throw new \RuntimeException('Unsafe artifact filename.');return $name;
 }
}
