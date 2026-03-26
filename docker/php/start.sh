#!/bin/sh
set -eu

mkdir -p \
    /var/www/html/storage/logs \
    /var/www/html/storage/uploads/cases \
    /var/www/html/scripts \
    /tmp/med3d-sessions \
    /tmp/nginx-client-body \
    /var/log/nginx \
    /var/log/php-fpm

touch /var/www/html/.env
touch /var/www/html/storage/installed.lock

chown -R www-data:www-data /var/www/html/storage
chown www-data:www-data /var/www/html/.env
chown -R www-data:www-data /tmp/med3d-sessions
chown -R www-data:www-data /tmp/nginx-client-body

chmod -R 775 /var/www/html/storage
chmod 664 /var/www/html/.env
chmod 700 /tmp/med3d-sessions
chmod 700 /tmp/nginx-client-body

if [ -f /var/www/html/package.json ] && [ ! -d /var/www/html/node_modules/three ]; then
    echo "[start-app] node_modules 缂哄け锛屽紑濮嬪畨瑁?Node.js 渚濊禆..."
    cd /var/www/html && npm install --omit=dev
    chown -R www-data:www-data /var/www/html/node_modules
fi

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
