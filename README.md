# Raptor Control Panel

Power. Performance. Control.

## Latest prepared build: Raptor 1.5 RC1 — Revision 2

8 December 2026 · Release candidate

[Official website and downloads](https://www.raptorcp.dev/downloads) · [GitHub releases](https://github.com/RaptorCP/raptor-control-panel/releases)

Revision 2 includes four live Overview cards with 60-second refresh, read-only dashboard access for Overview-authorised staff, same-origin feed requests, coloured sidebar icons, grouped navigation, Designer branding fallbacks, orange footer text and icons, and corrected website demo navigation. Activity IP suppression covers the main field and recognised top-level metadata.

The prepared public bundle includes the fresh installer, guarded updater, Blueprint compatibility package, source, website, checksums and expanded update instructions. The GitHub release assets and source tree have not yet been synchronised to this build.

## Updating an existing panel

Read `START-HERE.txt` and `UPDATE-GUIDE.md` inside the RC1 updater. Test on an isolated clone first. Verify the published SHA-256, extract the update ZIP, and run `bash install.sh` from its extracted directory for preflight. Stop if local conflicts are reported. Make verified backups and drain all relevant queues before applying with `RC1_QUEUES_DRAINED=yes bash install.sh --apply`. Never bypass conflict protection. Follow the included guide for scheduler handling, verification and recovery.

## Validation status

The dashboard and footer fixes were confirmed on the demo. Fresh installation, frontend compilation and complete guarded upgrade/rollback validation remain outstanding. This is not a production-ready certification.

## Historical releases

Previous packages remain available in [GitHub releases](https://github.com/RaptorCP/raptor-control-panel/releases). Existing upstream licensing and attribution notices are retained in the source packages.
