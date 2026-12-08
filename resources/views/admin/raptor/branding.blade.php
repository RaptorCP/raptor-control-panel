@extends('layouts.admin')
@section('title','Raptor Designer')
@section('content-header')<h1>Raptor Designer</h1>@endsection
@section('content')
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<a class="btn btn-default" href="/admin">← Back to administration</a>
<p>Customise the admin panel, client/public panel, shop and login page separately. Preview changes before saving. These settings affect everyone using the selected panel.</p>
<nav class="rd-pages" aria-label="Designer sections"><a href="#colours">Colours</a><a href="#images">Images</a><a href="#layout">Layout</a><a href="#links">Announcements & Links</a><a href="#transfer">Import / Export</a></nav>
<div class="rd-studio">
<form method="post" enctype="multipart/form-data" id="rd-form">@csrf
<input type="hidden" name="designer" value="1">
<label>Edit panel<select name="scope"><option value="admin">Admin Panel</option><option value="client">Client / Public Panel</option><option value="shop">Shop</option><option value="login">Login Page</option></select></label>
<p id="rd-status" role="status">Saved appearance loaded.</p>
<details open><summary>Colours & presets</summary><button type="button" data-preset="orange">Raptor Orange</button> <button type="button" data-preset="blue">Midnight Blue</button> <button type="button" data-preset="green">Forest Green</button>
@foreach(['accent'=>'Accent','secondary'=>'Secondary','background'=>'Page background','surface'=>'Cards and forms','text'=>'Text','muted'=>'Secondary text','sidebar'=>'Sidebar','border'=>'Borders'] as $key=>$label)
<label>{{ $label }}<input type="color" name="{{ $key }}"></label>@endforeach
<h3>Server navigation menu</h3><p>Select Client / Public Panel to customise the menu beside the server console.</p>
@foreach(['menu_background'=>'Menu background','menu_text'=>'Menu text','menu_active'=>'Selected item background'] as $key=>$label)<label>{{ $label }}<input type="color" name="{{ $key }}"></label>@endforeach
<label>Menu background opacity<input name="menu_opacity" type="range" min="0" max="100" step="1"><output data-for="menu_opacity"></output></label><p>0% is transparent; 100% is solid. Text stays readable.</p>
</details>
<details><summary>Logo, banner & background</summary>
<p>Select Admin Panel to edit the sidebar header and slogan shown beside your logo.</p>
<label>Admin header text colour<input type="color" name="brand_header_color"></label>
<label>Admin slogan text colour<input type="color" name="brand_slogan_color"></label>
<label>Sidebar header<input name="brand_header" maxlength="60" placeholder="RAPTOR"></label>
<label>Sidebar slogan<input name="brand_slogan" maxlength="160" placeholder="POWER. PERFORMANCE. CONTROL."></label><p>Leave the slogan blank to hide it. Preview your changes, then save.</p>
@foreach(['logo'=>'Logo','banner'=>'Banner','background_image'=>'Background image'] as $key=>$label)
<label>{{ $label }}<input type="file" name="{{ $key }}" accept="image/png,image/jpeg,image/webp"></label><label><input type="checkbox" name="reset_{{ $key }}" value="1"> Reset {{ strtolower($label) }}</label>@endforeach
<p>PNG, JPEG or WebP. Maximum 4 MiB and 4096 × 4096 pixels each.</p>
<label>Show banner<select name="banner_visible"><option value="1">Yes</option><option value="0">No</option></select></label>
<label>Background pattern<select name="pattern"><option value="none">None</option><option value="dots">Dots</option><option value="grid">Grid</option></select></label>
</details>
<details><summary>Layout</summary>
<label>Card corner radius<input name="radius" type="range" min="0" max="28"><output data-for="radius"></output></label>
<label>Admin sidebar width<input name="width" type="range" min="210" max="300"><output data-for="width"></output></label>
<label>Spacing<select name="density"><option value="comfortable">Comfortable</option><option value="compact">Compact</option></select></label>
</details>
<details><summary>Announcements & links</summary>
<label>Announcement<textarea name="announcement" rows="6"></textarea><small>Long announcements scroll repeatedly on one line. Line breaks become spaces on the public page.</small></label>
<label>Shop name / button text<input name="shop_button_label" maxlength="40" placeholder="Raptor Shop"></label><p>Shared across the shop heading and all shop buttons. Save any profile to update the name everywhere. Leave blank for Raptor Shop.</p>
<label>Website link label<input name="link_label" maxlength="40"></label>
<label>Website link URL<input name="link_url" type="url" placeholder="https://"></label>
<input name="footer" type="hidden">
</details>
<button type="submit" class="btn btn-primary">Save selected panel</button>
<button type="button" id="rd-reset-defaults">Reset to defaults</button>
<button type="button" id="rd-discard">Discard draft</button>
<p>Reset restores the selected panel’s colours, images, layout, announcement, links and footer. Preview first, then Save to publish. Uploaded files are retained.</p>
<button class="rd-transfer" type="button" id="rd-export">Export colours & layout</button>
<label class="rd-transfer">Import colours & layout<input type="file" id="rd-import" accept="application/json"></label>
<p class="rd-transfer">Import/export covers colours and layout only. Images and links stay on this installation.</p>
</form>
<section class="rd-preview"><div class="rd-preview-toolbar"><strong>Live preview</strong><button type="button" data-device="desktop">Desktop</button><button type="button" data-device="mobile">Mobile</button><a id="rd-open" href="/admin" target="_blank" rel="noopener">Open saved panel</a></div><p>The preview shows the selected page using its own appearance. Scroll inside the preview to see the full page. Click a server card to preview its page. Server actions and form submissions are disabled. Saving publishes your changes.</p><label>Client preview page<select id="rd-server-preview"><option value="/">Dashboard</option>@if(Auth::user()->root_admin)@foreach(\Pterodactyl\Models\Server::orderBy('name')->limit(200)->get(['uuid','name']) as $previewServer)<option value="/server/{{ $previewServer->uuid }}">{{ $previewServer->name }}</option>@endforeach @endif</select></label><p>For Client / Public Panel, select a server above to preview its navigation menu. Up to 200 servers are listed.</p><div class="rd-frame-wrap"><iframe id="rd-frame" title="Panel appearance preview" src="/admin?raptor_preview=1" tabindex="0"></iframe></div></section>
</div>
<script>window.RaptorDesignerDefaults={!! json_encode(\Pterodactyl\Services\Raptor\Designer::DEFAULTS+['logo'=>'/raptor/emblem.png','banner'=>'/raptor/control-panel-banner.webp','footer'=>'https://www.raptorcp.dev/'],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!};</script>
<script>window.RaptorDesignerProfiles={!! json_encode(app(\Pterodactyl\Services\Raptor\Designer::class)->profiles(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!};</script>
<link rel="stylesheet" href="/raptor/designer-editor.css?v=rc2-menu-preview-11"><script defer src="/raptor/designer-editor.js?v=rc2-preview-nav-12"></script>
@endsection
