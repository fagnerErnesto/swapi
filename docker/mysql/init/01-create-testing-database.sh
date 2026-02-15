#!/bin/bash
# Create testing database for backend tests
# The main database is created automatically via MYSQL_DATABASE environment variable
# This script creates a separate testing database to isolate test data

set -e

TESTING_DB="${MYSQL_DATABASE}_testing"

mysql -u root -p"${MYSQL_ROOT_PASSWORD}" <<-EOSQL
    CREATE DATABASE IF NOT EXISTS \`${TESTING_DB}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    GRANT ALL PRIVILEGES ON \`${TESTING_DB}\`.* TO '${MYSQL_USER}'@'%';
    FLUSH PRIVILEGES;
EOSQL

echo "Created testing database: ${TESTING_DB}"
