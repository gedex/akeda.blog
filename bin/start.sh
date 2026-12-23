#!/usr/bin/env bash
# Starts a throwaway WordPress with the theme and copies of the posts. No Docker, no database.
# Edits to theme/ show on reload. Everything else resets on restart.
set -euo pipefail
cd "$(dirname "$0")/.."

exec npx --yes --loglevel=error @wp-playground/cli@3.1.72 server \
	--port="${PORT:-9400}" \
	--login \
	--mount="$PWD/theme:/wordpress/wp-content/themes/akeda" \
	--mount="$PWD/local:/local" \
	--blueprint="$PWD/local/blueprint.json" \
	"$@"
