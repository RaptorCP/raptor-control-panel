# Blueprint — Raptor 0.3.1 RC1
Matched framework: beta-2026-08 integration. Blueprint is an independent project by Emma (prpl.wtf) and contributors, credited in the panel with its MIT licence retained. This is a Raptor compatibility package, not an official unmodified Blueprint release. No blanket compatibility guarantee is made for all third-party add-ons.

Fresh installation includes integration. Existing supported Raptor installations can use either the Panel Update or matched Blueprint Compatibility package; both run the same guarded integrated update. Do not apply both. Do not run an arbitrary framework upgrade over this candidate.

## Install an add-on
Obtain the .blueprint archive from its author and check supported framework/panel versions. Back up panel/database and test on staging. Transfer it to /var/www/pterodactyl, then (replace example with its actual filename):
```bash
cd /var/www/pterodactyl
blueprint -install example.blueprint
```
Follow the add-on's documented requirements. For updates, use the author's supported procedure and current archive; never assume reinstalling is safe for every add-on. The panel retains native extension routes and hooks. Themes replacing shared templates may require a merge.

## Version colours
Enable remote_metadata in Blueprint settings if desired, then refresh:
```bash
cd /var/www/pterodactyl
php artisan bp:meta
```
Green means installed and published metadata versions match; orange means a newer comparable release is available; grey means missing/mismatched/non-comparable metadata or a newer-than-listed installation. A colour key appears below the Blueprint banner. Metadata is not a security audit and these labels do not install updates.
