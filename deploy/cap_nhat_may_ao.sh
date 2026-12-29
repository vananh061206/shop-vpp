#!/bin/sh
# Chạy bên trong máy ảo: bảo trì -> sao lưu -> lấy code mới -> cập nhật bảng -> mở lại
set -e
C=/etc/shopvpp/db.cnf
cd /var/www/html
touch /etc/shopvpp/baotri
sleep 20
mkdir -p /var/backups/vpp
mysqldump --defaults-extra-file=$C --single-transaction --set-gtid-purged=OFF --no-tablespaces shop_vpp > /var/backups/vpp/$(date +%F-%H%M).sql
git -c safe.directory=/var/www/html pull -q --ff-only
mysql --defaults-extra-file=$C shop_vpp -e "CREATE TABLE IF NOT EXISTS da_chay (ten VARCHAR(190) PRIMARY KEY)"
for f in database/migrations/*.sql; do
  [ -e "$f" ] || continue
  n=$(mysql --defaults-extra-file=$C -N shop_vpp -e "SELECT COUNT(*) FROM da_chay WHERE ten='$f'")
  [ "$n" = "0" ] || continue
  mysql --defaults-extra-file=$C shop_vpp < "$f"
  mysql --defaults-extra-file=$C shop_vpp -e "INSERT INTO da_chay VALUES ('$f')"
done
rm /etc/shopvpp/baotri
echo "XONG"
