# Raptor Studio 0.3.1 RC1 — 4 December 2026
- Consolidates previous Raptor 0.3 integration and subsequent UI fixes.
- Studio admin layout replaces the rejected Command layout.
- Official supplied banner on shared admin/client/auth layouts and website pages.
- Desktop server menu becomes a left rail; existing Blueprint links remain native. Mobile retains scrollable tabs.
- Green/orange/grey extension version labels with an accessible text key.
- New node volume default /var/lib/raptor/volumes; Raptor Wings config /etc/raptor/config.yml; corrected auto-deploy instructions.
- Wings installer uses the supported version subcommand, preserves existing installations, and leaves fresh Wings stopped pending YAML/certificates.
- Queue/scheduler provisioning and improved installation/troubleshooting documentation.
- Website homepage buttons moved beneath the banner; old duplicate hero removed. Downloads manifest polling remains 60 seconds.

Validation: syntax, checksums, archive structure and guarded payload checks are performed locally. No full clean-server deployment, live browser verification, game workload/restore or comprehensive third-party extension validation has been completed for this candidate. Runtime dependencies are installed from their upstream sources using the shipped lockfiles.
