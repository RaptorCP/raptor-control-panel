@foreach($quote['items'] as $fiveMIndex=>$fiveMItem)
@if(\Pterodactyl\Services\Raptor\Shop\FiveMSetup::supported((int)$fiveMItem['product']->egg_id))
<fieldset class="shop-steam-fields" style="margin-bottom:18px;">
    <legend>Server {{ $fiveMIndex + 1 }}: {{ $fiveMItem['product']->name }} — FiveM setup</legend>
    <p>Enter your own Cfx.re server license key. It is saved with this server’s order and used only for this server. Do not enter a key belonging to another customer.</p>
    <label for="fivem-license-{{ $fiveMIndex }}">Cfx.re license key
        <input id="cfx-license-{{ $fiveMIndex }}" name="game_details[{{ $fiveMIndex }}][cfx_license]" type="password" required maxlength="33" autocomplete="new-password" spellcheck="false">
    </label>
    <p>Required to start the service. Get your keys at <a href="https://portal.cfx.re/" target="_blank" rel="noopener noreferrer">https://portal.cfx.re/</a>.</p>
    @error('game_details')<p style="color:#ef4444;">{{ $message }}</p>@enderror
    @if(\Pterodactyl\Services\Raptor\Shop\FiveMSetup::txAdminSupported((int)$fiveMItem['product']->egg_id))
    <label for="txadmin-enable-{{ $fiveMIndex }}">Enable txAdmin
        <select id="txadmin-enable-{{ $fiveMIndex }}" name="game_details[{{ $fiveMIndex }}][txadmin_enable]" required>
            <option value="0" @selected(old('game_details.'.$fiveMIndex.'.txadmin_enable','0')==='0')>No</option>
            <option value="1" @selected(old('game_details.'.$fiveMIndex.'.txadmin_enable')==='1')>Yes</option>
        </select>
    </label>
    <p>Choose whether txAdmin is enabled for this server.</p>
    @endif
</fieldset>
@endif
@endforeach
