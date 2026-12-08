<?php
namespace Pterodactyl\Http\Controllers\Raptor\Shop;
use Illuminate\Http\Request;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Raptor\Shop\EggCatalogue;
final class ImportController extends Controller
{
 public function index(EggCatalogue $catalogue){return view('admin.raptor-shop.import',['rows'=>$catalogue->preview()]);}
 public function store(Request $r,EggCatalogue $catalogue){$count=$catalogue->import($r->user()->id);return back()->with('notice',"Imported {$count} hidden plans. Existing plans were left unchanged. Review setup and pricing before publishing.");}
}
