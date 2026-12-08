# Attribution and provenance

Raptor Panel is a modified distribution, not an official Pterodactyl release.
It is not endorsed by Pterodactyl or Blueprint. The underlying software remains
subject to its existing MIT licenses. `LICENSE.md` at the panel root is the
original Pterodactyl license. `BLUEPRINT-LICENSE.md` is the Blueprint license.

Raptor changes are limited to branding, packaging/documentation, checks and
the separate Blueprint compatibility integration. The backend in the base
panel is unchanged. Blueprint's integration necessarily adds extension
providers, routes, UI hooks and metadata fields. Their provenance is recorded
in `release.json` and `BLUEPRINT.md`.

Original upstream publishing workflows are retained as `.reference` files in
`upstream-workflows`. They are disabled to prevent a new Raptor repository
from using Pterodactyl's release/CDN publishing configuration. The Raptor
validation workflow does not deploy or publish anything.

The displayed upstream release version is intentional; never substitute the
Raptor release number in compatibility checks. No claim is made that every
third-party extension works or that this release is more stable than upstream.
