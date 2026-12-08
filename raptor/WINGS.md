# Wings installation — Raptor 0.3.1 RC1
For Ubuntu 22.04/24.04 with systemd and Docker-capable virtualisation. Wings runs on each game-server node; it may share the panel VPS. Reserve resources for the panel and database. Existing nodes are never automatically migrated or upgraded by this fresh-node helper.

## Install on the node host
```bash
bash install-wings.sh
```
The script installs Docker from its official Ubuntu repository if absent, selects an official stable Wings 1.x release, installs /usr/local/bin/wings and creates wings.service. It calls `wings version` (not --version). Existing Wings installations are preserved. It creates /etc/raptor and /var/lib/raptor/volumes, but does not start Wings until configuration and HTTPS are ready. Requires Internet access; system dependencies and Wings binaries are downloaded, not bundled offline.

## Create and configure the node
Create a Location and Node in Admin. Set the node hostname to a DNS-only hostname resolving to the node IP; do not put the normal Wings endpoint behind Cloudflare proxy. For a new node the server-data directory defaults to /var/lib/raptor/volumes. Set daemon port 8080, SFTP 2022, HTTPS enabled, suitable resource limits and available allocations. The data directory is set at creation; the existing-node Settings page does not expose it. Never change a populated node's data directory without a migration.

Copy the entire YAML from Node > Configuration and save it on the node (do not share its token):
```bash
install -d -m 0700 /etc/raptor
nano /etc/raptor/config.yml
chmod 600 /etc/raptor/config.yml
test -s /etc/raptor/config.yml && echo 'Configuration saved'
```
In Nano use Ctrl+O, Enter, then Ctrl+X. The explicit service flag is --config /etc/raptor/config.yml. Existing custom services may use another location.

## HTTPS on a VPS already running NGINX
Set NODE_FQDN to your real hostname before running:
```bash
NODE_FQDN=node1.example.com
getent ahostsv4 "$NODE_FQDN"
certbot certonly --nginx --cert-name "$NODE_FQDN" -d "$NODE_FQDN"
```
DNS must point to the node, and inbound port 80 must be reachable. Any AAAA record must route correctly too. The YAML cert/key paths must match Certbot's reported fullchain.pem and privkey.pem. On a separate node without NGINX use Certbot's standalone authenticator with port 80 free; do not stop an active panel's NGINX.

## Start and verify
Only after config and certificates are ready:
```bash
systemctl enable --now wings
systemctl status wings --no-pager -l
journalctl -u wings -n 40 --no-pager
```
Allow TCP 8080 and 2022 plus the game's specific TCP/UDP allocations in your host/provider firewall. Keep your SSH access permitted. Refresh Admin > Nodes and confirm the node is online. Create a disposable server and test console, files, startup, backups and restore. An unauthenticated HTTPS request to Wings may return 401; TLS and connectivity errors are not success.

## Certificate renewal
Certbot schedules renewal. Wings must load the renewed certificate. Add a deploy hook for the node's certificate (replace hostname):
```bash
install -d /etc/letsencrypt/renewal-hooks/deploy
cat > /etc/letsencrypt/renewal-hooks/deploy/raptor-wings <<'EOF'
#!/bin/sh
if [ "$RENEWED_LINEAGE" = /etc/letsencrypt/live/node1.example.com ]; then
    systemctl try-restart wings
fi
EOF
chmod 755 /etc/letsencrypt/renewal-hooks/deploy/raptor-wings
certbot renew --dry-run
```
The hook restarts Wings, so consider active transfers and your maintenance policy.

Sources: https://docs.docker.com/engine/install/ubuntu/ ; https://docs.pterodactyl.io/v1/wings/installing ; https://github.com/pterodactyl/wings ; https://eff-certbot.readthedocs.io/en/stable/using.html
