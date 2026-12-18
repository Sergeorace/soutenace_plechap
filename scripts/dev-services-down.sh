#!/usr/bin/env bash
# Arrete les services de dev Pléchap.
TOOLS=/c/Users/serge/dev-tools
"$TOOLS/pgsql/pgsql/bin/pg_ctl.exe" -D "$TOOLS/data/pgdata" stop -m fast || true
"$TOOLS/redis/redis-cli.exe" shutdown nosave 2>/dev/null || true
powershell -NoProfile -Command "Get-Process weed -ErrorAction SilentlyContinue | Stop-Process -Force" || true
echo "Services arretes."
