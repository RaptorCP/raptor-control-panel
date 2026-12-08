# RC4 corrected validation candidate — 7 December 2026

Includes the live-confirmed Simple Favicons corrections: no settings.updated_at dependency, plain-text enabled status, serialised URL support, same-host file revision and URL-based cache busting. The customised live upgrade passed 12 visual checks and seven service checks; no matching new Laravel errors were reported in the final check. This does not validate a clean installation or a generic upgrade.

Outstanding: robust backup queue stale-job recovery and duplicate protection, clean VPS installation, generic upgrade, frontend build, real payment and Wings tests. Do not deploy publicly as production-ready. Existing addons and local modifications require review. No live customer database or branding is intentionally included; this is based on the existing public candidate, not a raw live export.

## RC4 dashboard refresh — 8 December 2026
- Live administrator dashboard summaries, six rows per card, 60-second cache and refresh.
- Manifest-driven release heading, official emblem and readable RC version.
- Coloured sidebar glyphs, navigation alignment and translucent server-card styling.
- GitHub live-feed website integration.
- Public status remains a release candidate until clean installation and upgrade tests pass.
