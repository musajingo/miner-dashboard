#!/usr/bin/env bash
# Runs once, on the first start of an empty MySQL volume.
# Creates <DB_DATABASE>_testing so tests run on MySQL, never on the app's data.
set -euo pipefail

mysql --user=root --password="$MYSQL_ROOT_PASSWORD" <<-EOSQL
    CREATE DATABASE IF NOT EXISTS \`${MYSQL_DATABASE}_testing\`;
    GRANT ALL PRIVILEGES ON \`${MYSQL_DATABASE}_testing\`.* TO '${MYSQL_USER}'@'%';
EOSQL
