#!/bin/bash
# Runs once, as postgres, when the data volume is empty (docker-entrypoint-initdb.d; mounted by deploy/compose.yaml).
# Creates the application role (no superuser; CREATEDB because each school gets its own database, D-166) and the
# central and reference databases it owns, with the options the app uses for school databases
# (SchoolDatabaseManager). The template database `spmb_template` is created and migrated by the app itself.
# Changing DB_PASSWORD later does not change the role's password: run ALTER ROLE through `docker exec` as well.
set -Eeo pipefail

psql --no-psqlrc -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" \
    --set app_password="${SPMB_APP_DB_PASSWORD:?SPMB_APP_DB_PASSWORD is not set}" <<'SQL'
CREATE ROLE spmb_app LOGIN CREATEDB PASSWORD :'app_password';
CREATE DATABASE spmb_central OWNER spmb_app
    ENCODING 'UTF8' LOCALE_PROVIDER builtin BUILTIN_LOCALE 'C.UTF-8' TEMPLATE template0;
CREATE DATABASE spmb_reference OWNER spmb_app
    ENCODING 'UTF8' LOCALE_PROVIDER builtin BUILTIN_LOCALE 'C.UTF-8' TEMPLATE template0;
SQL

# The superuser never over TCP (the first matching line wins); the app connects as spmb_app.
hba="$PGDATA/pg_hba.conf"
{
    printf '%s\n' '# SPMB: the superuser only through the local socket (docker exec).' \
        'host all postgres all reject' 'host replication postgres all reject'
    cat "$hba"
} > "$hba.spmb"
mv "$hba.spmb" "$hba"
echo "spmb init: role spmb_app, databases spmb_central and spmb_reference created"
