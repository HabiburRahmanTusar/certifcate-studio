#!/bin/sh
set -e

PORT="${PORT:-8080}"

sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p /var/www/html/storage \
    /var/www/html/public/uploads/backgrounds \
    /var/www/html/public/uploads/logos \
    /var/www/html/public/uploads/signatures \
    /var/www/html/public/uploads/templates

if [ ! -f /var/www/html/storage/.htaccess ]; then
    printf '<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n' > /var/www/html/storage/.htaccess
fi

if [ ! -f /var/www/html/public/uploads/.htaccess ]; then
    printf 'Options -Indexes\n<FilesMatch "\\.(php|phtml|php3|php4|php5|phar)$">\n    <IfModule mod_authz_core.c>\n        Require all denied\n    </IfModule>\n    <IfModule !mod_authz_core.c>\n        Deny from all\n    </IfModule>\n</FilesMatch>\n' > /var/www/html/public/uploads/.htaccess
fi

chown -R www-data:www-data /var/www/html/storage /var/www/html/public/uploads
chmod -R 775 /var/www/html/storage /var/www/html/public/uploads

exec apache2-foreground
