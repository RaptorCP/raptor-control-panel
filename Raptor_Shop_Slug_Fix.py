#!/usr/bin/env python3
"""Add public category slug routes without replacing customised panel files."""
from pathlib import Path
import os,sys,shutil,tempfile,subprocess
root=Path(sys.argv[1] if len(sys.argv)>1 else '/var/www/pterodactyl')
fixture='--check-fixture' in sys.argv
paths=['routes/raptor-shop.php','app/Http/Controllers/Raptor/Shop/StoreController.php','resources/views/raptor-shop/catalog.blade.php']
texts={p:(root/p).read_text() for p in paths}
route,controller,view=paths
marker='// Raptor category slug URLs'
if marker not in texts[route]:
 anchor="    Route::post('/hooks/{provider}/{mode}'"
 assert texts[route].count(anchor)==1,'Unexpected shop routes; no changes saved'
 insert="""    // Raptor category slug URLs: explicit path also supports reserved category names.
    Route::get('/category/{categorySlug}',[StoreController::class,'categoryBySlug']);
    Route::get('/{categorySlug}',[StoreController::class,'categoryBySlug'])->where('categorySlug','(?!(?:basket|register|orders|invoices|checkout|hooks|category)$)[^/]+');
"""
 texts[route]=texts[route].replace(anchor,insert+anchor)
if 'function categoryBySlug(' not in texts[controller]:
 anchor='    public function basket(Request $r)'
 assert texts[controller].count(anchor)==1,'Unexpected store controller; no changes saved'
 method="""    public function categoryBySlug(Request $r,string $categorySlug)
    {
        $this->open();
        $category=DB::table('raptor_shop_categories')->where('slug',$categorySlug)->where('visible',true)->first();
        abort_unless($category,404);
        // The path takes precedence over any supplied category query parameter.
        $r->query->set('category',(string)$category->id);
        return $this->index($r);
    }
"""
 texts[controller]=texts[controller].replace(anchor,method+anchor)
old='/shop?category={{ $category->id }}'
new="{{ url('/shop/'.(in_array($category->slug, ['basket','register','orders','invoices','checkout','hooks','category'], true) ? 'category/' : '').rawurlencode($category->slug)) }}"
if old in texts[view]:texts[view]=texts[view].replace(old,new)
else:assert new in texts[view],'Unexpected catalogue template; no changes saved'
changed=[p for p in paths if texts[p]!=(root/p).read_text()]
if fixture:
 for p in changed:(root/p).write_text(texts[p])
 print('Fixture patched:',len(changed));sys.exit()
assert os.geteuid()==0,'Run as root'
php=shutil.which('php8.3') or shutil.which('php');assert php,'PHP CLI is required'
with tempfile.TemporaryDirectory() as temp:
 for i,p in enumerate(changed):
  candidate=Path(temp)/f'{i}.php';candidate.write_text(texts[p]);subprocess.run([php,'-l',str(candidate)],check=True)
 backup=Path(tempfile.mkdtemp(prefix='raptor-shop-slugs-',dir='/root'))
 for p in changed:
  dest=backup/p;dest.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(root/p,dest)
 try:
  for p in changed:(root/p).write_text(texts[p])
  for cmd in ['route:clear','view:clear']:
   subprocess.run(['runuser','-u','www-data','--',php,'artisan',cmd],cwd=root,check=True)
 except Exception:
  for p in changed:shutil.copy2(backup/p,root/p)
  raise
 print('Installed category slug URLs. Backup:',backup)
 print('Refresh /shop, then click your category. Saved slug mc now opens /shop/mc.')
