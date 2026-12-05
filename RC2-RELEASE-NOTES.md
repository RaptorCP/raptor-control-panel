# Raptor 1.4 RC2

- Four independent Designer profiles: Admin, Client/Public, Shop and Login.
- Colours, logos, banners and backgrounds work on each profile, including the dashboard header.
- Desktop/mobile previews and per-profile reset; administrator login preview without signing out.
- Selected shop plan editor appears above the catalogue.
- Missing supported RCON/admin passwords generated per new order; existing credentials and orders preserved.

Existing Raptor 1.4 users: upload Raptor_1.4_RC2_Update.zip, extract it, then run `python3 install.py /var/www/pterodactyl` as root. A brief maintenance window is used and backups are saved under /root. Older supported Raptor installations use the feature updater. Fresh installations use the full installer.

This is a release candidate. PHP integration, profile-isolation, frame restrictions, JavaScript preview/dropdown/reset and shop regression checks passed. Full clean-host deployment, live payment/provisioning and third-party extension combinations require deployment-specific checks.

Website files are distributed separately and are not included here. Preserve the component licence and attribution notices bundled with the source.
