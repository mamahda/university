#!/bin/sh
# Tunggu MariaDB, jalankan migrasi, isi data awal sekali saja, lalu nyalakan Apache.
set -e
until mysqladmin ping --skip-ssl -h"$DB_HOST" -u"$DB_USER" -p"$DB_PASS" --silent 2>/dev/null; do sleep 1; done
php spark migrate --all
if [ "$(mysql -h"$DB_HOST" --skip-ssl -u"$DB_USER" -p"$DB_PASS" -N -e 'SELECT COUNT(*) FROM users' tiketin)" = "0" ]; then
  php spark db:seed DatabaseSeeder
fi
chown -R www-data:www-data writable public/uploads
exec "$@"
