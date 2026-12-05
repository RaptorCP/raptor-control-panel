# Raptor Control Panel


**Power. Performance. Control.** Developed by Reaper.


Raptor 1.4 RC1 is a release candidate built on Pterodactyl foundations, with Blueprint integration, a public shop and separate admin/client appearance controls.


## Packages


- **Raptor_1.4_RC1_Source.zip** — full panel source snapshot. Extract before developing; this initial repository upload is archive-based, not an unpacked development checkout.
- **Raptor_1.4_Full_Installation.zip** — fresh installation only. Never install over an existing panel.
- **Raptor_1.4_Feature_Update.zip** — updater for supported existing Raptor installations.
- **SHA256SUMS.txt** — verify with `sha256sum -c SHA256SUMS.txt`.


Follow the README inside the selected package. Production credentials, live databases and dependency directories are not supplied.


## Guides


[Website](https://www.raptorcp.dev/) · [Documentation](https://www.raptorcp.dev/docs) · [Install](https://www.raptorcp.dev/install) · [Update](https://www.raptorcp.dev/update) · [Migration](https://www.raptorcp.dev/migrate)


Existing Pterodactyl installations require compatibility review and an isolated rehearsal. The server-specific reviewed migration recipe is not a generic installer and is not included here.


## Included improvements


- Shop categories, public ordering and bulk visibility controls.
- Imported monthly-price controls.
- Separate admin/client Designer reset controls.
- Overview navigation placement and Knowledge Base styling.
- Scheduler and Redis queue setup improvements.
- Blueprint integration retaining Webpack and React.


## Validation


Syntax, archive integrity, checksums and shop integration preflight were checked. The consolidated installer still needs a complete clean-VPS end-to-end rehearsal. Test payments, provisioning and third-party extensions before production use.


## Release announcements


Published GitHub Releases appear on the website changelog. Ordinary commits do not publish announcements or update website installer downloads.


## Shop catalogue build — 5 December 2026

- Import missing installed eggs as hidden plans, grouped by game, with bundled artwork or placeholders.
- Enable fixed packages, player-slot or RAM ordering with admin tick boxes and server-side quantity validation.
- Delete categories after choosing where to move their plans; existing servers and orders remain.
- Optional GBP pricing uses published starting-price references where available and labelled resource estimates elsewhere. Quarterly totals have 10% off and yearly totals 20% off; existing orders keep their purchased prices.
- General updates do not import or reprice automatically. Review resources, nodes, variables and prices before unhiding new plans.

**Raptor_Shop_Catalogue_Update.zip** is the focused guarded updater for the reviewed RC1 layout. Read its README before running. The full installer and feature updater also contain these features.

Validation: 76 PHP 8.3 pricing/integration/controller checks passed, including Blade compilation. The focused live update completed successfully. Clean-VPS installation, live payment processing and each game/egg provisioning combination still require deployment testing. Website files remain separate from this repository.

