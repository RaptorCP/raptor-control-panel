#!/usr/bin/env python3
"""Reapply the small Raptor presentation patch; never touch routes or extension hooks."""
from pathlib import Path
import argparse
import re

parser = argparse.ArgumentParser()
parser.add_argument('--root', type=Path, default=Path(__file__).resolve().parents[1])
parser.add_argument('--check', action='store_true', help='Exit nonzero if branding needs to be applied')
args = parser.parse_args()
root = args.root.resolve()
changes = {}

def edit(name, transform):
    p = root / name
    if not p.is_file():
        raise SystemExit(f'Missing expected panel file: {name}; no changes written.')
    before = p.read_text()
    after = transform(before)
    if after != before:
        changes[p] = after

def layout(s):
    s = s.replace("config('app.name', 'Pterodactyl')", "config('app.name', 'Raptor Panel')")
    # Keep the original framework layout and all Blueprint @sections/includes.
    if 'raptor/brand.css' not in s:
        if '</head>' not in s:
            raise SystemExit('Unrecognised layout; no changes written.')
        s = s.replace('</head>', '    <link rel="stylesheet" href="/raptor/brand.css?v=0.2.0">\n    </head>', 1)
    s = re.sub(r'href="/favicons/(?:apple-touch-icon\.png|favicon-32x32\.png|favicon-16x16\.png|favicon\.ico)"', 'href="/raptor/emblem.png"', s)
    s = s.replace('<link rel="mask-icon" href="/favicons/safari-pinned-tab.svg" color="#bc6e3c">', '')
    s = s.replace('content="#0e4688"', 'content="#17191d"')
    s = re.sub(r"(?:Raptor Panel &bull; Based on Pterodactyl &copy;|Copyright &copy;) 2015 -.*?</a>\.?", 'Raptor Panel', s)
    return s

def react_brand(s):
    s = s.replace("src={'/assets/svgs/pterodactyl.svg'}", "src={'/raptor/emblem.png'} alt={'Raptor Panel'}")
    s = s.replace("src={'/assets/extensions/blueprint/auth.png'}", "src={'/raptor/emblem.png'} alt={'Raptor Panel'}")
    if 'POWER. PERFORMANCE. CONTROL.' not in s and "src={'/raptor/emblem.png'}" in s:
        s = re.sub(r"(<img src=\{'/raptor/emblem.png'\}[^\n]+/>)", r"\1\n                    <p css={tw`text-center font-bold text-lg text-gray-800`}>RAPTOR PANEL</p>\n                    <p css={tw`text-center text-xs text-gray-600 px-2`}>POWER. PERFORMANCE. CONTROL.</p>", s, count=1)
    s = re.sub(r"<a\s+rel=\{'noopener nofollow noreferrer'\}[\s\S]*?</a>", '&copy; {new Date().getFullYear()} Raptor Panel. All rights reserved.', s)
    s = s.replace('&copy; 2015 - {new Date().getFullYear()}&nbsp;', '').replace('&nbsp;&copy; 2015 - {new Date().getFullYear()}', '')
    return s

edit('config/app.php', lambda s: s.replace("env('APP_NAME', 'Pterodactyl')", "env('APP_NAME', 'Raptor Panel')").replace("'version' => 'canary'", "'version' => '1.15.3'"))
edit('.env.example', lambda s: (s if 'APP_NAME=' in s else 'APP_NAME="Raptor Panel"\n' + s).replace('MAIL_FROM_NAME="Pterodactyl Panel"', 'MAIL_FROM_NAME="Raptor Panel"'))
edit('resources/views/layouts/admin.blade.php', layout)
edit('resources/views/templates/wrapper.blade.php', layout)
edit('resources/scripts/components/auth/LoginFormContainer.tsx', react_brand)
edit('resources/scripts/components/elements/PageContentBlock.tsx', react_brand)
edit('resources/views/admin/settings/index.blade.php', lambda s: s.replace('Configure Pterodactyl to your liking.', 'Configure Raptor Panel to your liking.'))
edit('resources/views/admin/index.blade.php', lambda s: s.replace('You are running Pterodactyl Panel version', 'You are running Raptor Panel. Core version'))
if args.check:
    if changes:
        raise SystemExit('Branding needs applying: ' + ', '.join(str(p.relative_to(root)) for p in changes))
    print('Raptor branding is applied.')
else:
    for p, content in changes.items():
        p.write_text(content)
    print(f'Raptor branding applied: {len(changes)} files changed. Rebuild frontend after React changes.')
