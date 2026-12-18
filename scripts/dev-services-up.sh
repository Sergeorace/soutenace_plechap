#!/usr/bin/env bash
# Demarre les services de dev Pléchap sans Docker (installations portables).
# Usage : bash scripts/dev-services-up.sh   (a placer a la racine du depot)
set -e
TOOLS=/c/Users/serge/dev-tools

# PostgreSQL 17 + PostGIS (port 55432)
if ! "$TOOLS/pgsql/pgsql/bin/pg_ctl.exe" -D "$TOOLS/data/pgdata" status >/dev/null 2>&1; then
  "$TOOLS/pgsql/pgsql/bin/pg_ctl.exe" -D "$TOOLS/data/pgdata" -l "$TOOLS/data/pg.log" -o "-p 55432" start
  echo "PostgreSQL demarre (127.0.0.1:55432)"
else
  echo "PostgreSQL deja actif"
fi

# Redis (port 6379)
if ! "$TOOLS/redis/redis-cli.exe" ping >/dev/null 2>&1; then
  (cd "$TOOLS/redis" && ./redis-server.exe --port 6379 --daemonize no > redis.log 2>&1 &)
  echo "Redis demarre (127.0.0.1:6379)"
else
  echo "Redis deja actif"
fi

# SeaweedFS S3 (port 8333)
if ! curl.exe -s -o /dev/null http://127.0.0.1:8333/; then
  (cd "$TOOLS/seaweed" && ./weed.exe server -s3 -s3.port=8333 -dir=data > weed.log 2>&1 &)
  echo "SeaweedFS S3 demarre (127.0.0.1:8333)"
else
  echo "SeaweedFS deja actif"
fi
