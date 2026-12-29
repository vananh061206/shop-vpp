#!/bin/bash
# Người vận hành chạy sau khi đã nhận tiền:  bash deploy/nang_cap.sh <ma> <web|csdl|luutru>
set -e
KH=$1; GOI=$2; RG=rg-vpp-$KH; VM=vm-$KH
case "$GOI" in web|csdl|luutru) ;; *) echo "Dùng: nang_cap.sh <ma> <web|csdl|luutru>"; exit 1 ;; esac
DB=$(az mysql flexible-server list -g $RG --query "[0].name" -o tsv)
chay() { az vm run-command invoke -g $RG -n $VM --command-id RunShellScript --scripts "$1" --query "value[0].message" -o tsv; }
SQL="mysql --defaults-extra-file=/etc/shopvpp/db.cnf -N shop_vpp -e"
CONF=/etc/apache2/conf-available/shopvpp.conf

# Phải có hóa đơn đang chờ thì mới nâng cấp
chay "$SQL \"SELECT CONCAT('CHO_', COUNT(*), '_') FROM hoa_don WHERE goi='$GOI' AND trang_thai='cho_thanh_toan'\"" \
  | grep -q "CHO_1_" || { echo "Không có hóa đơn chờ thanh toán cho gói $GOI"; exit 1; }
read -rp "Đã nhận được tiền của khách $KH chưa? (c/k) " OK; [ "$OK" = "c" ] || exit 1

case "$GOI" in
  web)
    az vm resize -g $RG -n $VM --size Standard_B2als_v2 -o none
    SUA="s/^SetEnv GOI_WEB .*/SetEnv GOI_WEB \"B2als v2: 2 vCPU, 4 GB RAM\"/" ;;
  csdl)
    az mysql flexible-server update -g $RG -n $DB --tier Burstable --sku-name Standard_B2s -o none
    SUA="s/^SetEnv GOI_CSDL .*/SetEnv GOI_CSDL \"B2s: 2 vCPU, 4 GB RAM\"/" ;;
  luutru)
    az mysql flexible-server update -g $RG -n $DB --storage-size 32 -o none
    SUA="s/^SetEnv CSDL_GB .*/SetEnv CSDL_GB \"32\"/" ;;
esac
chay "sed -i '$SUA' $CONF && systemctl restart apache2 && $SQL \"UPDATE hoa_don SET trang_thai='da_thanh_toan' WHERE goi='$GOI'\""
echo "Đã nâng cấp $GOI cho $KH"
