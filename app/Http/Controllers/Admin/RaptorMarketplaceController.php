<?php
namespace Pterodactyl\Http\Controllers\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\Server;
use Pterodactyl\Services\Raptor\Marketplace;
use Pterodactyl\Services\Raptor\ReportStore;
use Pterodactyl\Jobs\Raptor\InstallMarketplace;
final class RaptorMarketplaceController extends Controller {
 public function index(Request $r,Marketplace $market,ReportStore $reports) {
  $d=$r->validate(['provider'=>'nullable|in:modrinth,hangar,spiget','q'=>'nullable|string|max:100','project'=>'nullable|string|max:150','loader'=>'nullable|in:paper,spigot,bukkit,fabric,forge,neoforge,quilt,velocity,waterfall','game'=>'nullable|string|max:30','server'=>'nullable|integer|exists:servers,id']);
  $provider=$d['provider']??'modrinth';$projects=[];$versions=[];$error=null;
  try {if(!empty($d['q']))$projects=$market->search($provider,$d['q']);if(!empty($d['project'])&&!empty($d['loader'])&&!empty($d['game'])&&!empty($d['server'])){ $versions=$market->versions($provider,$d['project'],$d['loader'],$d['game']);foreach($versions as &$v)$v['token']=Crypt::encryptString(json_encode(['artifact'=>$v,'server'=>(int)$d['server'],'user'=>(int)$r->user()->id,'expires'=>time()+900]));}}
  catch(\Throwable $e){$error=get_class($e)===\RuntimeException::class?$e->getMessage():'Provider lookup failed. Try again shortly.';}
  $report=$reports->get('marketplace-user-'.$r->user()->id);if(($report['status']??'')==='queued'&&time()-($report['at']??0)>240)$report=['status'=>'warning','detail'=>'No completion received. Check the queue worker and server files before trying again.'];
  return view('admin.raptor.marketplace',['projects'=>$projects,'versions'=>$versions,'provider'=>$provider,'servers'=>Server::orderBy('name')->get(['id','name']),'error'=>$error,'report'=>$report]);
 }
 public function install(Request $r,ReportStore $reports) {
  $r->validate(['token'=>'required|string|max:16000','confirm'=>'accepted']);abort_unless($r->user()->root_admin,403);
  try{$d=json_decode(Crypt::decryptString($r->input('token')),true,512,JSON_THROW_ON_ERROR);}catch(\Throwable){abort(422,'Invalid installation preview. Search again.');}
  abort_unless($d['expires']>=time()&&$d['user']===$r->user()->id,422,'Preview expired. Search again.');Server::findOrFail($d['server']);
  abort_if(in_array(config('queue.default'),['sync','null']),422,'Enable the asynchronous queue worker before installing.');
  $receipt='marketplace-user-'.$r->user()->id;$reports->put($receipt,['status'=>'queued','at'=>time(),'detail'=>'Queued. Refresh this page for the result.']);
  try { InstallMarketplace::dispatch($d['server'],(int)$r->user()->id,$d['artifact'],$receipt)->onConnection('raptor')->onQueue('raptor'); } catch (\Throwable) { $reports->put($receipt,['status'=>'error','at'=>time(),'detail'=>'Could not queue installation. Check Redis and the Raptor queue worker.']);return back()->with('raptor_notice','Could not queue installation. Check Redis and the Raptor queue worker.'); } return back()->with('raptor_notice','Installation queued. The server must remain stopped.');
 }
}
