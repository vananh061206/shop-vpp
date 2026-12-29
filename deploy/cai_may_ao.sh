#!/bin/sh
# Được tao_khach.sh chạy bên trong máy ảo
set -e
REPO=$1; DBHOST=$2; DBPASS=$3; ADMINPASS=$4; KH=$5; FQDN=$6; EMAIL=$7; NAP=$8
export DEBIAN_FRONTEND=noninteractive
apt-get -o DPkg::Lock::Timeout=300 update -q >/dev/null
apt-get -o DPkg::Lock::Timeout=300 install -y -q apache2 php libapache2-mod-php php-mysql php-mbstring git mysql-client certbot python3-certbot-apache >/dev/null

rm -rf /var/www/html
git clone -q "$REPO" /var/www/html
mkdir -p /var/www/html/uploads /etc/shopvpp
chown -R www-data:www-data /var/www/html/uploads

cat > /etc/apache2/conf-available/shopvpp.conf <<CONF
SetEnv DB_HOST "$DBHOST"
SetEnv DB_NAME "shop_vpp"
SetEnv DB_USER "vppadmin"
SetEnv DB_PASS "$DBPASS"
SetEnv DB_SSL_CA "/etc/ssl/certs/ca-certificates.crt"
SetEnv ADMIN_PASS "$ADMINPASS"
SetEnv SHOP_NAME "VPP Pastel - $KH"
SetEnv GOI_WEB "B2ats v2: 2 vCPU, 1 GB RAM"
SetEnv GOI_CSDL "B1ms: 1 vCPU, 2 GB RAM"
SetEnv CSDL_GB "20"
<DirectoryMatch "^/var/www/html/(\.git|deploy|database)">
    Require all denied
</DirectoryMatch>
<FilesMatch "\.sql$">
    Require all denied
</FilesMatch>
CONF
chmod 600 /etc/apache2/conf-available/shopvpp.conf
a2enconf -q shopvpp
printf 'upload_max_filesize=3M\npost_max_size=12M\n' > "$(ls -d /etc/php/*/apache2/conf.d)/99-shop.ini"

cat > /etc/shopvpp/db.cnf <<CNF
[client]
host=$DBHOST
user=vppadmin
password="$DBPASS"
ssl-mode=REQUIRED
CNF
chmod 600 /etc/shopvpp/db.cnf

if [ "$NAP" = "co" ]; then
  mysql --defaults-extra-file=/etc/shopvpp/db.cnf \
    --init-command="SET SESSION sql_generate_invisible_primary_key=OFF" \
    shop_vpp < /var/www/html/database/init.sql
fi

systemctl restart apache2
certbot --apache -d "$FQDN" --non-interactive --agree-tos -m "$EMAIL" --redirect >/dev/null || echo "CHUA BAT DUOC HTTPS"
curl -s -o /dev/null http://localhost/index.php || true
echo "XONG"
