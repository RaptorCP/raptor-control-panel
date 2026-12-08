# Validation — Raptor Aurora 0.2

Completed in an isolated build workspace:
- Base frontend TypeScript check and webpack production build passed.
- Matched Blueprint frontend TypeScript check and webpack production build passed after merging the theme with Blueprint hooks.
- Existing base PHP unit suite: 93 tests, 163 assertions, passed.
- New diagnostics/access/wizard tests: 14 tests, 28 assertions, passed.
- New/changed operational PHP files passed PHP syntax checks.
- All Blade templates compiled; five admin pages rendered with isolated fixtures (no production database used).
- Registered tool routes inherit admin authentication, web/CSRF and existing two-factor enforcement. POST routes add throttling.
- Wizard tests reject step-skipping when services fail or DNS is unknown.
- DNS tests cover old addresses, mixed A/AAAA, no records and normalized IPv6.
- Integrity tests cover matching data, corruption, truncation, excess data, malformed hashes and the 64 MiB limit.
- Installer dry-run, original-hash conflict rejection and repeat-run idempotence checked against a clean RC1 extraction.

The local PHP 8.3.30 test runtime lacks sodium; Composer installation ignored that platform requirement for local testing only. The shipped Composer requirements and lock are not relaxed. The production Panel Health check requires sodium.

Browser binaries were downloaded, but the workspace refused Chromium's socket creation. No visual browser pass is claimed. Preview fixtures are not shipped. Actual Wings network/backup-download behavior, SMTP, database-backed restore-test records and third-party extension lifecycle still require staging tests. No automated test has established that Raptor is more stable than upstream.

Integrity checks validate downloaded bytes against stored metadata. They do not decompress an archive, boot a restored game server, or guarantee future recoverability. Restore-test entries are manual administrator attestations and are clearly labelled that way.
