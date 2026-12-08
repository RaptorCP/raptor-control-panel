@foreach($quote['items'] as $beamIndex=>$beamItem)
@if(\Pterodactyl\Services\Raptor\Shop\BeamMPSetup::supported((int)$beamItem['product']->egg_id))
<fieldset><legend>Server {{ $beamIndex+1 }}: {{ $beamItem['product']->name }} — BeamMP authentication</legend>
<p>Create a key for this server at <a href="https://keymaster.beammp.com" target="_blank" rel="noopener noreferrer">BeamMP Keymaster</a>, then paste it below. This is a server key, not your account password.</p>
<label for="beammp-key-{{ $beamIndex }}">BeamMP authentication key<input id="beammp-key-{{ $beamIndex }}" name="game_details[{{ $beamIndex }}][beammp_key]" type="password" required maxlength="64" autocomplete="new-password" spellcheck="false"></label>
<p>The key is passed to this server’s configuration. Hosting administrators can access server settings. Its validity is checked by BeamMP when the server connects.</p>
</fieldset>
@endif
@endforeach
