#!/usr/bin/env bash
set -euo pipefail

cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.infra"

export LARAVEL_UID="$(id -u)"
export LARAVEL_GID="$(id -g)"

if ! docker compose up --build --detach --wait; then
    docker compose logs --tail=100 >&2
    exit 1
fi

printf 'Laravel disponível em %s\n' "$(docker compose port web 80 | sed 's|^|http://|')"
printf 'MySQL Workbench disponível em https://%s\n' "$(docker compose port workbench 3001)"
