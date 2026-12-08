<?php
namespace Pterodactyl\Services\Raptor;
use Illuminate\Support\Facades\Cache;
use Pterodactyl\Models\Backup;
final class DashboardSummary {
 public function summary(): array { return Cache::remember('raptor-dashboard-summary-v2',60,fn()=> $this->collect()); }
 private function collect(): array {
  $data=['health'=>[],'backups'=>[],'blueprint'=>[],'setup'=>[]];
  $row=fn($label,$value,$status='neutral')=>compact('label','value','status');
  $state=fn($s)=>match($s){'ok'=>'Passed','error'=>'Failed','warning'=>'Warning',default=>'Unverified'};
  $health=app(HealthService::class); $core=$address=$nodes=[];
  foreach(['core','address','nodes'] as $key) {try { $$key=$health->$key(); } catch(\Throwable $e){report($e);}}
  foreach(['Database','Redis','Scheduler heartbeat','Queue heartbeat','Panel disk space'] as $label){
   $status='unknown'; foreach($core as $check) if($check['label']===$label) $status=$check['status'];
   $data['health'][]=$row($label,$state($status),$status);
  }
  $passed=count(array_filter($nodes,fn($r)=>$r['status']==='ok'));
  $data['health'][]=$row('Wings checks',$nodes?$passed.' / '.count($nodes).' passed':'Unavailable',!$nodes?'unknown':($passed===count($nodes)?'ok':'warning'));
  foreach(['Core services'=>$core,'DNS and HTTPS'=>$address,'Node readiness'=>$nodes] as $label=>$checks){
   $ok=HealthService::passed($checks); $data['setup'][]=$row($label,!$checks?'Unavailable':($ok?'Passed':'Review required'),!$checks?'unknown':($ok?'ok':'warning'));
  }
  foreach(['Database'=>'Database connection','Redis'=>'Redis connection','Queue heartbeat'=>'Queue heartbeat'] as $source=>$label){
   $status='unknown'; foreach($core as $check) if($check['label']===$source) $status=$check['status']; $data['setup'][]=$row($label,$state($status),$status);
  }
  try { $store=app(ReportStore::class); $total=$verified=$queued=$failed=0;
   foreach(Backup::query()->cursor() as $backup){$total++;$r=$store->get('backup-'.$backup->id);$status=$r['status']??'';
    if($status==='ok' && $backup->is_successful && $backup->completed_at && !empty($backup->checksum) && ($r['checksum']??null)===$backup->checksum) $verified++;
    elseif(in_array($status,['queued','running'],true)) $queued++; elseif($status==='error') $failed++;
   }
   $data['backups']=[$row('Total backups',$total),$row('Verified backups',$verified,'ok'),$row('Recorded queued / running checks',$queued,$queued?'warning':'neutral'),$row('Failed checks',$failed,$failed?'error':'ok'),$row('Other / unverified',$total-$verified-$queued-$failed,'unknown'),$row('Backup verification rate',$total?number_format(100*$verified/$total,1).'%':'N/A',!$total?'unknown':($verified===$total?'ok':'warning'))];
  } catch(\Throwable $e){report($e);}
  try {$r=app(BlueprintReportService::class)->report();$extensions=$r['extensions']??[];$current=$updates=$unknown=0;
   foreach($extensions as $ext){if(($ext['status']??'')==='warning')$updates++;elseif(($ext['status']??'')==='ok' && !empty($ext['latest']) && $ext['latest'] === ($ext['version']??null))$current++;else $unknown++;}
   $data['blueprint']=[$row('Framework',$r['installed']?'Installed':'Not detected',$r['installed']?'ok':'warning'),$row('Framework version',$r['version']),$row('Reported extensions',count($extensions)),$row('Confirmed current',$current,'ok'),$row('Updates available',$updates,$updates?'warning':'ok'),$row('Unverified versions',$unknown,'unknown')];
  }catch(\Throwable $e){report($e);}
  foreach($data as &$rows) if(!$rows)$rows=[$row('Information','Unavailable','unknown')]; return $data;
 }
}
