#!/bin/sh
set -eu

for migration in $(find /docker-entrypoint-initdb.d/migrations -maxdepth 1 -type f -name '*.sql' | sort -V); do
    case "$(basename "$migration")" in
        007_*|008_*|009_*|010_*|011_*|012_*|013_*|014_*|015_*|016_*|017_*|018_*|019_*|020_*|022_*|023_*|024_*|033_*)
            mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE" < "$migration"
            ;;
    esac
done
