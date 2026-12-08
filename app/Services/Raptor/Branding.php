<?php
namespace Pterodactyl\Services\Raptor;
use Pterodactyl\Repositories\Eloquent\SettingsRepository;
final class Branding {
 public function get(): array {
  $saved=json_decode(app(SettingsRepository::class)->get('raptor:branding','{}'),true) ?: [];
  return array_intersect_key($saved,array_flip(['accent','secondary','logo','footer','banner'])) + ['secondary'=>'#ffac57','accent'=>'#ff8a24','banner'=>'/raptor/control-panel-banner.webp','logo'=>'/raptor/emblem.png','footer'=>'https://www.raptorcp.dev/'];
 }
}
