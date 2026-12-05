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

## Licences

These existing archive snapshots retain their bundled licence terms, including Raptor MIT and independent upstream notices. This README does not relicense their contents. The Apache-2.0 designation for future original Raptor repository code does not replace existing notices. Website/documentation licensing is separate from these panel archives.

Preserve every original copyright and licence notice. Pterodactyl credits Dane Everitt and contributors. The supplied Blueprint notice credits © 2023–2026 Emma (prpl.wtf). See the archives for complete notices.

## Release announcements

Published GitHub Releases appear on the website changelog. Ordinary commits do not publish announcements or update website installer downloads.
