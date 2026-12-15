#!/bin/sh
# Generates the PgBouncer userlist from the same POSTGRES_* env vars the
# postgres service uses, so the credentials never live in the repo.
set -eu

printf '"%s" "%s"\n' "${POSTGRES_USER:-larevion}" "${POSTGRES_PASSWORD:-larevion}" \
    > /tmp/pgbouncer-userlist.txt
chmod 600 /tmp/pgbouncer-userlist.txt

exec pgbouncer -u pgbouncer -v /etc/pgbouncer/pgbouncer.ini
