<?php
namespace Pterodactyl\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Schema};
final class RaptorShopBan
{
    public function handle(Request $r,Closure $next)
    {
        if($r->is('shop/hooks/*')||!Schema::hasTable('raptor_shop_bans'))return $next($r);
        $id=$r->user()?->id;
        $banned=DB::table('raptor_shop_bans')->whereNull('revoked_at')->where(fn($q)=>$q->whereNull('expires_at')->orWhere('expires_at','>',now()))->where(function($q)use($id,$r){$q->where('ip_address',$r->ip());if($id)$q->orWhere('user_id',$id);})->exists();
        abort_if($banned,403,'Access is restricted. Please contact support.');return $next($r);
    }
}
