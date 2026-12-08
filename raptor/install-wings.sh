#!/usr/bin/env bash
# Fresh Wings setup on the Ubuntu VPS hosting Raptor. Does not start Wings.
set -euo pipefail
[ "$(id -u)" -eq 0 ] || { echo 'Run as root.'; exit 1; }
. /etc/os-release
[ "$ID" = ubuntu ] || { echo 'This installer requires Ubuntu.'; exit 1; }
if command -v wings >/dev/null || systemctl cat wings.service >/dev/null 2>&1; then
 echo 'Existing Wings installation detected; preserving its binary, configuration, service and data.'; exit 0
fi
case "$(uname -m)" in x86_64) arch=amd64;; aarch64|arm64) arch=arm64;; *) echo 'Unsupported architecture'; exit 1;; esac
if [ -e /etc/raptor/config.yml ] || [ -e /etc/pterodactyl/config.yml ]; then
 echo "Existing node configuration found; no fresh install attempted."; exit 1
fi
apt-get update
apt-get install -y ca-certificates curl python3
if ! command -v docker >/dev/null; then
 install -m 0755 -d /etc/apt/keyrings
 curl --fail --silent --show-error --location https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
 chmod a+r /etc/apt/keyrings/docker.asc
 cat > /etc/apt/sources.list.d/docker.sources <<EOF
Types: deb
URIs: https://download.docker.com/linux/ubuntu
Suites: ${UBUNTU_CODENAME:-$VERSION_CODENAME}
Components: stable
Architectures: $(dpkg --print-architecture)
Signed-By: /etc/apt/keyrings/docker.asc
EOF
 apt-get update
 apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
fi
systemctl enable --now docker
docker info >/dev/null
stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT
curl -fsSL 'https://api.github.com/repos/pterodactyl/wings/releases?per_page=100' -o "$stage/releases.json"
python3 - "$stage" "$arch" <<'PY'
import json,pathlib,sys,re,urllib.request,hashlib
p=pathlib.Path(sys.argv[1]);arch=sys.argv[2];releases=json.loads((p/'releases.json').read_text())
r=next((r for r in releases if re.fullmatch(r'v1\.\d+\.\d+',r['tag_name']) and not r['prerelease'] and not r['draft']),None)
if not r:raise SystemExit('No stable Wings 1.x release found; stopped.')
a=next((a for a in r['assets'] if a['name']=='wings_linux_'+arch),None)
if not a:raise SystemExit('Release binary unavailable; stopped.')
url=a['browser_download_url']
if not url.startswith('https://github.com/pterodactyl/wings/releases/download/'):raise SystemExit('Unexpected release URL')
with urllib.request.urlopen(url) as response:(p/'wings').write_bytes(response.read())
digest=a.get('digest')
if digest and digest.startswith('sha256:') and hashlib.sha256((p/'wings').read_bytes()).hexdigest()!=digest[7:]:raise SystemExit('Checksum mismatch')
print('Downloaded official Wings',r['tag_name'])
PY
install -m 0755 "$stage/wings" /usr/local/bin/wings
/usr/local/bin/wings version
install -d -m 0700 /etc/raptor
install -d -m 0755 /var/lib/raptor/volumes
cat > /etc/systemd/system/wings.service <<'EOF'
[Unit]
Description=Raptor Node - Wings
After=docker.service network-online.target
Wants=network-online.target
Requires=docker.service
StartLimitIntervalSec=180
StartLimitBurst=30
[Service]
User=root
WorkingDirectory=/etc/raptor
LimitNOFILE=4096
PIDFile=/var/run/wings/daemon.pid
ExecStart=/usr/local/bin/wings --config /etc/raptor/config.yml
Restart=on-failure
RestartSec=5s
[Install]
WantedBy=multi-user.target
EOF
systemctl daemon-reload
printf '\nInstalled. Wings is NOT started yet.\nSet TEST Node data directory to /var/lib/raptor/volumes in the panel.\nSave its regenerated YAML as /etc/raptor/config.yml (mode 600).\nVerify the node DNS and certificate files before enabling Wings.\n'
