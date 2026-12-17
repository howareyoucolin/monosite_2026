#!/usr/bin/env bash
set -euo pipefail

site_dir="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
if [[ "${1:-}" == "--help" || "${1:-}" == "-h" ]]; then
    printf '%s\n' 'Usage: npm run deploy -- [--dry-run] [theme]' \
        'Uploads WordPress themes using the ecworldtrading entry in ../deploy.config.json.'
    exit 0
fi
exec bash "$site_dir/../deyutcm/deploy.sh" --site ecworldtrading --source "$site_dir/wp-content/themes" "$@"
