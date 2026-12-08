@foreach($quote['items'] as $gameIndex=>$gameItem)
@if(\Pterodactyl\Services\Raptor\Shop\AstroneerSetup::supported((int)$gameItem['product']->egg_id))
<fieldset><legend>Server {{ $gameIndex+1 }}: {{ $gameItem['product']->name }} — server owner</legend>
<p>These details assign the Astroneer server owner. No Steam password is needed. The server’s public address is set during deployment.</p>
<label for="astro-name-{{ $gameIndex }}">Owner’s Steam display name<input id="astro-name-{{ $gameIndex }}" name="game_details[{{ $gameIndex }}][owner_name]" type="text" maxlength="64" required autocomplete="off"></label>
<label for="astro-guid-{{ $gameIndex }}">Owner’s SteamID64<input id="astro-guid-{{ $gameIndex }}" name="game_details[{{ $gameIndex }}][owner_guid]" type="text" inputmode="numeric" pattern="[0-9]{17}" minlength="17" maxlength="17" required autocomplete="off"></label>
<p>Enter the 17-digit Steam ID, not a profile nickname or profile URL. Check it carefully: it determines who receives owner access.</p>
</fieldset>
@endif
@endforeach
