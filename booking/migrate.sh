#!/usr/bin/env bash
set -euo pipefail

cd -- "$(dirname -- "${BASH_SOURCE[0]}")"

remote="${npm_config_remote:-false}"
if [[ "${1:-}" == --remote ]]; then
  remote=true
  shift
fi

if [[ $# -ne 0 ]]; then
  printf 'Usage: npm run migrate [-- --remote]\n' >&2
  exit 1
fi

run_migrations() {
  docker compose run --rm --no-deps --build -T \
    --volume "$PWD/database:/app/database:ro" "$@" \
    web php /app/database/migrate.php
}

if [[ "$remote" == true ]]; then
  if [[ ! -f .env.remote ]]; then
    printf 'Copy .env.remote.example to .env.remote and fill in the remote MySQL connection.\n' >&2
    exit 1
  fi

  remote_options=(--env-from-file .env.remote -e MIGRATE_REMOTE=1)
  if [[ -f .remote-db-ca.pem ]]; then
    remote_options+=(--volume "$PWD/.remote-db-ca.pem:/run/remote-db-ca.pem:ro")
  fi
  run_migrations "${remote_options[@]}"
else
  docker compose up -d --wait db
  run_migrations
fi
