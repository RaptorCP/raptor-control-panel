# Update to Raptor Studio 0.3.1 RC1
Supported baseline: Raptor Aurora 0.2 with its DNS fix, or the known Raptor 0.3 integrated update and supplied layout/banner/version-colour patches. Guarded hashes reject unknown local modifications before writing. Third-party extensions which replace core files may need a manual merge; do not bypass this check.

Back up .env, the complete panel tree, database, Blueprint extensions and node configuration before starting. The updater also creates file/database backups, but it is not a replacement for an independently verified backup. Keep game backups separate.

Extract the update ZIP to /root, enter its Raptor_0.3_Update directory and run:
```bash
bash install.sh
```
For a fresh Wings node on the same host, use `bash install.sh --with-wings`. Existing Wings installations are left alone. Finish config/certificate setup in WINGS.md. Never replace an existing node's data directory automatically.

The update includes Studio admin navigation, the shared banner, vertical server navigation on desktop (scrollable tabs on smaller screens), truthful add-on version colours, node Raptor path wording and auto-deploy command, default Raptor volumes for new nodes, the earlier integration fixes and scheduler/queue setup. It preserves APP_KEY, existing node paths, native API identifiers and Blueprint hooks. Review generated config after updating.

If preflight rejects a file, stop and preserve the output. If an error occurs after maintenance begins, diagnose it before bringing the panel back online. Restore matching files/database/.env from your backup to roll back. Reapply your own node/service configuration as required; this updater does not move game data.
